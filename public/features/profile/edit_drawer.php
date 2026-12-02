<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Csrf;
use PediaCare\Core\Router;
use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = strtolower((string) ($role ?? 'patient'));
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<?php if ($role === 'patient'): ?>
    <?php
    $formValue = static function (string $field, string $patientField = '') use ($formValues, $patient, $escape): string {
        $sourceField = $patientField !== '' ? $patientField : $field;
        $value = array_key_exists($field, $formValues) ? $formValues[$field] : ($patient[$sourceField] ?? '');
        return $escape($value);
    };
    $checked = static function (string $field, string $patientField) use ($formValues, $patient): string {
        $value = isset($formValues['action'])
            ? isset($formValues[$field])
            : !empty($patient[$patientField]);
        return $value ? ' checked' : '';
    };
    $usernameValue = array_key_exists('username', $formValues)
        ? $escape($formValues['username'])
        : $escape($account['username'] ?? '');
    ?>
    <form id="patientProfileEditForm" class="profile-drawer-form" method="post" action="<?= Router::url('/patient/profile') ?>" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="profile-drawer-body">
            <p class="profile-form-intro">Update your contact details, guardian information, and portal account settings. Core medical and identity fields are managed by clinic staff.</p>

            <section class="profile-form-section" aria-labelledby="editContactTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-person-lines-fill" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="editContactTitle">Contact information</h3>
                        <p>Keep your phone and residential address up to date</p>
                    </div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Patient contact number <span class="reg-opt">(optional)</span></span>
                        <input name="contact_number" value="<?= $formValue('contact_number') ?>" autocomplete="tel" placeholder="e.g. 09171234567">
                    </label>
                    <label class="profile-form-field profile-form-field-wide">
                        <span>Home address <span class="reg-opt">(optional)</span></span>
                        <input name="address" value="<?= $formValue('address') ?>" autocomplete="street-address" placeholder="Barangay, City, Province">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editGuardianTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="editGuardianTitle">Parent / guardian details</h3>
                        <p>Shared contact and work information for your primary guardian</p>
                    </div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Primary contact number <span class="reg-opt">(optional)</span></span>
                        <input name="guardian_contact_number" value="<?= $formValue('guardian_contact_number', 'guardian_contact') ?>" autocomplete="tel" placeholder="e.g. 09171234567">
                    </label>
                    <label class="profile-form-field">
                        <span>Email address <span class="reg-opt">(optional)</span></span>
                        <input type="email" name="guardian_email" value="<?= $formValue('guardian_email') ?>" autocomplete="email">
                    </label>
                    <label class="profile-form-field profile-form-field-wide">
                        <span>Guardian address <span class="reg-opt">(optional)</span></span>
                        <input name="guardian_address" value="<?= $formValue('guardian_address') ?>" autocomplete="street-address">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editAccessTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="editAccessTitle">Portal access</h3>
                        <p>Manage the username and password used to access this patient profile</p>
                    </div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Username <span class="usr-req">(required)</span></span>
                        <input name="username" value="<?= $usernameValue ?>" autocomplete="username" minlength="3" maxlength="50" required>
                    </label>
                    <label class="profile-form-field">
                        <span>New password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="new_password" autocomplete="new-password" minlength="6" placeholder="Leave blank to keep current">
                    </label>
                    <label class="profile-form-field">
                        <span>Confirm password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="confirm_password" autocomplete="new-password" minlength="6" placeholder="Repeat new password">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editPhotoTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-camera-fill" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="editPhotoTitle">Patient photo</h3>
                        <p>Upload a clear, recent photo of your child for clinic records</p>
                    </div>
                </div>
                <div class="profile-photo-manager">
                    <div class="profile-photo-preview-wrap">
                        <?php if ($patientPhotoUrl !== ''): ?>
                            <img class="profile-photo-preview" src="<?= $escape($patientPhotoUrl) ?>" alt="Current patient photo">
                            <span class="profile-photo-placeholder" aria-hidden="true" hidden>No photo</span>
                        <?php else: ?>
                            <img class="profile-photo-preview" src="" alt="Current patient photo" hidden>
                            <span class="profile-photo-placeholder" aria-hidden="true">No photo</span>
                        <?php endif; ?>
                    </div>
                    <div class="profile-photo-controls">
                        <label class="profile-photo-upload-btn">
                            <i class="bi bi-cloud-arrow-up-fill" aria-hidden="true"></i>
                            <span>Choose new photo</span>
                            <input class="profile-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <p class="profile-photo-help">JPG, PNG, WEBP, or GIF up to 5 MB.</p>
                        <span class="profile-photo-filename"><?= $patientPhotoUrl !== '' ? 'Current photo' : 'No photo selected' ?></span>
                        <p class="profile-photo-error" hidden></p>
                    </div>
                </div>
            </section>
        </div>

        <footer class="profile-drawer-footer">
            <button type="submit" class="usr-btn-primary">Save changes</button>
            <button type="button" class="usr-btn-secondary" onclick="closeDrawer('patientProfileDrawer')">Close</button>
        </footer>
    </form>

<?php elseif ($role === 'pediatrician'): ?>
    <?php
    $formValue = static function (string $field) use ($formValues, $doctor, $escape): string {
        $value = array_key_exists($field, $formValues) ? $formValues[$field] : ($doctor[$field] ?? '');
        return $escape(is_scalar($value) ? $value : '');
    };
    $usernameValue = array_key_exists('username', $formValues)
        ? $escape(is_scalar($formValues['username']) ? $formValues['username'] : '')
        : $escape($account['username'] ?? '');
    ?>
    <form id="pediatricianProfileEditForm" class="profile-drawer-form" method="post" action="<?= Router::url('/pediatrician/profile') ?>" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="profile-drawer-body">
            <p class="profile-form-intro">Update your personal, professional, and portal access information.</p>

            <section class="profile-form-section" aria-labelledby="editPersonalTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-person-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editPersonalTitle">Personal information</h3><p>Your identity, contact details, and profile photo</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>First name <span class="usr-req">(required)</span></span>
                        <input name="first_name" value="<?= $formValue('first_name') ?>" maxlength="50" autocomplete="given-name" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Middle name <span class="reg-opt">(optional)</span></span>
                        <input name="middle_name" value="<?= $formValue('middle_name') ?>" maxlength="50" autocomplete="additional-name">
                    </label>
                    <label class="profile-form-field">
                        <span>Last name <span class="usr-req">(required)</span></span>
                        <input name="last_name" value="<?= $formValue('last_name') ?>" maxlength="50" autocomplete="family-name" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Name suffix <span class="reg-opt">(optional)</span></span>
                        <input name="suffix" value="<?= $formValue('suffix') ?>" maxlength="20" placeholder="e.g. Jr., III">
                    </label>
                    <label class="profile-form-field">
                        <span>Date of birth <span class="reg-opt">(optional)</span></span>
                        <input type="date" name="date_of_birth" value="<?= $formValue('date_of_birth') ?>">
                    </label>
                    <label class="profile-form-field">
                        <span>Sex <span class="reg-opt">(optional)</span></span>
                        <select name="sex">
                            <option value="">Not provided</option>
                            <?php foreach (['Male', 'Female', 'Other'] as $option): ?>
                                <option value="<?= $escape($option) ?>" <?= $formValue('sex') === $option ? 'selected' : '' ?>><?= $escape($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="profile-form-field">
                        <span>Contact number <span class="reg-opt">(optional)</span></span>
                        <input type="tel" name="contact_number" value="<?= $formValue('contact_number') ?>" maxlength="20" autocomplete="tel">
                    </label>
                    <label class="profile-form-field">
                        <span>Email address <span class="reg-opt">(optional)</span></span>
                        <input type="email" name="email" value="<?= $formValue('email') ?>" maxlength="100" autocomplete="email">
                    </label>
                    <label class="profile-form-field profile-form-field-wide">
                        <span>Clinic address <span class="reg-opt">(optional)</span></span>
                        <input name="clinic_address" value="<?= $formValue('clinic_address') ?>" maxlength="255">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editDoctorCredentialsTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-patch-check-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editDoctorCredentialsTitle">Professional credentials</h3><p>Specialty, licenses, and hospital appointments</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Doctor code <span class="reg-opt">(optional)</span></span>
                        <input name="doctor_code" value="<?= $formValue('doctor_code') ?>" maxlength="50" placeholder="e.g. DOC-0001">
                    </label>
                    <label class="profile-form-field">
                        <span>Specialty <span class="usr-req">(required)</span></span>
                        <input name="specialty" value="<?= $formValue('specialty') ?>" maxlength="100" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Subspecialty <span class="reg-opt">(optional)</span></span>
                        <input name="subspecialty" value="<?= $formValue('subspecialty') ?>" maxlength="100">
                    </label>
                    <label class="profile-form-field">
                        <span>PRC license number <span class="usr-req">(required)</span></span>
                        <input name="prc_license_number" value="<?= $formValue('prc_license_number') ?>" maxlength="50" required>
                    </label>
                    <label class="profile-form-field">
                        <span>PRC license expiry <span class="reg-opt">(optional)</span></span>
                        <input type="date" name="prc_license_expiry" value="<?= $formValue('prc_license_expiry') ?>">
                    </label>
                    <label class="profile-form-field">
                        <span>PTR number <span class="reg-opt">(optional)</span></span>
                        <input name="ptr_number" value="<?= $formValue('ptr_number') ?>" maxlength="50">
                    </label>
                    <label class="profile-form-field">
                        <span>PhilHealth accreditation number <span class="reg-opt">(optional)</span></span>
                        <input name="philhealth_accreditation_no" value="<?= $formValue('philhealth_accreditation_no') ?>" maxlength="50">
                    </label>
                    <label class="profile-form-field">
                        <span>Hospital affiliation <span class="reg-opt">(optional)</span></span>
                        <input name="hospital_affiliation" value="<?= $formValue('hospital_affiliation') ?>" maxlength="150">
                    </label>
                    <label class="profile-form-field">
                        <span>Years of experience <span class="reg-opt">(optional)</span></span>
                        <input type="number" min="0" max="80" name="years_experience" value="<?= $formValue('years_experience') ?>">
                    </label>
                    <label class="profile-form-field">
                        <span>Consultation fee (PHP) <span class="reg-opt">(optional)</span></span>
                        <input type="number" step="0.01" min="0" name="consultation_fee" value="<?= $formValue('consultation_fee') ?>">
                    </label>
                    <label class="profile-form-field">
                        <span>Status</span>
                        <select name="status">
                            <?php foreach (['Active', 'Inactive', 'On Leave'] as $option): ?>
                                <option value="<?= $escape($option) ?>" <?= $formValue('status') === $option ? 'selected' : '' ?>><?= $escape($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="profile-form-field profile-form-field-wide">
                        <span>Education <span class="reg-opt">(optional)</span></span>
                        <textarea name="education" rows="2"><?= $formValue('education') ?></textarea>
                    </label>
                    <label class="profile-form-field profile-form-field-wide">
                        <span>Board certifications <span class="reg-opt">(optional)</span></span>
                        <textarea name="board_certifications" rows="2"><?= $formValue('board_certifications') ?></textarea>
                    </label>
                    <label class="profile-form-field profile-form-field-wide">
                        <span>Professional biography <span class="reg-opt">(optional)</span></span>
                        <textarea name="biography" rows="3"><?= $formValue('biography') ?></textarea>
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editAccessTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editAccessTitle">Portal access</h3><p>Username and password credentials</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Username <span class="usr-req">(required)</span></span>
                        <input name="username" value="<?= $usernameValue ?>" autocomplete="username" minlength="3" maxlength="50" required>
                    </label>
                    <label class="profile-form-field">
                        <span>New password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="new_password" autocomplete="new-password" minlength="6" placeholder="Leave blank to keep current">
                    </label>
                    <label class="profile-form-field">
                        <span>Confirm password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="confirm_password" autocomplete="new-password" minlength="6" placeholder="Repeat new password">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editPhotoTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-camera-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editPhotoTitle">Profile photo</h3><p>Upload a professional photo for clinic records</p></div>
                </div>
                <div class="profile-photo-manager">
                    <div class="profile-photo-preview-wrap">
                        <?php if ($doctorPhotoUrl !== ''): ?>
                            <img class="profile-photo-preview" src="<?= $escape($doctorPhotoUrl) ?>" alt="Current profile photo">
                            <span class="profile-photo-placeholder" aria-hidden="true" hidden>No photo</span>
                        <?php else: ?>
                            <img class="profile-photo-preview" src="" alt="Current profile photo" hidden>
                            <span class="profile-photo-placeholder" aria-hidden="true">No photo</span>
                        <?php endif; ?>
                    </div>
                    <div class="profile-photo-controls">
                        <label class="profile-photo-upload-btn">
                            <i class="bi bi-cloud-arrow-up-fill" aria-hidden="true"></i>
                            <span>Choose new photo</span>
                            <input class="profile-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <p class="profile-photo-help">JPG, PNG, WEBP, or GIF up to 5 MB.</p>
                        <span class="profile-photo-filename"><?= $doctorPhotoUrl !== '' ? 'Current photo' : 'No photo selected' ?></span>
                        <p class="profile-photo-error" hidden></p>
                    </div>
                </div>
            </section>
        </div>
        <footer class="profile-drawer-footer">
            <button type="submit" class="usr-btn-primary">Save changes</button>
            <button type="button" class="usr-btn-secondary" onclick="closeDrawer('pediatricianProfileDrawer')">Close</button>
        </footer>
    </form>

<?php elseif ($role === 'staff'): ?>
    <?php
    $formValue = static function (string $field) use ($formValues, $staff, $escape): string {
        $value = array_key_exists($field, $formValues) ? $formValues[$field] : ($staff[$field] ?? '');
        return $escape($value);
    };
    ?>
    <form class="profile-drawer-form" method="post" action="<?= Router::url('/staff/profile') ?>" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="profile-drawer-body">
            <p class="profile-form-intro">Update the personal and emergency contact information connected to your staff profile.</p>

            <section class="profile-form-section" aria-labelledby="editStaffPersonalTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-person-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editStaffPersonalTitle">Personal information</h3><p>Your identity and contact details</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>First name <span class="usr-req">(required)</span></span>
                        <input name="first_name" value="<?= $formValue('first_name') ?>" autocomplete="given-name" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Middle name <span class="reg-opt">(optional)</span></span>
                        <input name="middle_name" value="<?= $formValue('middle_name') ?>" autocomplete="additional-name">
                    </label>
                    <label class="profile-form-field">
                        <span>Last name <span class="usr-req">(required)</span></span>
                        <input name="last_name" value="<?= $formValue('last_name') ?>" autocomplete="family-name" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Name suffix <span class="reg-opt">(optional)</span></span>
                        <input name="suffix" value="<?= $formValue('suffix') ?>" placeholder="e.g. Jr., III">
                    </label>
                    <label class="profile-form-field">
                        <span>Date of birth <span class="reg-opt">(optional)</span></span>
                        <input type="date" name="date_of_birth" value="<?= $formValue('date_of_birth') ?>">
                    </label>
                    <label class="profile-form-field">
                        <span>Sex <span class="usr-req">(required)</span></span>
                        <select name="sex" required>
                            <?php foreach (['Male', 'Female'] as $option): ?>
                                <option value="<?= $escape($option) ?>" <?= $formValue('sex') === $option ? 'selected' : '' ?>><?= $escape($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="profile-form-field">
                        <span>Contact number <span class="usr-req">(required)</span></span>
                        <input type="tel" name="contact_number" value="<?= $formValue('contact_number') ?>" autocomplete="tel" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Email address <span class="reg-opt">(optional)</span></span>
                        <input type="email" name="email" value="<?= $formValue('email') ?>" autocomplete="email">
                    </label>
                    <label class="profile-form-field profile-form-field-wide">
                        <span>Residential address <span class="reg-opt">(optional)</span></span>
                        <input name="residential_address" value="<?= $formValue('residential_address') ?>" autocomplete="street-address">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editStaffEmergencyTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-person-hearts" aria-hidden="true"></i></span>
                    <div><h3 id="editStaffEmergencyTitle">Emergency contact</h3><p>Person to contact in an urgent situation</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Contact name <span class="reg-opt">(optional)</span></span>
                        <input name="emergency_contact_name" value="<?= $formValue('emergency_contact_name') ?>">
                    </label>
                    <label class="profile-form-field">
                        <span>Relationship <span class="reg-opt">(optional)</span></span>
                        <input name="emergency_contact_relationship" value="<?= $formValue('emergency_contact_relationship') ?>">
                    </label>
                    <label class="profile-form-field">
                        <span>Phone number <span class="reg-opt">(optional)</span></span>
                        <input type="tel" name="emergency_contact_number" value="<?= $formValue('emergency_contact_number') ?>" autocomplete="tel">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editStaffAccessTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editStaffAccessTitle">Portal access</h3><p>Manage username and password</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Username <span class="usr-req">(required)</span></span>
                        <input name="username" value="<?= $escape(array_key_exists('username', $formValues) ? $formValues['username'] : ($account['username'] ?? '')) ?>" autocomplete="username" minlength="3" maxlength="50" required>
                    </label>
                    <label class="profile-form-field">
                        <span>New password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="new_password" autocomplete="new-password" minlength="6" placeholder="Leave blank to keep current">
                    </label>
                    <label class="profile-form-field">
                        <span>Confirm password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="confirm_password" autocomplete="new-password" minlength="6" placeholder="Repeat new password">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editStaffPhotoTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-camera-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editStaffPhotoTitle">Profile photo</h3><p>Upload a staff identification photo</p></div>
                </div>
                <div class="profile-photo-manager">
                    <div class="profile-photo-preview-wrap">
                        <?php if ($photoUrl !== ''): ?>
                            <img class="profile-photo-preview" src="<?= $escape($photoUrl) ?>" alt="Current staff photo">
                            <span class="profile-photo-placeholder" aria-hidden="true" hidden>No photo</span>
                        <?php else: ?>
                            <img class="profile-photo-preview" src="" alt="Current staff photo" hidden>
                            <span class="profile-photo-placeholder" aria-hidden="true">No photo</span>
                        <?php endif; ?>
                    </div>
                    <div class="profile-photo-controls">
                        <label class="profile-photo-upload-btn">
                            <i class="bi bi-cloud-arrow-up-fill" aria-hidden="true"></i>
                            <span>Choose new photo</span>
                            <input class="profile-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <p class="profile-photo-help">JPG, PNG, WEBP, or GIF up to 5 MB.</p>
                        <span class="profile-photo-filename"><?= $photoUrl !== '' ? 'Current photo' : 'No photo selected' ?></span>
                        <p class="profile-photo-error" hidden></p>
                    </div>
                </div>
            </section>
        </div>
        <footer class="profile-drawer-footer">
            <button type="submit" class="usr-btn-primary">Save changes</button>
            <button type="button" class="usr-btn-secondary" onclick="closeDrawer('staffProfileDrawer')">Close</button>
        </footer>
    </form>

<?php elseif ($role === 'administrator'): ?>
    <?php
    $formValue = static function (string $field) use ($formValues, $admin, $escape): string {
        $value = array_key_exists($field, $formValues) ? $formValues[$field] : ($admin[$field] ?? '');
        return $escape(is_scalar($value) ? $value : '');
    };
    ?>
    <form class="profile-drawer-form" method="post" action="<?= Router::url('/admin/profile') ?>" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="profile-drawer-body">
            <p class="profile-form-intro">Update the personal and portal access information connected to your administrator profile.</p>

            <section class="profile-form-section" aria-labelledby="editAdminPersonalTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-person-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editAdminPersonalTitle">Personal information</h3><p>Your identity and contact details</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>First name <span class="usr-req">(required)</span></span>
                        <input name="first_name" value="<?= $formValue('first_name') ?>" autocomplete="given-name" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Middle name <span class="reg-opt">(optional)</span></span>
                        <input name="middle_name" value="<?= $formValue('middle_name') ?>" autocomplete="additional-name">
                    </label>
                    <label class="profile-form-field">
                        <span>Last name <span class="usr-req">(required)</span></span>
                        <input name="last_name" value="<?= $formValue('last_name') ?>" autocomplete="family-name" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Name suffix <span class="reg-opt">(optional)</span></span>
                        <input name="suffix" value="<?= $formValue('suffix') ?>" placeholder="e.g. Jr., III">
                    </label>
                    <label class="profile-form-field">
                        <span>Contact number <span class="usr-req">(required)</span></span>
                        <input type="tel" name="contact_number" value="<?= $formValue('contact_number') ?>" autocomplete="tel" required>
                    </label>
                    <label class="profile-form-field">
                        <span>Email address <span class="reg-opt">(optional)</span></span>
                        <input type="email" name="email" value="<?= $formValue('email') ?>" autocomplete="email">
                    </label>
                </div>
            </section>

            <section class="profile-form-section" aria-labelledby="editAdminAccessTitle">
                <div class="profile-form-section-heading">
                    <span><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
                    <div><h3 id="editAdminAccessTitle">Portal access</h3><p>Manage username and password</p></div>
                </div>
                <div class="profile-form-grid">
                    <label class="profile-form-field">
                        <span>Username <span class="usr-req">(required)</span></span>
                        <input name="username" value="<?= $escape(array_key_exists('username', $formValues) ? $formValues['username'] : ($account['username'] ?? '')) ?>" autocomplete="username" minlength="3" maxlength="50" required>
                    </label>
                    <label class="profile-form-field">
                        <span>New password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="new_password" autocomplete="new-password" minlength="6" placeholder="Leave blank to keep current">
                    </label>
                    <label class="profile-form-field">
                        <span>Confirm password <span class="reg-opt">(optional)</span></span>
                        <input type="password" name="confirm_password" autocomplete="new-password" minlength="6" placeholder="Repeat new password">
                    </label>
                </div>
            </section>
        </div>
        <footer class="profile-drawer-footer">
            <button type="submit" class="usr-btn-primary">Save changes</button>
            <button type="button" class="usr-btn-secondary" onclick="closeDrawer('adminProfileDrawer')">Close</button>
        </footer>
    </form>
<?php endif; ?>
