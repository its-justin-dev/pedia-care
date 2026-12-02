<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Csrf;
use PediaCare\Core\Session;
use PediaCare\Core\Router;
use PediaCare\Controllers\PatientsController;
use PediaCare\Controllers\UsersController;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\UsersModel;

RoleMiddleware::check(['Patient']);

$patientId = (int) Session::get('patient_id', 0);
$userId = (int) Session::get('user_id', 0);

if ($patientId <= 0 || $userId <= 0) {
    header('Location: ' . Router::url('/signin?logout=1'));
    exit;
}

$patientsController = new PatientsController();
$usersController = new UsersController();
$error = '';
$formValues = [];
$patient = $patientsController->healthProfile($patientId);
$profileLoadError = $patient === null || (int) ($patient['user_id'] ?? 0) !== $userId
    ? 'Your patient profile could not be loaded. Please refresh the page or contact the clinic.'
    : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'update_profile') {
    $formValues = $_POST;
    $csrfToken = $_POST['csrf_token'] ?? null;
    if ($profileLoadError !== '') {
        $error = $profileLoadError;
    } elseif (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
        $error = 'Your security token has expired. Refresh the page and try again.';
    } else {
        $requestedUsername = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $formValues['username'] = $requestedUsername;
        $newPassword = is_string($_POST['new_password'] ?? null) ? (string) $_POST['new_password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? (string) $_POST['confirm_password'] : '';
        if ($newPassword !== '' && (strlen($newPassword) < 6 || $newPassword !== $confirmPassword)) {
            $error = strlen($newPassword) < 6
                ? 'New password must contain at least 6 characters.'
                : 'New password and confirmation do not match.';
        }

        if ($error === '') {
            $usernameValidation = $usersController->validateUsernameChange($userId, $requestedUsername);
            if (empty($usernameValidation['success'])) {
                $error = (string) ($usernameValidation['error'] ?? 'Please choose a valid username.');
            }
        }

        $profileFields = [
            'contact_number', 'address',
            'guardian_contact_number', 'guardian_email', 'guardian_address',
        ];
        if ($error === '') {
            $input = [];
            foreach ($profileFields as $field) {
                $value = $_POST[$field] ?? '';
                $input[$field] = is_scalar($value) ? trim((string) $value) : '';
            }

            $result = $patientsController->updateSelfService($patientId, $userId, $input, $_FILES['photo'] ?? null, [
                'username' => $requestedUsername,
                'new_password' => $newPassword,
            ]);
            if (!empty($result['success'])) {
                Session::set('username', $requestedUsername);
                $successMessage = $newPassword !== ''
                    ? 'Contact, guardian, photo, username, and portal password details saved successfully.'
                    : 'Contact, guardian, photo, and username details saved successfully.';
                Session::set('patient_profile_flash', $successMessage);
                header('Location: ' . Router::url('/patient/profile#profile-overview'));
                exit;
            } else {
                $error = (string) ($result['error'] ?? 'Your profile could not be saved. Please check the information and try again.');
            }
        }
    }
}

$patient = $patientsController->healthProfile($patientId);
$profileLoadError = $patient === null || (int) ($patient['user_id'] ?? 0) !== $userId
    ? 'Your patient profile could not be loaded. Please refresh the page or contact the clinic.'
    : '';
if ($profileLoadError !== '') {
    error_log('Failed to load patient profile for authenticated patient ID ' . $patientId);
}

$account = null;
try {
    $account = (new UsersModel())->findProfileSummary($userId);
    if ($account === null) {
        $profileLoadError = 'Your portal account information could not be found. Please contact the clinic.';
    }
} catch (\Throwable $e) {
    $profileLoadError = 'Your portal account information could not be loaded. Please refresh the page or contact the clinic.';
    error_log('Failed to load profile account summary for authenticated user ID ' . $userId . ': ' . $e->getMessage());
}

$flash = (string) Session::get('patient_profile_flash', '');
Session::remove('patient_profile_flash');
$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
$patientName = $patient
    ? trim(implode(' ', array_filter([
        $patient['first_name'] ?? '',
        $patient['middle_name'] ?? '',
        $patient['last_name'] ?? '',
    ], static fn ($part): bool => trim((string) $part) !== '')))
    : 'Patient Profile';
$patientIdLabel = $patient ? 'PAT-' . str_pad((string) $patientId, 6, '0', STR_PAD_LEFT) : '';
$accountCreated = !empty($account['created_at']) ? strtotime((string) $account['created_at']) : false;
$patientPhoto = (string) ($patient['photo'] ?? '');
$patientPhotoPath = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR
    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($patientPhoto, '/\\'));
$patientPhotoUrl = $patientPhoto !== '' && is_file($patientPhotoPath)
    ? Router::url('/' . ltrim($patientPhoto, '/\\'))
    : '';
$ageLabel = 'Not provided';
if ($patient && !empty($patient['birth_date'])) {
    try {
        $birthDate = new \DateTimeImmutable((string) $patient['birth_date']);
        $age = $birthDate->diff(new \DateTimeImmutable('today'));
        $ageLabel = $age->y > 0
            ? $age->y . ' years' . ($age->m > 0 ? ', ' . $age->m . ' months' : '')
            : $age->m . ' months';
    } catch (\Throwable $e) {
        $ageLabel = 'Not available';
    }
}
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Patient Profile &bull; <?= $escape($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/features/profile/profile.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
</head>
<body class="patient-profile-page">
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="usr-container" id="profile-overview">
                <?php
                    $role = 'patient';
                    $profileData = $patient;
                    require dirname(__DIR__, 2) . '/features/profile/header.php';
                ?>

                <?php if ($error !== '' || $profileLoadError !== ''): ?>
                    <?php
                    $backendToastErrors = array_values(array_filter([$error, $profileLoadError]));
                    require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                    ?>
                <?php endif; ?>

                <?php if ($profileLoadError === '' && $patient !== null): ?>
                    <?php
                        $heroName = $patientName;
                        $heroPhotoUrl = $patientPhotoUrl;
                        $heroAccount = $account;
                        $heroCreated = $accountCreated;
                        $heroTags = [
                            ['icon' => 'bi-person-vcard', 'text' => $patientIdLabel],
                            ['icon' => 'bi-gender-ambiguous', 'text' => $patient['sex'] ?? 'Not provided'],
                            ['icon' => 'bi-calendar3', 'text' => $ageLabel],
                        ];
                        require dirname(__DIR__, 2) . '/features/profile/hero.php';
                        require dirname(__DIR__, 2) . '/features/profile/details.php';
                        require dirname(__DIR__, 2) . '/features/profile/health.php';
                        require dirname(__DIR__, 2) . '/features/profile/guardian.php';
                    ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php if ($patient !== null): ?>
        <?php
        ob_start();
        require dirname(__DIR__, 2) . '/features/profile/edit_drawer.php';
        $drawerContent = (string) ob_get_clean();
        $drawerId = 'patientProfileDrawer';
        $drawerTitle = 'Edit patient profile';
        $drawerIcon = 'bi-person-vcard-fill';
        $drawerWidth = '78vw';
        require dirname(__DIR__, 2) . '/components/drawer.php';
        ?>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <script type="module" src="<?= Router::url('/public/scripts/features/profile/profile.js?v=20261011-feature1') ?>"></script>
    <script src="<?= Router::url('/public/scripts/features/profile/patient_profile.js?v=20261018-nohistory1') ?>"></script>
    <?php if ($flash !== ''): ?>
        <script>
            try {
                window.DrawerStateManager?.clear('patientProfileDrawer');
            } catch (error) {
                console.warn('Could not clear persisted profile drawer state.', error);
            }
            document.addEventListener('DOMContentLoaded', () => {
                window.Alert?.toastSuccess(
                    <?= json_encode($flash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    { position: 'top-end', timer: 4000, showConfirmButton: false, timerProgressBar: true }
                );
            });
        </script>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <script>document.addEventListener('DOMContentLoaded', () => openDrawer('patientProfileDrawer'));</script>
    <?php endif; ?>
</body>
</html>
