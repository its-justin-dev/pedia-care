<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Controllers\UsersController;
use PediaCare\Core\Router;
use PediaCare\Core\Session;

Session::start();

$usersController = new UsersController();

if (isset($_GET['logout'])) {
    $usersController->logout();

    Session::start();
    session_regenerate_id(true);
    Session::set('flash_logout', true);

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Location: ' . Router::url('/signin'), true, 302);
    exit;
} elseif ($usersController->isAuthenticated()) {
    $role = (string) Session::get('user_role', 'Administrator');
    header('Location: ' . $usersController->getHomeUrl($role));
    exit;
}

$error   = '';
$success = '';

if (isset($_GET['expired'])) {
    $error = 'Your session has expired. Please log in again.';
}

$flashLogout = (bool) Session::get('flash_logout', false);
Session::remove('flash_logout');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $usersController->login($_POST);
    if (!empty($result['success'])) {
        $redirectUrl = (string) ($result['redirect'] ?? Router::url('/admin/dashboard'));
        Session::set('flash_login', true);
        header('Location: ' . $redirectUrl);
        exit;
    }
    $error = (string) ($result['error'] ?? 'Authentication failed.');
}

$userCount = $usersController->checkUserCount();
$appConfig = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$appName   = $appConfig['app']['name']        ?? '';
$shortName = $appConfig['app']['short_name']  ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Sign In • <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/features/signin/signin.css?v=20261015-kpi-border2') ?>">
</head>
<body class="signin-page">
    <?php require_once dirname(__DIR__) . '/components/navbar.php'; ?>

    <main class="auth-viewport">
        <div class="auth-card">
            <?php require_once dirname(__DIR__) . '/features/signin/header.php'; ?>
            <?php require_once dirname(__DIR__) . '/features/signin/alerts.php'; ?>
            <?php require_once dirname(__DIR__) . '/features/signin/form.php'; ?>
            <?php require_once dirname(__DIR__) . '/features/signin/info.php'; ?>
        </div>
    </main>

    <?php require_once dirname(__DIR__) . '/components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <?php if ($flashLogout): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.Alert) {
                window.Alert.toastSuccess('You have been logged out successfully.', {
                    timer: 2000,
                    position: 'top-end',
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            }
        });
    </script>
    <script>
        // A signed-out tab must not carry drawer drafts or filters into the next session.
        try {
            Object.keys(window.sessionStorage)
                .filter((key) => /^pc_(state|drawer|rxdraft|immdraft)/.test(key))
                .forEach((key) => window.sessionStorage.removeItem(key));
        } catch (error) {}
    </script>
    <?php endif; ?>
    <script src="<?= Router::url('/public/scripts/features/signin/signin.js?v=20261011-pedia-care-old-match') ?>"></script>
</body>
</html>
