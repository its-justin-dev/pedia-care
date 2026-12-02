<?php
declare(strict_types=1);

namespace PediaCare\Database;

use PDO;
use PDOException;
use RuntimeException;

class DatabaseConnection
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $configFile = dirname(__DIR__) . '/configs/databaseConfig.php';
        if (!file_exists($configFile)) {
            throw new RuntimeException("Database configuration file not found at: {$configFile}");
        }

        try {
            $databaseConfig = require $configFile;
        } catch (\Throwable $e) {
            throw new RuntimeException('Failed to load database configuration: ' . $e->getMessage(), 0, $e);
        }

        if (!is_array($databaseConfig)) {
            throw new RuntimeException('Database configuration must return an array.');
        }

        $driver = $databaseConfig['driver'] ?? 'mysql';
        $host = $databaseConfig['host'] ?? 'localhost';
        $port = (int) ($databaseConfig['port'] ?? 3307);
        $dbname = $databaseConfig['dbname'] ?? 'pediatric_clinic_db';
        $charset = $databaseConfig['charset'] ?? 'utf8mb4';

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $driver,
            $host,
            $port,
            $dbname,
            $charset
        );

        try {
            self::$connection = new PDO(
                $dsn,
                $databaseConfig['user'] ?? 'root',
                $databaseConfig['pass'] ?? '',
                $databaseConfig['options'] ?? []
            );
            self::$connection->exec(
                'SET time_zone = ' . self::$connection->quote(date('P'))
            );
        } catch (PDOException $e) {
            throw new RuntimeException(
                sprintf('Database connection or timezone setup failed on host %s:%d (Database: %s): %s', $host, $port, $dbname, $e->getMessage()),
                (int) $e->getCode(),
                $e
            );
        } catch (\Throwable $e) {
            throw new RuntimeException('Unexpected error initializing database connection: ' . $e->getMessage(), 0, $e);
        }

        return self::$connection;
    }

    public static function setConnection(?PDO $pdo): void
    {
        self::$connection = $pdo;
    }

    public static function disconnect(): void
    {
        self::$connection = null;
    }
}
