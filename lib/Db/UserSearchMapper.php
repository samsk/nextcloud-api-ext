<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Db;

use OCP\IDBConnection;
use OCP\DB\QueryBuilder\IQueryBuilder;
use Doctrine\DBAL\Exception;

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

			return array_map([$this, 'formatUserData'], $results);
		} catch (Exception $e) {
			throw new \RuntimeException('Database query failed: ' . $e->getMessage(), 0, $e);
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
			throw new \RuntimeException('Database count query failed: ' . $e->getMessage(), 0, $e);
		}
	}

	/**
	 * Format user row for API response
	 *
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	private function formatUserData(array $row): array {
		$user = [
			'uid' => $row['uid'],
			'displayName' => $row['displayname'] ?? '',
			'groups' => $this->parseGroups(isset($row['groups']) ? (string) $row['groups'] : null),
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
	 * Parse GROUP_CONCAT groups value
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
