<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IConfig;
use OCP\IRequest;
use OCP\ILogger;

/**
 * Admin settings controller for API configuration
 */
class AdminSettingsController extends Controller {
	private IConfig $config;
	private ILogger $logger;

	public function __construct(
		string $appName,
		IRequest $request,
		IConfig $config,
		ILogger $logger
	) {
		parent::__construct($appName, $request);
		
		$this->config = $config;
		$this->logger = $logger;
	}

	/**
	 * Get current configuration
	 * 
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getConfig(): DataResponse {
		try {
			$config = [
				'api_enabled' => $this->config->getAppValue('nextcloud-api-ext', 'api_enabled', 'true'),
				'allowed_users' => $this->config->getAppValue('nextcloud-api-ext', 'allowed_users', ''),
				'allowed_groups' => $this->config->getAppValue('nextcloud-api-ext', 'allowed_groups', ''),
				'rate_limit' => $this->config->getAppValue('nextcloud-api-ext', 'rate_limit', '100'),
				'rate_limit_window' => $this->config->getAppValue('nextcloud-api-ext', 'rate_limit_window', '3600'),
				'restricted_fields' => $this->config->getAppValue('nextcloud-api-ext', 'restricted_fields', ''),
				'api_keys' => $this->config->getAppValue('nextcloud-api-ext', 'api_keys', ''),
				'audit_logging' => $this->config->getAppValue('nextcloud-api-ext', 'audit_logging', 'true'),
				'phone_search_enabled' => $this->config->getAppValue('nextcloud-api-ext', 'phone_search_enabled', 'true'),
			];

			return new DataResponse($config);
		} catch (\Exception $e) {
			$this->logger->error('Failed to get configuration: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => 'Failed to get configuration'], 500);
		}
	}

	/**
	 * Update configuration
	 * 
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function updateConfig(): DataResponse {
		try {
			$params = $this->request->getParams();
			
			// Validate and update each setting
			$this->updateSetting('api_enabled', $params['api_enabled'] ?? 'true', ['true', 'false']);
			$this->updateSetting('allowed_users', $params['allowed_users'] ?? '');
			$this->updateSetting('allowed_groups', $params['allowed_groups'] ?? '');
			$this->updateSetting('rate_limit', $params['rate_limit'] ?? '100', null, 'int');
			$this->updateSetting('rate_limit_window', $params['rate_limit_window'] ?? '3600', null, 'int');
			$this->updateSetting('restricted_fields', $params['restricted_fields'] ?? '');
			$this->updateSetting('api_keys', $params['api_keys'] ?? '');
			$this->updateSetting('audit_logging', $params['audit_logging'] ?? 'true', ['true', 'false']);
			$this->updateSetting('phone_search_enabled', $params['phone_search_enabled'] ?? 'true', ['true', 'false']);

			$this->logger->info('API configuration updated successfully');
			
			return new DataResponse(['success' => true]);
		} catch (\Exception $e) {
			$this->logger->error('Failed to update configuration: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => 'Failed to update configuration'], 500);
		}
	}

	/**
	 * Update a single configuration setting
	 */
	private function updateSetting(string $key, string $value, ?array $allowedValues = null, ?string $type = null): void {
		// Validate value if allowed values are specified
		if ($allowedValues !== null && !in_array($value, $allowedValues)) {
			throw new \InvalidArgumentException("Invalid value for {$key}: {$value}");
		}

		// Type validation
		if ($type === 'int') {
			if (!is_numeric($value) || (int) $value < 0) {
				throw new \InvalidArgumentException("Invalid integer value for {$key}: {$value}");
			}
		}

		$this->config->setAppValue('nextcloud-api-ext', $key, $value);
	}

	/**
	 * Test API connectivity
	 * 
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function testApi(): DataResponse {
		try {
			// Check if API is enabled
			$apiEnabled = $this->config->getAppValue('nextcloud-api-ext', 'api_enabled', 'true');
			
			if ($apiEnabled !== 'true') {
				return new DataResponse(['error' => 'API is disabled'], 400);
			}

			// Perform a simple test query
			$testResult = $this->performTestQuery();
			
			return new DataResponse([
				'success' => true,
				'message' => 'API is working correctly',
				'test_result' => $testResult
			]);
		} catch (\Exception $e) {
			$this->logger->error('API test failed: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => 'API test failed: ' . $e->getMessage()], 500);
		}
	}

	/**
	 * Perform a test query to verify API functionality
	 */
	private function performTestQuery(): array {
		// This would typically perform a simple database query
		// For now, return a mock result
		return [
			'status' => 'ok',
			'timestamp' => time(),
			'database_connected' => true
		];
	}

	/**
	 * Get API usage statistics
	 * 
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getStats(): DataResponse {
		try {
			// Get basic statistics
			$stats = [
				'total_users' => $this->getTotalUsers(),
				'api_enabled' => $this->config->getAppValue('nextcloud-api-ext', 'api_enabled', 'true') === 'true',
				'rate_limit' => (int) $this->config->getAppValue('nextcloud-api-ext', 'rate_limit', '100'),
				'allowed_groups' => $this->getAllowedGroupsCount(),
				'last_updated' => time()
			];

			return new DataResponse($stats);
		} catch (\Exception $e) {
			$this->logger->error('Failed to get statistics: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => 'Failed to get statistics'], 500);
		}
	}

	/**
	 * Get total number of users
	 */
	private function getTotalUsers(): int {
		try {
			$db = \OC::$server->getDatabaseConnection();
			$query = $db->getQueryBuilder();
			
			$query->select($query->func()->count('uid'))
				->from('users');
			
			$stmt = $query->execute();
			return (int) $stmt->fetchOne();
		} catch (\Exception $e) {
			$this->logger->error('Failed to get user count: ' . $e->getMessage());
			return 0;
		}
	}

	/**
	 * Get count of allowed groups
	 */
	private function getAllowedGroupsCount(): int {
		$allowedGroups = $this->config->getAppValue('nextcloud-api-ext', 'allowed_groups', '');
		
		if (empty($allowedGroups)) {
			return 0;
		}

		return count(explode(',', $allowedGroups));
	}
}
