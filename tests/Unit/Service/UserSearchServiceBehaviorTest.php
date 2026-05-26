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

class UserSearchServiceBehaviorTest extends TestCase {
	private UserSearchService $service;
	private IDBConnection $db;
	private ICacheFactory $cacheFactory;
	private UserSearchMapper $mapper;

	protected function setUp(): void {
		parent::setUp();

		$this->db = $this->createMock(IDBConnection::class);
		$this->cacheFactory = $this->createMock(ICacheFactory::class);
		$this->mapper = $this->createMock(UserSearchMapper::class);

		$this->service = new UserSearchService(
			$this->db,
			$this->cacheFactory,
			$this->createMock(LoggerInterface::class),
			$this->mapper
		);
	}

	public function testSearchUsersWithoutCacheBuildsResult(): void {
		$params = ['query' => 'bob', 'limit' => 10, 'offset' => 5];
		$users = [['uid' => 'bob', 'displayName' => 'Bob']];

		$cache = $this->createMock(ICache::class);
		$cache->method('get')->willReturn(null);
		$cache->expects($this->exactly(2))->method('set');

		$this->cacheFactory->method('createDistributed')->willReturn($cache);
		$this->db->method('getQueryBuilder')->willReturn(new QueryBuilderSpy());

		$this->mapper->expects($this->once())->method('executeSearch')->willReturn($users);
		$this->mapper->expects($this->once())->method('executeCount')->willReturn(1);

		$result = $this->service->searchUsers($params);

		$this->assertSame($users, $result['users']);
		$this->assertSame(1, $result['total']);
		$this->assertSame(10, $result['limit']);
		$this->assertSame(5, $result['offset']);
	}

	public function testApplyFiltersEscapesLikeWildcards(): void {
		$qb = new QueryBuilderSpy();
		$this->db->expects($this->once())
			->method('escapeLikeParameter')
			->with('100%')
			->willReturn('100\\%');

		$this->invokePrivateMethod('applyFilters', [$qb, ['query' => '100%']]);

		$this->assertGreaterThan(0, $qb->expr->orXCount);
	}

	public function testApplyFiltersEnabledFalseUsesExactMatch(): void {
		$qb = new QueryBuilderSpy();
		$this->db->method('escapeLikeParameter')->willReturnArgument(0);

		$this->invokePrivateMethod('applyFilters', [$qb, ['enabled' => false]]);

		$enabledEq = array_values(array_filter(
			$qb->expr->eqCalls,
			static fn(array $call): bool => $call['field'] === 'ad_enabled.value'
		));
		$this->assertCount(1, $enabledEq);
		$this->assertSame('0', $enabledEq[0]['value']);
	}

	public function testApplyFiltersPhoneFilterNormalizesValue(): void {
		$qb = new QueryBuilderSpy();
		$this->db->method('escapeLikeParameter')
			->with('+12345678901')
			->willReturn('+12345678901');

		$this->invokePrivateMethod('applyFilters', [$qb, ['phone' => '234-567-8901']]);

		$this->assertContains('ad_phone.value', $qb->expr->likeFields);
	}

	public function testApplySortingAccountsDataField(): void {
		$qb = new QueryBuilderSpy();

		$this->invokePrivateMethod('applySorting', [$qb, ['sort' => 'email', 'order' => 'desc']]);

		$this->assertSame([['field' => 'ad_email.value', 'order' => 'DESC']], $qb->orderByCalls);
	}

	public function testApplyPaginationUsesParams(): void {
		$qb = new QueryBuilderSpy();

		$this->invokePrivateMethod('applyPagination', [$qb, ['limit' => 50, 'offset' => 100]]);

		$this->assertSame(50, $qb->maxResults);
		$this->assertSame(100, $qb->firstResult);
	}

	public function testResolveSearchFieldsDefaultsToAllSearchable(): void {
		$fields = $this->invokePrivateMethod('resolveSearchFields', [[]]);

		$this->assertContains('uid', $fields);
		$this->assertContains('email', $fields);
		$this->assertContains('groups', $fields);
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
