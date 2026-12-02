<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;
use PediaCare\Core\Session;
use PediaCare\Core\Csrf;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient'):
    $patientFullName = $patientFullName ?? 'Patient';
    $firstName = htmlspecialchars((string)($patient['first_name'] ?? 'Child'));
    $patientId = (int)($patient['patient_id'] ?? 0);
    $photo = (string)($patient['photo'] ?? '');
    $photoExists = !empty($photo) && file_exists(dirname(__DIR__, 3) . '/' . $photo);
    $todayDate = $todayDate ?? date('l, F j, Y');
    $ageYears = $ageYears ?? 0;
    $ageMonths = $ageMonths ?? 0;

    $bloodType = htmlspecialchars((string)($patient['blood_type'] ?? 'Unknown'));
    $philhealthNo = htmlspecialchars(trim((string)($patient['philhealth_no'] ?? '')));

    $gFullName = htmlspecialchars(trim((string)($patient['guardian_first_name'] ?? '') . ' ' . (string)($patient['guardian_last_name'] ?? ''))) ?: 'N/A';
    $gRelation = htmlspecialchars((string)($patient['guardian_relationship'] ?? ($patient['relationship_to_patient'] ?? 'Guardian')));
    $gContact = htmlspecialchars((string)($patient['guardian_contact'] ?? ($patient['contact_number'] ?? '—')));
    $patientIdLabel = 'PAT-' . str_pad((string) $patientId, 6, '0', STR_PAD_LEFT);
    $ageLabel = $ageYears > 0
        ? $ageYears . ' years' . ($ageMonths > 0 ? ', ' . $ageMonths . ' months' : '')
        : $ageMonths . ' months';
?>
<div class="pat-banner-card">
    <div class="pat-banner-inner">

        <div class="pat-banner-left">
            <div class="pat-banner-avatar-col">
                <?php if ($photoExists): ?>
                    <img src="<?= Router::url('/' . ltrim($photo, '/')) ?>" alt="Avatar" class="pat-banner-avatar-img">
                <?php else: ?>
                    <div class="pat-banner-avatar-placeholder">
                        <?= strtoupper(substr((string)($patient['first_name'] ?? 'P'), 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="min-width: 0; flex: 1;">
<div class="pat-banner-record">
                    <h2 class="pat-banner-title">Welcome, <?= $firstName ?></h2>
                    <p class="pat-banner-welcome">Great to see you again! Schedule a visit, track growth milestones, and stay on top of vaccinations—all in one place. Your child's wellness journey starts here.</p>
                </div>
            </div>
        </div>

        <div class="pat-banner-actions">
<a href="<?= Router::url('/patient/appointment#book') ?>" class="usr-btn-primary pat-banner-btn-visit">
    <i class="bi bi-calendar-plus-fill"></i>
    <span>Book Appointment</span>
</a>
        </div>
    </div>
</div>

<?php
elseif ($role === 'pediatrician'):
    $username = trim((string) Session::get('username', 'Pediatrician'));
    $userRole = trim((string) Session::get('user_role', 'Pediatrician'));
    $todayDate = date('l, F j, Y');
    $doctorProfile = is_array($doctor ?? null) ? $doctor : [];
    $hasDoctorProfile = $doctorProfile !== [];

    $nameParts = array_filter([
        trim((string) ($doctorProfile['first_name'] ?? '')),
        trim((string) ($doctorProfile['middle_name'] ?? '')),
        trim((string) ($doctorProfile['last_name'] ?? '')),
        trim((string) ($doctorProfile['suffix'] ?? '')),
    ], static fn (string $part): bool => $part !== '');
    $doctorName = $hasDoctorProfile ? implode(' ', $nameParts) : $username;
    $greetingName = $hasDoctorProfile
        ? trim((string) ($doctorProfile['first_name'] ?? '')) ?: $username
        : $username;
$initials = '';
    foreach (array_filter([
        trim((string) ($doctorProfile['first_name'] ?? '')),
        trim((string) ($doctorProfile['last_name'] ?? '')),
    ]) as $namePart) {
        $initials .= mb_strtoupper(mb_substr($namePart, 0, 1));
    }
    if ($initials === '') {
        $initials = mb_strtoupper(mb_substr($username, 0, 1));
    }
    $photo = trim((string) ($doctorProfile['photo'] ?? ''));
    $photoPath = $photo !== ''
        ? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $photo)
        : '';
    $photoUrl = $photoPath !== '' && is_file($photoPath)
        ? Router::url('/' . ltrim($photo, '/\\'))
        : '';
?>
<section class="pediatrician-dashboard-banner" aria-labelledby="pediatrician-dashboard-welcome">
    <div class="pediatrician-dashboard-banner-main">
        <div class="pediatrician-dashboard-banner-avatar" aria-hidden="true">
            <?php if ($photoUrl !== ''): ?>
                <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else: ?>
                <span><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <i class="bi bi-check"></i>
        </div>
        <div class="pediatrician-dashboard-banner-copy">
            <h2 id="pediatrician-dashboard-welcome">
                Welcome, Dr. <?= htmlspecialchars($greetingName, ENT_QUOTES, 'UTF-8') ?>!
            </h2>
            <p>
                Great to see you again. Here's your clinical overview for today.
            </p>
        </div>
    </div>
</section>

<?php
elseif ($role === 'staff'):
    $staffProfile = is_array($staffProfile ?? null) ? $staffProfile : [];
    $staffName = trim(implode(' ', array_filter([
        $staffProfile['first_name'] ?? '',
        $staffProfile['middle_name'] ?? '',
        $staffProfile['last_name'] ?? '',
        $staffProfile['suffix'] ?? '',
    ], static fn ($part): bool => trim((string) $part) !== '')));
    if ($staffName === '') {
        $staffName = (string) Session::get('username', 'Staff');
    }
    $staffFirstName = trim((string) ($staffProfile['first_name'] ?? '')) ?: $staffName;
    $staffInitials = '';
    foreach (array_filter([
        trim((string) ($staffProfile['first_name'] ?? '')),
        trim((string) ($staffProfile['last_name'] ?? '')),
    ]) as $namePart) {
        $staffInitials .= mb_strtoupper(mb_substr($namePart, 0, 1));
    }
    if ($staffInitials === '') {
        $staffInitials = mb_strtoupper(mb_substr($staffName, 0, 1));
    }
    $staffPhoto = trim((string) ($staffProfile['photo'] ?? ''));
    $staffPhotoPath = $staffPhoto !== ''
        ? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $staffPhoto)
        : '';
    $staffPhotoUrl = $staffPhotoPath !== '' && is_file($staffPhotoPath)
        ? Router::url('/' . ltrim($staffPhoto, '/\\'))
        : '';
    $staffPhotoExists = $staffPhotoUrl !== '';
?>
<div class="pat-banner-card staff-banner-card" role="region" aria-label="Staff dashboard header">
    <div class="pat-banner-inner">

        <div class="pat-banner-left staff-banner-left">
            <div class="pat-banner-avatar-col staff-avatar-wrap">
                <?php if ($staffPhotoExists): ?>
                    <img src="<?= htmlspecialchars($staffPhotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" class="pat-banner-avatar-img staff-banner-avatar-img">
                <?php else: ?>
                    <div class="pat-banner-avatar-placeholder staff-banner-avatar-placeholder">
                        <?= htmlspecialchars($staffInitials, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="min-width: 0; flex: 1;">
                <div class="pat-banner-record staff-banner-record">
                    <h2 class="pat-banner-title staff-banner-title">Welcome, <?= htmlspecialchars($staffFirstName, ENT_QUOTES, 'UTF-8') ?>!</h2>
                    <p class="pat-banner-welcome staff-banner-welcome">
                        Ready to manage today's clinic flow. Let's keep everything running smoothly.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
elseif ($role === 'administrator'):
    $adminProfile = is_array($adminProfile ?? null) ? $adminProfile : [];
    $adminName = trim(implode(' ', array_filter([
        $adminProfile['first_name'] ?? '',
        $adminProfile['middle_name'] ?? '',
        $adminProfile['last_name'] ?? '',
        $adminProfile['suffix'] ?? '',
    ], static fn ($part): bool => trim((string) $part) !== '')));
    if ($adminName === '') {
        $adminName = (string) Session::get('username', 'Administrator');
    }
    $adminFirstName = trim((string) ($adminProfile['first_name'] ?? '')) ?: $adminName;
    $adminInitials = '';
    foreach (array_filter([
        trim((string) ($adminProfile['first_name'] ?? '')),
        trim((string) ($adminProfile['last_name'] ?? '')),
    ]) as $namePart) {
        $adminInitials .= mb_strtoupper(mb_substr($namePart, 0, 1));
    }
    if ($adminInitials === '') {
        $adminInitials = mb_strtoupper(mb_substr($adminName, 0, 1));
    }
?>
<div class="pat-banner-card admin-banner-card" role="region" aria-label="Administrator dashboard header">
    <div class="pat-banner-inner">

        <div class="pat-banner-left admin-banner-left">
            <div class="pat-banner-avatar-col admin-avatar-wrap">
                <div class="pat-banner-avatar-placeholder admin-banner-avatar-placeholder">
                    <?= htmlspecialchars($adminInitials !== '' ? $adminInitials : 'A', ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>

            <div style="min-width: 0; flex: 1;">
                <div class="pat-banner-record admin-banner-record">
                    <h2 class="pat-banner-title admin-banner-title">Welcome, <?= htmlspecialchars($adminFirstName, ENT_QUOTES, 'UTF-8') ?>!</h2>
                    <p class="pat-banner-welcome admin-banner-welcome">
                        Here's your clinic administration overview. Everything running smoothly today.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
