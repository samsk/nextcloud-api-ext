<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Service;

use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCA\NextcloudApiExt\Service\UserSearchService;
use OCA\NextcloudApiExt\Tests\Support\QueryBuilderSpy;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class UserSearchServiceTest extends TestCase {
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

	public function testGetSearchableFields(): void {
		$fields = $this->service->getSearchableFields();

		$this->assertArrayHasKey('uid', $fields);
		$this->assertArrayHasKey('displayname', $fields);
		$this->assertArrayHasKey('email', $fields);
		$this->assertArrayHasKey('phone', $fields);
		$this->assertArrayHasKey('groups', $fields);
		$this->assertArrayNotHasKey('twitter', $fields);
		$this->assertArrayNotHasKey('lastLogin', $fields);

		foreach ($fields as $fieldConfig) {
			$this->assertArrayHasKey('type', $fieldConfig);
			$this->assertArrayHasKey('searchable', $fieldConfig);
			$this->assertArrayHasKey('sortable', $fieldConfig);
			$this->assertArrayHasKey('description', $fieldConfig);
			$this->assertArrayHasKey('source', $fieldConfig);
		}
	}

	public function testSearchUsersWithCache(): void {
		$params = ['query' => 'test', 'limit' => 10];
		$expectedResult = [
			'users' => [['uid' => 'user1', 'displayName' => 'Test User']],
			'total' => 1,
			'limit' => 10,
			'offset' => 0,
		];

		$cache = $this->createMock(ICache::class);
		$cache->expects($this->once())->method('get')->willReturn($expectedResult);

		$this->cacheFactory->expects($this->once())
			->method('createDistributed')
			->with('nextcloud_api_ext')
			->willReturn($cache);

		$this->assertSame($expectedResult, $this->service->searchUsers($params));
	}

	public function testCountUsersWithCache(): void {
		$params = ['query' => 'test'];

		$cache = $this->createMock(ICache::class);
		$cache->expects($this->once())->method('get')->willReturn('5');

		$this->cacheFactory->expects($this->once())
			->method('createDistributed')
			->with('nextcloud_api_ext')
			->willReturn($cache);

		$result = $this->service->countUsers($params);
		$this->assertSame(5, $result);
		$this->assertIsInt($result);
	}

	public function testPhoneNumberNormalization(): void {
		$this->assertSame('+12345678901', $this->invokePrivateMethod('normalizePhoneNumber', ['+1 (234) 567-8901']));
		$this->assertSame('+12345678901', $this->invokePrivateMethod('normalizePhoneNumber', ['0012345678901']));
		$this->assertSame('+12345678901', $this->invokePrivateMethod('normalizePhoneNumber', ['2345678901']));
		$this->assertSame('+12345678901', $this->invokePrivateMethod('normalizePhoneNumber', ['+12345678901']));
		$this->assertSame('491234567890', $this->invokePrivateMethod('normalizePhoneNumber', ['491234567890']));
	}

	public function testApplyFiltersRespectsFieldsParameter(): void {
		$mainQb = new QueryBuilderSpy();
		$this->db->method('escapeLikeParameter')->willReturnArgument(0);

		$this->invokePrivateMethod('applyFilters', [$mainQb, [
			'query' => 'alice',
			'fields' => ['email'],
		]]);

		$this->assertContains('ad_email.value', $mainQb->expr->likeFields);
		$this->assertNotContains('u.uid', $mainQb->expr->likeFields);
		$this->assertNotContains('u.displayname', $mainQb->expr->likeFields);
	}

	public function testApplyFiltersGroupMembershipUsesGroupUserJoin(): void {
		$mainQb = new QueryBuilderSpy();

		$this->db->method('escapeLikeParameter')->willReturnArgument(0);
		$this->db->expects($this->never())->method('getQueryBuilder');

		$this->invokePrivateMethod('applyFilters', [$mainQb, [
			'groups' => ['admins', 'users'],
		]]);

		$this->assertCount(1, $mainQb->groupJoinCalls);
		$this->assertTrue($mainQb->groupJoinCalls[0]['inner']);
		$this->assertSame('gu_filter', $mainQb->groupJoinCalls[0]['alias']);
		$this->assertCount(1, $mainQb->expr->inCalls);
		$this->assertSame('gu_filter.gid', $mainQb->expr->inCalls[0]['field']);
	}

	public function testApplyFiltersTextSearchOnGroupsUsesGroupUserJoin(): void {
		$mainQb = new QueryBuilderSpy();

		$this->db->method('escapeLikeParameter')->willReturnArgument(0);
		$this->db->expects($this->never())->method('getQueryBuilder');

		$this->invokePrivateMethod('applyFilters', [$mainQb, [
			'query' => 'admin',
			'fields' => ['groups'],
		]]);

		$this->assertCount(1, $mainQb->groupJoinCalls);
		$this->assertFalse($mainQb->groupJoinCalls[0]['inner']);
		$this->assertContains('gu_qs.gid', $mainQb->expr->likeFields);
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
