<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Core\Csrf;
use PediaCare\Core\Router;
use PediaCare\Controllers\PatientsController;
use PediaCare\Controllers\UsersController;

Session::start();

$usersController = new UsersController();
if ($usersController->isAuthenticated()) {
    $role = (string) Session::get('user_role', 'Patient');
    header('Location: ' . $usersController->getHomeUrl($role));
    exit;
}

$patientsController = new PatientsController();

$error = '';
$success = '';
$formData = $_POST ?? [];

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!Csrf::isValid($token)) {
        $errorMsg = 'Security validation failed (CSRF token expired). Please refresh and submit again.';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $errorMsg]);
            exit;
        }
        $error = $errorMsg;
        $formData = $_POST;
    } else {
        $formData = $_POST;
        $file = $_FILES['photo'] ?? null;
        $result = $patientsController->registerSelf($formData, $file);

        if (!empty($result['success'])) {
            $redirectUrl = (string) ($result['redirect'] ?? Router::url('/patient/dashboard?registered=1'));
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success'  => true,
                    'message'  => 'Registration successful! Preparing your patient dashboard...',
                    'redirect' => $redirectUrl,
                ]);
                exit;
            }
            header('Location: ' . $redirectUrl);
            exit;
        } else {
            $errorMsg = (string) ($result['error'] ?? 'Registration could not be completed.');
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $errorMsg]);
                exit;
            }
            $error = $errorMsg;
        }
    }
}

$appConfig = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Patient Registration • <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/features/register/register.css?v=20261020-uiux18') ?>">
</head>
<body>
    <?php require_once dirname(__DIR__) . '/components/navbar.php'; ?>

    <main class="reg-viewport">
        <div class="reg-container-card">
            <?php require_once dirname(__DIR__) . '/features/register/header.php'; ?>
            <?php require_once dirname(__DIR__) . '/features/register/stepper.php'; ?>
            <?php require_once dirname(__DIR__) . '/features/register/form.php'; ?>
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
    <script src="<?= Router::url('/public/scripts/pageStateManager.js?v=20261019-scoped1') ?>"></script>
    <?php if ($success): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.Alert) {
                window.Alert.toastSuccess(<?= json_encode($success, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>, {
                    position: 'top-end',
                    timer: 4000,
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            }
        });
    </script>
    <?php endif; ?>
    <?php if ($error): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.Alert) {
                window.Alert.toastError(<?= json_encode($error, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>, {
                    position: 'top-end',
                    timer: 5000,
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            } else {
                window.alert(<?= json_encode($error, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>);
            }
        });
    </script>
    <?php endif; ?>
    <script src="<?= Router::url('/public/scripts/features/register/register.js?v=20261019-state1') ?>"></script>
</body>
</html>
