<?php

declare(strict_types=1);

$ncRoot = getenv('NC_ROOT') ?: '/var/www/html';
$basePhp = $ncRoot . '/lib/base.php';

if (!is_file($basePhp)) {
	define('INTEGRATION_SKIP', true);
	return;
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once $basePhp;

$appManager = \OC::$server->get(\OCP\App\IAppManager::class);
if (!$appManager->isEnabledForUser('nextcloud_api_ext')) {
	$appManager->enableApp('nextcloud_api_ext');
}
