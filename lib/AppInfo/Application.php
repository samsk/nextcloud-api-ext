<?php

declare(strict_types=1);

namespace OCA\NextcloudApiExt\AppInfo;

use OCA\NextcloudApiExt\Controller\SearchApiController;
use OCA\NextcloudApiExt\Service\PermissionService;
use OCA\NextcloudApiExt\Service\UserSearchService;
use OCA\NextcloudApiExt\Db\UserSearchMapper;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\IRequest;
use OCP\IDBConnection;
use OCP\ICacheFactory;
use OCP\IGroupManager;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class Application extends App implements IBootstrap {
	public const APP_ID = 'nextcloud_api_ext';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		// Register controller as service
		$context->registerService(SearchApiController::class, function($container) {
			return new SearchApiController(
				self::APP_ID,
				$container->get(IRequest::class),
				$container->get(IUserSession::class),
				$container->get(UserSearchService::class),
				$container->get(PermissionService::class),
				$container->get(LoggerInterface::class)
			);
		});

		// Register services
		$context->registerService(UserSearchMapper::class, function ($container) {
			return new UserSearchMapper(
				$container->get(\OCP\IDBConnection::class)
			);
		});

		$context->registerService(UserSearchService::class, function ($container) {
			return new UserSearchService(
				$container->get(\OCP\IDBConnection::class),
				$container->get(\OCP\ICacheFactory::class),
				$container->get(\Psr\Log\LoggerInterface::class),
				$container->get(UserSearchMapper::class)
			);
		});

		$context->registerService(PermissionService::class, function ($container) {
			return new PermissionService(
				$container->get(\OCP\IGroupManager::class),
				$container->get(\Psr\Log\LoggerInterface::class),
				$container->get(\OCP\IUserSession::class)
			);
		});
	}

	public function boot(IBootContext $context): void {
		// No boot logic needed
	}
}