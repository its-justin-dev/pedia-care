<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = strtolower((string) ($role ?? 'patient'));
$hasProfile = !empty($profileData);

$titles = [
    'patient'      => 'Patient Profile',
    'pediatrician' => 'My Profile',
    'staff'        => 'My Profile',
    'administrator'=> 'My Profile',
];

$descriptions = [
    'patient'      => "A clear view of your child's profile, health information, and care contacts.",
    'pediatrician' => 'Review your professional information, credentials, and account access.',
    'staff'        => 'Review your staff information, emergency contacts, and account access.',
    'administrator'=> 'Review your administrator information, access level, and account credentials.',
];

$drawerIds = [
    'patient'      => 'patientProfileDrawer',
    'pediatrician' => 'pediatricianProfileDrawer',
    'staff'        => 'staffProfileDrawer',
    'administrator'=> 'adminProfileDrawer',
];

$title = $titles[$role] ?? 'My Profile';
$desc = $descriptions[$role] ?? 'Manage your account and profile details.';
$drawerId = $drawerIds[$role] ?? 'profileDrawer';
?>

<div class="profile-page-intro">
    <div>
        <h1 class="usr-header-title"><?= htmlspecialchars($title) ?></h1>
        <p class="usr-header-desc"><?= htmlspecialchars($desc) ?></p>
    </div>
    <?php if ($hasProfile): ?>
        <button class="usr-btn-primary profile-edit-button" type="button" onclick="openDrawer('<?= htmlspecialchars($drawerId) ?>')">
            <i class="bi bi-pencil-square" aria-hidden="true"></i>
            <span>Edit profile</span>
        </button>
    <?php endif; ?>
</div>
