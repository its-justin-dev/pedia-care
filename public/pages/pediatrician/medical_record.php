<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Services\PediatriciansService;

RoleMiddleware::check(['Pediatrician']);

$userId   = (int)    Session::get('user_id',   0);
$username = (string) Session::get('username',  'Doctor');
$userRole = (string) Session::get('user_role', 'Pediatrician');

$doctor = null;
$doctorId = null;
try {
    $doctor = (new PediatriciansService())->getPediatricianByUserId($userId);
    $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
} catch (\Throwable $e) {
    error_log('Failed to load pediatrician data: ' . $e->getMessage());
    $doctorId = 0;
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
    <meta name="pediatrician-clinical-encounter-url" content="<?= htmlspecialchars(\PediaCare\Core\Router::url('/api/pediatrician/appointment/clinical-encounter'), ENT_QUOTES, 'UTF-8') ?>">
    <title>Medical Records • <?= htmlspecialchars($shortName, ENT_QUOTES, 'UTF-8') ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">

    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/table.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/medical_record/table.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/node_modules/tabulator-tables/dist/css/tabulator.min.css?v=20261018-nohistory1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/vendor/tabulator-pedia.css?v=20261020-vitals3') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/appointment.css?v=20261020-modalup1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/consultation.css?v=20261020-uiux20') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/components/drawer.css?v=20261020-uiux18') ?>">
</head>
<body>
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="usr-container">

                <?php 
                    $role = 'pediatrician';
                    $pediatricianId = $doctorId;
                ?>

                <?php require_once dirname(__DIR__, 2) . '/features/medical_record/header.php'; ?>
                <?php require_once dirname(__DIR__, 2) . '/features/medical_record/kpi.php'; ?>
                <?php require_once dirname(__DIR__, 2) . '/features/medical_record/table.php'; ?>
                <?php require_once dirname(__DIR__, 2) . '/features/medical_record/record.php'; ?>

            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/chart.umd.js?v=4.5.1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/who_growth_reference_5_12.js?v=20261012-age12lms1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/medical_record/kpi.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/medical_record/table.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/medical_record/record.js?v=20261019-pinfo1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/node_modules/tabulator-tables/dist/js/tabulator.min.js?v=20261018-nohistory1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/rxControl.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/rxTable.js?v=20261019-reqbadge1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/immunizationTable.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/rxTableReadOnly.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/immunizationTableReadOnly.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/vitalSignsTable.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/physicalExamTable.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/encounterHistoryTable.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/developmentalDomainTable.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/clinicalScreeningTable.js?v=20261019-v1') ?>"></script>
    <script>
        // Pass pediatrician ID to JavaScript for filtering
        window.PEDIATRICIAN_FILTER_ID = <?= json_encode($doctorId, JSON_UNESCAPED_SLASHES) ?>;
    </script>
</body>
</html>
