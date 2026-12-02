<?php
declare(strict_types=1);

namespace PediaCare\Middleware;

use PediaCare\Core\Session;
use PediaCare\Core\Navigation;
use PediaCare\Core\Router;
use PediaCare\Services\UsersService;

class RoleMiddleware
{
    private static function getFallbackRedirectUrl(string $role): string
    {
        $usersService = new UsersService();
        $homeUrl = $usersService->homeFor($role);

        $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        if ($referer === '') {
            return $homeUrl;
        }

        $refererPath = parse_url($referer, PHP_URL_PATH);
        if ($refererPath === null || $refererPath === '') {
            return $homeUrl;
        }

        $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
        if ($refererPath === $currentPath) {
            return $homeUrl;
        }

        $allowedPages = Navigation::menu($role);
        $refererIsAllowed = false;

        foreach ($allowedPages as $navItem) {
            $navPath = parse_url($navItem['path'] ?? '', PHP_URL_PATH) ?? '';
            if ($navPath !== '' && (str_starts_with($refererPath, dirname($navPath)) || $refererPath === $navPath)) {
                $refererIsAllowed = true;
                break;
            }
        }

        if (!$refererIsAllowed) {
            $rolePrefixMap = [
                'Administrator' => [Router::url('/admin/'), Router::url('/public/pages/admin/')],
                'Pediatrician'  => [Router::url('/pediatrician/'), Router::url('/public/pages/pediatrician/')],
                'Staff'         => [Router::url('/staff/'), Router::url('/public/pages/staff/'), Router::url('/receptionist/'), Router::url('/public/pages/receptionist/')],
                'Receptionist'  => [Router::url('/staff/'), Router::url('/public/pages/staff/'), Router::url('/receptionist/'), Router::url('/public/pages/receptionist/')],
                'Patient'       => [Router::url('/patient/'), Router::url('/public/pages/patient/')],
            ];

            $ownPrefixes = $rolePrefixMap[$role] ?? [];
            foreach ($ownPrefixes as $prefix) {
                if ($prefix !== '' && str_starts_with($refererPath, $prefix)) {
                    $refererIsAllowed = true;
                    break;
                }
            }
        }

        if ($refererIsAllowed) {
            return $referer;
        }

        return $homeUrl;
    }

    public static function check(array $allowedRoles): void
    {
        Session::start();

        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        $role = (string) Session::get('user_role', '');

        if ($role === '') {
            header('Location: ' . Router::url('/signin'), true, 302);
            exit;
        }

        $expandedRoles = $allowedRoles;
        if (in_array('Receptionist', $allowedRoles, true) && !in_array('Staff', $allowedRoles, true)) {
            $expandedRoles[] = 'Staff';
        }
        if (in_array('Staff', $allowedRoles, true) && !in_array('Receptionist', $allowedRoles, true)) {
            $expandedRoles[] = 'Receptionist';
        }

        if (!in_array($role, $expandedRoles, true)) {
            $redirectUrl = self::getFallbackRedirectUrl($role);
            header('Location: ' . $redirectUrl, true, 302);
            exit;
        }
    }

    public static function guardCurrentRequest(): void
    {
        Session::start();

        $role = (string) Session::get('user_role', '');
        if ($role === '') {
            return;
        }

        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';

        $rolePrefixList = [
            Router::url('/admin/') => ['Administrator'],
            Router::url('/pediatrician/') => ['Pediatrician'],
            Router::url('/receptionist/') => ['Staff', 'Receptionist'],
            Router::url('/patient/') => ['Patient'],
            Router::url('/public/pages/admin/') => ['Administrator'],
            Router::url('/public/pages/pediatrician/') => ['Pediatrician'],
            Router::url('/public/pages/receptionist/') => ['Staff', 'Receptionist'],
            Router::url('/public/pages/patient/') => ['Patient'],
        ];

        foreach ($rolePrefixList as $prefix => $targetRoles) {
            if (str_starts_with($requestUri, $prefix)) {
                $isAllowed = false;
                if (in_array($role, $targetRoles, true)) {
                    $isAllowed = true;
                } else {
                    $allowedPages = Navigation::menu($role);
                    foreach ($allowedPages as $navItem) {
                        $navPath = parse_url($navItem['path'] ?? '', PHP_URL_PATH) ?? '';
                        if ($navPath !== '' && (str_starts_with($requestUri, $navPath) || str_starts_with($requestUri, dirname($navPath)))) {
                            $isAllowed = true;
                            break;
                        }
                    }
                }

                if (!$isAllowed) {
                    $redirectUrl = self::getFallbackRedirectUrl($role);
                    header('Location: ' . $redirectUrl, true, 302);
                    exit;
                }
                break;
            }
        }
    }
}
