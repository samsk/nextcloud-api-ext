<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Service;

use OCP\IGroupManager;
use OCP\IConfig;
use OCP\ILogger;
use OCP\IUserSession;

/**
 * Service for handling permissions and access control
 */
class PermissionService {
	private IGroupManager $groupManager;
	private IConfig $config;
	private ILogger $logger;
	private IUserSession $userSession;

	public function __construct(
		IGroupManager $groupManager,
		IConfig $config,
		ILogger $logger,
		IUserSession $userSession
	) {
		$this->groupManager = $groupManager;
		$this->config = $config;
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
		
		// Check if user is admin
		if ($this->isAdmin($userId)) {
			$this->logAccessAttempt($userId, 'search_users', true);
			return true;
		}

		// Check if user has specific permission
		if ($this->hasSearchPermission($userId)) {
			$this->logAccessAttempt($userId, 'search_users', true);
			return true;
		}

		// Check if user is in allowed groups
		if ($this->isInAllowedGroups($userId)) {
			$this->logAccessAttempt($userId, 'search_users', true);
			return true;
		}

		$this->logAccessAttempt($userId, 'search_users', false);
		return false;
	}

	/**
	 * Check if user is admin
	 */
	private function isAdmin(string $userId): bool {
		return $this->groupManager->isAdmin($userId);
	}

	/**
	 * Check if user has specific search permission
	 */
	private function hasSearchPermission(string $userId): bool {
		$allowedUsers = $this->config->getAppValue('nextcloud-api-ext', 'allowed_users', '');
		
		if (empty($allowedUsers)) {
			return false;
		}

		$allowedUserList = explode(',', $allowedUsers);
		return in_array($userId, array_map('trim', $allowedUserList));
	}

	/**
	 * Check if user is in allowed groups
	 */
	private function isInAllowedGroups(string $userId): bool {
		$allowedGroups = $this->config->getAppValue('nextcloud-api-ext', 'allowed_groups', '');
		
		if (empty($allowedGroups)) {
			return false;
		}

		$allowedGroupList = explode(',', $allowedGroups);
		$userGroups = $this->groupManager->getUserGroupIds($userId);

		foreach ($allowedGroupList as $allowedGroup) {
			$allowedGroup = trim($allowedGroup);
			if (in_array($allowedGroup, $userGroups)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if API is enabled
	 */
	public function isApiEnabled(): bool {
		return $this->config->getAppValue('nextcloud-api-ext', 'api_enabled', 'true') === 'true';
	}

	/**
	 * Check rate limiting for current user
	 */
	public function checkRateLimit(string $userId): bool {
		$rateLimit = (int) $this->config->getAppValue('nextcloud-api-ext', 'rate_limit', '100');
		$timeWindow = (int) $this->config->getAppValue('nextcloud-api-ext', 'rate_limit_window', '3600'); // 1 hour

		$cache = \OC::$server->getMemCacheFactory()->create('nextcloud-api-ext');
		$cacheKey = "rate_limit_{$userId}";
		
		$currentCount = (int) $cache->get($cacheKey);
		
		if ($currentCount >= $rateLimit) {
			$this->logger->warning("Rate limit exceeded for user: {$userId}");
			return false;
		}

		$cache->set($cacheKey, $currentCount + 1, $timeWindow);
		return true;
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

	/**
	 * Get allowed search fields for user
	 */
	public function getAllowedSearchFields(string $userId): array {
		$allFields = [
			'uid', 'displayname', 'email', 'phone', 'enabled', 'lastLogin', 'groups'
		];

		// Admin can see all fields
		if ($this->isAdmin($userId)) {
			return $allFields;
		}

		// Check restricted fields configuration
		$restrictedFields = $this->config->getAppValue('nextcloud-api-ext', 'restricted_fields', '');
		
		if (empty($restrictedFields)) {
			return $allFields;
		}

		$restrictedFieldList = explode(',', $restrictedFields);
		return array_diff($allFields, array_map('trim', $restrictedFieldList));
	}

	/**
	 * Validate API key if provided
	 */
	public function validateApiKey(?string $apiKey): bool {
		if (empty($apiKey)) {
			return false;
		}

		$validKeys = $this->config->getAppValue('nextcloud-api-ext', 'api_keys', '');
		
		if (empty($validKeys)) {
			return false;
		}

		$keyList = explode(',', $validKeys);
		return in_array($apiKey, array_map('trim', $keyList));
	}
}
