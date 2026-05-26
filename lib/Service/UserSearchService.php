<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Service;

use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCP\IDBConnection;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;
use OCP\DB\QueryBuilder\IQueryBuilder;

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
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>
	 */
	public function searchUsers(array $params): array {
		$cache = $this->cacheFactory->createDistributed('nextcloud_api_ext');
		$cacheKey = 'search_' . md5(serialize($params));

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

			$cache->set($cacheKey, $result, 300);

			return $result;
		} catch (\Exception $e) {
			$this->logger->error('User search failed: ' . $e->getMessage(), ['exception' => $e]);
			throw $e;
		}
	}

	/**
	 * Count users matching search criteria
	 *
	 * @param array<string, mixed> $params
	 */
	public function countUsers(array $params): int {
		$cache = $this->cacheFactory->createDistributed('nextcloud_api_ext');
		$cacheKey = 'count_' . md5(serialize($params));

		$cached = $cache->get($cacheKey);
		if ($cached !== null) {
			return (int) $cached;
		}

		try {
			$query = $this->buildCountQuery($params);
			$count = $this->mapper->executeCount($query);

			$cache->set($cacheKey, $count, 300);

			return $count;
		} catch (\Exception $e) {
			$this->logger->error('User count failed: ' . $e->getMessage(), ['exception' => $e]);
			throw $e;
		}
	}

	/**
	 * Get available searchable fields
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function getSearchableFields(): array {
		return [
			'uid' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'User ID',
				'source' => 'users',
			],
			'displayname' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Display name',
				'source' => 'users',
			],
			'email' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Email address',
				'source' => 'accounts_data',
				'filter_name' => 'email',
			],
			'phone' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Phone number',
				'source' => 'accounts_data',
				'filter_name' => 'phone',
			],
			'address' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Address',
				'source' => 'accounts_data',
				'filter_name' => 'address',
			],
			'website' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Website URL',
				'source' => 'accounts_data',
				'filter_name' => 'website',
			],
			'organisation' => [
				'type' => 'string',
				'searchable' => true,
				'sortable' => true,
				'description' => 'Organisation',
				'source' => 'accounts_data',
				'filter_name' => 'organisation',
			],
			'enabled' => [
				'type' => 'boolean',
				'searchable' => true,
				'sortable' => false,
				'description' => 'Account status',
				'source' => 'accounts_data',
				'filter_name' => 'profile_enabled',
			],
			'groups' => [
				'type' => 'array',
				'searchable' => true,
				'sortable' => false,
				'description' => 'User groups',
				'source' => 'groups',
			],
		];
	}

	/**
	 * Build search query with filters
	 *
	 * @param array<string, mixed> $params
	 */
	private function buildSearchQuery(array $params): IQueryBuilder {
		$query = $this->db->getQueryBuilder();
		$searchableFields = $this->getSearchableFields();

		$selectFields = ['u.uid', 'u.displayname'];
		$joinedTables = [];

		$query->from('users', 'u');

		foreach ($searchableFields as $fieldName => $fieldConfig) {
			if ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
				$alias = 'ad_' . $fieldName;
				$selectFields[] = $alias . '.value as ' . $alias . '_value';
				$this->ensureAccountsDataJoin($query, $joinedTables, $fieldName, $fieldConfig);
			}
		}

		$query->select(...$selectFields);

		$this->applyFilters($query, $params, $joinedTables);
		$this->applySorting($query, $params, $joinedTables);
		$this->applyPagination($query, $params);

		return $query;
	}

	/**
	 * Build count query
	 *
	 * @param array<string, mixed> $params
	 */
	private function buildCountQuery(array $params): IQueryBuilder {
		$query = $this->db->getQueryBuilder();

		$query->select($query->createFunction('COUNT(DISTINCT u.uid)'))
			->from('users', 'u');

		$joinedTables = [];
		$this->applyFilters($query, $params, $joinedTables);

		return $query;
	}

	/**
	 * Resolve field names for broad text search
	 *
	 * @param array<string, mixed> $params
	 * @return list<string>
	 */
	private function resolveSearchFields(array $params): array {
		$searchableFields = $this->getSearchableFields();
		$allowed = array_keys(array_filter(
			$searchableFields,
			static fn(array $config): bool => $config['searchable']
		));

		if (!empty($params['fields']) && is_array($params['fields'])) {
			return array_values(array_intersect($params['fields'], $allowed));
		}

		return $allowed;
	}

	/**
	 * Ensure accounts_data table is joined
	 *
	 * @param array<string, bool> $joinedTables
	 */
	private function ensureAccountsDataJoin(
		IQueryBuilder $query,
		array &$joinedTables,
		string $fieldName,
		array $fieldConfig
	): string {
		$alias = 'ad_' . $fieldName;
		if (isset($joinedTables[$alias])) {
			return $alias;
		}

		$condition = $query->expr()->andX(
			$query->expr()->eq('u.uid', $alias . '.uid'),
			$query->expr()->eq($alias . '.name', $query->expr()->literal($fieldConfig['filter_name']))
		);

		$query->leftJoin('u', 'accounts_data', $alias, $condition);
		$joinedTables[$alias] = true;

		return $alias;
	}

	/**
	 * Apply search filters to query
	 *
	 * @param array<string, mixed> $params
	 * @param array<string, bool> $joinedTables
	 */
	private function applyFilters(IQueryBuilder $query, array $params, array &$joinedTables = []): void {
		$searchableFields = $this->getSearchableFields();
		$fieldsToSearch = $this->resolveSearchFields($params);

		if (!empty($params['query'])) {
			$searchTerm = '%' . $this->db->escapeLikeParameter($params['query']) . '%';
			$orConditions = [];

			foreach ($searchableFields as $fieldName => $fieldConfig) {
				if (!in_array($fieldName, $fieldsToSearch, true)) {
					continue;
				}
				if ($fieldConfig['source'] === 'users') {
					$orConditions[] = $query->expr()->like('u.' . $fieldName, $query->createNamedParameter($searchTerm));
				} elseif ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
					$alias = $this->ensureAccountsDataJoin($query, $joinedTables, $fieldName, $fieldConfig);
					$orConditions[] = $query->expr()->like($alias . '.value', $query->createNamedParameter($searchTerm));
				} elseif ($fieldConfig['source'] === 'groups') {
					$this->ensureGroupUserJoin($query, $joinedTables, 'gu_qs', false);
					$orConditions[] = $query->expr()->like('gu_qs.gid', $query->createNamedParameter($searchTerm));
				}
			}

			if ($orConditions !== []) {
				$query->andWhere($query->expr()->orX(...$orConditions));
			}
		}

		foreach ($searchableFields as $fieldName => $fieldConfig) {
			if (!$fieldConfig['searchable'] || !isset($params[$fieldName])) {
				continue;
			}
			$searchValue = $params[$fieldName];

			if ($fieldConfig['source'] === 'users') {
				$query->andWhere($query->expr()->like(
					'u.' . $fieldName,
					$query->createNamedParameter('%' . $this->db->escapeLikeParameter((string) $searchValue) . '%')
				));
			} elseif ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
				$alias = $this->ensureAccountsDataJoin($query, $joinedTables, $fieldName, $fieldConfig);

				if ($fieldConfig['type'] === 'boolean') {
					$query->andWhere($query->expr()->eq($alias . '.value', $query->createNamedParameter($searchValue ? '1' : '0')));
				} else {
					if ($fieldName === 'phone') {
						$searchValue = $this->normalizePhoneNumber((string) $searchValue);
					}

					$query->andWhere($query->expr()->like(
						$alias . '.value',
						$query->createNamedParameter('%' . $this->db->escapeLikeParameter((string) $searchValue) . '%')
					));
				}
			} elseif ($fieldConfig['source'] === 'groups') {
				$groups = is_array($searchValue) ? $searchValue : [$searchValue];
				$groups = array_values(array_filter($groups, static fn($group): bool => is_string($group) && $group !== ''));
				if ($groups !== []) {
					$this->ensureGroupUserJoin($query, $joinedTables, 'gu_filter', true);
					$query->andWhere($query->expr()->in(
						'gu_filter.gid',
						$query->createNamedParameter($groups, IQueryBuilder::PARAM_STR_ARRAY)
					));
				}
			}
		}
	}

	/**
	 * Join group_user once per alias
	 *
	 * @param array<string, bool> $joinedTables
	 */
	private function ensureGroupUserJoin(
		IQueryBuilder $query,
		array &$joinedTables,
		string $alias,
		bool $inner
	): void {
		if (isset($joinedTables[$alias])) {
			return;
		}

		$condition = $query->expr()->eq('u.uid', $alias . '.uid');
		if ($inner) {
			$query->innerJoin('u', 'group_user', $alias, $condition);
		} else {
			$query->leftJoin('u', 'group_user', $alias, $condition);
		}

		$joinedTables[$alias] = true;
	}

	/**
	 * Apply sorting to query
	 *
	 * @param array<string, mixed> $params
	 * @param array<string, bool> $joinedTables
	 */
	private function applySorting(IQueryBuilder $query, array $params, array &$joinedTables = []): void {
		$sortField = $params['sort'] ?? 'displayname';
		$sortOrder = $params['order'] ?? 'asc';
		$searchableFields = $this->getSearchableFields();

		if (isset($searchableFields[$sortField]) && $searchableFields[$sortField]['sortable']) {
			$fieldConfig = $searchableFields[$sortField];

			if ($fieldConfig['source'] === 'users') {
				$query->orderBy('u.' . $sortField, strtoupper($sortOrder));
			} elseif ($fieldConfig['source'] === 'accounts_data' && isset($fieldConfig['filter_name'])) {
				$alias = $this->ensureAccountsDataJoin($query, $joinedTables, $sortField, $fieldConfig);
				$query->orderBy($alias . '.value', strtoupper($sortOrder));
			}
		}
	}

	/**
	 * Apply pagination to query
	 *
	 * @param array<string, mixed> $params
	 */
	private function applyPagination(IQueryBuilder $query, array $params): void {
		$limit = $params['limit'] ?? 25;
		$offset = $params['offset'] ?? 0;

		$query->setMaxResults($limit)
			->setFirstResult($offset);
	}

	/**
	 * Normalize phone number for search
	 */
	private function normalizePhoneNumber(string $phone): string {
		$normalized = preg_replace('/[^\d+]/', '', $phone) ?? '';

		if (str_starts_with($normalized, '+')) {
			return $normalized;
		}

		if (str_starts_with($normalized, '00')) {
			return '+' . substr($normalized, 2);
		}

		if (strlen($normalized) === 10) {
			return '+1' . $normalized;
		}

		return $normalized;
	}
}
