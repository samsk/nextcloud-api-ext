<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Controller;

use OCA\NextcloudApiExt\Exception\DatabaseQueryException;
use OCA\NextcloudApiExt\Service\PermissionService;
use OCA\NextcloudApiExt\Service\UserSearchService;
use OCP\AppFramework\ApiController;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * API controller for user search functionality
 */
class SearchApiController extends ApiController {
	private UserSearchService $userSearchService;
	private PermissionService $permissionService;
	private LoggerInterface $logger;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		IUserSession $userSession,
		UserSearchService $userSearchService,
		PermissionService $permissionService,
		LoggerInterface $logger
	) {
		parent::__construct($appName, $request);
		
		$this->userSearchService = $userSearchService;
		$this->permissionService = $permissionService;
		$this->logger = $logger;
		$this->userSession = $userSession;
	}

	/**
	 * Search users with various filters and parameters
	 * 
	 * @NoCSRFRequired
	 * @PublicPage
	 * @CORS
	 */
	public function search(): DataResponse {
		try {
			// Check permissions
			if (!$this->permissionService->canSearchUsers()) {
				return new DataResponse(['error' => 'Insufficient permissions'], Http::STATUS_FORBIDDEN);
			}

			// Parse and validate parameters
			$params = $this->parseSearchParameters();
			
			// Perform search
			$result = $this->userSearchService->searchUsers($params);
			
			return new DataResponse($result);
		} catch (DatabaseQueryException $e) {
			$this->logger->error($e->getMessage(), ['exception' => $e, 'operation' => $e->getOperation()]);
			return new DataResponse(['error' => $e->getApiMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
		} catch (\Exception $e) {
			$this->logger->error('User search failed: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => 'Search failed'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Count users matching search criteria
	 * 
	 * @NoCSRFRequired
	 * @PublicPage
	 * @CORS
	 */
	public function count(): DataResponse {
		try {
			// Check permissions
			if (!$this->permissionService->canSearchUsers()) {
				return new DataResponse(['error' => 'Insufficient permissions'], Http::STATUS_FORBIDDEN);
			}

			// Parse parameters (same as search but without pagination)
			$params = $this->parseSearchParameters();
			unset($params['limit'], $params['offset'], $params['sort'], $params['order']);
			
			// Get count
			$count = $this->userSearchService->countUsers($params);
			
			return new DataResponse(['count' => $count]);
		} catch (DatabaseQueryException $e) {
			$this->logger->error($e->getMessage(), ['exception' => $e, 'operation' => $e->getOperation()]);
			return new DataResponse(['error' => $e->getApiMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
		} catch (\Exception $e) {
			$this->logger->error('User count failed: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => 'Count failed'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Get available search fields
	 * 
	 * @NoCSRFRequired
	 * @PublicPage
	 * @CORS
	 */
	public function getFields(): DataResponse {
		try {
			// Check permissions
			if (!$this->permissionService->canSearchUsers()) {
				return new DataResponse(['error' => 'Insufficient permissions'], Http::STATUS_FORBIDDEN);
			}

			$fields = $this->userSearchService->getSearchableFields();
			
			return new DataResponse(['fields' => $fields]);
		} catch (\Exception $e) {
			$this->logger->error('Fields retrieval failed: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => 'Fields retrieval failed'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Parse and validate search parameters from request
	 */
	private function parseSearchParameters(): array {
		$params = [];
		$fieldDefs = $this->userSearchService->getSearchableFields();

		// Basic search query
		$query = $this->request->getParam('query', '');
		if (!empty($query)) {
			$params['query'] = trim($query);
		}

		// Fields to search in
		$fields = $this->request->getParam('fields', []);
		if (!empty($fields) && is_array($fields)) {
			$params['fields'] = array_values(array_intersect(
				array_filter($fields, 'is_string'),
				array_keys($fieldDefs)
			));
		}
		foreach ($fieldDefs as $fieldName => $def) {
			$type = $def['type'] ?? 'string';
			if ($type === 'boolean') {
				$val = $this->request->getParam($fieldName);
				if ($val !== null) {
					if (is_string($val)) {
						$val = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
					}
					if ($val !== null) {
						$params[$fieldName] = (bool) $val;
					}
				}
			} elseif ($type === 'array') {
				$val = $this->request->getParam($fieldName, []);
				if (!empty($val) && is_array($val)) {
					$params[$fieldName] = array_filter($val, 'is_string');
				}
			} else {
				$val = $this->request->getParam($fieldName, '');
				if (!empty($val)) {
					$params[$fieldName] = trim((string) $val);
				}
			}
		}

		// Pagination
		$limit = (int) $this->request->getParam('limit', 25);
		$limit = max(1, min(100, $limit)); // Clamp between 1 and 100
		$params['limit'] = $limit;

		$offset = (int) $this->request->getParam('offset', 0);
		$offset = max(0, $offset); // Must be non-negative
		$params['offset'] = $offset;

		// Sorting (allowed fields derived dynamically)
		$sort = $this->request->getParam('sort', 'displayname');
		$sortableFields = [];
		foreach ($fieldDefs as $name => $def) {
			if (!empty($def['sortable'])) {
				$sortableFields[] = $name;
			}
		}
		if (in_array($sort, $sortableFields, true)) {
			$params['sort'] = $sort;
		}

		$order = strtolower($this->request->getParam('order', 'asc'));
		if (in_array($order, ['asc', 'desc'])) {
			$params['order'] = $order;
		}

		return $params;
	}
}