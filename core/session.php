<?php
declare(strict_types=1);

namespace PediaCare\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        if (!headers_sent()) {
            $isForwardedHttps = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
                || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on');

            if (!empty($_SERVER['HTTP_CF_VISITOR'])) {
                $cfVisitor = json_decode((string)$_SERVER['HTTP_CF_VISITOR'], true);
                if (is_array($cfVisitor) && ($cfVisitor['scheme'] ?? '') === 'https') {
                    $isForwardedHttps = true;
                }
            }

            $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
                || $isForwardedHttps;

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'secure'   => $https,
                'samesite' => 'Lax',
            ]);

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        } elseif (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::start();
        }
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::start();
        }

        $_SESSION = [];

        unset($_COOKIE[session_name()]);

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function set(string $key, mixed $value): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::start();
        }
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::start();
        }
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::start();
        }
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::start();
        }
        unset($_SESSION[$key]);
    }
}
