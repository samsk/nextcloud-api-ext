<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Service;

use OCP\IGroupManager;
use Psr\Log\LoggerInterface;
use OCP\IUserSession;

/**
 * Service for handling permissions and access control
 */
class PermissionService {
	private IGroupManager $groupManager;
	private LoggerInterface $logger;
	private IUserSession $userSession;

	public function __construct(
		IGroupManager $groupManager,
		LoggerInterface $logger,
		IUserSession $userSession
	) {
		$this->groupManager = $groupManager;
		$this->logger = $logger;
		$this->userSession = $userSession;
	}

	/**
	 * Check if current user can search users
	 */
	public function canSearchUsers(): bool {
		$user = $this->userSession->getUser();
		
		if ($user === null) {
			$this->logAccessAttempt('anonymous', 'search_users', false);
			return false;
		}

		$userId = $user->getUID();
		
		// Check if user is admin or in api-ext group
		if ($this->groupManager->isAdmin($userId) || $this->groupManager->isInGroup($userId, 'api-ext')) {
			$this->logAccessAttempt($userId, 'search_users', true);
			return true;
		}

		$this->logAccessAttempt($userId, 'search_users', false);
		return false;
	}

	/**
	 * Get allowed search fields for user
	 */
	public function getAllowedSearchFields(string $userId): array {
		// Admin and api-ext group members can see all fields
		if ($this->groupManager->isAdmin($userId) || $this->groupManager->isInGroup($userId, 'api-ext')) {
			return [
				'uid', 'displayname', 'email', 'phone', 'address', 'website', 'organisation', 'enabled', 'groups'
			];
		}
		
		return [];
	}

	/**
	 * Log access attempts for audit trail
	 */
	private function logAccessAttempt(string $userId, string $action, bool $allowed): void {
		$logLevel = $allowed ? 'info' : 'warning';
		$message = $allowed ? 'Access granted' : 'Access denied';
		
		$this->logger->$logLevel("API access attempt: {$message} for user '{$userId}' action '{$action}'", [
			'user' => $userId,
			'action' => $action,
			'allowed' => $allowed,
			'ip' => $this->getClientIp(),
			'timestamp' => time()
		]);
	}

	/**
	 * Get client IP address
	 */
	private function getClientIp(): string {
		$headers = [
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_REAL_IP',
			'HTTP_CLIENT_IP',
			'REMOTE_ADDR'
		];

		foreach ($headers as $header) {
			if (!empty($_SERVER[$header])) {
				$ip = $_SERVER[$header];
				// Handle comma-separated IPs (X-Forwarded-For)
				if (strpos($ip, ',') !== false) {
					$ip = trim(explode(',', $ip)[0]);
				}
				if (filter_var($ip, FILTER_VALIDATE_IP)) {
					return $ip;
				}
			}
		}

		return 'unknown';
	}
}