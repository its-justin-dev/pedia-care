<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Services\PediatriciansService;

RoleMiddleware::check(['Pediatrician', 'Administrator']);

$userId = (int) Session::get('user_id', 0);
$username = (string) Session::get('username', 'Pediatrician');
$userRole = (string) Session::get('user_role', 'Pediatrician');
$isAdministrator = $userRole === 'Administrator';
$doctor = null;
$doctorId = null;

if (!$isAdministrator) {
    try {
        $doctor = (new PediatriciansService())->getPediatricianByUserId($userId);
        $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
    } catch (\Throwable $e) {
        error_log('Failed to load pediatrician data: ' . $e->getMessage());
        $doctorId = 0;
    }
}

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>My Patients • <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/components/drawer.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/add_appointment.css?v=20261020-modalup1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/staff_walkin.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/kpi.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/patients/table.css?v=20261020-uiux18') ?>">
</head>
<body>
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="usr-container">
                <?php
                    $role = 'Pediatrician';
                    $pediatricianId = $doctorId;
                    require_once dirname(__DIR__, 2) . '/features/patients/header.php';
                    require_once dirname(__DIR__, 2) . '/features/patients/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/patients/table.php';
                ?>
            </div>
        </main>
    </div>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/patients/kpi.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/patients/table.js?v=20261020-patients2') ?>"></script>
    <script>
        // Pass pediatrician ID to JavaScript for filtering
        window.PEDIATRICIAN_FILTER_ID = <?= json_encode($doctorId, JSON_UNESCAPED_SLASHES) ?>;
    </script>
</body>
</html>
