<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Db;

use Doctrine\DBAL\Exception as DbalException;
use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class UserSearchMapperNegativeTest extends TestCase {
	public function testExecuteSearchWrapsDbalException(): void {
		$query = $this->createMock(IQueryBuilder::class);
		$query->method('executeQuery')->willThrowException(
			$this->createMock(DbalException::class)
		);

		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Database query failed');

		$mapper->executeSearch($query);
	}

	public function testExecuteCountWrapsDbalException(): void {
		$query = $this->createMock(IQueryBuilder::class);
		$query->method('executeQuery')->willThrowException(
			$this->createMock(DbalException::class)
		);

		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Database count query failed');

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
