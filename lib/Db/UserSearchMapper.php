<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Db;

use OCP\IDBConnection;
use Doctrine\DBAL\Query\QueryBuilder;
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
	public function executeSearch(QueryBuilder $query): array {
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
	public function executeCount(QueryBuilder $query): int {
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
		$user = [
			'uid' => $row['uid'],
			'displayName' => $row['displayname'] ?? '',
			'email' => $row['email'] ?? '',
			'enabled' => (bool) ($row['enabled'] ?? true),
			'lastLogin' => $row['last_login'] ? date('c', strtotime($row['last_login'])) : null,
		];

		// Add phone if available
		if (isset($row['phone']) && !empty($row['phone'])) {
			$user['phone'] = $row['phone'];
		}

		// Add groups if available
		if (isset($row['groups'])) {
			$user['groups'] = $this->parseGroups($row['groups']);
		}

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

	/**
	 * Get user groups for a specific user
	 */
	public function getUserGroups(string $userId): array {
		$query = $this->db->getQueryBuilder();
		
		$query->select('g.gid')
			->from('group_user', 'gu')
			->innerJoin('gu', 'groups', 'g', 'gu.gid = g.gid')
			->where($query->expr()->eq('gu.uid', $query->createNamedParameter($userId)));

		try {
			$stmt = $query->execute();
			$results = $stmt->fetchAll();
			
			return array_column($results, 'gid');
		} catch (Exception $e) {
			// Log error but don't fail the search
			return [];
		}
	}

	/**
	 * Get phone number for a specific user
	 */
	public function getUserPhone(string $userId): ?string {
		$query = $this->db->getQueryBuilder();
		
		$query->select('p.configvalue')
			->from('preferences', 'p')
			->where($query->expr()->eq('p.userid', $query->createNamedParameter($userId)))
			->andWhere($query->expr()->eq('p.appid', $query->createNamedParameter('settings')))
			->andWhere($query->expr()->eq('p.configkey', $query->createNamedParameter('phone')));

		try {
			$stmt = $query->execute();
			$result = $stmt->fetchOne();
			
			return $result ?: null;
		} catch (Exception $e) {
			return null;
		}
	}

	/**
	 * Search users by phone number with normalization
	 */
	public function searchByPhone(string $phoneNumber): array {
		$normalizedPhone = $this->normalizePhoneNumber($phoneNumber);
		
		$query = $this->db->getQueryBuilder();
		
		$query->select('u.uid', 'u.displayname', 'u.email', 'u.enabled', 'u.last_login')
			->from('users', 'u')
			->leftJoin('u', 'preferences', 'p', 'u.uid = p.userid AND p.appid = :appid')
			->setParameter('appid', 'settings')
			->where($query->expr()->like('p.configvalue', $query->createNamedParameter('%' . $normalizedPhone . '%')));

		return $this->executeSearch($query);
	}

	/**
	 * Normalize phone number for consistent searching
	 */
	private function normalizePhoneNumber(string $phone): string {
		// Remove all non-digit characters except +
		$normalized = preg_replace('/[^\d+]/', '', $phone);
		
		// Handle international prefixes
		if (strpos($normalized, '+') === 0) {
			return $normalized;
		}
		
		// Handle 00 prefix
		if (strpos($normalized, '00') === 0) {
			return '+' . substr($normalized, 2);
		}
		
		// Assume local format, add +1 for US/Canada
		if (strlen($normalized) === 10) {
			return '+1' . $normalized;
		}
		
		return $normalized;
	}

	/**
	 * Get users by group membership
	 */
	public function getUsersByGroup(string $groupId): array {
		$query = $this->db->getQueryBuilder();
		
		$query->select('u.uid', 'u.displayname', 'u.email', 'u.enabled', 'u.last_login')
			->from('users', 'u')
			->innerJoin('u', 'group_user', 'gu', 'u.uid = gu.uid')
			->where($query->expr()->eq('gu.gid', $query->createNamedParameter($groupId)));

		return $this->executeSearch($query);
	}

	/**
	 * Get users by last login date range
	 */
	public function getUsersByLastLogin(string $startDate, string $endDate): array {
		$query = $this->db->getQueryBuilder();
		
		$query->select('u.uid', 'u.displayname', 'u.email', 'u.enabled', 'u.last_login')
			->from('users', 'u')
			->where($query->expr()->gte('u.last_login', $query->createNamedParameter($startDate)))
			->andWhere($query->expr()->lte('u.last_login', $query->createNamedParameter($endDate)));

		return $this->executeSearch($query);
	}

	/**
	 * Get enabled/disabled users
	 */
	public function getUsersByStatus(bool $enabled): array {
		$query = $this->db->getQueryBuilder();
		
		$query->select('u.uid', 'u.displayname', 'u.email', 'u.enabled', 'u.last_login')
			->from('users', 'u')
			->where($query->expr()->eq('u.enabled', $query->createNamedParameter($enabled)));

		return $this->executeSearch($query);
	}
}
