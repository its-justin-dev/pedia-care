<?php
declare(strict_types=1);

namespace PediaCare\Core;

final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public static function token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            Session::start();
        }

        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function rotate(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            Session::start();
        }

        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));

        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function isValid(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        if (session_status() === PHP_SESSION_NONE) {
            Session::start();
        }

        $expected = $_SESSION[self::SESSION_KEY] ?? '';

        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }
}
