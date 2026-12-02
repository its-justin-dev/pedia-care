<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;

RoleMiddleware::check(['Patient']);

$patientId = (int) Session::get('patient_id', 0);
$userId = (int) Session::get('user_id', 0);
$username = (string) Session::get('username', 'Patient');
$userRole = (string) Session::get('user_role', 'Patient');

if ($patientId <= 0) {
    header('Location: ' . \PediaCare\Core\Router::url('/signin?logout=1'));
    exit;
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
    <title>Billing & Statements • <?= htmlspecialchars($shortName, ENT_QUOTES, 'UTF-8') ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">

    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/table.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/appointment.css?v=20261020-modalup1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/billing/billing.css?v=20261020-modalup1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/components/drawer.css?v=20261020-uiux18') ?>">
</head>
<body>
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="usr-container">
                <?php
                    $role = 'patient';
                    require_once dirname(__DIR__, 2) . '/features/billing/header.php';
                    require_once dirname(__DIR__, 2) . '/features/billing/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/billing/table.php';
                ?>
            </div>
        </main>
        <?php require_once dirname(__DIR__, 2) . '/features/billing/invoice.php'; ?>
        <?php require_once dirname(__DIR__, 2) . '/features/billing/payment_modal.php'; ?>

        <!-- Official Receipt print target (hidden, populated by JS before print) -->
        <div id="orReceiptPrintTarget" aria-hidden="true"></div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
        window.APPOINTMENT_ROLE = '<?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?>';
        window.APPOINTMENT_API_URL = '<?= \PediaCare\Core\Router::url('/api/appointments') ?>';
        window.BILLING_API_URL = '<?= \PediaCare\Core\Router::url('/api/billing') ?>';
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261015-confirm') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/billing/ledger.js?v=20261019-kpi-refresh') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/billing/billing_table.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/billing/invoice.js?v=20261019-pinfo1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/billing/payment.js?v=20261020-paymodal2') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/billing/receipt.js?v=20261018-nocomment1') ?>"></script>
</body>
</html>
