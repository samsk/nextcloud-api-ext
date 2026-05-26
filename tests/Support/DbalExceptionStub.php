<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Tests\Support;

use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception as DbalException;

/**
 * Throwable DBAL exception for tests
 */
class DbalExceptionStub extends \Exception implements DbalException, DriverException {
	public function __construct(string $message, private readonly ?string $sqlState = null) {
		parent::__construct($message);
	}

	public function getSQLState(): ?string {
		return $this->sqlState;
	}
}
