<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Router;
use PediaCare\Core\Session;
use PediaCare\Core\Csrf;
use PediaCare\Controllers\UsersController;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\UsersModel;
use PediaCare\Services\StaffService;

RoleMiddleware::check(['Staff', 'Receptionist']);

$userId = (int) Session::get('user_id', 0);
if ($userId <= 0) {
    header('Location: ' . Router::url('/signin?logout=1'));
    exit;
}

$staffService = new StaffService();
$usersController = new UsersController();
$error = '';
$profileLoadError = '';
$formValues = [];
$staff = null;
$account = null;

try {
    $staff = $staffService->getStaffByUserId($userId);
    $account = (new UsersModel())->findProfileSummary($userId);
    if ($staff === null) {
        $profileLoadError = 'Your staff profile could not be found. Please contact the clinic administrator.';
    } elseif ($account === null) {
        $profileLoadError = 'Your portal account information could not be found. Please contact the clinic.';
    }
} catch (\Throwable $e) {
    error_log('Failed to load staff profile for authenticated user ID ' . $userId . ': ' . $e->getMessage());
    $profileLoadError = 'Your profile could not be loaded. Please refresh the page or contact the clinic.';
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

        if ($newPassword !== '' && strlen($newPassword) < 6) {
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

        if ($error === '') {
            $profileFields = [
                'first_name', 'middle_name', 'last_name', 'suffix', 'date_of_birth', 'sex',
                'contact_number', 'email', 'residential_address', 'emergency_contact_name',
                'emergency_contact_relationship', 'emergency_contact_number',
            ];
            $input = [];
            foreach ($profileFields as $field) {
                $value = $_POST[$field] ?? '';
                $input[$field] = is_scalar($value) ? trim((string) $value) : '';
            }

            $result = $staffService->updateStaffProfile(
                $userId,
                $input,
                ['username' => $requestedUsername, 'new_password' => $newPassword],
                $_FILES['photo'] ?? null
            );

            if (!empty($result['success'])) {
                Session::set('username', $requestedUsername);
                Session::set('staff_profile_flash', $newPassword !== ''
                    ? 'Profile, account, and password updated successfully.'
                    : 'Profile and account information updated successfully.');
                header('Location: ' . Router::url('/staff/profile#profile-overview'));
                exit;
            }

            $error = (string) ($result['error'] ?? 'Your profile could not be saved. Please check the information and try again.');
        }
    }
}

$flash = (string) Session::get('staff_profile_flash', '');
Session::remove('staff_profile_flash');
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$staffName = $staff !== null
    ? trim(implode(' ', array_filter([
        $staff['first_name'] ?? '',
        $staff['middle_name'] ?? '',
        $staff['last_name'] ?? '',
        $staff['suffix'] ?? '',
    ], static fn ($part): bool => trim((string) $part) !== '')))
    : 'Staff Profile';
$photo = trim((string) ($staff['photo'] ?? ''));
$photoPath = $photo !== ''
    ? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $photo)
    : '';
$photoUrl = $photoPath !== '' && is_file($photoPath)
    ? Router::url('/' . ltrim($photo, '/\\'))
    : '';
$staffCode = trim((string) ($staff['staff_code'] ?? ''));
$accountCreated = !empty($account['created_at']) ? strtotime((string) $account['created_at']) : false;
$birthDateTimestamp = !empty($staff['date_of_birth']) ? strtotime((string) $staff['date_of_birth']) : false;
$ageLabel = $birthDateTimestamp !== false
    ? (new \DateTimeImmutable(date('Y-m-d', $birthDateTimestamp)))->diff(new \DateTimeImmutable('today'))->y . ' years'
    : 'Age not provided';
$fullAddress = trim((string) ($staff['residential_address'] ?? ''));
$clinicShortName = (require dirname(__DIR__, 3) . '/configs/appConfig.php')['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>My Profile &bull; <?= $escape($clinicShortName) ?></title>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/features/profile/profile.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
</head>
<body class="patient-profile-page staff-profile-page">
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>
        <main class="content">
            <div class="usr-container" id="profile-overview">
                <?php
                    $role = 'staff';
                    $profileData = $staff;
                    require dirname(__DIR__, 2) . '/features/profile/header.php';
                ?>

                <?php if ($error !== '' || $profileLoadError !== ''): ?>
                    <?php
                    $backendToastErrors = array_values(array_filter([$error, $profileLoadError]));
                    require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                    ?>
                <?php endif; ?>

                <?php if ($profileLoadError === '' && $staff !== null): ?>
                    <?php
                        $heroName = $staffName;
                        $heroPhotoUrl = $photoUrl;
                        $heroAccount = $account;
                        $heroCreated = $accountCreated;
                        $heroTags = [
                            ['icon' => 'bi-person-vcard', 'text' => $staffCode !== '' ? $staffCode : 'Staff ID unavailable'],
                            ['icon' => 'bi-briefcase', 'text' => $staff['job_title'] ?? 'Staff'],
                            ['icon' => 'bi-building', 'text' => $staff['department'] ?? 'Department not provided'],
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

    <?php if ($staff !== null): ?>
        <?php
        ob_start();
        require dirname(__DIR__, 2) . '/features/profile/edit_drawer.php';
        $drawerContent = (string) ob_get_clean();
        $drawerId = 'staffProfileDrawer';
        $drawerTitle = 'Edit staff profile';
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
    <script src="<?= Router::url('/public/scripts/features/profile/staff_profile.js?v=20261011-feature1') ?>"></script>
    <?php if ($flash !== ''): ?>
        <script>
            try {
                window.DrawerStateManager?.clear('staffProfileDrawer');
            } catch (error) {
                console.warn('Could not clear persisted staff profile drawer state.', error);
            }
            document.addEventListener('DOMContentLoaded', () => {
                window.Alert?.toastSuccess(
                    <?= json_encode($flash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    { position: 'top-end', timer: 4000, showConfirmButton: false, timerProgressBar: true }
                );
            });
        </script>
    <?php endif; ?>
    <?php if ($error !== ''): ?><script>document.addEventListener('DOMContentLoaded', () => openDrawer('staffProfileDrawer'));</script><?php endif; ?>
</body>
</html>
