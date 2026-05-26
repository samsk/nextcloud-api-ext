<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Db;

use Doctrine\DBAL\Exception;
use OCA\NextcloudApiExt\Exception\DatabaseQueryException;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * Database mapper for user search operations
 */
class UserSearchMapper {
	private IDBConnection $db;

	public function __construct(IDBConnection $db) {
		$this->db = $db;
	}

	/**
	 * Execute search query and return results
	 */
	public function executeSearch(IQueryBuilder $query): array {
		try {
			$result = $query->executeQuery();
			$results = $result->fetchAll();
			$uids = array_column($results, 'uid');
			$groupsByUid = $this->loadGroupsByUid($uids);

			return array_map(
				fn(array $row): array => $this->formatUserData($row, $groupsByUid[$row['uid']] ?? []),
				$results
			);
		} catch (Exception $e) {
			throw $this->wrapDatabaseException(DatabaseQueryException::OP_SEARCH, $e);
		}
	}

	/**
	 * Execute count query and return count
	 */
	public function executeCount(IQueryBuilder $query): int {
		try {
			$result = $query->executeQuery();
			$count = $result->fetchOne();

			return (int) $count;
		} catch (Exception $e) {
			throw $this->wrapDatabaseException(DatabaseQueryException::OP_COUNT, $e);
		}
	}

	/**
	 * Format user row for API response
	 *
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	/**
	 * @param list<string> $groups
	 */
	private function formatUserData(array $row, array $groups = []): array {
		if ($groups === [] && isset($row['groups'])) {
			$groups = $this->parseGroups((string) $row['groups']);
		}

		$user = [
			'uid' => $row['uid'],
			'displayName' => $row['displayname'] ?? '',
			'groups' => $groups,
		];

		$accountFields = ['email', 'phone', 'address', 'website', 'organisation', 'enabled'];

		foreach ($accountFields as $fieldName) {
			$alias = 'ad_' . $fieldName . '_value';
			if (isset($row[$alias])) {
				if ($fieldName === 'enabled') {
					$user[$fieldName] = (bool) ($row[$alias] ?? true);
				} else {
					$user[$fieldName] = $row[$alias] ?? '';
				}
			} elseif ($fieldName === 'enabled') {
				$user[$fieldName] = true;
			} else {
				$user[$fieldName] = '';
			}
		}

		return $user;
	}

	/**
	 * Load group memberships for users
	 *
	 * @param list<string> $uids
	 * @return array<string, list<string>>
	 */
	private function loadGroupsByUid(array $uids): array {
		$uids = array_values(array_filter($uids, static fn($uid): bool => is_string($uid) && $uid !== ''));
		if ($uids === []) {
			return [];
		}

		try {
			$query = $this->db->getQueryBuilder();
			$query->select('uid', 'gid')
				->from('group_user')
				->where($query->expr()->in(
					'uid',
					$query->createNamedParameter($uids, IQueryBuilder::PARAM_STR_ARRAY)
				));

			$result = $query->executeQuery();
			$groupsByUid = [];
			while (($row = $result->fetch()) !== false) {
				$groupsByUid[$row['uid']][] = $row['gid'];
			}

			return $groupsByUid;
		} catch (Exception $e) {
			throw $this->wrapDatabaseException(DatabaseQueryException::OP_LOAD_GROUPS, $e);
		}
	}

	/**
	 * Wrap DBAL error with operation context
	 */
	private function wrapDatabaseException(string $operation, Exception $e): DatabaseQueryException {
		return new DatabaseQueryException($operation, $e);
	}

	/**
	 * Parse legacy aggregated groups string
	 *
	 * @return list<string>
	 */
	private function parseGroups(?string $groupsString): array {
		if ($groupsString === null || $groupsString === '') {
			return [];
		}

		if (str_contains($groupsString, '|')) {
			return array_values(array_filter(explode('|', $groupsString)));
		}

		if (str_contains($groupsString, ',')) {
			return array_values(array_filter(array_map('trim', explode(',', $groupsString))));
		}

		return [$groupsString];
	}
}
