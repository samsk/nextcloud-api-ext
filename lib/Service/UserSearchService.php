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
		$cache = $this->cacheFactory->createDistributed('nextcloud_api_ext');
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
		$cache = $this->cacheFactory->createDistributed('nextcloud_api_ext');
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
				'description' => 'User ID',
				'source' => 'users'
			],
			'displayname' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Display name',
				'source' => 'users'
			],
			'email' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Email address',
				'source' => 'accounts_data',
				'filter_name' => 'email'
			],
			'phone' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Phone number',
				'source' => 'accounts_data',
				'filter_name' => 'phone'
			],
			'address' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Address',
				'source' => 'accounts_data',
				'filter_name' => 'address'
			],
			'website' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Website URL',
				'source' => 'accounts_data',
				'filter_name' => 'website'
			],
			'organisation' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Organisation',
				'source' => 'accounts_data',
				'filter_name' => 'organisation'
			],
			'enabled' => [
				'type' => 'boolean',
				'searchable' => true,
				'sortable' => false,
				'description' => 'Account status',
				'source' => 'accounts_data',
				'filter_name' => 'profile_enabled'
			],
			'groups' => [
				'type' => 'array',
				'searchable' => true,
				'sortable' => false,
				'description' => 'User groups',
				'source' => 'groups'
			]
		];
	}

	/**
	 * Build search query with filters
	 */
	private function buildSearchQuery(array $params): IQueryBuilder {
		$query = $this->db->getQueryBuilder();
		$searchableFields = $this->getSearchableFields();
		
		// Build select fields dynamically
		$selectFields = ['u.uid', 'u.displayname'];
		$joins = [];
		
		// Add accounts join for JSON data access
		$joins[] = ['type' => 'left', 'table' => 'accounts', 'alias' => 'a', 'condition' => 'u.uid = a.uid'];
		
		// Process each searchable field
		foreach ($searchableFields as $fieldName => $fieldConfig) {
			if ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
				$alias = 'ad_' . $fieldName;
				$selectFields[] = $alias . '.value as ' . $alias . '_value';
				$joins[] = [
					'type' => 'left',
					'table' => 'accounts_data',
					'alias' => $alias,
					'condition' => 'u.uid = ' . $alias . '.uid AND ' . $alias . '.name = \'' . $fieldConfig['filter_name'] . '\''
				];
			}
		}
		
		// Build the query
		$query->select(...$selectFields)
			->from('users', 'u');
		
		// Add joins
		foreach ($joins as $join) {
			$query->leftJoin('u', $join['table'], $join['alias'], $join['condition']);
		}

		// Apply filters
		$this->applyFilters($query, $params);
		
		// Apply sorting
		$this->applySorting($query, $params);
		
		// Apply pagination
		$this->applyPagination($query, $params);

		return $query;
	}

	/**
	 * Build count query
	 */
	private function buildCountQuery(array $params): IQueryBuilder {
		$query = $this->db->getQueryBuilder();
		$searchableFields = $this->getSearchableFields();
		
		$query->select($query->func()->count('u.uid'))
			->from('users', 'u');
		
		// Add accounts join for JSON data access
		$query->leftJoin('u', 'accounts', 'a', 'u.uid = a.uid');
		
		// Add joins for accounts_data fields that might be used in filters
		foreach ($searchableFields as $fieldName => $fieldConfig) {
			if ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
				$alias = 'ad_' . $fieldName;
				$query->leftJoin('u', 'accounts_data', $alias, 'u.uid = ' . $alias . '.uid AND ' . $alias . '.name = \'' . $fieldConfig['filter_name'] . '\'');
			}
		}

		// Apply filters
		$this->applyFilters($query, $params);

		return $query;
	}

	/**
	 * Apply search filters to query
	 */
	private function applyFilters(IQueryBuilder $query, array $params): void {
		$searchableFields = $this->getSearchableFields();
		
		// Text search across multiple fields
		if (!empty($params['query'])) {
			$searchTerm = '%' . $this->db->escapeLikeParameter($params['query']) . '%';
			
			$orConditions = $query->expr()->orX();
			
			// Add searchable fields to the general search
			foreach ($searchableFields as $fieldName => $fieldConfig) {
				if ($fieldConfig['searchable']) {
					if ($fieldConfig['source'] === 'users') {
						$orConditions->add($query->expr()->like('u.' . $fieldName, $query->createNamedParameter($searchTerm)));
					} elseif ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
						$alias = 'ad_' . $fieldName;
						$orConditions->add($query->expr()->like($alias . '.value', $query->createNamedParameter($searchTerm)));
					}
				}
			}
			
			$query->andWhere($orConditions);
		}

		// Apply specific field filters
		foreach ($searchableFields as $fieldName => $fieldConfig) {
			if ($fieldConfig['searchable'] && isset($params[$fieldName])) {
				$searchValue = $params[$fieldName];
				
				if ($fieldConfig['source'] === 'users') {
					$query->andWhere($query->expr()->like('u.' . $fieldName, $query->createNamedParameter('%' . $this->db->escapeLikeParameter($searchValue) . '%')));
				} elseif ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
					$alias = 'ad_' . $fieldName;
					
					// Handle different field types
					if ($fieldConfig['type'] === 'boolean') {
						// For boolean fields, use exact match
						$query->andWhere($query->expr()->eq($alias . '.value', $query->createNamedParameter($searchValue ? '1' : '0')));
					} else {
						// For string fields, use LIKE search
						// Special handling for phone number normalization
						if ($fieldName === 'phone') {
							$searchValue = $this->normalizePhoneNumber($searchValue);
						}
						
						$query->andWhere($query->expr()->like($alias . '.value', $query->createNamedParameter('%' . $this->db->escapeLikeParameter($searchValue) . '%')));
					}
				} elseif ($fieldConfig['source'] === 'groups') {
					$groupConditions = $query->expr()->orX();
					$groups = is_array($searchValue) ? $searchValue : [$searchValue];
					foreach ($groups as $group) {
						$groupConditions->add($query->expr()->like('u.groups', $query->createNamedParameter('%' . $group . '%')));
					}
					$query->andWhere($groupConditions);
				}
			}
		}
	}

	/**
	 * Apply sorting to query
	 */
	private function applySorting(IQueryBuilder $query, array $params): void {
		$sortField = $params['sort'] ?? 'displayname';
		$sortOrder = $params['order'] ?? 'asc';
		$searchableFields = $this->getSearchableFields();

		// Check if the sort field is valid and sortable
		if (isset($searchableFields[$sortField]) && $searchableFields[$sortField]['sortable']) {
			$fieldConfig = $searchableFields[$sortField];
			
			if ($fieldConfig['source'] === 'users') {
				$query->orderBy('u.' . $sortField, strtoupper($sortOrder));
			} elseif ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
				$alias = 'ad_' . $sortField;
				$query->orderBy($alias . '.value', strtoupper($sortOrder));
			}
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
