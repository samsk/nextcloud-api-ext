<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Service;

use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCP\IDBConnection;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;

/**
 * Service for user search operations
 */
class UserSearchService {
	private IDBConnection $db;
	private ICacheFactory $cacheFactory;
	private LoggerInterface $logger;
	private UserSearchMapper $mapper;

	public function __construct(
		IDBConnection $db,
		ICacheFactory $cacheFactory,
		LoggerInterface $logger,
		UserSearchMapper $mapper
	) {
		$this->db = $db;
		$this->cacheFactory = $cacheFactory;
		$this->logger = $logger;
		$this->mapper = $mapper;
	}

	/**
	 * Search users with various filters
	 */
	public function searchUsers(array $params): array {
		$cache = $this->cacheFactory->createDistributed('nextcloud-api-ext');
		$cacheKey = 'search_' . md5(serialize($params));
		
		// Try cache first
		$cached = $cache->get($cacheKey);
		if ($cached !== null) {
			return $cached;
		}

		try {
			$query = $this->buildSearchQuery($params);
			$users = $this->mapper->executeSearch($query);
			
			$result = [
				'users' => $users,
				'total' => $this->countUsers($params),
				'limit' => $params['limit'] ?? 25,
				'offset' => $params['offset'] ?? 0,
			];

			// Cache for 5 minutes
			$cache->set($cacheKey, $result, 300);
			
			return $result;
		} catch (\Exception $e) {
			$this->logger->error('User search failed: ' . $e->getMessage(), ['exception' => $e]);
			throw $e;
		}
	}

	/**
	 * Count users matching search criteria
	 */
	public function countUsers(array $params): int {
		$cache = $this->cacheFactory->createDistributed('nextcloud-api-ext');
		$cacheKey = 'count_' . md5(serialize($params));
		
		// Try cache first
		$cached = $cache->get($cacheKey);
		if ($cached !== null) {
			return $cached;
		}

		try {
			$query = $this->buildCountQuery($params);
			$count = $this->mapper->executeCount($query);
			
			// Cache for 5 minutes
			$cache->set($cacheKey, $count, 300);
			
			return $count;
		} catch (\Exception $e) {
			$this->logger->error('User count failed: ' . $e->getMessage(), ['exception' => $e]);
			throw $e;
		}
	}

	/**
	 * Get available searchable fields
	 */
	public function getSearchableFields(): array {
		return [
			'uid' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'User ID'
			],
			'displayname' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Display name'
			],
			'email' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Email address'
			],
			'phone' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Phone number'
			],
			'enabled' => [
				'type' => 'boolean',
				'searchable' => true,
				'sortable' => false,
				'description' => 'Account status'
			],
			'lastLogin' => [
				'type' => 'datetime',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Last login timestamp'
			],
			'groups' => [
				'type' => 'array',
				'searchable' => true,
				'sortable' => false,
				'description' => 'User groups'
			]
		];
	}

	/**
	 * Build search query with filters
	 */
	private function buildSearchQuery(array $params): IQueryBuilder {
		$query = $this->db->getQueryBuilder();
		
		// Base query
		$query->select('u.uid', 'u.displayname', 'a.data')
			->from('users', 'u')
			->leftJoin('u', 'accounts', 'a', 'u.uid = a.uid');

		// Basic text search on uid and displayname
		if (!empty($params['query'])) {
			$searchTerm = '%' . $this->db->escapeLikeParameter($params['query']) . '%';
			$orConditions = $query->expr()->orX();
			$orConditions->add($query->expr()->like('u.displayname', $query->createNamedParameter($searchTerm)));
			$orConditions->add($query->expr()->like('u.uid', $query->createNamedParameter($searchTerm)));
			$query->andWhere($orConditions);
		}

		// Apply pagination
		$limit = $params['limit'] ?? 25;
		$offset = $params['offset'] ?? 0;
		$query->setMaxResults($limit)
			->setFirstResult($offset);

		return $query;
	}

	/**
	 * Build count query
	 */
	private function buildCountQuery(array $params): IQueryBuilder {
		$query = $this->db->getQueryBuilder();
		
		$query->select($query->func()->count('u.uid'))
			->from('users', 'u')
			->leftJoin('u', 'accounts', 'a', 'u.uid = a.uid');

		// Basic text search on uid and displayname
		if (!empty($params['query'])) {
			$searchTerm = '%' . $this->db->escapeLikeParameter($params['query']) . '%';
			$orConditions = $query->expr()->orX();
			$orConditions->add($query->expr()->like('u.displayname', $query->createNamedParameter($searchTerm)));
			$orConditions->add($query->expr()->like('u.uid', $query->createNamedParameter($searchTerm)));
			$query->andWhere($orConditions);
		}

		return $query;
	}

	/**
	 * Apply search filters to query
	 */
	private function applyFilters(IQueryBuilder $query, array $params): void {
		// Text search across multiple fields
		if (!empty($params['query'])) {
			$searchTerm = '%' . $this->db->escapeLikeParameter($params['query']) . '%';
			
			$orConditions = $query->expr()->orX();
			$orConditions->add($query->expr()->like('u.displayname', $query->createNamedParameter($searchTerm)));
			$orConditions->add($query->expr()->like('u.uid', $query->createNamedParameter($searchTerm)));
			$orConditions->add($query->expr()->comparison(
				$query->createFunction('JSON_UNQUOTE(JSON_EXTRACT(a.data, \'$.email.value\'))'),
				'LIKE',
				$query->createNamedParameter($searchTerm)
			));
			
			$query->andWhere($orConditions);
		}

		// Phone number search
		if (!empty($params['phone'])) {
			$phoneTerm = $this->normalizePhoneNumber($params['phone']);
			$phoneSearch = '%' . $this->db->escapeLikeParameter($phoneTerm) . '%';
			
			$query->andWhere($query->expr()->comparison(
				$query->createFunction('JSON_UNQUOTE(JSON_EXTRACT(a.data, \'$.phone.value\'))'),
				'LIKE',
				$query->createNamedParameter($phoneSearch)
			));
		}

		// Account status filter
		if (isset($params['enabled'])) {
			$query->andWhere($query->expr()->eq('u.enabled', $query->createNamedParameter($params['enabled'])));
		}

		// Last login filter
		if (!empty($params['lastLogin'])) {
			// Parse date range (e.g., "2024-01-01,2024-12-31")
			$dateRange = explode(',', $params['lastLogin']);
			if (count($dateRange) === 2) {
				$startDate = trim($dateRange[0]);
				$endDate = trim($dateRange[1]);
				
				if (!empty($startDate)) {
					$query->andWhere($query->expr()->gte('u.last_login', $query->createNamedParameter($startDate)));
				}
				if (!empty($endDate)) {
					$query->andWhere($query->expr()->lte('u.last_login', $query->createNamedParameter($endDate)));
				}
			}
		}

		// Group filter
		if (!empty($params['groups'])) {
			$groupConditions = $query->expr()->orX();
			foreach ($params['groups'] as $group) {
				$groupConditions->add($query->expr()->like('u.groups', $query->createNamedParameter('%' . $group . '%')));
			}
			$query->andWhere($groupConditions);
		}
	}

	/**
	 * Apply sorting to query
	 */
	private function applySorting(IQueryBuilder $query, array $params): void {
		$sortField = $params['sort'] ?? 'displayname';
		$sortOrder = $params['order'] ?? 'asc';

		// Map sort fields to actual database columns
		$fieldMap = [
			'displayname' => 'u.displayname',
			'email' => $query->createFunction('JSON_UNQUOTE(JSON_EXTRACT(a.data, \'$.email.value\'))'),
			'phone' => $query->createFunction('JSON_UNQUOTE(JSON_EXTRACT(a.data, \'$.phone.value\'))'),
			'uid' => 'u.uid'
		];

		if (isset($fieldMap[$sortField])) {
			$query->orderBy($fieldMap[$sortField], strtoupper($sortOrder));
		}
	}

	/**
	 * Apply pagination to query
	 */
	private function applyPagination(IQueryBuilder $query, array $params): void {
		$limit = $params['limit'] ?? 25;
		$offset = $params['offset'] ?? 0;

		$query->setMaxResults($limit)
			->setFirstResult($offset);
	}

	/**
	 * Normalize phone number for consistent searching
	 */
	private function normalizePhoneNumber(string $phone): string {
		// Remove all non-digit characters except +
		$normalized = preg_replace('/[^\d+]/', '', $phone);
		
		// Handle international prefixes
		if (strpos($normalized, '+') === 0) {
			// Keep international format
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
}
