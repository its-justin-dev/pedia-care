<?php
declare(strict_types=1);

namespace PediaCare\Core;

class Autoloader
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        spl_autoload_register([self::class, 'loadClass']);
        self::$registered = true;
    }

    public static function loadClass(string $class): void
    {
        $prefix = 'PediaCare\\';
        $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;

        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }

        $relativeClass = substr($class, $len);
        $parts = explode('\\', $relativeClass);

        $className = array_pop($parts);
        $file = $baseDir . implode(DIRECTORY_SEPARATOR, array_map('lcfirst', $parts)) . DIRECTORY_SEPARATOR . lcfirst($className) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }

        $fileExact = $baseDir . implode(DIRECTORY_SEPARATOR, $parts) . DIRECTORY_SEPARATOR . $className . '.php';
        if (file_exists($fileExact)) {
            require_once $fileExact;
        }
    }
}

Autoloader::register();
