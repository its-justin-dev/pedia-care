(function () {
    'use strict';

    const tableWrapper = document.getElementById('patientsTableWrapper');
    const tableBody = document.getElementById('patientsTableBody');
    const searchInput = document.getElementById('patientsSearchInput');
    const filterReset = document.getElementById('patientsFilterReset');
    const resultCount = document.getElementById('patientsResultCount');
    const scrollHint = document.getElementById('patientsScrollHint');
    const detailsDrawer = document.getElementById('patientDetailsDrawer');
    const detailsOverlay = document.getElementById('patientDetailsDrawer-overlay');
    const detailsContent = document.getElementById('patientDetailsContent');
    const detailsTitle = document.getElementById('patientDetailsDrawerTitle');
    let detailsTrigger = null;
    let activePatient = null;

    if (!tableWrapper || !tableBody || !searchInput) return;

    const apiUrl = window.PATIENTS_TABLE_API_URL || '/api/patients';
    const role = window.PATIENTS_TABLE_ROLE || 'staff';
    const pediatricianId = window.PEDIATRICIAN_FILTER_ID || null;
    const canEdit = window.PATIENTS_TABLE_CAN_EDIT === true;

    let currentData = [];
    let filteredData = [];
    let searchTimeout = null;

    function calculateAge(birthDate) {
        if (!birthDate) return '—';

        const today = new Date();
        const birth = new Date(birthDate);
        let age = today.getFullYear() - birth.getFullYear();
        const monthDiff = today.getMonth() - birth.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
            age--;
        }

        if (age < 1) {
            const months = (today.getFullYear() - birth.getFullYear()) * 12 + monthDiff;
            return months <= 0 ? 'Newborn' : `${months}mo`;
        }

        return `${age}y`;
    }

    function formatPatientId(id) {
        return `PT-${String(id).padStart(5, '0')}`;
    }

    function formatPhoneNumber(phone) {
        if (!phone) return '—';
        return phone;
    }

    function truncateAddress(address, maxLength = 30) {
        if (!address) return '—';
        return address.length > maxLength ? address.substring(0, maxLength) + '...' : address;
    }

    function renderTable(patients) {
        if (!patients || patients.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="pediatrician-appointment-empty-cell">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-people"></i>
                            <strong>No patients found</strong>
                            <span>Try adjusting your search or filters</span>
                        </div>
                    </td>
                </tr>
            `;
            updateResultCount(0);
            checkScrollHint();
            return;
        }

        const rows = patients.map(patient => {
            const patientId = formatPatientId(patient.patient_id);
            const fullName = [patient.first_name, patient.middle_name, patient.last_name]
                .filter(Boolean)
                .join(' ');
            const initials = [patient.first_name, patient.last_name]
                .filter(Boolean)
                .map(namePart => namePart.charAt(0))
                .join('')
                .toUpperCase() || 'PT';
            const age = calculateAge(patient.birth_date);
            const guardianName = [patient.guardian_first, patient.guardian_middle, patient.guardian_last]
                .filter(Boolean)
                .join(' ');
            const contact = formatPhoneNumber(patient.contact_number);
            const address = truncateAddress(patient.address);
            // Without the editor, this attribute hands the click to the shared Patient Information modal.
            const viewAttrs = canEdit ? '' : ' data-patient-info-button';

            return `
                <tr data-patient-id="${patient.patient_id}">
                    <td><span class="patients-id">${patientId}</span></td>
                    <td>
                        <div class="patients-profile-cell">
                            <span class="patients-avatar" aria-hidden="true">${initials}</span>
                            <span class="patients-profile-info">
                                <strong class="patients-name">${fullName || 'Unknown'}</strong>
                                <span class="patients-profile-sub">${age} · ${patient.sex || '—'}</span>
                            </span>
                        </div>
                    </td>
                    <td>${patient.blood_type || '—'}</td>
                    <td><span class="patients-name">${guardianName || '—'}</span></td>
                    <td>${patient.guardian_relationship || '—'}</td>
                    <td class="patients-contact">${contact}</td>
                    <td class="patients-address" title="${patient.address || ''}">${address}</td>
                    <td class="pediatrician-appointment-actions-td">
                        <div class="staff-appointment-row-actions">
                            <button type="button" class="pediatrician-appointment-view-details"${viewAttrs} data-patient-id="${patient.patient_id}">
                                <i class="bi bi-eye"></i>
                                <span>View details</span>
                            </button>
                            ${(canEdit && (role === 'Administrator' || role === 'staff')) ? `
                                <button type="button" class="staff-appointment-edit-button" data-patient-id="${patient.patient_id}">
                                    <i class="bi bi-pencil"></i>
                                    <span>Edit</span>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        tableBody.innerHTML = rows;
        updateResultCount(patients.length);
        attachActionListeners();
        checkScrollHint();
    }

    function updateResultCount(count) {
        if (resultCount) {
            resultCount.textContent = `Showing ${count} patient${count !== 1 ? 's' : ''}`;
        }
    }

    function attachActionListeners() {
        // The Patient Information modal listens at document level, so wiring the drawer here as well
        // would open both dialogs from one click.
        if (!canEdit) return;

        const viewButtons = tableBody.querySelectorAll('.pediatrician-appointment-view-details');
        viewButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const patientId = btn.dataset.patientId;
                viewPatientProfile(patientId, btn);
            });
        });

        const editButtons = tableBody.querySelectorAll('.staff-appointment-edit-button');
        editButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const patientId = btn.dataset.patientId;
                editPatient(patientId);
            });
        });
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[character]);
    }

    function renderDetailField(label, value, allowHtml = false) {
        let safeValue;
        if (value === null || value === undefined || value === '') {
            safeValue = '—';
        } else if (allowHtml) {
            safeValue = value;        } else {
            safeValue = escapeHtml(value);
        }
        return `<div class="patient-details-field"><span>${escapeHtml(label)}</span><strong>${safeValue}</strong></div>`;
    }

    function editField(name, label, value, options = {}) {
        const fieldId = `patientEdit-${name.replace(/[^a-z0-9]+/gi, '-')}`;
        const fullClass = options.full ? ' reg-full' : '';
        const required = options.required ? ' required' : '';
        const attributes = [
            options.min !== undefined ? `min="${escapeHtml(options.min)}"` : '',
            options.max !== undefined ? `max="${escapeHtml(options.max)}"` : '',
            options.step !== undefined ? `step="${escapeHtml(options.step)}"` : '',
            options.maxlength !== undefined ? `maxlength="${escapeHtml(options.maxlength)}"` : '',
            options.pattern ? `pattern="${escapeHtml(options.pattern)}"` : '',
            options.oninput ? `oninput="${escapeHtml(options.oninput)}"` : '',
            required
        ].filter(Boolean).join(' ');
        const inputValue = value === null || value === undefined ? '' : escapeHtml(value);
        const placeholder = options.placeholder ? ` placeholder="${escapeHtml(options.placeholder)}"` : '';
        const input = options.type === 'textarea'
            ? `<textarea id="${fieldId}" name="${escapeHtml(name)}" class="reg-textarea" rows="2" ${attributes}${placeholder}>${inputValue}</textarea>`
            : `<input id="${fieldId}" name="${escapeHtml(name)}" type="${escapeHtml(options.type || 'text')}" class="reg-input" value="${inputValue}" ${attributes}${placeholder}>`;
        return `<div class="usr-form-group${fullClass}"><label class="usr-form-label" for="${fieldId}">${escapeHtml(label)}${options.required ? ' <span class="usr-req">(required)</span>' : ''}</label>${input}</div>`;
    }

    function editSelect(name, label, value, options, required = false) {
        const fieldId = `patientEdit-${name.replace(/[^a-z0-9]+/gi, '-')}`;
        const values = options.includes(value) || !value ? options : [...options, value];
        const optionMarkup = values.map(option => {
            let displayText = escapeHtml(option || '-- Select --');
            if (option === '1') displayText = 'Yes';
            if (option === '0') displayText = 'No';
            return `<option value="${escapeHtml(option)}"${option === value ? ' selected' : ''}>${displayText}</option>`;
        }).join('');
        return `<div class="usr-form-group"><label class="usr-form-label" for="${fieldId}">${escapeHtml(label)}${required ? ' <span class="usr-req">(required)</span>' : ''}</label><select id="${fieldId}" name="${escapeHtml(name)}" class="reg-select"${required ? ' required' : ''}>${optionMarkup}</select></div>`;
    }

    function formatDetailDate(value) {
        if (!value) return '—';
        const date = new Date(`${value}T00:00:00`);
        return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString();
    }

    function setDetailsDrawerOpen(isOpen) {
        detailsDrawer?.classList.toggle('open', isOpen);
        detailsOverlay?.classList.toggle('open', isOpen);
        detailsDrawer?.setAttribute('aria-hidden', String(!isOpen));
        document.body.classList.toggle('pc-drawer-lock', isOpen);
        if (window.DrawerStateManager) {
            isOpen
                ? window.DrawerStateManager.onOpen('patientDetailsDrawer')
                : window.DrawerStateManager.onClose('patientDetailsDrawer');
        }
        if (isOpen) {
            detailsDrawer?.querySelector('.pc-drawer-close')?.focus();
        } else {
            detailsTrigger?.focus();
        }
    }

    function renderPatientDetails(patient) {
        activePatient = patient;
        detailsTitle.textContent = 'Patient details';
        const fullName = [patient.first_name, patient.middle_name, patient.last_name].filter(Boolean).join(' ') || 'Unknown';
        const guardianName = [patient.guardian_first_name, patient.guardian_middle_name, patient.guardian_last_name]
            .filter(Boolean)
            .join(' ') || '—';
        const age = calculateAge(patient.birth_date);
        const initials = [patient.first_name, patient.last_name].filter(Boolean).map(name => name.charAt(0)).join('').toUpperCase() || 'PT';
        const vitals = patient.latest_vital_signs || {};
        const bloodPressure = [vitals.systolic_bp_mmhg, vitals.diastolic_bp_mmhg].some(value => value !== null && value !== undefined && value !== '')
            ? `${vitals.systolic_bp_mmhg || '—'} / ${vitals.diastolic_bp_mmhg || '—'} mmHg`
            : '—';

        let userAccountSection = '';
        if (patient.user_id) {
            const userStatus = patient.user_status === 'Active' 
                ? '<span style="color: #10b981;">Active</span>' 
                : '<span style="color: #ef4444;">Inactive</span>';
            
            userAccountSection = `
                <section class="patient-details-section" aria-labelledby="patientDetailsUserHeading">
                    <h3 id="patientDetailsUserHeading">User account</h3>
                    <div class="patient-details-grid">
                        ${renderDetailField('Username', patient.user_username)}
                        ${renderDetailField('Role', patient.user_role)}
                        ${renderDetailField('Account status', userStatus, true)}
                        ${renderDetailField('Account created', formatDetailDate(patient.user_created_at?.split(' ')[0]))}
                    </div>
                </section>`;
        }

        let roleDetailsSection = '';
        if (patient.administrator_details) {
            const admin = patient.administrator_details;
            const adminFullName = [admin.first_name, admin.middle_name, admin.last_name, admin.suffix].filter(Boolean).join(' ');
            const adminStatus = admin.status === 'Active'
                ? '<span style="color: #10b981;">Active</span>'
                : '<span style="color: #ef4444;">Inactive</span>';
            
            roleDetailsSection = `
                <section class="patient-details-section" aria-labelledby="patientDetailsAdminHeading">
                    <h3 id="patientDetailsAdminHeading">Administrator profile</h3>
                    <div class="patient-details-grid">
                        ${renderDetailField('Admin code', admin.admin_code)}
                        ${renderDetailField('Full name', adminFullName)}
                        ${renderDetailField('Contact number', admin.contact_number)}
                        ${renderDetailField('Email', admin.email)}
                        ${renderDetailField('Status', adminStatus, true)}
                        ${renderDetailField('Joined', formatDetailDate(admin.created_at?.split(' ')[0]))}
                    </div>
                </section>`;
        } else if (patient.staff_details) {
            const staff = patient.staff_details;
            const staffFullName = [staff.first_name, staff.middle_name, staff.last_name, staff.suffix].filter(Boolean).join(' ');
            const staffStatus = staff.status === 'Active'
                ? '<span style="color: #10b981;">Active</span>'
                : '<span style="color: #ef4444;">Inactive</span>';
            
            roleDetailsSection = `
                <section class="patient-details-section" aria-labelledby="patientDetailsStaffHeading">
                    <h3 id="patientDetailsStaffHeading">Staff profile</h3>
                    <div class="patient-details-grid">
                        ${renderDetailField('Staff code', staff.staff_code)}
                        ${renderDetailField('Full name', staffFullName)}
                        ${renderDetailField('Contact number', staff.contact_number)}
                        ${renderDetailField('Email', staff.email)}
                        ${renderDetailField('Status', staffStatus, true)}
                        ${renderDetailField('Joined', formatDetailDate(staff.created_at?.split(' ')[0]))}
                    </div>
                </section>`;
        } else if (patient.pediatrician_details) {
            const ped = patient.pediatrician_details;
            const pedFullName = [ped.first_name, ped.middle_name, ped.last_name, ped.suffix].filter(Boolean).join(' ');
            const pedStatus = ped.status === 'Active'
                ? '<span style="color: #10b981;">Active</span>'
                : '<span style="color: #ef4444;">Inactive</span>';
            
            roleDetailsSection = `
                <section class="patient-details-section" aria-labelledby="patientDetailsPedHeading">
                    <h3 id="patientDetailsPedHeading">Pediatrician profile</h3>
                    <div class="patient-details-grid">
                        ${renderDetailField('License number', ped.license_number)}
                        ${renderDetailField('Full name', pedFullName)}
                        ${renderDetailField('Specialization', ped.specialization)}
                        ${renderDetailField('Contact number', ped.contact_number)}
                        ${renderDetailField('Email', ped.email)}
                        ${renderDetailField('Consultation fee', ped.consultation_fee ? `${((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '')}${parseFloat(ped.consultation_fee).toFixed(2)}` : null)}
                        ${renderDetailField('Status', pedStatus, true)}
                        ${renderDetailField('Joined', formatDetailDate(ped.created_at?.split(' ')[0]))}
                    </div>
                </section>`;
        }

        document.getElementById('patientDetailsContent').innerHTML = `
            <div class="patient-details-record">
                <div class="patient-details-identity">
                    <div class="patient-details-portrait">
                        <span class="patients-avatar" aria-hidden="true">${escapeHtml(initials)}</span>
                    </div>
                    <div class="patient-details-info"><strong>${escapeHtml(fullName)}</strong><span>${escapeHtml(formatPatientId(patient.patient_id))} · ${escapeHtml(age)} · ${escapeHtml(patient.sex || '—')}</span></div>
                </div>
                <section class="patient-details-section" aria-labelledby="patientDetailsProfileHeading">
                    <h3 id="patientDetailsProfileHeading">Patient information</h3>
                    <div class="patient-details-grid">
                        ${renderDetailField('Date of birth', formatDetailDate(patient.birth_date))}
                        ${renderDetailField('Birth time', patient.birth_time)}
                        ${renderDetailField('Sex', patient.sex)}
                        ${renderDetailField('Blood type', patient.blood_type)}
                        ${renderDetailField('Contact number', patient.contact_number)}
                        ${renderDetailField('PhilHealth number', patient.philhealth_no)}
                        ${renderDetailField('Address', patient.address)}
                    </div>
                </section>
                ${userAccountSection}
                ${roleDetailsSection}
                <section class="patient-details-section" aria-labelledby="patientDetailsGuardianHeading">
                    <h3 id="patientDetailsGuardianHeading">Guardian</h3>
                    <div class="patient-details-grid">
                        ${renderDetailField('Name', guardianName)}
                        ${renderDetailField('Relationship', patient.guardian_relationship)}
                        ${renderDetailField('Contact number', patient.guardian_contact)}
                        ${renderDetailField('Email', patient.guardian_email)}
                        ${renderDetailField('Guardian address', patient.guardian_address)}
                    </div>
                </section>
                <section class="patient-details-section" aria-labelledby="patientDetailsVitalsHeading">
                    <h3 id="patientDetailsVitalsHeading">Latest vital signs</h3>
                    ${patient.latest_vital_signs ? `<p class="patient-details-measured">Measured ${escapeHtml(vitals.measured_at || 'date unavailable')}</p>
                    <div class="patient-details-grid patient-vitals-grid">
                        ${renderDetailField('Temperature', vitals.temperature_c === null ? null : `${vitals.temperature_c} °C`)}
                        ${renderDetailField('Pulse', vitals.pulse_rate_bpm === null ? null : `${vitals.pulse_rate_bpm} bpm`)}
                        ${renderDetailField('Respiratory rate', vitals.respiratory_rate_per_min === null ? null : `${vitals.respiratory_rate_per_min} /min`)}
                        ${renderDetailField('Blood pressure', bloodPressure)}
                        ${renderDetailField('Oxygen saturation', vitals.oxygen_saturation_pct === null ? null : `${vitals.oxygen_saturation_pct}%`)}
                        ${renderDetailField('Weight', vitals.weight_kg === null ? null : `${vitals.weight_kg} kg`)}
                        ${renderDetailField('Height', vitals.height_cm === null ? null : `${vitals.height_cm} cm`)}
                        ${renderDetailField('Head circumference', vitals.head_circumference_cm === null ? null : `${vitals.head_circumference_cm} cm`)}
                    </div>${vitals.notes ? `<p class="patient-details-notes">${escapeHtml(vitals.notes)}</p>` : ''}` : '<p class="patient-details-empty">No vital signs recorded.</p>'}
                </section>
            </div>`;
    }

    function renderPatientEditor(patient) {
        const bloodTypes = ['Unknown', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        const relationships = ['Mother', 'Father', 'Legal Guardian', 'Grandmother', 'Grandfather', 'Aunt', 'Other'];
        const photoMarkup = patient.photo_url
            ? `<img class="reg-avatar-img" id="patientEditPhotoPreview" src="${escapeHtml(patient.photo_url)}" alt="Patient photo preview">`
            : '<img class="reg-avatar-img" id="patientEditPhotoPreview" alt="Patient photo preview" hidden>';

        detailsTitle.textContent = 'Edit patient';
        detailsContent.innerHTML = `
            <form id="patientEditForm" class="bk-form staff-walkin-form patient-edit-form" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="patient_id" value="${escapeHtml(patient.patient_id)}">
                <input type="hidden" name="csrf_token" value="${escapeHtml(window.PATIENTS_CSRF_TOKEN || '')}">
                <div class="bk-body patient-edit-body">
                    <section class="bk-section patient-edit-section">
                        <div class="bk-section-head"><h3 class="bk-section-title">Patient and guardian information</h3><p class="bk-section-sub">Update the child's identification details and responsible guardian.</p></div>
                        <div class="reg-card staff-walkin-registration-card">
                            <div class="reg-card-header"><div class="reg-card-header-inner"><div><h4 class="reg-card-title">Patient (Child) Information</h4><p class="reg-card-subtitle">Demographic and medical identification of the child receiving pediatric care</p></div></div></div>
                            <div class="reg-card-body"><div class="reg-form-grid">
                                <div class="usr-form-group reg-full"><div class="reg-avatar-upload-card"><div class="reg-avatar-preview-wrap">${photoMarkup}<div class="reg-avatar-placeholder" id="patientEditPhotoPlaceholder"${patient.photo_url ? ' hidden' : ''}><i class="bi bi-person-fill" aria-hidden="true"></i></div></div><div class="reg-avatar-meta"><label class="usr-form-label mb-1" for="patientEditPhoto">Child profile photo <span class="reg-opt">(optional)</span></label><p class="reg-avatar-subtext">Upload a clear photo for patient identification. JPG, PNG, WEBP or GIF, up to 5 MB.</p><div class="reg-avatar-actions"><label for="patientEditPhoto" class="reg-upload-btn"><i class="bi bi-camera-fill" aria-hidden="true"></i> Choose photo</label><span class="reg-avatar-filename" id="patientEditPhotoFilename">${patient.photo_url ? 'Current photo' : 'No file chosen'}</span></div><input type="file" id="patientEditPhoto" name="photo" accept="image/png,image/jpeg,image/webp,image/gif" class="staff-walkin-file-input"></div></div></div>
                                <div class="reg-form-section-divider"><span><i class="bi bi-person-vcard" aria-hidden="true"></i> Child demographics &amp; identification</span></div>
                                ${editField('first_name', 'Child first name', patient.first_name, { required: true, maxlength: 50 })}
                                ${editField('middle_name', 'Child middle name', patient.middle_name, { maxlength: 50 })}
                                ${editField('last_name', 'Child last name', patient.last_name, { required: true, maxlength: 50 })}
                                ${editField('birth_date', 'Date of birth', patient.birth_date, { type: 'date', required: true, max: new Date().toISOString().slice(0, 10) })}
                                ${editField('birth_time', 'Time of birth', patient.birth_time, { type: 'time' })}
                                ${editSelect('sex', 'Biological sex', patient.sex, ['', 'Male', 'Female'], true)}
                                ${editSelect('blood_type', 'Blood type', patient.blood_type || 'Unknown', bloodTypes)}
                                ${editField('contact_number', 'Patient contact number', patient.contact_number, { type: 'tel', maxlength: 20 })}
                                ${editField('philhealth_no', 'PhilHealth identification no.', patient.philhealth_no, { maxlength: 20 })}
                                ${editField('address', 'Residential address', patient.address, { type: 'textarea', maxlength: 255, required: true, full: true })}
                            </div></div>
                        </div>
                        <div class="reg-card staff-walkin-registration-card">
                            <div class="reg-card-header"><div class="reg-card-header-inner"><div><h4 class="reg-card-title">Parent / Legal Guardian Information</h4><p class="reg-card-subtitle">Primary legal representative responsible for medical consent and clinic visits</p></div></div></div>
                            <div class="reg-card-body"><div class="reg-form-grid">
                                ${editField('guardian_first_name', 'Guardian first name', patient.guardian_first_name, { required: true, maxlength: 50 })}
                                ${editField('guardian_middle_name', 'Guardian middle name', patient.guardian_middle_name, { maxlength: 50 })}
                                ${editField('guardian_last_name', 'Guardian last name', patient.guardian_last_name, { required: true, maxlength: 50 })}
                                ${editSelect('guardian_relationship', 'Relationship to patient', patient.guardian_relationship, relationships, true)}
                                ${editField('guardian_contact_number', 'Guardian contact number', patient.guardian_contact, { required: true, maxlength: 11, pattern: '[0-9]{11}', oninput: "this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)", placeholder: '09xxxxxxxxx' })}
                                ${editField('guardian_email', 'Email', patient.guardian_email, { type: 'email', maxlength: 100 })}
                                ${editField('guardian_address', 'Guardian address', patient.guardian_address, { type: 'textarea', maxlength: 255, full: true })}
                            </div></div>
                        </div>
                    </section>
                    <div class="patient-edit-actions"><button type="button" class="usr-btn-secondary" id="patientEditCancel">Cancel</button><button type="submit" class="usr-btn-primary" id="patientEditSave"><i class="bi bi-check2" aria-hidden="true"></i><span>Save changes</span></button></div>
                </div>
            </form>`;

        bindEditForm(patient);
    }

    function bindEditForm(patient) {
        const form = detailsContent.querySelector('#patientEditForm');
        const saveButton = form.querySelector('#patientEditSave');
        const photoInput = form.querySelector('#patientEditPhoto');
        const photoPreview = form.querySelector('#patientEditPhotoPreview');
        const photoPlaceholder = form.querySelector('#patientEditPhotoPlaceholder');
        const photoFilename = form.querySelector('#patientEditPhotoFilename');
        let previewUrl = null;

        photoInput?.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) return;
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!allowedTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
                photoInput.value = '';
                if (window.Alert?.toastError) {
                    window.Alert.toastError(allowedTypes.includes(file.type)
                        ? 'The selected photo exceeds the 5 MB limit.'
                        : 'Choose a JPG, PNG, WEBP, or GIF photo.');
                }
                return;
            }
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            photoPreview.src = previewUrl;
            photoPreview.hidden = false;
            photoPlaceholder.hidden = true;
            photoFilename.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
        });

        document.getElementById('patientEditCancel').addEventListener('click', () => {
            detailsTitle.textContent = 'Patient details';
            renderPatientDetails(patient);
        });

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (!form.reportValidity()) return;

            const guardianContact = form.elements.namedItem('guardian_contact_number').value.trim();
            if (guardianContact && !guardianContact.match(/^[0-9]{11}$/)) {
                window.Alert?.toastWarning('Guardian contact number must contain exactly 11 digits.');
                form.elements.namedItem('guardian_contact_number').focus();
                return;
            }

            const guardianEmail = form.elements.namedItem('guardian_email').value.trim();
            if (guardianEmail && !guardianEmail.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                window.Alert?.toastWarning('Please provide a valid guardian email address.');
                form.elements.namedItem('guardian_email').focus();
                return;
            }

            const systolic = form.elements.namedItem('systolic_bp_mmhg');
            const diastolic = form.elements.namedItem('diastolic_bp_mmhg');
            if (systolic && diastolic) {
                if (Boolean(systolic.value.trim()) !== Boolean(diastolic.value.trim())) {
                    window.Alert?.toastWarning('Enter both systolic and diastolic blood pressure values.');
                    return;
                }
                if (systolic.value.trim() && Number(diastolic.value) >= Number(systolic.value)) {
                    window.Alert?.toastWarning('Diastolic blood pressure must be lower than systolic pressure.');
                    return;
                }
            }

            const confirmResult = window.Alert?.confirm
                ? await window.Alert.confirm('Save these patient and clinical details?', 'Confirm patient update', {
                    confirmButtonText: 'Save changes',
                    cancelButtonText: 'Review details',
                    reverseButtons: true
                })
                : { isConfirmed: window.confirm('Save these patient and clinical details?') };
            if (!confirmResult.isConfirmed) return;

            saveButton.disabled = true;
            saveButton.querySelector('span').textContent = 'Saving…';
            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' }
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Patient details could not be saved.');
                }

                await loadPatients(searchInput.value.trim());
                const updatedPatient = await fetchPatientDetails(patient.patient_id);
                renderPatientDetails(updatedPatient);
                window.Alert?.toastSuccess('Patient details updated successfully.');
                window.DrawerStateManager?.completeSubmit('patientDetailsDrawer');
            } catch (error) {
                console.error('Failed to update patient details:', error);
                window.Alert?.toastError(error.message || 'Patient details could not be saved.');
                saveButton.disabled = false;
                saveButton.querySelector('span').textContent = 'Save changes';
            } finally {
                if (previewUrl) URL.revokeObjectURL(previewUrl);
            }
        });
    }

    async function fetchPatientDetails(patientId) {
        const url = new URL(apiUrl, window.location.origin);
        url.searchParams.set('action', 'get_details');
        url.searchParams.set('patient_id', patientId);
        const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok || !data.success || !data.patient) {
            throw new Error(data.error || data.message || 'Patient details could not be loaded.');
        }
        return data.patient;
    }

    async function viewPatientProfile(patientId, trigger) {
        if (!detailsContent) return;
        detailsTrigger = trigger;
        window.DrawerStateManager?.setData('patientDetailsDrawer', { patientId: Number(patientId), mode: 'view' });
        setDetailsDrawerOpen(true);
        detailsContent.innerHTML = '<div class="patient-details-loading"><i class="bi bi-hourglass-split" aria-hidden="true"></i><span>Loading patient details...</span></div>';

        try {
            renderPatientDetails(await fetchPatientDetails(patientId));
        } catch (error) {
            console.error('Failed to load patient details:', error);
            detailsContent.innerHTML = '<div class="patient-details-loading patient-details-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>Patient details could not be loaded. Please close the drawer and try again.</span></div>';
        }
    }

    document.getElementById('patientDetailsDrawerCloseBtn')?.addEventListener('click', () => setDetailsDrawerOpen(false));
    detailsOverlay?.addEventListener('click', () => setDetailsDrawerOpen(false));
    async function editPatient(patientId) {
        if (!detailsContent) return;
        detailsTrigger = document.querySelector(`[data-patient-id="${patientId}"]`);
        window.DrawerStateManager?.setData('patientDetailsDrawer', { patientId: Number(patientId), mode: 'edit' });
        setDetailsDrawerOpen(true);
        detailsContent.innerHTML = '<div class="patient-details-loading"><i class="bi bi-hourglass-split" aria-hidden="true"></i><span>Loading patient details...</span></div>';

        try {
            const patient = await fetchPatientDetails(patientId);
            renderPatientEditor(patient);
            window.DrawerStateManager?.restoreFormState('patientDetailsDrawer');
        } catch (error) {
            console.error('Failed to load patient for editing:', error);
            detailsContent.innerHTML = '<div class="patient-details-loading patient-details-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>Patient details could not be loaded. Please close the drawer and try again.</span></div>';
        }
    }

    async function loadPatients(searchQuery = '') {
        try {
            const url = new URL(apiUrl, window.location.origin);
            url.searchParams.append('action', 'get_all');
            if (searchQuery) {
                url.searchParams.append('search', searchQuery);
            }
            if (pediatricianId) {
                url.searchParams.append('pediatrician_id', pediatricianId);
            }

            const response = await fetch(url.toString());
            const data = await response.json();

            if (data.success && data.patients) {
                currentData = data.patients;
                filteredData = data.patients;
                renderTable(filteredData);
            } else {
                renderTable([]);
            }
        } catch (error) {
            console.error('Failed to load patients:', error);
            tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="pediatrician-appointment-empty-cell">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Failed to load patients</strong>
                            <span>Please refresh the page</span>
                        </div>
                    </td>
                </tr>
            `;
            updateResultCount(0);
        }
    }

    function filterPatients(query) {
        if (!query || query.trim() === '') {
            filteredData = currentData;
        } else {
            const lowerQuery = query.toLowerCase();
            filteredData = currentData.filter(patient => {
                const fullName = [patient.first_name, patient.middle_name, patient.last_name]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                const guardianName = [patient.guardian_first, patient.guardian_middle, patient.guardian_last]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                const patientId = formatPatientId(patient.patient_id).toLowerCase();
                const address = (patient.address || '').toLowerCase();
                const contact = (patient.contact_number || '').toLowerCase();

                return fullName.includes(lowerQuery) ||
                       guardianName.includes(lowerQuery) ||
                       patientId.includes(lowerQuery) ||
                       address.includes(lowerQuery) ||
                       contact.includes(lowerQuery);
            });
        }

        renderTable(filteredData);

        if (filterReset) {
            filterReset.hidden = !query || query.trim() === '';
        }
    }

    searchInput.addEventListener('input', (e) => {
        const query = e.target.value;

        if (searchTimeout) {
            clearTimeout(searchTimeout);
        }

        searchTimeout = setTimeout(() => {
            filterPatients(query);
        }, 300);
    });

    if (filterReset) {
        filterReset.addEventListener('click', (e) => {
            e.preventDefault();
            searchInput.value = '';
            filterPatients('');
        });
    }

    if (scrollHint && tableWrapper) {
        tableWrapper.addEventListener('scroll', checkScrollHint);
        window.addEventListener('resize', checkScrollHint);
    }

    // The hint has to be recomputed after every render: the table is wider than its wrapper on most
    // desktops, and a listener that only runs on scroll never tells the user that.
    function checkScrollHint() {
        if (!scrollHint || !tableWrapper) return;
        scrollHint.hidden = tableWrapper.scrollWidth <= tableWrapper.clientWidth;
    }

    loadPatients();
    if (window.DrawerStateManager?.initialize('patientDetailsDrawer')) {
        const savedDrawer = window.DrawerStateManager.getData('patientDetailsDrawer');
        if (savedDrawer?.patientId) {
            if (savedDrawer.mode === 'edit') editPatient(savedDrawer.patientId);
            else viewPatientProfile(savedDrawer.patientId, null);
        }
    }

})();
