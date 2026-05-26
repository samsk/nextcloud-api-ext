<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Service;

use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCA\NextcloudApiExt\Service\UserSearchService;
use OCA\NextcloudApiExt\Tests\Support\QueryBuilderSpy;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class UserSearchServiceNegativeTest extends TestCase {
	private UserSearchService $service;
	private IDBConnection $db;
	private ICacheFactory $cacheFactory;
	private LoggerInterface $logger;
	private UserSearchMapper $mapper;

	protected function setUp(): void {
		parent::setUp();

		$this->db = $this->createMock(IDBConnection::class);
		$this->cacheFactory = $this->createMock(ICacheFactory::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->mapper = $this->createMock(UserSearchMapper::class);

		$this->service = new UserSearchService($this->db, $this->cacheFactory, $this->logger, $this->mapper);
	}

	public function testApplyFiltersWithNoCriteriaAddsNoWhere(): void {
		$qb = new QueryBuilderSpy();
		$this->invokePrivateMethod('applyFilters', [$qb, []]);

		$this->assertSame(0, $qb->andWhereCount);
		$this->assertSame(0, $qb->expr->orXCount);
	}

	public function testApplyFiltersInvalidFieldsOnlySkipsTextSearch(): void {
		$qb = new QueryBuilderSpy();
		$this->db->method('escapeLikeParameter')->willReturnArgument(0);

		$this->invokePrivateMethod('applyFilters', [$qb, [
			'query' => 'alice',
			'fields' => ['not_a_field', 'twitter'],
		]]);

		$this->assertSame(0, $qb->expr->orXCount);
		$this->assertSame(0, $qb->andWhereCount);
	}

	public function testApplyFiltersEmptyGroupsSkipsJoin(): void {
		$qb = new QueryBuilderSpy();
		$this->db->expects($this->never())->method('getQueryBuilder');

		$this->invokePrivateMethod('applyFilters', [$qb, ['groups' => []]]);
		$this->invokePrivateMethod('applyFilters', [$qb, ['groups' => ['', 0]]]);

		$this->assertCount(0, $qb->groupJoinCalls);
	}

	public function testApplyFiltersEmptyQueryStringSkipsTextSearch(): void {
		$qb = new QueryBuilderSpy();

		$this->invokePrivateMethod('applyFilters', [$qb, ['query' => '']]);

		$this->assertSame([], $qb->expr->likeFields);
	}

	public function testApplySortingRejectsNonSortableField(): void {
		$qb = new QueryBuilderSpy();

		$this->invokePrivateMethod('applySorting', [$qb, ['sort' => 'groups', 'order' => 'asc']]);
		$this->invokePrivateMethod('applySorting', [$qb, ['sort' => 'enabled', 'order' => 'desc']]);

		$this->assertSame([], $qb->orderByCalls);
	}

	public function testApplySortingRejectsUnknownField(): void {
		$qb = new QueryBuilderSpy();

		$this->invokePrivateMethod('applySorting', [$qb, ['sort' => 'unknown', 'order' => 'asc']]);

		$this->assertSame([], $qb->orderByCalls);
	}

	public function testSearchUsersRethrowsMapperException(): void {
		$params = ['query' => 'fail'];

		$cache = $this->createMock(ICache::class);
		$cache->method('get')->willReturn(null);

		$this->cacheFactory->method('createDistributed')->willReturn($cache);

		$this->db->method('getQueryBuilder')->willReturn(new QueryBuilderSpy());

		$this->mapper->expects($this->once())
			->method('executeSearch')
			->willThrowException(new RuntimeException('db down'));

		$this->logger->expects($this->once())
			->method('error')
			->with($this->stringContains('User search failed'));

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('db down');

		$this->service->searchUsers($params);
	}

	public function testCountUsersRethrowsMapperException(): void {
		$params = ['query' => 'fail'];

		$cache = $this->createMock(ICache::class);
		$cache->method('get')->willReturn(null);

		$this->cacheFactory->method('createDistributed')->willReturn($cache);

		$this->db->method('getQueryBuilder')->willReturn(new QueryBuilderSpy());

		$this->mapper->expects($this->once())
			->method('executeCount')
			->willThrowException(new RuntimeException('count failed'));

		$this->logger->expects($this->once())
			->method('error')
			->with($this->stringContains('User count failed'));

		$this->expectException(RuntimeException::class);

		$this->service->countUsers($params);
	}

	public function testCountUsersWithoutCacheDoesNotCallSearchMapper(): void {
		$params = ['email' => 'a@b.c'];

		$cache = $this->createMock(ICache::class);
		$cache->method('get')->willReturn(null);
		$cache->expects($this->once())->method('set');

		$this->cacheFactory->method('createDistributed')->willReturn($cache);
		$this->db->method('getQueryBuilder')->willReturn(new QueryBuilderSpy());

		$this->mapper->expects($this->never())->method('executeSearch');
		$this->mapper->expects($this->once())->method('executeCount')->willReturn(0);

		$this->assertSame(0, $this->service->countUsers($params));
	}

	/**
	 * @param array<int, mixed> $parameters
	 */
	private function invokePrivateMethod(string $methodName, array $parameters = []): mixed {
		$reflection = new \ReflectionClass($this->service);
		$method = $reflection->getMethod($methodName);
		$method->setAccessible(true);

		return $method->invokeArgs($this->service, $parameters);
	}
}
