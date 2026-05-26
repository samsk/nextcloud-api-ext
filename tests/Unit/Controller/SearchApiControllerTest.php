<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Controller;

use OCA\NextcloudApiExt\Controller\SearchApiController;
use OCA\NextcloudApiExt\Exception\DatabaseQueryException;
use OCA\NextcloudApiExt\Tests\Support\DbalExceptionStub;
use OCA\NextcloudApiExt\Service\PermissionService;
use OCA\NextcloudApiExt\Service\UserSearchService;
use OCP\AppFramework\Http as HttpConstants;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class SearchApiControllerTest extends TestCase {
	private PermissionService $permissionService;
	private UserSearchService $userSearchService;
	private IRequest $request;
	private SearchApiController $controller;

	protected function setUp(): void {
		parent::setUp();

		$this->permissionService = $this->createMock(PermissionService::class);
		$this->userSearchService = $this->createMock(UserSearchService::class);
		$this->request = $this->createMock(IRequest::class);

		$this->controller = new SearchApiController(
			'nextcloud_api_ext',
			$this->request,
			$this->createMock(\OCP\IUserSession::class),
			$this->userSearchService,
			$this->permissionService,
			$this->createMock(LoggerInterface::class)
		);
	}

	public function testSearchDeniedWhenNoPermission(): void {
		$this->permissionService->method('canSearchUsers')->willReturn(false);

		$response = $this->controller->search();

		$this->assertSame(HttpConstants::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['error' => 'Insufficient permissions'], $response->getData());
	}

	public function testSearchReturns500OnDatabaseFailure(): void {
		$this->permissionService->method('canSearchUsers')->willReturn(true);
		$this->stubRequestParams(['limit' => 25, 'offset' => 0]);

		$this->userSearchService->expects($this->once())
			->method('searchUsers')
			->willThrowException(new DatabaseQueryException(
				DatabaseQueryException::OP_SEARCH,
				new DbalExceptionStub('connection refused')
			));

		$response = $this->controller->search();

		$this->assertSame(HttpConstants::STATUS_INTERNAL_SERVER_ERROR, $response->getStatus());
		$this->assertSame(
			['error' => 'Unable to search users due to a database error'],
			$response->getData()
		);
	}

	public function testSearchReturns500OnServiceFailure(): void {
		$this->permissionService->method('canSearchUsers')->willReturn(true);
		$this->stubRequestParams(['limit' => 25, 'offset' => 0]);

		$this->userSearchService->expects($this->once())
			->method('searchUsers')
			->willThrowException(new RuntimeException('db error'));

		$response = $this->controller->search();

		$this->assertSame(HttpConstants::STATUS_INTERNAL_SERVER_ERROR, $response->getStatus());
		$this->assertSame(['error' => 'Search failed'], $response->getData());
	}

	public function testCountStripsPaginationFromParams(): void {
		$this->permissionService->method('canSearchUsers')->willReturn(true);
		$this->stubRequestParams([
			'query' => 'bob',
			'limit' => 25,
			'offset' => 0,
			'sort' => 'displayname',
			'order' => 'asc',
		]);

		$this->userSearchService->expects($this->once())
			->method('countUsers')
			->with($this->callback(static function (array $params): bool {
				return !isset($params['limit'], $params['offset'], $params['sort'], $params['order'])
					&& ($params['query'] ?? '') === 'bob';
			}))
			->willReturn(3);

		$response = $this->controller->count();

		$this->assertSame(HttpConstants::STATUS_OK, $response->getStatus());
		$this->assertSame(['count' => 3], $response->getData());
	}

	public function testGetFieldsDeniedWhenNoPermission(): void {
		$this->permissionService->method('canSearchUsers')->willReturn(false);

		$response = $this->controller->getFields();

		$this->assertSame(HttpConstants::STATUS_FORBIDDEN, $response->getStatus());
	}

	public function testParseSearchParametersClampsInvalidPagination(): void {
		$this->permissionService->method('canSearchUsers')->willReturn(true);
		$this->userSearchService->method('getSearchableFields')->willReturn([
			'displayname' => ['type' => 'string', 'searchable' => true, 'sortable' => true],
		]);

		$this->stubRequestParams([
			'limit' => 500,
			'offset' => -10,
			'sort' => 'groups',
			'order' => 'sideways',
		]);

		$this->userSearchService->expects($this->once())
			->method('searchUsers')
			->with($this->callback(static function (array $params): bool {
				return $params['limit'] === 100
					&& $params['offset'] === 0
					&& !isset($params['sort'])
					&& !isset($params['order']);
			}))
			->willReturn(['users' => [], 'total' => 0, 'limit' => 100, 'offset' => 0]);

		$this->controller->search();
	}

	public function testParseSearchParametersStripsInvalidFields(): void {
		$this->permissionService->method('canSearchUsers')->willReturn(true);
		$this->userSearchService->method('getSearchableFields')->willReturn([
			'email' => ['type' => 'string', 'searchable' => true, 'sortable' => true],
		]);

		$this->request->method('getParam')->willReturnCallback(function (string $key, $default = null) {
			return match ($key) {
				'fields' => ['email', 123, 'bogus'],
				'limit' => 25,
				'offset' => 0,
				default => $default,
			};
		});

		$this->userSearchService->expects($this->once())
			->method('searchUsers')
			->with($this->callback(static function (array $params): bool {
				return ($params['fields'] ?? []) === ['email'];
			}))
			->willReturn(['users' => [], 'total' => 0, 'limit' => 25, 'offset' => 0]);

		$this->controller->search();
	}

	/**
	 * @param array<string, mixed> $params
	 */
	private function stubRequestParams(array $params): void {
		$this->request->method('getParam')->willReturnCallback(
			static function (string $key, $default = null) use ($params) {
				return $params[$key] ?? $default;
			}
		);
	}
}
