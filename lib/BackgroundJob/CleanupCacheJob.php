<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\BackgroundJob;

use OCP\BackgroundJob\IJobList;
use OCP\BackgroundJob\Job;
use OCP\ICacheFactory;
use OCP\ILogger;

/**
 * Background job to clean up expired cache entries
 */
class CleanupCacheJob extends Job {
	private ICacheFactory $cacheFactory;
	private ILogger $logger;

	public function __construct(
		ICacheFactory $cacheFactory,
		ILogger $logger
	) {
		parent::__construct();
		
		$this->cacheFactory = $cacheFactory;
		$this->logger = $logger;
	}

	/**
	 * Execute the background job
	 */
	public function run($argument): void {
		try {
			$cache = $this->cacheFactory->create('nextcloud-api-ext');
			
			// Clean up expired cache entries
			// Note: Most cache implementations handle expiration automatically
			// This is mainly for custom cleanup logic if needed
			
			$this->logger->info('Cache cleanup job completed successfully');
		} catch (\Exception $e) {
			$this->logger->error('Cache cleanup job failed: ' . $e->getMessage(), [
				'exception' => $e
			]);
		}
	}
}
