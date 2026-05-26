<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Db;

use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCA\NextcloudApiExt\Exception\DatabaseQueryException;
use OCA\NextcloudApiExt\Tests\Support\DbalExceptionStub;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;

class UserSearchMapperNegativeTest extends TestCase {
	public function testExecuteSearchWrapsDbalException(): void {
		$query = $this->createMock(IQueryBuilder::class);
		$query->method('executeQuery')->willThrowException(new DbalExceptionStub('connection lost'));

		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));

		$this->expectException(DatabaseQueryException::class);
		$this->expectExceptionMessage('user search query');
		$this->expectExceptionMessage('connection lost');

		$mapper->executeSearch($query);
	}

	public function testExecuteCountWrapsDbalException(): void {
		$query = $this->createMock(IQueryBuilder::class);
		$query->method('executeQuery')->willThrowException(new DbalExceptionStub('timeout'));

		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));

		$this->expectException(DatabaseQueryException::class);
		$this->expectExceptionMessage('user count query');
		$this->expectExceptionMessage('timeout');

		$mapper->executeCount($query);
	}

	public function testFormatUserDataEnabledFalse(): void {
		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));
		$row = [
			'uid' => 'u1',
			'displayname' => 'User',
			'ad_enabled_value' => '0',
		];

		$user = $this->invokePrivateMethod($mapper, 'formatUserData', [$row]);

		$this->assertFalse($user['enabled']);
	}

	public function testParseGroupsIgnoresEmptySegments(): void {
		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));
		$row = [
			'uid' => 'u1',
			'displayname' => 'User',
			'groups' => 'admin,,users,',
		];

		$user = $this->invokePrivateMethod($mapper, 'formatUserData', [$row]);

		$this->assertSame(['admin', 'users'], $user['groups']);
	}

	/**
	 * @param array<int, mixed> $parameters
	 */
	private function invokePrivateMethod(object $object, string $methodName, array $parameters = []): mixed {
		$reflection = new \ReflectionClass($object);
		$method = $reflection->getMethod($methodName);
		$method->setAccessible(true);

		return $method->invokeArgs($object, $parameters);
	}
}
