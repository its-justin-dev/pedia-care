const apiUrl = window.USERS_API_URL || '/api/admin/users';
const patientsApiUrl = window.PATIENTS_API_URL || window.PATIENTS_TABLE_API_URL || (
    window.USERS_API_URL ? window.USERS_API_URL.replace(/\/api\/admin\/users\/?$/, '/api/patients') : '/api/patients'
);

document.addEventListener('DOMContentLoaded', function () {
    async function fetchUsers(search = '', role = '') {
        try {
            const response = await fetch(`${apiUrl}?action=get_records&search=${encodeURIComponent(search)}&role=${encodeURIComponent(role)}`);
            const data = await response.json();

            if (!data.success || !data.data) {
                showError('Failed to load users. Please try again.');
                return;
            }

            renderUsersTable(data.data.records, data.data.meta);
        } catch (error) {
            console.error('Error fetching users:', error);
            showError('Error loading users. Please try again.');
        }
    }

    function renderUsersTable(users, meta = {}) {
        const tbody = document.getElementById('usersTableBody');
        const resultCount = document.getElementById('usersResultCount');
        const emptyState = tbody && tbody.querySelector('.medrec-empty');

        const totalCount = meta.total_count || (users ? users.length : 0);
        const filteredCount = meta.filtered_count || (users ? users.length : 0);
        const plural = totalCount === 1 ? '' : 's';

        if (!users || users.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="medrec-empty">
                        <i class="bi bi-search medrec-empty-icon"></i>
                        <strong class="medrec-empty-title">No users found</strong>
                    </td>
                </tr>
            `;
            if (resultCount) resultCount.textContent = '0';
            return;
        }

        if (resultCount) {
            resultCount.textContent = `Showing ${filteredCount.toLocaleString()} of ${totalCount.toLocaleString()} user${plural}`;
        }

        let html = '';
        users.forEach(user => {
            const roleLabel = user.role ? user.role.charAt(0).toUpperCase() + user.role.slice(1) : 'Unknown';
            const userId = user.user_id || user.id || '';
            const patientId = user.patient_id || 0;
            const isPatient = user.role === 'Patient' && patientId > 0;

            html += `
                <tr data-user-id="${userId}">
                    <td>${htmlspecialchars(user.username)}</td>
                    <td><span class="badge bg-primary rounded-pill small">${htmlspecialchars(roleLabel)}</span></td>
                    <td>${htmlspecialchars(user.first_name || '')}</td>
                    <td>${htmlspecialchars(user.middle_name || '')}</td>
                    <td>${htmlspecialchars(user.last_name || '')}</td>
                    <td>${htmlspecialchars(user.contact_number || '')}</td>
                    <td class="medrec-actions">
                        <button class="medrec-view-btn view-user-btn" data-user-id="${userId}" data-role="${user.role}" data-patient-id="${patientId}" title="View user details">
                            <i class="bi bi-person"></i>
                            <span>View User</span>
                        </button>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;

        attachActionListeners();
    }

    function attachActionListeners() {
        document.querySelectorAll('.view-user-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const role = this.getAttribute('data-role');
                const patientId = this.getAttribute('data-patient-id');
                viewUser(userId, role, patientId);
            });
        });
    }

    async function viewUser(userId, role, patientId) {
        window.DrawerStateManager?.setData('userDetailsDrawer', {
            userId: Number(userId) || 0,
            role,
            patientId: Number(patientId) || 0
        });
        openUserDrawer();
        const drawerTitle = document.getElementById('userDetailsDrawerTitle');
        const drawerContent = document.getElementById('userDetailsContent');

        if (drawerTitle) {
            drawerTitle.textContent = `${role.charAt(0).toUpperCase() + role.slice(1)} details`;
        }

        if (drawerContent) {
            drawerContent.innerHTML = `
                <div class="patient-details-loading">
                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                    <span>Loading ${role.toLowerCase()} details...</span>
                </div>
            `;
        }

        try {
            if (role === 'Patient' && patientId > 0) {
                const url = new URL(patientsApiUrl, window.location.origin);
                url.searchParams.set('action', 'get_details');
                url.searchParams.set('patient_id', patientId);

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.error || data.message || 'Failed to fetch patient data.');
                }
                const patient = data.patient || data.data;
                if (!patient) {
                    throw new Error('Patient details not found.');
                }
                renderPatientDetails(patient);
            } else {
                const url = new URL(apiUrl, window.location.origin);
                url.searchParams.set('action', 'get_details');
                url.searchParams.set('user_id', userId);

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.error || data.message || 'Failed to fetch user data.');
                }
                const user = data.user || data.data;
                if (!user) {
                    throw new Error('User details not found.');
                }
                renderUserDetails(user, role);
            }
        } catch (error) {
            console.error('Failed to load user details:', error);
            if (drawerContent) {
                drawerContent.innerHTML = `
                    <div class="patient-details-loading patient-details-error">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span>${htmlspecialchars(error.message || 'Failed to load user details.')}</span>
                    </div>
                `;
            }
            if (typeof window.Alert !== 'undefined') {
                window.Alert.toastError(error.message || 'Failed to load user details');
            } else {
                alert(error.message || 'Failed to load user details');
            }
        }
    }

    async function viewPatient(patientId) {
        viewUser(null, 'Patient', patientId);
    }

    function renderPatientDetails(patient) {
        const drawerContent = document.getElementById('userDetailsContent');
        if (!drawerContent) return;

        const fullName = [patient.first_name, patient.middle_name, patient.last_name].filter(Boolean).join(' ') || 'Unknown';
        const guardianName = [patient.guardian_first_name, patient.guardian_middle_name, patient.guardian_last_name]
            .filter(Boolean)
            .join(' ') || '—';
        const initials = [patient.first_name, patient.last_name].filter(Boolean).map(name => name.charAt(0)).join('').toUpperCase() || 'PT';

        drawerContent.innerHTML = `
            <div class="patient-details-record">
                <div class="patient-details-identity">
                    <div class="patient-details-portrait">
                        ${patient.photo_url ? `<img src="${htmlspecialchars(patient.photo_url)}" alt="${htmlspecialchars(fullName)}" class="patients-avatar-img">` : `<span class="patients-avatar" aria-hidden="true">${initials}</span>`}
                    </div>
                    <div class="patient-details-info">
                        <strong>${htmlspecialchars(fullName)}</strong>
                        <span>${htmlspecialchars(patient.sex || '—')}</span>
                    </div>
                </div>
                <section class="patient-details-section">
                    <h3>Patient information</h3>
                    <div class="patient-details-grid">
                        <div class="patient-details-field"><span>Date of birth</span><strong>${htmlspecialchars(patient.birth_date || '—')}</strong></div>
                        <div class="patient-details-field"><span>Sex</span><strong>${htmlspecialchars(patient.sex || '—')}</strong></div>
                        <div class="patient-details-field"><span>Blood type</span><strong>${htmlspecialchars(patient.blood_type || '—')}</strong></div>
                        <div class="patient-details-field"><span>Contact number</span><strong>${htmlspecialchars(patient.contact_number || '—')}</strong></div>
                        <div class="patient-details-field"><span>PhilHealth number</span><strong>${htmlspecialchars(patient.philhealth_no || '—')}</strong></div>
                        <div class="patient-details-field"><span>Address</span><strong>${htmlspecialchars(patient.address || '—')}</strong></div>
                    </div>
                </section>
                <section class="patient-details-section">
                    <h3>Guardian</h3>
                    <div class="patient-details-grid">
                        <div class="patient-details-field"><span>Name</span><strong>${htmlspecialchars(guardianName)}</strong></div>
                        <div class="patient-details-field"><span>Relationship</span><strong>${htmlspecialchars(patient.guardian_relationship || '—')}</strong></div>
                        <div class="patient-details-field"><span>Contact number</span><strong>${htmlspecialchars(patient.guardian_contact || '—')}</strong></div>
                        <div class="patient-details-field"><span>Email</span><strong>${htmlspecialchars(patient.guardian_email || '—')}</strong></div>
                        <div class="patient-details-field"><span>Address</span><strong>${htmlspecialchars(patient.guardian_address || '—')}</strong></div>
                    </div>
                </section>
            </div>
        `;
    }

    function renderUserDetails(user, role) {
        const drawerContent = document.getElementById('userDetailsContent');
        if (!drawerContent) return;

        const fullName = [user.first_name, user.middle_name, user.last_name, user.suffix].filter(Boolean).join(' ') || 'Unknown';
        const initials = [user.first_name, user.last_name].filter(Boolean).map(name => name.charAt(0)).join('').toUpperCase() || 'US';

        let roleSpecificFields = '';
        let profileSection = '';

        if (role === 'Pediatrician') {
            const pediatricianName = [user.pediatrician_first_name, user.pediatrician_middle_name, user.pediatrician_last_name, user.pediatrician_suffix].filter(Boolean).join(' ') || '—';
            const consultationFee = user.consultation_fee !== null && user.consultation_fee !== undefined && user.consultation_fee !== ''
                ? ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + parseFloat(user.consultation_fee).toFixed(2)
                : '—';
            const yearsExperience = user.years_experience !== null && user.years_experience !== undefined && user.years_experience !== ''
                ? String(user.years_experience)
                : '—';
            roleSpecificFields = `
                <div class="patient-details-field"><span>Doctor code</span><strong>${htmlspecialchars(user.doctor_code || '—')}</strong></div>
                <div class="patient-details-field"><span>PRC license number</span><strong>${htmlspecialchars(user.prc_license_number || user.license_number || '—')}</strong></div>
                <div class="patient-details-field"><span>PRC license expiry</span><strong>${htmlspecialchars(user.prc_license_expiry || '—')}</strong></div>
                <div class="patient-details-field"><span>PTR number</span><strong>${htmlspecialchars(user.ptr_number || '—')}</strong></div>
                <div class="patient-details-field"><span>PhilHealth accreditation</span><strong>${htmlspecialchars(user.philhealth_accreditation_no || '—')}</strong></div>
                <div class="patient-details-field"><span>Specialty</span><strong>${htmlspecialchars(user.specialty || user.specialization || '—')}</strong></div>
                <div class="patient-details-field"><span>Subspecialty</span><strong>${htmlspecialchars(user.subspecialty || '—')}</strong></div>
                <div class="patient-details-field"><span>Consultation fee</span><strong>${consultationFee}</strong></div>
                <div class="patient-details-field"><span>Years of experience</span><strong>${htmlspecialchars(yearsExperience)}</strong></div>
            `;
            profileSection = `
                <section class="patient-details-section">
                    <h3>Pediatrician profile</h3>
                    <div class="patient-details-grid">
                        <div class="patient-details-field"><span>Full name</span><strong>${htmlspecialchars(pediatricianName)}</strong></div>
                        <div class="patient-details-field"><span>Sex</span><strong>${htmlspecialchars(user.pediatrician_sex || '—')}</strong></div>
                        <div class="patient-details-field"><span>Date of birth</span><strong>${htmlspecialchars(user.pediatrician_date_of_birth || '—')}</strong></div>
                        <div class="patient-details-field"><span>Contact number</span><strong>${htmlspecialchars(user.pediatrician_contact_number || user.contact_number || '—')}</strong></div>
                        <div class="patient-details-field"><span>Email</span><strong>${htmlspecialchars(user.pediatrician_email || user.email || '—')}</strong></div>
                        <div class="patient-details-field"><span>Clinic address</span><strong>${htmlspecialchars(user.clinic_address || '—')}</strong></div>
                        <div class="patient-details-field"><span>Hospital affiliation</span><strong>${htmlspecialchars(user.hospital_affiliation || '—')}</strong></div>
                        <div class="patient-details-field"><span>Education</span><strong>${htmlspecialchars(user.education || '—')}</strong></div>
                        <div class="patient-details-field"><span>Board certifications</span><strong>${htmlspecialchars(user.board_certifications || '—')}</strong></div>
                        <div class="patient-details-field"><span>Biography</span><strong>${htmlspecialchars(user.biography || '—')}</strong></div>
                    </div>
                </section>
            `;
        } else if (role === 'Staff' || role === 'Receptionist') {
            roleSpecificFields = `
                <div class="patient-details-field"><span>Staff code</span><strong>${htmlspecialchars(user.staff_code || '—')}</strong></div>
                <div class="patient-details-field"><span>Job title</span><strong>${htmlspecialchars(user.job_title || '—')}</strong></div>
            `;
            profileSection = `
                <section class="patient-details-section">
                    <h3>Staff profile</h3>
                    <div class="patient-details-grid">
                        <div class="patient-details-field"><span>Full name</span><strong>${[user.staff_first_name, user.staff_middle_name, user.staff_last_name, user.staff_suffix].filter(Boolean).join(' ') || '—'}</strong></div>
                        <div class="patient-details-field"><span>Contact number</span><strong>${htmlspecialchars(user.staff_contact_number || '—')}</strong></div>
                        <div class="patient-details-field"><span>Email</span><strong>${htmlspecialchars(user.staff_email || '—')}</strong></div>
                    </div>
                </section>
            `;
        } else if (role === 'Administrator') {
            roleSpecificFields = `
                <div class="patient-details-field"><span>Admin code</span><strong>${htmlspecialchars(user.admin_code || '—')}</strong></div>
            `;
            profileSection = `
                <section class="patient-details-section">
                    <h3>Administrator profile</h3>
                    <div class="patient-details-grid">
                        <div class="patient-details-field"><span>Full name</span><strong>${[user.admin_first_name, user.admin_middle_name, user.admin_last_name, user.admin_suffix].filter(Boolean).join(' ') || '—'}</strong></div>
                        <div class="patient-details-field"><span>Contact number</span><strong>${htmlspecialchars(user.admin_contact_number || '—')}</strong></div>
                        <div class="patient-details-field"><span>Email</span><strong>${htmlspecialchars(user.admin_email || '—')}</strong></div>
                    </div>
                </section>
            `;
        }

        drawerContent.innerHTML = `
            <div class="patient-details-record">
                <div class="patient-details-identity">
                    <div class="patient-details-portrait">
                        <span class="patients-avatar" aria-hidden="true">${initials}</span>
                    </div>
                    <div class="patient-details-info">
                        <strong>${htmlspecialchars(fullName)}</strong>
                        <span>${role.charAt(0).toUpperCase() + role.slice(1)} · ${user.username || '—'}</span>
                    </div>
                </div>
                <section class="patient-details-section">
                    <h3>Account information</h3>
                    <div class="patient-details-grid">
                        <div class="patient-details-field"><span>Username</span><strong>${htmlspecialchars(user.username || '—')}</strong></div>
                        <div class="patient-details-field"><span>Email</span><strong>${htmlspecialchars(user.email || '—')}</strong></div>
                        <div class="patient-details-field"><span>Contact number</span><strong>${htmlspecialchars(user.contact_number || '—')}</strong></div>
                        ${roleSpecificFields}
                    </div>
                </section>
                ${profileSection}
            </div>
        `;
    }

    function openUserDrawer() {
        const drawer = document.getElementById('userDetailsDrawer');
        const overlay = document.getElementById('userDetailsDrawer-overlay');
        if (drawer) {
            drawer.classList.add('open');
            drawer.setAttribute('aria-hidden', 'false');
        }
        if (overlay) {
            overlay.classList.add('open');
            overlay.setAttribute('aria-hidden', 'false');
        }
        document.body.classList.add('pc-drawer-lock');
        window.DrawerStateManager?.onOpen('userDetailsDrawer');
    }

    function closeUserDrawer() {
        const drawer = document.getElementById('userDetailsDrawer');
        const overlay = document.getElementById('userDetailsDrawer-overlay');
        if (drawer) {
            drawer.classList.remove('open');
            drawer.setAttribute('aria-hidden', 'true');
        }
        if (overlay) {
            overlay.classList.remove('open');
            overlay.setAttribute('aria-hidden', 'true');
        }
        if (!document.querySelector('.pc-drawer.open')) {
            document.body.classList.remove('pc-drawer-lock');
        }
        window.DrawerStateManager?.onClose('userDetailsDrawer');
    }

    function openPatientDrawer() {
        openUserDrawer();
    }

    function closePatientDrawer() {
        closeUserDrawer();
    }

    function htmlspecialchars(text) {
        return String(text || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function ucfirst(str) {
        return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
    }

    function showError(message) {
        const tbody = document.getElementById('usersTableBody');
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="7" class="medrec-empty text-center"><strong>${htmlspecialchars(message)}</strong></td></tr>`;
        }
    }

    const searchInput = document.getElementById('usersSearchInput');
    const roleFilter = document.getElementById('usersRoleFilter');
    const filterReset = document.getElementById('usersFilterReset');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const search = this.value.trim();
            const role = roleFilter?.value || '';
            fetchUsers(search, role);
            
            if (filterReset) {
                filterReset.hidden = search === '' && role === '';
            }
        });
    }

    if (roleFilter) {
        roleFilter.addEventListener('change', function() {
            const search = searchInput?.value.trim() || '';
            const role = this.value;
            fetchUsers(search, role);
            
            if (filterReset) {
                filterReset.hidden = search === '' && role === '';
            }
        });
    }

    if (filterReset) {
        filterReset.addEventListener('click', function(e) {
            e.preventDefault();
            if (searchInput) searchInput.value = '';
            if (roleFilter) roleFilter.value = '';
            fetchUsers('', '');
            this.hidden = true;
        });
    }

    fetchUsers('', '');

    document.getElementById('userDetailsDrawerCloseBtn')?.addEventListener('click', closeUserDrawer);
    document.querySelector('#userDetailsDrawer .pc-drawer-close')?.addEventListener('click', closeUserDrawer);
    document.getElementById('userDetailsDrawer-overlay')?.addEventListener('click', closeUserDrawer);

    if (window.DrawerStateManager?.initialize('userDetailsDrawer')) {
        const savedUser = window.DrawerStateManager.getData('userDetailsDrawer');
        if (savedUser?.role) {
            viewUser(savedUser.userId || null, savedUser.role, savedUser.patientId || 0);
        }
    }

    const tableWrapper = document.getElementById('usersTableWrapper');
    const scrollHint = document.getElementById('usersScrollHint');
    if (tableWrapper && scrollHint) {
        function checkOverflow() {
            scrollHint.hidden = tableWrapper.scrollWidth <= tableWrapper.clientWidth;
        }
        checkOverflow();
        window.addEventListener('resize', checkOverflow);
    }
});