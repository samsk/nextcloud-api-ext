<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\AppInfo;

use OCA\NextcloudApiExt\Service\PermissionService;
use OCA\NextcloudApiExt\Service\UserSearchService;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'nextcloud-api-ext';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		// Register services
		$context->registerService(UserSearchService::class, function ($c) {
			return new UserSearchService(
				$c->query('OCP\IDBConnection'),
				$c->query('OCP\ICacheFactory'),
				$c->query('OCP\ILogger')
			);
		});

		$context->registerService(PermissionService::class, function ($c) {
			return new PermissionService(
				$c->query('OCP\IGroupManager'),
				$c->query('OCP\IConfig'),
				$c->query('OCP\ILogger')
			);
		});
	}

	public function boot(IBootContext $context): void {
		// Boot logic if needed
	}
}
