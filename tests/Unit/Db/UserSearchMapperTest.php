<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Db;

use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;

class UserSearchMapperTest extends TestCase {
	public function testFormatUserDataIncludesGroups(): void {
		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));
		$row = [
			'uid' => 'alice',
			'displayname' => 'Alice',
			'groups' => 'admin|users',
		];

		$user = $this->invokePrivateMethod($mapper, 'formatUserData', [$row]);

		$this->assertSame(['admin', 'users'], $user['groups']);
		$this->assertSame('alice', $user['uid']);
	}

	public function testExecuteSearchReturnsFormattedUsers(): void {
		$query = $this->createMock(\OCP\DB\QueryBuilder\IQueryBuilder::class);
		$result = new class {
			public function fetchAll(): array {
				return [
					['uid' => 'alice', 'displayname' => 'Alice', 'groups' => 'admin'],
				];
			}
		};
		$query->method('executeQuery')->willReturn($result);

		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));
		$users = $mapper->executeSearch($query);

		$this->assertCount(1, $users);
		$this->assertSame('alice', $users[0]['uid']);
		$this->assertSame(['admin'], $users[0]['groups']);
	}

	public function testExecuteCountReturnsInteger(): void {
		$query = $this->createMock(\OCP\DB\QueryBuilder\IQueryBuilder::class);
		$result = new class {
			public function fetchOne(): string {
				return '7';
			}
		};
		$query->method('executeQuery')->willReturn($result);

		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));

		$this->assertSame(7, $mapper->executeCount($query));
	}

	public function testFormatUserDataEmptyGroups(): void {
		$mapper = new UserSearchMapper($this->createMock(IDBConnection::class));
		$row = [
			'uid' => 'bob',
			'displayname' => 'Bob',
		];

		$user = $this->invokePrivateMethod($mapper, 'formatUserData', [$row]);

		$this->assertSame([], $user['groups']);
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
