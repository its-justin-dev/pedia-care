<?php
declare(strict_types=1);

use PediaCare\Configs\EnvHelper;

$envHelper = EnvHelper::class;

return [
    'driver'   => $envHelper::get('DB_CONNECTION'),
    'host'     => $envHelper::get('DB_HOST'),
    'port'     => (int) $envHelper::get('DB_PORT'),
    'dbname'   => $envHelper::get('DB_DATABASE'),
    'user'     => $envHelper::get('DB_USERNAME'),
    'pass'     => $envHelper::get('DB_PASSWORD'),
    'charset'  => $envHelper::get('DB_CHARSET'),
    'options'  => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];
