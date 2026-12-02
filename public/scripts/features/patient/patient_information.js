(function () {
    'use strict';

    const MODAL_ID = 'patientInformationModal';
    const hideForRole = window.PATIENT_INFORMATION_ROLE === 'Patient';

    let requestedPatientId = null;
    let loadingController = null;

    const text = (value) => String(value ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

    const show = (id, isVisible) => {
        const el = document.getElementById(id);
        if (el) el.hidden = !isVisible;
        return el;
    }

    const field = (label, value) => `<div class="pi-field"><span>${text(label)}</span><strong>${value || '—'}</strong></div>`;

    const PAYLOAD_CACHE_KEY = 'modal_patientInformationModal_payload';

    function stateStore() {
        const store = window.PCStateStore;
        return store && store.isSupported ? store : null;
    }

    function cachedPatient(patientId) {
        const store = stateStore();
        if (!store) return null;
        const cached = store.read(store.PAGE_PREFIX, PAYLOAD_CACHE_KEY, null);
        return cached && Number(cached.patient_id) === Number(patientId) ? cached : null;
    }

    function cachePatient(patient) {
        const store = stateStore();
        if (!store || !patient) return;
        store.write(store.PAGE_PREFIX, PAYLOAD_CACHE_KEY, patient);
    }

    const joinName = (...parts) => parts.map((part) => String(part || '').trim()).filter(Boolean).join(' ');

    const formatDate = (value) => {
        if (!value) return '';
        const parts = String(value).slice(0, 10).split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) return String(value);
        return new Intl.DateTimeFormat(undefined, { year: 'numeric', month: 'long', day: 'numeric' })
            .format(new Date(parts[0], parts[1] - 1, parts[2]));
    };

    function formatAge(birthDate) {
        if (!birthDate) return '—';
        const birth = new Date(`${String(birthDate).slice(0, 10)}T00:00:00`);
        if (Number.isNaN(birth.getTime())) return '—';
        const today = new Date();
        let years = today.getFullYear() - birth.getFullYear();
        const monthDiff = today.getMonth() - birth.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) years--;
        if (years >= 1) return `${years} yr`;
        const months = (today.getFullYear() - birth.getFullYear()) * 12 + monthDiff;
        return months <= 0 ? 'Newborn' : `${months} mo`;
    }

    function renderPatient(patient) {
        const fullName = joinName(patient.first_name, patient.middle_name, patient.last_name) || 'Unknown';
        const guardianName = joinName(patient.guardian_first_name, patient.guardian_middle_name, patient.guardian_last_name);
        const vitals = patient.latest_vital_signs || {};
        const bloodPressure = [vitals.systolic_bp_mmhg, vitals.diastolic_bp_mmhg]
            .some((value) => value !== null && value !== undefined && value !== '')
            ? `${vitals.systolic_bp_mmhg ?? '—'} / ${vitals.diastolic_bp_mmhg ?? '—'} mmHg`
            : '';
        const initials = [patient.first_name, patient.last_name]
            .filter(Boolean).map((part) => part.charAt(0)).join('').toUpperCase() || 'PT';

        const portrait = patient.photo_url
            ? `<img class="pi-portrait-img" src="${text(patient.photo_url)}" alt="Patient photo: ${text(fullName)}">`
            : `<span class="pi-portrait-fallback" aria-hidden="true">${text(initials)}</span>`;

        const account = patient.user_id ? `
            <section class="pi-section">
                <h3 class="pi-section-title">Account</h3>
                <div class="pi-grid">
                    ${field('Username', text(patient.user_username))}
                    ${field('Status', text(patient.user_status))}
                    ${field('Registered', text(formatDate(patient.user_created_at)))}
                </div>
            </section>` : '';

        return `
            <div class="pi-record">
                <div class="pi-identity">
                    <div class="pi-portrait">${portrait}</div>
                    <div class="pi-identity-text">
                        <strong>${text(fullName)}</strong>
                        <span>${text(String(patient.patient_id || 0).padStart(8, '0'))} · ${text(formatAge(patient.birth_date))} · ${text(patient.sex || '—')}</span>
                    </div>
                </div>
                <section class="pi-section">
                    <h3 class="pi-section-title">Patient information</h3>
                    <div class="pi-grid">
                        ${field('Date of birth', text(formatDate(patient.birth_date)))}
                        ${field('Birth time', text(patient.birth_time))}
                        ${field('Sex', text(patient.sex))}
                        ${field('Blood type', text(patient.blood_type))}
                        ${field('Contact number', text(patient.contact_number))}
                        ${field('PhilHealth number', text(patient.philhealth_no))}
                        ${field('Address', text(patient.address))}
                    </div>
                </section>
                <section class="pi-section">
                    <h3 class="pi-section-title">Parent / guardian</h3>
                    <div class="pi-grid">
                        ${field('Name', text(guardianName))}
                        ${field('Relationship', text(patient.guardian_relationship))}
                        ${field('Contact number', text(patient.guardian_contact))}
                        ${field('Email', text(patient.guardian_email))}
                        ${field('Address', text(patient.guardian_address))}
                    </div>
                </section>
                ${account}
                <section class="pi-section">
                    <h3 class="pi-section-title">Latest vital signs</h3>
                    ${patient.latest_vital_signs ? `
                        <p class="pi-measured">Measured ${text(vitals.measured_at || 'date unavailable')}</p>
                        <div class="pi-grid">
                            ${field('Temperature', vitals.temperature_c === null ? '' : `${text(vitals.temperature_c)} °C`)}
                            ${field('Pulse', vitals.pulse_rate_bpm === null ? '' : `${text(vitals.pulse_rate_bpm)} bpm`)}
                            ${field('Respiratory rate', vitals.respiratory_rate_per_min === null ? '' : `${text(vitals.respiratory_rate_per_min)} /min`)}
                            ${field('Blood pressure', text(bloodPressure))}
                            ${field('Oxygen saturation', vitals.oxygen_saturation_pct === null ? '' : `${text(vitals.oxygen_saturation_pct)}%`)}
                            ${field('Weight', vitals.weight_kg === null ? '' : `${text(vitals.weight_kg)} kg`)}
                            ${field('Height', vitals.height_cm === null ? '' : `${text(vitals.height_cm)} cm`)}
                            ${field('Head circumference', vitals.head_circumference_cm === null ? '' : `${text(vitals.head_circumference_cm)} cm`)}
                        </div>
                        ${vitals.notes ? `<p class="pi-notes">${text(vitals.notes)}</p>` : ''}`
                        : '<p class="pi-empty">No vital signs recorded.</p>'}
                </section>
            </div>`;
    }

    let paintedSignature = null;

    const signature = (patient) => `${patient.patient_id}|${patient.updated_at || patient.created_at || ''}`;

    function paint(patient) {
        const content = document.getElementById('patientInformationModalContent');
        if (!content) return;
        content.innerHTML = renderPatient(patient);
        paintedSignature = signature(patient);
        show('patientInformationModalLoading', false);
        show('patientInformationModalError', false);
        show('patientInformationModalContent', true);
    }

    async function loadPatient(patientId) {
        const apiBase = window.PATIENT_INFORMATION_API_URL;
        const content = document.getElementById('patientInformationModalContent');
        const target = Number(patientId);
        if (!apiBase || !content || !Number.isInteger(target) || target <= 0) return;

        // A record seen before on this page is shown straight away, then quietly replaced only if the
        // server still disagrees with it.
        const cached = cachedPatient(target);
        if (cached) {
            paint(cached);
        } else {
            show('patientInformationModalContent', false);
            show('patientInformationModalError', false);
            show('patientInformationModalLoading', true);
        }

        requestedPatientId = target;
        loadingController?.abort();
        loadingController = new AbortController();

        let message = 'Could not load patient information.';
        try {
            const url = `${apiBase}?action=get_details&patient_id=${target}`;
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: loadingController.signal
            });
            const payload = await response.json().catch(() => null);
            if (payload?.success && payload.patient) {
                if (requestedPatientId !== target) return;
                cachePatient(payload.patient);
                if (signature(payload.patient) !== paintedSignature) paint(payload.patient);
                return;
            }
            message = payload?.message || payload?.error || message;
        } catch (error) {
            if (error?.name === 'AbortError') return;
            console.warn('Patient information request failed.', error);
        }

        if (requestedPatientId !== target) return;
        if (cached) return;
        show('patientInformationModalLoading', false);
        const errorEl = document.getElementById('patientInformationModalErrorMessage');
        if (errorEl) errorEl.textContent = message;
        show('patientInformationModalError', true);
    }

    // The button only appears once a card knows which patient it is showing, and never on the
    // patient's own pages.
    function setButton(scope, patientId) {
        if (hideForRole || !scope) return;
        const buttons = scope.matches?.('[data-patient-info-button]')
            ? [scope]
            : [...scope.querySelectorAll('[data-patient-info-button]')];
        const id = Number(patientId) || 0;
        buttons.forEach((button) => {
            if (id > 0) {
                button.dataset.patientId = String(id);
                button.hidden = false;
            } else {
                delete button.dataset.patientId;
                button.hidden = true;
            }
        });
    }

    function resolvePatientId(button) {
        if (button.dataset.patientId) return Number(button.dataset.patientId);
        const scoped = button.closest('[data-patient-id]');
        if (scoped?.dataset.patientId) return Number(scoped.dataset.patientId);
        const card = button.closest('.ph-national-id');
        const shown = card?.querySelector('.ph-id-value-primary')?.textContent || '';
        return Number(shown.replace(/\D/g, '')) || 0;
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-patient-info-button]');
        if (!button || button.hidden) return;
        const patientId = resolvePatientId(button);
        if (!patientId) {
            window.Alert?.toastWarning?.('This patient record is not saved yet.');
            return;
        }
        window.openModal?.(MODAL_ID, { patient_id: patientId });
        loadPatient(patientId);
    });

    document.addEventListener('pcModalRestore', (event) => {
        if (event.detail?.modalId !== MODAL_ID || hideForRole) return;
        const patientId = Number(event.detail.data?.patient_id) || 0;
        if (!patientId) return;
        event.detail.claimed = true;
        loadPatient(patientId);
    });

    window.PatientInformation = { setButton, load: loadPatient };

    function init() {
        if (hideForRole) {
            document.querySelectorAll('[data-patient-info-button]').forEach((button) => {
                button.hidden = true;
            });
            return;
        }
        // Cards rendered by PHP already know their patient, so they arrive with the id inline.
        document.querySelectorAll('[data-patient-info-button][data-patient-id]').forEach((button) => {
            setButton(button, button.dataset.patientId);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
