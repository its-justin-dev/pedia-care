<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = strtolower((string) ($role ?? 'patient'));
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<?php if ($role === 'patient'): ?>
    <section class="profile-section" aria-labelledby="profileDetailsTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon"><i class="bi bi-person-lines-fill" aria-hidden="true"></i></span>
            <div>
                <h2 id="profileDetailsTitle">Personal information</h2>
                <p>Core identity and contact details for this patient.</p>
            </div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Full name</span><strong><?= $escape($patientName) ?></strong></div>
            <div class="profile-data-item"><span>Date of birth</span><strong><?= !empty($patient['birth_date']) ? $escape(date('F j, Y', strtotime((string) $patient['birth_date']))) : 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Sex</span><strong><?= $escape($patient['sex'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Patient contact</span><strong><?= $escape($patient['contact_number'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item profile-data-wide"><span>Home address</span><strong><?= $escape($patient['address'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>PhilHealth number</span><strong><?= $escape($patient['philhealth_no'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
        </div>
    </section>

<?php elseif ($role === 'pediatrician'): ?>
    <section class="profile-section" aria-labelledby="profilePersonalTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon"><i class="bi bi-person-lines-fill" aria-hidden="true"></i></span>
            <div>
                <h2 id="profilePersonalTitle">Personal information</h2>
                <p>Your identity and contact information on file.</p>
            </div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Full name</span><strong><?= $escape($doctorName) ?></strong></div>
            <div class="profile-data-item"><span>Date of birth</span><strong><?= $birthDateTimestamp !== false ? $escape(date('F j, Y', (int) $birthDateTimestamp)) : 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Sex</span><strong><?= $escape($doctor['sex'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Contact number</span><strong><?= $escape($doctor['contact_number'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Email address</span><strong><?= $escape($doctor['email'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item profile-data-wide"><span>Clinic address</span><strong><?= $escape($doctor['clinic_address'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
        </div>
    </section>

<?php elseif ($role === 'staff'): ?>
    <section class="profile-section" aria-labelledby="staffPersonalTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon"><i class="bi bi-person-lines-fill" aria-hidden="true"></i></span>
            <div>
                <h2 id="staffPersonalTitle">Personal information</h2>
                <p>Your identity and contact details on file.</p>
            </div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Full name</span><strong><?= $escape($staffName) ?></strong></div>
            <div class="profile-data-item"><span>Date of birth</span><strong><?= $birthDateTimestamp !== false ? $escape(date('F j, Y', (int) $birthDateTimestamp)) : 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Age</span><strong><?= $escape($ageLabel) ?></strong></div>
            <div class="profile-data-item"><span>Sex</span><strong><?= $escape($staff['sex'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Contact number</span><strong><?= $escape($staff['contact_number'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Email address</span><strong><?= $escape($staff['email'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item profile-data-wide"><span>Residential address</span><strong><?= $escape(!empty($fullAddress) ? $fullAddress : 'Not provided') ?></strong></div>
        </div>
    </section>

<?php elseif ($role === 'administrator'): ?>
    <?php $adminProfileData = is_array($admin ?? null) ? $admin : []; ?>
    <section class="profile-section" aria-labelledby="adminPersonalTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon"><i class="bi bi-person-lines-fill" aria-hidden="true"></i></span>
            <div>
                <h2 id="adminPersonalTitle">Personal information</h2>
                <p>Your identity and contact details on file.</p>
            </div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Full name</span><strong><?= $escape($adminName) ?></strong></div>
            <div class="profile-data-item"><span>Contact number</span><strong><?= $escape($adminProfileData['contact_number'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Email address</span><strong><?= $escape($adminProfileData['email'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Administrator status</span><strong><?= $escape($adminProfileData['status'] ?? 'Active') ?></strong></div>
        </div>
    </section>
<?php endif; ?>
