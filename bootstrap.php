<?php
declare(strict_types=1);

require_once __DIR__ . '/core/autoloader.php';

$appConfig = require __DIR__ . '/configs/appConfig.php';
$timezone = (string) ($appConfig['app']['timezone'] ?? '');
if (!date_default_timezone_set($timezone)) {
    throw new RuntimeException('The configured application timezone is invalid.');
}

use PediaCare\Middleware\RoleMiddleware;

RoleMiddleware::guardCurrentRequest();
