<?php


require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\UsersModel;

RoleMiddleware::check(['Administrator']);

$userId = (int) Session::get('user_id', 0);
$username = (string) Session::get('username', 'Administrator');
$userRole = (string) Session::get('user_role', 'Administrator');

$userCounts = [
    'Patient'       => 0,
    'Pediatrician'  => 0,
    'Staff'         => 0,
    'Administrator' => 0,
];

try {
    $usersModel = new UsersModel();
    foreach (array_keys($userCounts) as $countRole) {
        $userCounts[$countRole] = $usersModel->countByRole($countRole);
    }
} catch (\Throwable $e) {
    error_log('Failed to load user role counts: ' . $e->getMessage());
}

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= htmlspecialchars(\PediaCare\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Users — <?= htmlspecialchars($shortName, ENT_QUOTES, 'UTF-8') ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/medical_record/table.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/components/drawer.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/register/register.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/users/add_user.css?v=20261018-nocomment1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/patients/table.css?v=20261020-uiux18') ?>">
</head>
<body>
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="usr-container">
                <?php
                    $role = 'administrator';
                    require_once dirname(__DIR__, 2) . '/features/users/header.php';
                    require_once dirname(__DIR__, 2) . '/features/users/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/users/table.php';
                    require_once dirname(__DIR__, 2) . '/features/users/add_user.php';
                ?>
            </div>
        </main>
    </div>

    <div class="pc-drawer-overlay" id="userDetailsDrawer-overlay" aria-hidden="true"></div>
    <aside class="pc-drawer patient-details-drawer staff-walkin-drawer" id="userDetailsDrawer" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="userDetailsDrawerTitle" data-persist-on-refresh="true">
        <header class="pc-drawer-header">
            <h2 class="pc-drawer-title">
                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                <span id="userDetailsDrawerTitle">User details</span>
            </h2>
            <button type="button" class="pc-drawer-close" data-drawer-close aria-label="Close user details drawer">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </header>
        <div class="pc-drawer-content patient-details-content" id="userDetailsContent" aria-live="polite">
            <div class="patient-details-loading">
                <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                <span>Loading user details...</span>
            </div>
        </div>
        <footer class="invoice-drawer-footer">
            <button type="button" class="usr-btn-secondary" id="userDetailsDrawerCloseBtn" aria-label="Close user details">Close</button>
        </footer>
    </aside>

    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/users/table.js?v=20261018-guardian1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/users/add_user.js?v=20261018-nocomment1') ?>"></script>
</body>
</html>