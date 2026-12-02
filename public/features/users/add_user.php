<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Csrf;

ComponentAccessMiddleware::handle(__DIR__);

$drawerId      = 'addUserDrawer';
$drawerTitle   = 'Add User';
$drawerIcon    = 'bi-person-plus-fill';
$drawerWidth   = '640px';

$today    = date('Y-m-d');
$earliest = date('Y-m-d', strtotime('-120 years'));


$drawerBody = <<<HTML
<div class="usr-form-group reg-full">
    <label class="usr-form-label" for="addUserRole">Role <span class="usr-req">(required)</span></label>
    <select id="addUserRole" name="role" class="reg-select" required onchange="toggleRoleFields(this)">
        <option value="Patient" selected>Patient</option>
        <option value="Pediatrician">Pediatrician</option>
        <option value="Staff">Staff</option>
        <option value="Administrator">Administrator</option>
    </select>
</div>

<div class="reg-card" id="user-credentials">
    <div class="reg-card-header">
        <div class="reg-card-header-inner">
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
                    <input type="text" id="username" name="username" class="reg-input" minlength="3" maxlength="50" required autocomplete="username" placeholder="Choose a username (min 3 chars)">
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

<div class="reg-card" id="patient-section" style="display: none;">
    <div class="reg-card-header">
        <div class="reg-card-header-inner">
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
                <span><i class="bi bi-person-vcard text-primary"></i> Child Demographics & Identification</span>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="first_name">Child First Name <span class="usr-req">(required)</span></label>
                <input type="text" id="first_name" name="first_name" class="reg-input" maxlength="50" required placeholder="First name">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="middle_name">Child Middle Name <span class="reg-opt">(optional)</span></label>
                <input type="text" id="middle_name" name="middle_name" class="reg-input" maxlength="50" placeholder="Middle name">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="last_name">Child Last Name <span class="usr-req">(required)</span></label>
                <input type="text" id="last_name" name="last_name" class="reg-input" maxlength="50" required placeholder="Last name">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="birth_date">Date of Birth <span class="usr-req">(required)</span></label>
                <input type="date" id="birth_date" name="birth_date" class="reg-input" min="{$earliest}" max="{$today}" required>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="birth_time">Time of Birth <span class="reg-opt">(optional)</span></label>
                <input type="time" id="birth_time" name="birth_time" class="reg-input">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="sex">Biological Sex <span class="usr-req">(required)</span></label>
                <select id="sex" name="sex" class="reg-select" required>
                    <option value="">-- Select Sex --</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="blood_type">Blood Type <span class="reg-opt">(optional)</span></label>
                <select id="blood_type" name="blood_type" class="reg-select">
                    <option value="Unknown" selected>Unknown</option>
                    <option value="A+">A+</option>
                    <option value="A-">A-</option>
                    <option value="B+">B+</option>
                    <option value="B-">B-</option>
                    <option value="AB+">AB+</option>
                    <option value="AB-">AB-</option>
                    <option value="O+">O+</option>
                    <option value="O-">O-</option>
                </select>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="contact_number">Patient Contact Number <span class="reg-opt">(optional)</span></label>
                <input type="tel" id="contact_number" name="contact_number" class="reg-input" maxlength="11" pattern="[0-9]{11}" placeholder="09xxxxxxxxx" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="philhealth_no">PhilHealth Identification No. <span class="reg-opt">(optional)</span></label>
                <input type="text" id="philhealth_no" name="philhealth_no" class="reg-input" maxlength="20" placeholder="xx-xxxxxxxxx-x">
            </div>

            <div class="usr-form-group reg-full">
                <label class="usr-form-label" for="address">Residential Address <span class="usr-req">(required)</span></label>
                <textarea id="address" name="address" class="reg-textarea" rows="2" maxlength="255" required placeholder="House/Street, Barangay, Municipality/City"></textarea>
            </div>
        </div>
    </div>
</div>

<div class="reg-card" id="guardian-section" style="display: none; margin-top: 20px;">
    <div class="reg-card-header">
        <div class="reg-card-header-inner">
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
                <input type="text" id="guardian_first_name" name="guardian_first_name" class="reg-input" maxlength="50" required placeholder="Guardian first name">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="guardian_middle_name">Guardian Middle Name <span class="reg-opt">(optional)</span></label>
                <input type="text" id="guardian_middle_name" name="guardian_middle_name" class="reg-input" maxlength="50" placeholder="Guardian middle name">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="guardian_last_name">Guardian Last Name <span class="usr-req">(required)</span></label>
                <input type="text" id="guardian_last_name" name="guardian_last_name" class="reg-input" maxlength="50" required placeholder="Guardian last name">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="relationship">Relationship to Patient <span class="usr-req">(required)</span></label>
                <select id="relationship" name="relationship" class="reg-select" required>
                    <option value="">-- Select Relationship --</option>
                    <option value="Mother">Mother</option>
                    <option value="Father">Father</option>
                    <option value="Legal Guardian">Legal Guardian</option>
                    <option value="Grandmother">Grandmother</option>
                    <option value="Grandfather">Grandfather</option>
                    <option value="Aunt">Aunt</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="usr-form-group reg-full">
                <label class="usr-form-label" for="guardian_contact">Guardian Contact Number <span class="usr-req">(required)</span></label>
                <input type="tel" id="guardian_contact" name="guardian_contact" class="reg-input" maxlength="11" pattern="[0-9]{11}" required placeholder="09xxxxxxxxx" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)">
            </div>
        </div>
    </div>
</div>

<div class="reg-card" id="pediatrician-section" style="display: none; margin-top: 20px;">
    <div class="reg-card-header">
        <div class="reg-card-header-inner">
            <div>
                <h3 class="reg-card-title">Pediatrician Information</h3>
                <p class="reg-card-subtitle">Clinical credentials and practice information</p>
            </div>
        </div>
    </div>
    <div class="reg-card-body">
        <div class="reg-form-grid">

            <div class="usr-form-group">
                <label class="usr-form-label" for="doctor_code">Doctor Code <span class="usr-req">(required)</span></label>
                <input type="text" id="doctor_code" name="doctor_code" class="reg-input" maxlength="30" required placeholder="e.g. DR-001">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="specialty">Specialty <span class="usr-req">(required)</span></label>
                <select id="specialty" name="specialty" class="reg-select" required>
                    <option value="">-- Select Specialty --</option>
                    <option value="General Pediatrics">General Pediatrics</option>
                    <option value="Neonatology">Neonatology</option>
                    <option value="Cardiology">Cardiology</option>
                    <option value="Pulmonology">Pulmonology</option>
                    <option value="Endocrinology">Endocrinology</option>
                    <option value="Neurology">Neurology</option>
                    <option value="Gastroenterology">Gastroenterology</option>
                </select>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="prc_license_number">PRC License Number <span class="usr-req">(required)</span></label>
                <input type="text" id="prc_license_number" name="prc_license_number" class="reg-input" maxlength="50" required placeholder="e.g. 000000">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="prc_license_expiry">PRC License Expiry <span class="usr-req">(required)</span></label>
                <input type="date" id="prc_license_expiry" name="prc_license_expiry" class="reg-input" required>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="subspecialty">Sub-Specialty <span class="reg-opt">(optional)</span></label>
                <input type="text" id="subspecialty" name="subspecialty" class="reg-input" maxlength="100" placeholder="e.g. Pediatric Cardiology">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="years_experience">Years of Experience <span class="reg-opt">(optional)</span></label>
                <input type="number" id="years_experience" name="years_experience" class="reg-input" min="0" max="50" placeholder="e.g. 5">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="consultation_fee">Consultation Fee <span class="reg-opt">(optional)</span></label>
                <input type="number" id="consultation_fee" name="consultation_fee" class="reg-input" min="0" step="0.01" placeholder="e.g. 500.00">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="education">Education <span class="reg-opt">(optional)</span></label>
                <textarea id="education" name="education" class="reg-textarea" rows="2" placeholder="Medical School, Residency, Fellowship"></textarea>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="board_certifications">Board Certifications <span class="reg-opt">(optional)</span></label>
                <textarea id="board_certifications" name="board_certifications" class="reg-textarea" rows="2" placeholder="e.g. FAAP, Board Certified"></textarea>
            </div>

            <div class="usr-form-group reg-full">
                <label class="usr-form-label" for="pediatricianPhoto">Profile Photo <span class="usr-req">(required)</span></label>
                <div class="reg-avatar-upload-card">
                    <div class="reg-avatar-preview-wrap">
                        <img id="pedPhotoPreviewImg" src="" alt="Pediatrician Photo Preview" class="reg-avatar-img" style="display: none;">
                        <div id="pedPhotoPlaceholder" class="reg-avatar-placeholder">
                            <i class="bi bi-person-fill"></i>
                        </div>
                    </div>
                    <div class="reg-avatar-meta">
                        <label class="usr-form-label mb-1" for="pediatricianPhoto">Upload Photo</label>
                        <p class="reg-avatar-subtext">Upload a professional headshot</p>
                        <div class="reg-avatar-actions">
                            <label for="pediatricianPhoto" class="reg-upload-btn">
                                <i class="bi bi-camera-fill"></i> Choose Photo
                            </label>
                            <span id="pedPhotoFileName" class="reg-avatar-filename">No file chosen (PNG, JPG, Max 5MB)</span>
                        </div>
                        <input type="file" id="pediatricianPhoto" name="photo" accept="image/png, image/jpeg, image/jpg, image/webp" onchange="previewPediatricianPhoto(this)" required style="position: absolute; opacity: 0; width: 0.1px; height: 0.1px; overflow: hidden; z-index: -1;">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="reg-card" id="staff-section" style="display: none; margin-top: 20px;">
    <div class="reg-card-header">
        <div class="reg-card-header-inner">
            <div>
                <h3 class="reg-card-title">Staff Information</h3>
                <p class="reg-card-subtitle">Employee details and department assignment</p>
            </div>
        </div>
    </div>
    <div class="reg-card-body">
        <div class="reg-form-grid">

            <div class="usr-form-group">
                <label class="usr-form-label" for="staff_code">Staff Code <span class="usr-req">(required)</span></label>
                <input type="text" id="staff_code" name="staff_code" class="reg-input" maxlength="30" required placeholder="e.g. STF-001">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="job_title">Job Title <span class="usr-req">(required)</span></label>
                <input type="text" id="job_title" name="job_title" class="reg-input" required placeholder="e.g. Clinic Receptionist">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="department">Department <span class="usr-req">(required)</span></label>
                <select id="department" name="department" class="reg-select" required>
                    <option value="">-- Select Department --</option>
                    <option value="Front Desk & Queue">Front Desk & Queue</option>
                    <option value="Pediatrics">Pediatrics</option>
                    <option value="Laboratory">Laboratory</option>
                    <option value="Pharmacy">Pharmacy</option>
                    <option value="Administration">Administration</option>
                </select>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="employment_type">Employment Type <span class="usr-req">(required)</span></label>
                <select id="employment_type" name="employment_type" class="reg-select" required>
                    <option value="">-- Select Employment Type --</option>
                    <option value="Full-time">Full-time</option>
                    <option value="Part-time">Part-time</option>
                    <option value="Contract">Contract</option>
                </select>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="hire_date">Hire Date <span class="usr-req">(required)</span></label>
                <input type="date" id="hire_date" name="hire_date" class="reg-input" required>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="emergency_contact_name">Emergency Contact Name <span class="reg-opt">(optional)</span></label>
                <input type="text" id="emergency_contact_name" name="emergency_contact_name" class="reg-input" maxlength="100" placeholder="e.g. Mother Maria">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="emergency_contact_relationship">Relationship <span class="reg-opt">(optional)</span></label>
                <input type="text" id="emergency_contact_relationship" name="emergency_contact_relationship" class="reg-input" maxlength="50" placeholder="e.g. Mother">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="emergency_contact_number">Emergency Contact Number <span class="reg-opt">(optional)</span></label>
                <input type="tel" id="emergency_contact_number" name="emergency_contact_number" class="reg-input" maxlength="30" placeholder="e.g. 09123456789">
            </div>
        </div>
    </div>
</div>

<div class="reg-card" id="admin-section" style="display: none; margin-top: 20px;">
    <div class="reg-card-header">
        <div class="reg-card-header-inner">
            <div>
                <h3 class="reg-card-title">Administrator Information</h3>
                <p class="reg-card-subtitle">Admin account details</p>
            </div>
        </div>
    </div>
    <div class="reg-card-body">
        <div class="reg-form-grid">

            <div class="usr-form-group">
                <label class="usr-form-label" for="admin_code">Admin Code <span class="usr-req">(required)</span></label>
                <input type="text" id="admin_code" name="admin_code" class="reg-input" maxlength="30" required placeholder="e.g. ADMIN-001">
            </div>

        </div>
    </div>
</div>

<script>
function toggleRoleFields(selectElement) {
    const role = selectElement.value;
    
    // Always show User Account Credentials (first reg-card)
    const credentialCard = document.getElementById('user-credentials');
    if (credentialCard) {
        credentialCard.style.display = 'block';
        // Restore required on credential inputs
        credentialCard.querySelectorAll('input, select, textarea').forEach(el => {
            if (el.getAttribute('data-was-required') === 'true') {
                el.setAttribute('required', '');
            }
        });
    }
    
    // Hide all role-specific sections and remove required from hidden inputs
    const sections = [
        'patient-section',
        'guardian-section',
        'pediatrician-section',
        'staff-section',
        'admin-section'
    ];
    
    sections.forEach(id => {
        const section = document.getElementById(id);
        if (section) {
            section.style.display = 'none';
            // Store and remove required from hidden section inputs
            section.querySelectorAll('input, select, textarea').forEach(el => {
                if (el.hasAttribute('required')) {
                    el.setAttribute('data-was-required', 'true');
                    el.removeAttribute('required');
                }
                // Hidden controls are still submitted, so a second "photo" field would overwrite the one the admin picked.
                el.disabled = true;
            });
        }
    });
    
    // Show the section matching the selected role
    const sectionMap = {
        'Patient': 'patient-section',
        'Pediatrician': 'pediatrician-section',
        'Staff': 'staff-section',
        'Administrator': 'admin-section'
    };
    
    if (sectionMap[role] && document.getElementById(sectionMap[role])) {
        const section = document.getElementById(sectionMap[role]);
        section.style.display = 'block';
        // Restore required on shown section inputs
        section.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = false;
            if (el.getAttribute('data-was-required') === 'true') {
                el.setAttribute('required', '');
            }
        });
    }
    
    // Special handling: Patient role also shows guardian section
    if (role === 'Patient' && document.getElementById('guardian-section')) {
        const guardSec = document.getElementById('guardian-section');
        guardSec.style.display = 'block';
        // Restore required on guardian section inputs
        guardSec.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = false;
            if (el.getAttribute('data-was-required') === 'true') {
                el.setAttribute('required', '');
            }
        });
    }
}

// Initialize on drawer open - run initial toggle
(function() {
    const roleSelect = document.getElementById('addUserRole');
    if (roleSelect) {
        // Store initial required state for all inputs
        const sections = ['patient-section', 'guardian-section', 'pediatrician-section', 'staff-section', 'admin-section'];
        sections.forEach(id => {
            const section = document.getElementById(id);
            if (section) {
                section.querySelectorAll('input, select, textarea').forEach(el => {
                    if (el.hasAttribute('required')) {
                        el.setAttribute('data-was-required', 'true');
                    }
                });
            }
        });
        toggleRoleFields(roleSelect);
        roleSelect.addEventListener('change', function() { toggleRoleFields(this); });
    }
})();
</script>
HTML;

$drawerContent = '<form method="POST" action="" enctype="multipart/form-data" autocomplete="on" id="addUserForm" novalidate>'
    . Csrf::field()
    . $drawerBody
    . '</form>';
$drawerFooter = '<button type="button" class="usr-btn-secondary" aria-label="Close add user drawer" onclick="closeDrawer(\'addUserDrawer\')">Close</button>';

require dirname(__DIR__, 2) . '/components/drawer.php';
