<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Csrf;

ComponentAccessMiddleware::handle(__DIR__);

$today = date('Y-m-d');
$earliest = date('Y-m-d', strtotime('-120 years'));

$v = static function(string $key) use ($formData): string {
    return htmlspecialchars((string) ($formData[$key] ?? ''));
};
?>

<form method="POST" action="" enctype="multipart/form-data" autocomplete="on" id="patientRegisterForm" novalidate>
    <?= Csrf::field() ?>

    <div class="reg-card reg-phase-step active" id="phaseStep1">
        <div class="reg-card-header">
            <div class="reg-card-header-inner">
                <span class="reg-step-circle">1</span>
                <div>
                    <h3 class="reg-card-title">User Account Credentials</h3>
                    <p class="reg-card-subtitle">Set up your portal login credentials to access appointments and patient records</p>
                </div>
            </div>
        </div>
        <div class="reg-card-body">
            <div class="reg-form-grid">
                <div class="usr-form-group reg-full">
                    <label class="usr-form-label" for="username">Username <span class="usr-req">(required)</span></label>
                    <div class="reg-input-wrap">
                        <i class="bi bi-person reg-field-icon"></i>
                        <input type="text" id="username" name="username" class="reg-input" minlength="3" maxlength="50" required autocomplete="username" placeholder="Choose a username (min 3 chars)" value="<?= $v('username') ?>">
                    </div>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="password">Password <span class="usr-req">(required)</span></label>
                    <div class="reg-input-wrap">
                        <i class="bi bi-lock reg-field-icon"></i>
                        <input type="password" id="password" name="password" class="reg-input" minlength="6" required autocomplete="new-password" placeholder="At least 6 characters">
                        <button type="button" class="reg-toggle-pw" onclick="togglePasswordVisibility('password', this)" title="Show/Hide Password" tabindex="-1">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="reg-pw-meter" id="pwMeter">
                        <span id="pwText">Min 6 characters</span>
                        <div class="reg-meter-track"><span id="pwBar"></span></div>
                    </div>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="password_confirm">Confirm Password <span class="usr-req">(required)</span></label>
                    <div class="reg-input-wrap">
                        <i class="bi bi-shield-check reg-field-icon"></i>
                        <input type="password" id="password_confirm" name="password_confirm" class="reg-input" minlength="6" required autocomplete="new-password" placeholder="Re-type your password">
                        <button type="button" class="reg-toggle-pw" onclick="togglePasswordVisibility('password_confirm', this)" title="Show/Hide Password" tabindex="-1">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <span id="pwMatchError" class="reg-field-error" style="display: none;">Passwords do not match.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="reg-card reg-phase-step" id="phaseStep2">
        <div class="reg-card-header">
            <div class="reg-card-header-inner">
                <span class="reg-step-circle">2</span>
                <div>
                    <h3 class="reg-card-title">Patient (Child) Information</h3>
                    <p class="reg-card-subtitle">Demographic and medical identification of the child receiving pediatric care</p>
                </div>
            </div>
        </div>
        <div class="reg-card-body">
            <div class="reg-form-grid">

                <div class="usr-form-group reg-full">
                    <div class="reg-avatar-upload-card">
                        <div class="reg-avatar-preview-wrap">
                            <img id="photoPreviewImg" src="" alt="Child Photo Preview" class="reg-avatar-img" style="display: none;">
                            <div id="photoPlaceholder" class="reg-avatar-placeholder">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        </div>
                        <div class="reg-avatar-meta">
                            <label class="usr-form-label mb-1" for="photo">Child Profile Photo <span class="usr-req">(required)</span></label>
                            <p class="reg-avatar-subtext">Upload a clear photo of the child for clinical identification.</p>
                            <div class="reg-avatar-actions">
                                <label for="photo" class="reg-upload-btn">
                                    <i class="bi bi-camera-fill"></i> Choose Photo
                                </label>
                                <span id="photoFileName" class="reg-avatar-filename">No file chosen (PNG, JPG, Max 5MB)</span>
                            </div>
                            <input type="file" id="photo" name="photo" accept="image/png, image/jpeg, image/jpg, image/webp" onchange="previewPatientPhoto(this)" required style="position: absolute; opacity: 0; width: 0.1px; height: 0.1px; overflow: hidden; z-index: -1;">
                        </div>
                    </div>
                </div>

                <div class="reg-form-section-divider">
                    <span><i class="bi bi-person-vcard text-primary"></i> Child Demographics &amp; Identification</span>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="first_name">Child First Name <span class="usr-req">(required)</span></label>
                    <input type="text" id="first_name" name="first_name" class="reg-input" maxlength="50" required placeholder="First name" value="<?= $v('first_name') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="middle_name">Child Middle Name <span class="reg-opt">(optional)</span></label>
                    <input type="text" id="middle_name" name="middle_name" class="reg-input" maxlength="50" placeholder="Middle name" value="<?= $v('middle_name') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="last_name">Child Last Name <span class="usr-req">(required)</span></label>
                    <input type="text" id="last_name" name="last_name" class="reg-input" maxlength="50" required placeholder="Last name" value="<?= $v('last_name') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="birth_date">Date of Birth <span class="usr-req">(required)</span></label>
                    <input type="date" id="birth_date" name="birth_date" class="reg-input" min="<?= $earliest ?>" max="<?= $today ?>" required value="<?= $v('birth_date') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="birth_time">Time of Birth <span class="reg-opt">(optional)</span></label>
                    <input type="time" id="birth_time" name="birth_time" class="reg-input" value="<?= $v('birth_time') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="sex">Biological Sex <span class="usr-req">(required)</span></label>
                    <select id="sex" name="sex" class="reg-select" required>
                        <option value="">-- Select Sex --</option>
                        <option value="Male" <?= ($formData['sex'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($formData['sex'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="blood_type">Blood Type <span class="reg-opt">(optional)</span></label>
                    <?php
                        $bloodTypes = ['Unknown', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                        $curBlood = (string) ($formData['blood_type'] ?? 'Unknown');
                    ?>
                    <select id="blood_type" name="blood_type" class="reg-select">
                        <?php foreach ($bloodTypes as $bt): ?>
                            <option value="<?= $bt ?>" <?= $curBlood === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="contact_number">Patient Contact Number <span class="reg-opt">(optional)</span></label>
                    <input type="tel" id="contact_number" name="contact_number" class="reg-input" maxlength="11" pattern="[0-9]{11}" placeholder="09xxxxxxxxx" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)" value="<?= $v('contact_number') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="philhealth_no">PhilHealth Identification No. <span class="reg-opt">(optional)</span></label>
                    <input type="text" id="philhealth_no" name="philhealth_no" class="reg-input" maxlength="20" placeholder="xx-xxxxxxxxx-x" value="<?= $v('philhealth_no') ?>">
                </div>

                <div class="usr-form-group reg-full">
                    <label class="usr-form-label" for="address">Residential Address <span class="usr-req">(required)</span></label>
                    <textarea id="address" name="address" class="reg-textarea" rows="2" maxlength="255" required placeholder="House/Street, Barangay, Municipality/City"><?= $v('address') ?></textarea>
                </div>

            </div>
        </div>
    </div>

    <div class="reg-card reg-phase-step" id="phaseStep3">
        <div class="reg-card-header">
            <div class="reg-card-header-inner">
                <span class="reg-step-circle">3</span>
                <div>
                    <h3 class="reg-card-title">Parent / Legal Guardian Information</h3>
                    <p class="reg-card-subtitle">Primary legal representative responsible for medical consent and clinic visits</p>
                </div>
            </div>
        </div>
        <div class="reg-card-body">
            <div class="reg-form-grid">
                <div class="usr-form-group">
                    <label class="usr-form-label" for="guardian_first_name">Guardian First Name <span class="usr-req">(required)</span></label>
                    <input type="text" id="guardian_first_name" name="guardian_first_name" class="reg-input" maxlength="50" required placeholder="Guardian first name" value="<?= $v('guardian_first_name') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="guardian_middle_name">Guardian Middle Name <span class="reg-opt">(optional)</span></label>
                    <input type="text" id="guardian_middle_name" name="guardian_middle_name" class="reg-input" maxlength="50" placeholder="Guardian middle name" value="<?= $v('guardian_middle_name') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="guardian_last_name">Guardian Last Name <span class="usr-req">(required)</span></label>
                    <input type="text" id="guardian_last_name" name="guardian_last_name" class="reg-input" maxlength="50" required placeholder="Guardian last name" value="<?= $v('guardian_last_name') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="relationship">Relationship to Patient <span class="usr-req">(required)</span></label>
                    <?php
                        $relationships = ['Mother', 'Father', 'Legal Guardian', 'Grandmother', 'Grandfather', 'Aunt', 'Other'];
                        $curRel = (string) ($formData['relationship'] ?? '');
                    ?>
                    <select id="relationship" name="relationship" class="reg-select" required>
                        <option value="">-- Select Relationship --</option>
                        <?php foreach ($relationships as $r): ?>
                            <option value="<?= $r ?>" <?= $curRel === $r ? 'selected' : '' ?>><?= $r ?></option>
                        <?php endforeach; ?>
                        <?php if ($curRel !== '' && !in_array($curRel, $relationships, true)): ?>
                            <option value="<?= htmlspecialchars($curRel) ?>" selected><?= htmlspecialchars($curRel) ?></option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="guardian_contact">Guardian Contact Number <span class="usr-req">(required)</span></label>
                    <input type="tel" id="guardian_contact" name="guardian_contact" class="reg-input" maxlength="11" pattern="[0-9]{11}" required placeholder="09xxxxxxxxx" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)" value="<?= $v('guardian_contact') ?>">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="guardian_email">Email Address <span class="reg-opt">(optional)</span></label>
                    <input type="email" id="guardian_email" name="guardian_email" class="reg-input" maxlength="100" placeholder="guardian@example.com" value="<?= $v('guardian_email') ?>">
                </div>

                <div class="usr-form-group reg-full">
                    <label class="usr-form-label" for="guardian_address">Guardian Address <span class="reg-opt">(optional)</span></label>
                    <textarea id="guardian_address" name="guardian_address" class="reg-textarea" rows="2" maxlength="255" placeholder="House/Street, Barangay, Municipality/City"><?= $v('guardian_address') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="reg-card reg-phase-step" id="phaseStep4">
        <div class="reg-card-header">
            <div class="reg-card-header-inner">
                <span class="reg-step-circle">4</span>
                <div>
                    <h3 class="reg-card-title">Review &amp; Confirm Registration</h3>
                    <p class="reg-card-subtitle">Verify your submitted information before creating your clinic portal account</p>
                </div>
            </div>
        </div>
        <div class="reg-card-body">
            <div class="reg-review-section">
                <div class="reg-review-heading">
                    <span><i class="bi bi-person-badge me-2 text-primary"></i> Account Credentials</span>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" onclick="goToStep(1)">Edit</button>
                </div>
                <div class="reg-review-grid">
                    <div class="reg-review-item">
                        <span class="reg-review-label">Username</span>
                        <span class="reg-review-val" id="revUsername">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Account Security</span>
                        <span class="reg-review-val text-success"><i class="bi bi-shield-check"></i> Password Verified</span>
                    </div>
                </div>
            </div>

            <div class="reg-review-section">
                <div class="reg-review-heading">
                    <span><i class="bi bi-heart-pulse me-2 text-primary"></i> Patient (Child) Information</span>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" onclick="goToStep(2)">Edit</button>
                </div>
                <div class="reg-review-grid">
                    <div class="reg-review-item">
                        <span class="reg-review-label">Full Name</span>
                        <span class="reg-review-val" id="revPatientName">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Date of Birth &amp; Sex</span>
                        <span class="reg-review-val" id="revPatientBirthSex">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Blood Type &amp; PhilHealth</span>
                        <span class="reg-review-val" id="revPatientBloodPhilhealth">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Contact / Address</span>
                        <span class="reg-review-val" id="revPatientContactAddress">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Profile Photo</span>
                        <span class="reg-review-val" id="revPhotoStatus">Uploaded</span>
                    </div>
                </div>
            </div>

            <div class="reg-review-section mb-0">
                <div class="reg-review-heading">
                    <span><i class="bi bi-people me-2 text-primary"></i> Parent / Guardian Details</span>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" onclick="goToStep(3)">Edit</button>
                </div>
                <div class="reg-review-grid">
                    <div class="reg-review-item">
                        <span class="reg-review-label">Guardian Name</span>
                        <span class="reg-review-val" id="revGuardianName">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Relationship</span>
                        <span class="reg-review-val" id="revRelationship">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Contact Number</span>
                        <span class="reg-review-val" id="revGuardianContact">-</span>
                    </div>
                    <div class="reg-review-item">
                        <span class="reg-review-label">Email</span>
                        <span class="reg-review-val" id="revGuardianEmail">-</span>
                    </div>
                    <div class="reg-review-item reg-full">
                        <span class="reg-review-label">Guardian Address</span>
                        <span class="reg-review-val" id="revGuardianAddress">-</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="reg-footer-actions">
        <div>
            <button type="button" id="regPrevBtn" class="usr-btn-secondary" style="display: none; height: 44px; padding: 0 20px; align-items: center; gap: 8px;">
                <i class="bi bi-arrow-left"></i>
                <span>Back</span>
            </button>
            <a href="<?= \PediaCare\Core\Router::url('/signin') ?>" id="regSignInLink" class="usr-btn-secondary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Already registered? Sign In</span>
            </a>
        </div>

        <div class="reg-buttons-group">
            <button type="button" id="regNextBtn" class="usr-btn-primary" style="height: 44px; padding: 0 24px; display: inline-flex; align-items: center; gap: 8px;">
                <span>Next</span>
                <i class="bi bi-arrow-right"></i>
            </button>
            <button type="submit" id="regSubmitBtn" class="usr-btn-primary" style="display: none; height: 44px; padding: 0 24px; align-items: center; gap: 8px;">
                <i class="bi bi-check2-circle"></i>
                <span>Register</span>
            </button>
        </div>
    </div>
</form>
