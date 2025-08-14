<?php

declare(strict_types=1);

use OCA\NextcloudApiExt\Controller\SearchApiController;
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
		// Register API routes
		$context->registerService('SearchApiController', function ($c) {
			return new SearchApiController(
				$c->query('AppName'),
				$c->query('Request'),
				$c->query('UserSession'),
				$c->query('OCA\NextcloudApiExt\Service\UserSearchService'),
				$c->query('OCA\NextcloudApiExt\Service\PermissionService')
			);
		});

		// Register API routes
		$context->registerAPIRoute('nextcloud-api-ext', '/api/v1/users/search', [
			'verb' => 'GET',
			'requirements' => [
				'limit' => '[0-9]+',
				'offset' => '[0-9]+',
			],
			'defaults' => [
				'limit' => 25,
				'offset' => 0,
			],
		]);

		$context->registerAPIRoute('nextcloud-api-ext', '/api/v1/users/count', [
			'verb' => 'GET',
		]);

		$context->registerAPIRoute('nextcloud-api-ext', '/api/v1/users/fields', [
			'verb' => 'GET',
		]);
	}

	public function boot(IBootContext $context): void {
		// Boot logic if needed
	}
}
