<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$backendToastErrors = empty($error) ? [] : [$error];
$backendToastSuccesses = empty($success) ? [] : [$success];
require dirname(__DIR__, 2) . '/components/backend_feedback.php';
