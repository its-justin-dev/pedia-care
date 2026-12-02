<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = strtolower((string) ($role ?? 'patient'));
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<?php if ($role === 'patient'): ?>
    <?php
    $latestVitalSigns = is_array($patient['latest_vital_signs'] ?? null) ? $patient['latest_vital_signs'] : null;
    ?>
    <section class="profile-section" aria-labelledby="profileHealthTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon profile-section-icon-health"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></span>
            <div>
                <h2 id="profileHealthTitle">Health profile</h2>
                <p>Clinic-recorded measurements and basic patient details.</p>
            </div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Blood type</span><strong><?= $escape($patient['blood_type'] ?? 'Unknown') ?></strong></div>
            <div class="profile-data-item"><span>Birth time</span><strong><?= !empty($patient['birth_time']) ? $escape(date('g:i A', strtotime((string) $patient['birth_time']))) : 'Not recorded' ?></strong></div>
        </div>

        <div class="profile-vitals-heading">
            <h3>Latest vital signs</h3>
            <span><i class="bi bi-lock-fill" aria-hidden="true"></i> Recorded by clinic staff</span>
        </div>
        <?php if ($latestVitalSigns === null): ?>
            <p class="profile-vitals-empty">No vital signs have been recorded yet.</p>
        <?php else: ?>
            <?php
            $vitalMeasurements = [
                'Temperature' => isset($latestVitalSigns['temperature_c']) ? $latestVitalSigns['temperature_c'] . ' °C' : null,
                'Pulse' => isset($latestVitalSigns['pulse_rate_bpm']) ? $latestVitalSigns['pulse_rate_bpm'] . ' bpm' : null,
                'Respiratory rate' => isset($latestVitalSigns['respiratory_rate_per_min']) ? $latestVitalSigns['respiratory_rate_per_min'] . ' /min' : null,
                'Blood pressure' => isset($latestVitalSigns['systolic_bp_mmhg'], $latestVitalSigns['diastolic_bp_mmhg'])
                    ? $latestVitalSigns['systolic_bp_mmhg'] . '/' . $latestVitalSigns['diastolic_bp_mmhg'] . ' mmHg'
                    : null,
                'Oxygen saturation' => isset($latestVitalSigns['oxygen_saturation_pct']) ? $latestVitalSigns['oxygen_saturation_pct'] . '%' : null,
                'Weight' => isset($latestVitalSigns['weight_kg']) ? $latestVitalSigns['weight_kg'] . ' kg' : null,
                'Height' => isset($latestVitalSigns['height_cm']) ? $latestVitalSigns['height_cm'] . ' cm' : null,
            ];
            ?>
            <div class="profile-data-grid profile-vitals-grid">
                <?php foreach ($vitalMeasurements as $label => $value): ?>
                    <?php if ($value !== null): ?>
                        <div class="profile-data-item"><span><?= $escape($label) ?></span><strong><?= $escape($value) ?></strong></div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!empty($latestVitalSigns['measured_at'])): ?>
                    <div class="profile-data-item"><span>Measured</span><strong><?= $escape(date('M j, Y g:i A', strtotime((string) $latestVitalSigns['measured_at']))) ?></strong></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($role === 'pediatrician'): ?>
    <section class="profile-section" aria-labelledby="profileCredentialsTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon profile-section-icon-health"><i class="bi bi-patch-check-fill" aria-hidden="true"></i></span>
            <div><h2 id="profileCredentialsTitle">Professional credentials</h2><p>Specialty, licenses, affiliations, and professional background.</p></div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Specialty</span><strong><?= $escape($doctor['specialty'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Subspecialty</span><strong><?= $escape($doctor['subspecialty'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>PRC license number</span><strong><?= $escape($doctor['prc_license_number'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>PRC license expiry</span><strong><?= !empty($doctor['prc_license_expiry']) ? $escape(date('F j, Y', strtotime((string) $doctor['prc_license_expiry']))) : 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>PTR number</span><strong><?= $escape($doctor['ptr_number'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>PhilHealth accreditation</span><strong><?= $escape($doctor['philhealth_accreditation_no'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Hospital affiliation</span><strong><?= $escape($doctor['hospital_affiliation'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Years of experience</span><strong><?= isset($doctor['years_experience']) && $doctor['years_experience'] !== null ? $escape($doctor['years_experience']) . ' years' : 'Not provided' ?></strong></div>
            <div class="profile-data-item profile-data-wide"><span>Education</span><strong><?= $escape($doctor['education'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item profile-data-wide"><span>Board certifications</span><strong><?= $escape($doctor['board_certifications'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
            <div class="profile-data-item profile-data-wide"><span>Professional biography</span><strong><?= $escape($doctor['biography'] ?? 'Not provided') ?: 'Not provided' ?></strong></div>
        </div>
    </section>

<?php elseif ($role === 'staff'): ?>
    <?php $staffCode = trim((string) ($staff['staff_code'] ?? '')); ?>
    <section class="profile-section" aria-labelledby="staffEmploymentTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon profile-section-icon-health"><i class="bi bi-briefcase-fill" aria-hidden="true"></i></span>
            <div><h2 id="staffEmploymentTitle">Employment information</h2><p>Role and work details maintained by the clinic.</p></div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Staff code</span><strong><?= $escape($staffCode !== '' ? $staffCode : 'Not assigned') ?></strong></div>
            <div class="profile-data-item"><span>Job title</span><strong><?= $escape($staff['job_title'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Department</span><strong><?= $escape($staff['department'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Employment type</span><strong><?= $escape($staff['employment_type'] ?? 'Not provided') ?></strong></div>
            <div class="profile-data-item"><span>Hire date</span><strong><?= !empty($staff['hire_date']) ? $escape(date('F j, Y', strtotime((string) $staff['hire_date']))) : 'Not provided' ?></strong></div>
            <div class="profile-data-item"><span>Staff status</span><strong><?= $escape($staff['status'] ?? 'Active') ?></strong></div>
        </div>
    </section>

<?php elseif ($role === 'administrator'): ?>
    <?php
    $adminProfileData = is_array($admin ?? null) ? $admin : [];
    $adminCode = trim((string) ($adminProfileData['admin_code'] ?? ''));
    ?>
    <section class="profile-section" aria-labelledby="adminAccessTitle">
        <div class="profile-section-heading">
            <span class="profile-section-icon profile-section-icon-health"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
            <div><h2 id="adminAccessTitle">Administrative access</h2><p>Your administrator code and account standing maintained by the clinic system.</p></div>
        </div>
        <div class="profile-data-grid">
            <div class="profile-data-item"><span>Administrator code</span><strong><?= $escape($adminCode !== '' ? $adminCode : 'Not assigned') ?></strong></div>
            <div class="profile-data-item"><span>Portal role</span><strong><?= $escape($account['role'] ?? 'Administrator') ?></strong></div>
            <div class="profile-data-item"><span>Account status</span><strong><?= $escape($account['status'] ?? 'Active') ?></strong></div>
            <div class="profile-data-item"><span>Administrator status</span><strong><?= $escape($adminProfileData['status'] ?? 'Active') ?></strong></div>
        </div>
    </section>
<?php endif; ?>
