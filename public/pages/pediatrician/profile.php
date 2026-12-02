<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Csrf;
use PediaCare\Core\Router;
use PediaCare\Core\Session;
use PediaCare\Controllers\UsersController;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\UsersModel;
use PediaCare\Services\PediatriciansService;

RoleMiddleware::check(['Pediatrician']);

$userId = (int) Session::get('user_id', 0);
$usersController = new UsersController();
$doctor = null;
$account = null;
$error = '';
$profileLoadError = '';
$formValues = [];

if ($userId <= 0) {
    header('Location: ' . Router::url('/signin?logout=1'));
    exit;
}

try {
    $doctor = (new PediatriciansService())->getPediatricianByUserId($userId);
    if ($doctor === null) {
        $profileLoadError = 'Your pediatrician profile could not be found. Please contact the clinic administrator.';
    }
} catch (\Throwable $e) {
    error_log('Failed to load pediatrician profile for authenticated user ID ' . $userId . ': ' . $e->getMessage());
    $profileLoadError = 'Your pediatrician profile could not be loaded. Please refresh the page or contact the clinic.';
}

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

        if (isset($_POST['new_password']) && !is_string($_POST['new_password'])) {
            $error = 'New password must be valid text.';
        } elseif (isset($_POST['confirm_password']) && !is_string($_POST['confirm_password'])) {
            $error = 'Password confirmation must be valid text.';
        } elseif ($newPassword !== '' && strlen($newPassword) < 6) {
            $error = 'New password must contain at least 6 characters.';
        } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
            $error = 'New password and confirmation do not match.';
        }

        if ($error === '') {
            $usernameValidation = $usersController->validateUsernameChange($userId, $requestedUsername);
            if (empty($usernameValidation['success'])) {
                $error = (string) ($usernameValidation['error'] ?? 'Please choose a valid username.');
            }
        }

        $editableFields = [
            'doctor_code', 'first_name', 'middle_name', 'last_name', 'suffix', 'date_of_birth', 'sex',
            'contact_number', 'email', 'clinic_address', 'specialty', 'subspecialty',
            'prc_license_number', 'prc_license_expiry', 'ptr_number', 'philhealth_accreditation_no',
            'hospital_affiliation', 'years_experience', 'education', 'board_certifications',
            'consultation_fee', 'biography', 'status',
        ];
        $input = [];
        if ($error === '') {
            foreach ($editableFields as $field) {
                $value = $_POST[$field] ?? '';
                if (!is_string($value)) {
                    $error = 'Profile details must be valid text.';
                    break;
                }
                $input[$field] = trim($value);
            }
        }

        if ($error === '') {
            try {
                $result = (new PediatriciansService())->updateOwnProfile(
                    $userId,
                    $input,
                    ['username' => $requestedUsername, 'new_password' => $newPassword],
                    is_array($_FILES['photo'] ?? null) ? $_FILES['photo'] : null
                );
                if (empty($result['success'])) {
                    $error = (string) ($result['error'] ?? 'Your profile could not be saved. Please try again.');
                } else {
                    Session::set('username', $requestedUsername);
                    Session::set('pediatrician_profile_flash', 'Profile, photo, and portal access details updated successfully.');
                    header('Location: ' . Router::url('/pediatrician/profile#profile-overview'));
                    exit;
                }
            } catch (\Throwable $e) {
                error_log('Failed to update pediatrician profile for authenticated user ID ' . $userId . ': ' . $e->getMessage());
                $error = 'Your profile could not be saved. Please check the information and try again.';
            }
        }
    }
}

try {
    $doctor = (new PediatriciansService())->getPediatricianByUserId($userId);
    if ($doctor === null) {
        $profileLoadError = 'Your pediatrician profile could not be found. Please contact the clinic administrator.';
    }
    $account = (new UsersModel())->findProfileSummary($userId);
    if ($account === null) {
        $profileLoadError = 'Your portal account information could not be found. Please contact the clinic.';
    }
} catch (\Throwable $e) {
    error_log('Failed to refresh pediatrician profile for authenticated user ID ' . $userId . ': ' . $e->getMessage());
    $profileLoadError = 'Your profile information could not be loaded. Please refresh the page or contact the clinic.';
}

$flash = (string) Session::get('pediatrician_profile_flash', '');
Session::remove('pediatrician_profile_flash');
$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$doctorName = $doctor !== null
    ? trim(implode(' ', array_filter([
        $doctor['first_name'] ?? '',
        $doctor['middle_name'] ?? '',
        $doctor['last_name'] ?? '',
        $doctor['suffix'] ?? '',
    ], static fn ($part): bool => trim((string) $part) !== '')))
    : 'Pediatrician Profile';
$doctorCode = trim((string) ($doctor['doctor_code'] ?? ''));
$doctorPhoto = trim((string) ($doctor['photo'] ?? ''));
$doctorPhotoPath = $doctorPhoto !== ''
    ? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $doctorPhoto)
    : '';
$doctorPhotoUrl = $doctorPhotoPath !== '' && is_file($doctorPhotoPath)
    ? Router::url('/' . ltrim($doctorPhoto, '/\\'))
    : '';
$accountCreated = !empty($account['created_at']) ? strtotime((string) $account['created_at']) : false;
$birthDateTimestamp = !empty($doctor['date_of_birth']) ? strtotime((string) $doctor['date_of_birth']) : false;
$ageLabel = $birthDateTimestamp !== false
    ? (new \DateTimeImmutable(date('Y-m-d', $birthDateTimestamp)))->diff(new \DateTimeImmutable('today'))->y . ' years'
    : 'Age not provided';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>My Profile &bull; <?= $escape($shortName) ?></title>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>">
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
                    $role = 'pediatrician';
                    $profileData = $doctor;
                    require dirname(__DIR__, 2) . '/features/profile/header.php';
                ?>

                <?php if ($error !== '' || $profileLoadError !== ''): ?>
                    <?php
                    $backendToastErrors = array_values(array_filter([$error, $profileLoadError]));
                    require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                    ?>
                <?php endif; ?>

                <?php if ($profileLoadError === '' && $doctor !== null): ?>
                    <?php
                        $heroName = $doctorName;
                        $heroPhotoUrl = $doctorPhotoUrl;
                        $heroAccount = $account;
                        $heroCreated = $accountCreated;
                        $heroTags = [
                            ['icon' => 'bi-person-vcard', 'text' => $doctorCode !== '' ? $doctorCode : 'Doctor ID unavailable'],
                            ['icon' => 'bi-heart-pulse', 'text' => $doctor['specialty'] ?? 'Specialty not provided'],
                            ['icon' => 'bi-calendar3', 'text' => $ageLabel],
                        ];
                        require dirname(__DIR__, 2) . '/features/profile/hero.php';
                        require dirname(__DIR__, 2) . '/features/profile/details.php';
                        require dirname(__DIR__, 2) . '/features/profile/health.php';
                    ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php if ($doctor !== null): ?>
        <?php
        ob_start();
        require dirname(__DIR__, 2) . '/features/profile/edit_drawer.php';
        $drawerContent = (string) ob_get_clean();
        $drawerId = 'pediatricianProfileDrawer';
        $drawerTitle = 'Edit pediatrician profile';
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
    <script src="<?= Router::url('/public/scripts/features/profile/pediatrician_profile.js?v=20261011-feature1') ?>"></script>
    <?php if ($flash !== ''): ?>
        <script>
            try {
                window.DrawerStateManager?.clear('pediatricianProfileDrawer');
            } catch (error) {
                console.warn('Could not clear persisted pediatrician profile drawer state.', error);
            }
            document.addEventListener('DOMContentLoaded', () => {
                window.Alert?.toastSuccess(
                    <?= json_encode($flash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    { position: 'top-end', timer: 4000, showConfirmButton: false, timerProgressBar: true }
                );
            });
        </script>
    <?php endif; ?>
    <?php if ($error !== ''): ?><script>document.addEventListener('DOMContentLoaded', () => openDrawer('pediatricianProfileDrawer'));</script><?php endif; ?>
</body>
</html>
