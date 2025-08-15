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
			$stmt = $query->execute();
			$results = $stmt->fetchAll();
			
			// Process and format results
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
			$stmt = $query->execute();
			$result = $stmt->fetchOne();
			
			return (int) $result;
		} catch (Exception $e) {
			throw new \RuntimeException('Database count query failed: ' . $e->getMessage(), 0, $e);
		}
	}

	/**
	 * Format user data for API response
	 */
	private function formatUserData(array $row): array {
		$accountData = json_decode($row['data'] ?? '{}', true) ?: [];
		
		$user = [
			'uid' => $row['uid'],
			'displayName' => $row['displayname'] ?? '',
			'email' => $accountData['email']['value'] ?? '',
			'phone' => $accountData['phone']['value'] ?? '',
			'enabled' => true // Always enabled since we can't filter disabled users
		];

		return $user;
	}

	/**
	 * Parse groups string into array
	 */
	private function parseGroups(?string $groupsString): array {
		if (empty($groupsString)) {
			return [];
		}

		// Handle different group storage formats
		if (strpos($groupsString, '|') !== false) {
			return array_filter(explode('|', $groupsString));
		}

		if (strpos($groupsString, ',') !== false) {
			return array_filter(array_map('trim', explode(',', $groupsString)));
		}

		return [$groupsString];
	}
}