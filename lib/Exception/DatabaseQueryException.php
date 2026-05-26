<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Exception;

use Doctrine\DBAL\Exception as DbalException;
use RuntimeException;

/**
 * User search DB failure with operation context
 */
class DatabaseQueryException extends RuntimeException {
	public const OP_SEARCH = 'search';
	public const OP_COUNT = 'count';
	public const OP_LOAD_GROUPS = 'load_groups';

	public function __construct(
		private readonly string $operation,
		DbalException $previous
	) {
		parent::__construct(self::buildMessage($operation, $previous), 0, $previous);
	}

	public function getOperation(): string {
		return $this->operation;
	}

	/** Safe message for API clients */
	public function getApiMessage(): string {
		return match ($this->operation) {
			self::OP_COUNT => 'Unable to count users due to a database error',
			self::OP_LOAD_GROUPS => 'Unable to load user data due to a database error',
			default => 'Unable to search users due to a database error',
		};
	}

	private static function buildMessage(string $operation, DbalException $e): string {
		$label = match ($operation) {
			self::OP_COUNT => 'user count query',
			self::OP_LOAD_GROUPS => 'group membership query',
			default => 'user search query',
		};

		$message = sprintf('Failed to execute %s: %s', $label, $e->getMessage());

		if (method_exists($e, 'getSQLState')) {
			$sqlState = $e->getSQLState();
			if (is_string($sqlState) && $sqlState !== '') {
				$message .= sprintf(' [SQLSTATE %s]', $sqlState);
			}
		}

		return $message;
	}
}
