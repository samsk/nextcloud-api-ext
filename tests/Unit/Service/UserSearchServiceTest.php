<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Service;

use OCA\NextcloudApiExt\Service\UserSearchService;
use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCP\IDBConnection;
use OCP\ICacheFactory;
use OCP\ILogger;
use PHPUnit\Framework\TestCase;
use Doctrine\DBAL\Query\QueryBuilder;

class UserSearchServiceTest extends TestCase {
	private UserSearchService $service;
	private IDBConnection $db;
	private ICacheFactory $cacheFactory;
	private ILogger $logger;
	private UserSearchMapper $mapper;

	protected function setUp(): void {
		parent::setUp();

		$this->db = $this->createMock(IDBConnection::class);
		$this->cacheFactory = $this->createMock(ICacheFactory::class);
		$this->logger = $this->createMock(ILogger::class);
		$this->mapper = $this->createMock(UserSearchMapper::class);

		$this->service = new UserSearchService($this->db, $this->cacheFactory, $this->logger, $this->mapper);
	}

	public function testGetSearchableFields(): void {
		$fields = $this->service->getSearchableFields();

		$this->assertIsArray($fields);
		$this->assertArrayHasKey('uid', $fields);
		$this->assertArrayHasKey('displayname', $fields);
		$this->assertArrayHasKey('email', $fields);
		$this->assertArrayHasKey('phone', $fields);
		$this->assertArrayHasKey('address', $fields);
		$this->assertArrayHasKey('website', $fields);
		$this->assertArrayHasKey('twitter', $fields);
		$this->assertArrayHasKey('organisation', $fields);
		$this->assertArrayHasKey('enabled', $fields);
		$this->assertArrayHasKey('lastLogin', $fields);
		$this->assertArrayHasKey('groups', $fields);

		// Check field structure
		foreach ($fields as $fieldName => $fieldConfig) {
			$this->assertArrayHasKey('type', $fieldConfig);
			$this->assertArrayHasKey('searchable', $fieldConfig);
			$this->assertArrayHasKey('sortable', $fieldConfig);
			$this->assertArrayHasKey('description', $fieldConfig);
		}
	}

	public function testSearchUsersWithCache(): void {
		$params = ['query' => 'test', 'limit' => 10];
		$expectedResult = [
			'users' => [
				['uid' => 'user1', 'displayName' => 'Test User']
			],
			'total' => 1,
			'limit' => 10,
			'offset' => 0
		];

		$cache = $this->createMock(\OCP\ICache::class);
		$cache->expects($this->once())
			->method('get')
			->willReturn($expectedResult);

		$this->cacheFactory->expects($this->once())
			->method('create')
			->with('nextcloud_api_ext')
			->willReturn($cache);

		$result = $this->service->searchUsers($params);

		$this->assertEquals($expectedResult, $result);
	}

	public function testCountUsersWithCache(): void {
		$params = ['query' => 'test'];
		$expectedCount = 5;

		$cache = $this->createMock(\OCP\ICache::class);
		$cache->expects($this->once())
			->method('get')
			->willReturn($expectedCount);

		$this->cacheFactory->expects($this->once())
			->method('create')
			->with('nextcloud_api_ext')
			->willReturn($cache);

		$result = $this->service->countUsers($params);

		$this->assertEquals($expectedCount, $result);
	}

	public function testSearchUsersWithoutCache(): void {
		$params = ['query' => 'test', 'limit' => 10];
		$expectedResult = [
			'users' => [
				['uid' => 'user1', 'displayName' => 'Test User']
			],
			'total' => 1,
			'limit' => 10,
			'offset' => 0
		];

		$cache = $this->createMock(\OCP\ICache::class);
		$cache->expects($this->once())
			->method('get')
			->willReturn(null);
		$cache->expects($this->once())
			->method('set')
			->with($this->anything(), $expectedResult, 300);

		$this->cacheFactory->expects($this->once())
			->method('create')
			->with('nextcloud_api_ext')
			->willReturn($cache);

		// Mock the database query building
		$queryBuilder = $this->createMock(QueryBuilder::class);
		$this->db->expects($this->once())
			->method('getQueryBuilder')
			->willReturn($queryBuilder);

		// Mock the mapper
		$this->mapper->expects($this->once())
			->method('executeSearch')
			->willReturn($expectedResult['users']);

		$result = $this->service->searchUsers($params);

		$this->assertEquals($expectedResult, $result);
	}

	public function testSearchUsersWithException(): void {
		$params = ['query' => 'test'];

		$cache = $this->createMock(\OCP\ICache::class);
		$cache->expects($this->once())
			->method('get')
			->willReturn(null);

		$this->cacheFactory->expects($this->once())
			->method('create')
			->with('nextcloud_api_ext')
			->willReturn($cache);

		$this->logger->expects($this->once())
			->method('error')
			->with($this->stringContains('User search failed'));

		$this->expectException(\Exception::class);

		$result = $this->service->searchUsers($params);
	}

	public function testPhoneNumberNormalization(): void {
		// Test international format
		$this->assertEquals('+1234567890', $this->invokePrivateMethod('normalizePhoneNumber', ['+1 (234) 567-890']));
		
		// Test 00 prefix
		$this->assertEquals('+1234567890', $this->invokePrivateMethod('normalizePhoneNumber', ['001234567890']));
		
		// Test local format
		$this->assertEquals('+1234567890', $this->invokePrivateMethod('normalizePhoneNumber', ['234567890']));
		
		// Test already normalized
		$this->assertEquals('+1234567890', $this->invokePrivateMethod('normalizePhoneNumber', ['+1234567890']));
	}

	/**
	 * Invoke a private method for testing
	 */
	private function invokePrivateMethod(string $methodName, array $parameters = []) {
		$reflection = new \ReflectionClass($this->service);
		$method = $reflection->getMethod($methodName);
		$method->setAccessible(true);
		
		return $method->invokeArgs($this->service, $parameters);
	}
}
