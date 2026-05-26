<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Unit\Exception;

use OCA\NextcloudApiExt\Exception\DatabaseQueryException;
use OCA\NextcloudApiExt\Tests\Support\DbalExceptionStub;
use PHPUnit\Framework\TestCase;

class DatabaseQueryExceptionTest extends TestCase {
	public function testSearchMessageIncludesCause(): void {
		$previous = new DbalExceptionStub('Connection refused');

		$e = new DatabaseQueryException(DatabaseQueryException::OP_SEARCH, $previous);

		$this->assertStringContainsString('user search query', $e->getMessage());
		$this->assertStringContainsString('Connection refused', $e->getMessage());
		$this->assertSame(DatabaseQueryException::OP_SEARCH, $e->getOperation());
		$this->assertSame($previous, $e->getPrevious());
	}

	public function testMessageIncludesSqlStateWhenAvailable(): void {
		$previous = new DbalExceptionStub('Syntax error', '42000');

		$e = new DatabaseQueryException(DatabaseQueryException::OP_COUNT, $previous);

		$this->assertStringContainsString('user count query', $e->getMessage());
		$this->assertStringContainsString('[SQLSTATE 42000]', $e->getMessage());
	}

	public function testApiMessageIsSafePerOperation(): void {
		$previous = new DbalExceptionStub('hidden');

		$search = new DatabaseQueryException(DatabaseQueryException::OP_SEARCH, $previous);
		$count = new DatabaseQueryException(DatabaseQueryException::OP_COUNT, $previous);
		$groups = new DatabaseQueryException(DatabaseQueryException::OP_LOAD_GROUPS, $previous);

		$this->assertStringNotContainsString('SQLSTATE', $search->getApiMessage());
		$this->assertStringContainsString('search', $search->getApiMessage());
		$this->assertStringContainsString('count', $count->getApiMessage());
		$this->assertStringContainsString('load user data', $groups->getApiMessage());
	}
}
