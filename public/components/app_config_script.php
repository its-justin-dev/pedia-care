<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

\PediaCare\Middleware\ComponentAccessMiddleware::handle(__DIR__);

/**
 * Exposes non-secret app/clinic settings from .env to JavaScript as window.PC_APP_CONFIG.
 * Never add DB credentials, passwords, or other secrets here — this is sent to the browser.
 */
if (defined('PEDIA_APP_CONFIG_JS_LOADED')) {
    return;
}
define('PEDIA_APP_CONFIG_JS_LOADED', true);

$pcAppConfig = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$pcPublicConfig = [
    'appName'        => $pcAppConfig['app']['name'],
    'shortName'      => $pcAppConfig['app']['short_name'],
    'baseUrl'        => \PediaCare\Core\Router::url('/'),
    'currencySymbol' => $pcAppConfig['app']['currency']['symbol'],
    'currencyCode'   => $pcAppConfig['app']['currency']['code'],
    'clinic'         => [
        'name'    => $pcAppConfig['clinic']['name'],
        'address' => $pcAppConfig['clinic']['address'],
        'phone'   => $pcAppConfig['clinic']['phone'],
        'mobile'  => $pcAppConfig['clinic']['mobile'],
        'email'   => $pcAppConfig['clinic']['email'],
    ],
];
?>
<script>window.PC_APP_CONFIG = <?= json_encode($pcPublicConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
