<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = strtolower((string) ($role ?? 'patient'));
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<?php if ($role === 'patient'): ?>
    <section class="profile-section" aria-labelledby="profileGuardianTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon profile-section-icon-guardian"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
            <div>
                <h2 id="profileGuardianTitle">Parent / guardian</h2>
                <p>Primary contact information for the patient's guardian.</p>
            </div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Full name</span><strong><?= $escape(trim(implode(' ', array_filter([$patient['guardian_first_name'] ?? '', $patient['guardian_middle_name'] ?? '', $patient['guardian_last_name'] ?? '']))) ?: 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Relationship</span><strong><?= $escape($patient['guardian_relationship'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Primary phone</span><strong><?= $escape($patient['guardian_contact'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Email</span><strong><?= $escape($patient['guardian_email'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item profile-data-wide"><span>Guardian address</span><strong><?= $escape($patient['guardian_address'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
        </div>
        <p class="profile-shared-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Updates to guardian details may also appear on other patient records linked to this guardian.</p>
    </section>

<?php elseif ($role === 'staff'): ?>
    <section class="profile-section" aria-labelledby="staffEmergencyTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon profile-section-icon-guardian"><i class="bi bi-person-hearts" aria-hidden="true"></i></span>
            <div><h2 id="staffEmergencyTitle">Emergency contact</h2><p>Person to contact if an emergency occurs while you are at work.</p></div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Full name</span><strong><?= $escape($staff['emergency_contact_name'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Relationship</span><strong><?= $escape($staff['emergency_contact_relationship'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Phone number</span><strong><?= $escape($staff['emergency_contact_number'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
        </div>
    </section>
<?php endif; ?>
