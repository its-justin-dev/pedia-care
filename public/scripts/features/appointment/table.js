(function () {
    'use strict';

    const API_URL = window.APPOINTMENT_API_URL || '/api/appointments';
    const ROLE = window.APPOINTMENT_ROLE || 'staff';
    const isPediatrician = ROLE === 'pediatrician';
    const isPatient = ROLE === 'patient';

    const dateFilterInput = document.getElementById('patientApptDateInput') || document.getElementById('pediatricianApptDateInput');

    function readDateFilter() {
        if (!dateFilterInput) return '';
        const iso = String(dateFilterInput.dataset.date || dateFilterInput.value || '').trim();
        return /^\d{4}-\d{2}-\d{2}$/.test(iso) ? iso : '';
    }

    // Filters belong in the URL so a refresh, a bookmark or Back restores the same view.
    function syncFilterUrl(search, date) {
        const url = new URL(window.location.href);
        if (search) url.searchParams.set('search', search);
        else url.searchParams.delete('search');
        if (date) url.searchParams.set('date', date);
        else if (url.searchParams.has('date')) url.searchParams.set('date', '');
        window.history.replaceState({}, '', url);
    }

    if (!isPatient) {
        const formatAppointmentCode = (id) => `APT-${String(parseInt(id, 10) || 0).padStart(5, '0')}`;

        const tableBody = document.getElementById('pediatricianAppointmentTableBody');
        const searchInput = document.getElementById('pediatricianApptSearchInput');
        const dateInput = document.getElementById('pediatricianApptDateInput');
        const resetLink = document.getElementById('pediatricianAppointmentFilterReset');
        const resultsCount = document.getElementById('pediatricianAppointmentResultsCount');
        const scrollHint = document.getElementById('pediatricianAppointmentScrollHint');
        const tableWrapper = document.getElementById('pediatricianAppointmentTableWrapper');

        let debounceTimer = null;
        let totalCount = 0;

        async function fetchAppointments(search, date) {
            const params = new URLSearchParams({ action: 'get_appointments' });
            if (search) params.set('search', search);
            if (date) params.set('date', date);

            const res = await fetch(`${API_URL}?${params}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!res.ok) throw new Error(`Server error ${res.status}`);

            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to load appointments');

            return json.data;
        }

        function esc(text) {
            const d = document.createElement('div');
            d.textContent = String(text ?? '');
            return d.innerHTML;
        }

        function encodeJSON(obj) {
            return btoa(encodeURIComponent(JSON.stringify(obj)));
        }

        function decodeJSON(encoded) {
            return JSON.parse(decodeURIComponent(atob(encoded)));
        }

        function buildAvatar(patient) {
            const patientName = [patient.patient_first_name, patient.patient_middle_name, patient.patient_last_name].filter(Boolean).join(' ');
            const initials = esc(((patient.patient_first_name?.[0] ?? '') + (patient.patient_last_name?.[0] ?? '')).toUpperCase());
            const photo = patient.patient_photo_url;

            if (photo) {
                return `<img src="${esc(photo)}" alt="${esc(patientName)}" class="usr-profile-img" style="width:36px; height:36px; border-radius:50%; object-fit:cover; border:1.5px solid #cbd5e1;">`;
            } else {
                return `<div class="usr-avatar-circle" style="width:36px; height:36px; font-size: var(--fs-caption);">${initials}</div>`;
            }
        }

        function buildAge(birthDate, appointmentDate) {
            if (!birthDate || !appointmentDate) return '—';
            const birth = new Date(birthDate);
            const appt = new Date(appointmentDate);
            if (isNaN(birth.getTime()) || isNaN(appt.getTime())) return '—';

            const diff = new Date(appt - birth);
            const years = Math.floor(diff.getTime() / (1000 * 60 * 60 * 24 * 365.25));
            const months = Math.floor((diff.getTime() % (1000 * 60 * 60 * 24 * 365.25)) / (1000 * 60 * 60 * 24 * 30.44));
            return `${years}y ${months}m`;
        }

        function deriveQueueStatus(status) {
            const statusMap = {
                'Completed': 'Done',
                'Arrived': 'Waiting',
                'Scheduled': 'Not checked in',
                'Missed': 'Skipped',
                'Cancelled': 'Skipped',
            };
            return statusMap[status] || 'Not checked in';
        }

        function buildQueueStatusClass(queueStatus) {
            const statusMap = {
                'In Progress': 'pediatrician-appointment-queue-status-in-progress',
                'Waiting': 'pediatrician-appointment-queue-status-waiting',
                'Done': 'pediatrician-appointment-queue-status-done',
                'Skipped': 'pediatrician-appointment-queue-status-skipped',
            };
            return statusMap[queueStatus] || '';
        }

        function buildStatusClass(status) {
            const statusMap = {
                'Completed': 'sq-status-completed',
                'Scheduled': 'sq-status-scheduled',
                'Arrived': 'sq-status-arrived',
                'Missed': 'sq-status-missed',
                'Cancelled': 'sq-status-cancelled',
            };
            return statusMap[status] || '';
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            if (isNaN(date.getTime())) return 'Date unavailable';
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        function formatTime(timeStr) {
            const date = new Date(`2000-01-01T${timeStr}`);
            if (isNaN(date.getTime())) return 'Time unavailable';
            return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
        }

        function buildRow(appt) {
            const appointmentId = parseInt(appt.appointment_id, 10);
            const patientName = [appt.patient_first_name, appt.patient_middle_name, appt.patient_last_name].filter(Boolean).join(' ');
            const service = appt.service_name || 'Consultation';
            const assignedDoctor = appt.doctor_name || '';
            const status = appt.status || '';
            const remarks = appt.remarks || '';
            const queueNumber = appt.queue_number || '';
            const queueStatus = (appt.queue_status && appt.queue_status.trim() !== '') ? appt.queue_status : deriveQueueStatus(status);
            const bookingType = appt.booking_type || '';
            const age = buildAge(appt.birth_date, appt.appointment_date);

            const appointmentData = encodeJSON(appt);
            const queueStatusClass = buildQueueStatusClass(queueStatus);
            const statusClass = buildStatusClass(status);
            const hasQueue = parseInt(queueNumber, 10) > 0 && queueStatus !== '' && queueStatus.toLowerCase() !== 'not checked in';

            return `
                <tr class="pediatrician-appointment-row" data-appointment-data="${esc(appointmentData)}">
                    <td>
                        <span class="pediatrician-appointment-id pediatrician-appointment-data">${esc(formatAppointmentCode(appointmentId))}</span>
                    </td>
                    <td>
                        <strong class="pediatrician-appointment-data">${esc(formatDate(appt.appointment_date))}</strong>
                    </td>
                    <td>
                        <span class="pediatrician-appointment-cell-sub pediatrician-appointment-data">
                            ${esc(formatTime(appt.start_time))}
                            ${appt.end_time ? '–' + esc(formatTime(appt.end_time)) : ''}
                        </span>
                    </td>
                    <td>
                        <div class="usr-profile-cell">
                            ${buildAvatar(appt)}
                            <div class="usr-profile-info">
                                <strong class="pediatrician-appointment-data">${esc(patientName || 'Patient')}</strong>
                                <span class="pediatrician-appointment-cell-sub pediatrician-appointment-data">${esc(age)} · ${esc(appt.sex || '—')}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong class="pediatrician-appointment-data pediatrician-appointment-service-name">${esc(service)}</strong>
                        ${isPediatrician
                            ? `<span class="pediatrician-appointment-cell-sub pediatrician-appointment-data pediatrician-appointment-service-sub">${esc(bookingType)}</span>`
                            : `<span class="pediatrician-appointment-cell-sub pediatrician-appointment-data pediatrician-appointment-service-sub">${assignedDoctor ? 'Dr. ' + esc(assignedDoctor) : esc(bookingType)}</span>`
                        }
                    </td>
                    <td class="pediatrician-appointment-remarks pediatrician-appointment-data" title="${esc(remarks)}">
                        ${remarks.trim() ? esc(remarks) : '—'}
                    </td>
                    <td>
                        ${parseInt(queueNumber, 10) > 0
                            ? `<span class="pediatrician-appointment-data">No. ${parseInt(queueNumber, 10)}</span>`
                            : `<span class="pediatrician-appointment-data">—</span>`
                        }
                    </td>
                    <td><span class="pediatrician-appointment-cell-sub pediatrician-appointment-queue-status pediatrician-appointment-data ${queueStatusClass}">${esc(queueStatus || 'Not checked in')}</span></td>
                    <td><span class="sq-status-badge pediatrician-appointment-data ${statusClass}">${esc(status)}</span></td>
                    <td class="pediatrician-appointment-actions-td">
                        <div class="staff-appointment-row-actions">
                            <button type="button"
                                class="pediatrician-appointment-view-details"
                                data-appointment="${esc(appointmentData)}"
                                aria-haspopup="dialog">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                                <span>View details</span>
                            </button>
                            ${!isPediatrician && queueStatus.toLowerCase() === 'done' ? `
                            <button type="button"
                                class="staff-appointment-billing-button"
                                data-appointment="${esc(appointmentData)}"
                                data-appointment-id="${appointmentId}"
                                aria-label="Invoice for appointment ${esc(formatAppointmentCode(appointmentId))}"
                                title="Invoice &amp; Settlement">
                                <i class="bi bi-receipt" aria-hidden="true"></i>
                                <span>Invoice</span>
                            </button>
                            ` : ''}
                            ${['Scheduled', 'Arrived'].includes(status) && !['in progress', 'done', 'skipped'].includes(queueStatus.toLowerCase()) && (status === 'Scheduled' || queueStatus.toLowerCase() === 'waiting' || queueStatus.toLowerCase() === 'not checked in' || !queueStatus.trim()) ? `
                                <button type="button"
                                    class="staff-appointment-edit-button"
                                    data-appointment="${esc(appointmentData)}"
                                    data-user-role="${esc(ROLE)}"
                                    data-has-queue="${hasQueue ? '1' : '0'}"
                                    aria-label="Edit appointment ${esc(formatAppointmentCode(appointmentId))}"
                                    title="Edit appointment">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                    <span>Edit</span>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>`;
        }

        function showLoading() {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="10">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-hourglass-split" style="font-size: 2rem; color: #94a3b8;"></i>
                            <strong>Loading appointments...</strong>
                        </div>
                    </td>
                </tr>`;
        }

        function showError(message) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="10">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-exclamation-triangle" style="font-size: 2rem; color: #dc2626;"></i>
                            <strong>Unable to load appointments</strong>
                            <span>${esc(message)}</span>
                        </div>
                    </td>
                </tr>`;
        }

        function showEmpty() {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="10">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                            <strong>No appointments found</strong>
                            <span>Try changing your filters or check back when appointments are scheduled.</span>
                        </div>
                    </td>
                </tr>`;
        }

        function showNoResults() {
            return `
                <tr id="pediatricianAppointmentNoResults">
                    <td colspan="10">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                            <strong>No appointments match these filters</strong>
                            <span>Try changing your filters or check back when appointments are scheduled.</span>
                        </div>
                    </td>
                </tr>`;
        }

        function render(data) {
            totalCount = data.meta.total_count;
            const appointments = data.appointments;

            if (resultsCount) {
                const plural = totalCount === 1 ? '' : 's';
                resultsCount.textContent = `Showing ${data.meta.filtered_count.toLocaleString()} of ${totalCount.toLocaleString()} appointment${plural}`;
            }

            const hasFilter = (searchInput?.value.trim() !== '') || (readDateFilter() !== '');
            if (resetLink) resetLink.hidden = !hasFilter;

            if (appointments.length === 0 && totalCount === 0) {
                showEmpty();
            } else if (appointments.length === 0) {
                tableBody.innerHTML = showNoResults();
            } else {
                tableBody.innerHTML = appointments.map(buildRow).join('') + showNoResults();
                const nr = document.getElementById('pediatricianAppointmentNoResults');
                if (nr) nr.hidden = true;
            }

            checkOverflow();
        }

        async function load() {
            const search = searchInput?.value.trim() ?? '';
            const date = readDateFilter();
            syncFilterUrl(search, date);

            showLoading();

            try {
                const data = await fetchAppointments(search, date);
                render(data);
            } catch (err) {
                console.error('Appointment fetch error:', err);
                showError(err.message || 'Please try again later.');
            }
        }

        function checkOverflow() {
            if (tableWrapper && scrollHint) {
                scrollHint.hidden = tableWrapper.scrollWidth <= tableWrapper.clientWidth;
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(load, 300);
            });
        }

        if (dateInput) {
            dateInput.addEventListener('change', load);
        }

        if (resetLink) {
            resetLink.addEventListener('click', (e) => {
                e.preventDefault();
                if (searchInput) searchInput.value = '';
                if (dateInput) {
                    dateInput.value = '';
                    delete dateInput.dataset.date;
                }
                if (window.PageStateManager) {
                    const namespace = isPediatrician ? 'pediatrician_appointment' : (ROLE === 'administrator' ? 'admin_appointment' : 'staff_appointment');
                    window.PageStateManager.clearNamespace(namespace);
                }
                load();
            });
        }

        window.addEventListener('resize', checkOverflow);

        tableBody.addEventListener('click', (event) => {

            const viewButton = event.target.closest('.pediatrician-appointment-view-details');
            if (viewButton) {
                try {
                    const data = decodeJSON(viewButton.dataset.appointment || '{}');

                    const drawerEvent = new CustomEvent('openAppointmentDrawer', { detail: data });
                    document.dispatchEvent(drawerEvent);
                } catch (error) {
                    console.error('Could not open patient details:', error);
                }
                return;
            }

            const invoiceButton = event.target.closest('.staff-appointment-billing-button');
            if (invoiceButton) {
                try {
                    const data = decodeJSON(invoiceButton.dataset.appointment || '{}');

                    const invoiceEvent = new CustomEvent('openAppointmentInvoice', { detail: data });
                    document.dispatchEvent(invoiceEvent);
                } catch (error) {
                    console.error('Could not open invoice:', error);
                }
                return;
            }

            const editButton = event.target.closest('.staff-appointment-edit-button');
            if (editButton) {
                try {
                    const data = decodeJSON(editButton.dataset.appointment || '{}');

                    const editEvent = new CustomEvent('openAppointmentEditor', {
                        detail: {
                            data,
                            userRole: editButton.dataset.userRole,
                            hasQueue: editButton.dataset.hasQueue === '1'
                        }
                    });
                    document.dispatchEvent(editEvent);
                } catch (error) {
                    console.error('Could not open editor:', error);
                }
                return;
            }
        });

        load();
    }

    if (isPatient) {
        const formatAppointmentCode = (id) => `APT-${String(parseInt(id, 10) || 0).padStart(5, '0')}`;

        const tableBody = document.getElementById('patientApptTableBody');
        const searchInput = document.getElementById('patientApptSearchInput');
        const dateInput = document.getElementById('patientApptDateInput');
        const resetLink = document.getElementById('patientApptFilterReset');
        const resultsCount = document.getElementById('patientApptResultsCount');
        const scrollHint = document.getElementById('patientApptScrollHint');
        const tableWrapper = document.getElementById('patientApptTableWrapper');

        let debounceTimer = null;
        let totalCount = 0;

        async function fetchAppointments(search, date) {
            const params = new URLSearchParams({ action: 'get_appointments' });
            if (search) params.set('search', search);
            if (date) params.set('date', date);

            const res = await fetch(`${API_URL}?${params}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!res.ok) throw new Error(`Server error ${res.status}`);

            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to load appointments');

            return json.data;
        }

        function esc(text) {
            const d = document.createElement('div');
            d.textContent = String(text ?? '');
            return d.innerHTML;
        }

        function buildStatusClass(status) {
            const statusMap = {
                'Completed': 'sq-status-completed',
                'Scheduled': 'sq-status-scheduled',
                'Arrived': 'sq-status-arrived',
                'Missed': 'sq-status-missed',
                'Cancelled': 'sq-status-cancelled',
            };
            return statusMap[status] || '';
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            if (isNaN(date.getTime())) return 'Date unavailable';
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        function formatTime(timeStr) {
            const date = new Date(`2000-01-01T${timeStr}`);
            if (isNaN(date.getTime())) return 'Time unavailable';
            return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
        }

        function buildRow(appt) {
            const appointmentId = parseInt(appt.appointment_id, 10);
            const service = appt.service_name || 'Type unavailable';
            const doctorName = appt.doctor_name || '';
            const status = appt.status || '';
            const remarks = appt.remarks || '';
            const bookingType = appt.booking_type || 'Online';
            const queueStatus = ((appt.queue_status || '').trim() || '').toLowerCase();
            const isQueueBlocked = ['in progress', 'done', 'skipped'].includes(queueStatus);
            const appointmentTimestamp = new Date(`${appt.appointment_date} ${appt.start_time}`);
            const isPast = appointmentTimestamp < new Date();

            const statusClass = buildStatusClass(status);

            return `
                <tr class="usr-row patient-appt-row">
                    <td>
                        <span class="pat-appt-id pat-appt-data">${esc(formatAppointmentCode(appointmentId))}</span>
                    </td>
                    <td>
                        <div class="pat-appt-date pat-appt-data">
                            <span>${esc(formatDate(appt.appointment_date))}</span>
                        </div>
                    </td>
                    <td>
                        <div class="pat-appt-time pat-appt-data">
                            ${esc(formatTime(appt.start_time))}
                            ${appt.end_time ? '–' + esc(formatTime(appt.end_time)) : ''}
                        </div>
                    </td>
                    <td>
                        <span class="pat-appt-type pat-appt-data">${esc(service)}</span>
                    </td>
                    <td>
                        <div class="pat-appt-time pat-appt-data">
                            ${doctorName ? esc('Dr. ' + doctorName) : 'Not assigned'}
                        </div>
                    </td>
                    <td>
                        ${remarks
                            ? `<p class="pat-appt-remarks pat-appt-data" title="${esc(remarks)}">${esc(remarks.substring(0, 54))}${remarks.length > 54 ? '…' : ''}</p>`
                            : `<span class="pat-appt-muted pat-appt-data">—</span>`
                        }
                    </td>
                    <td><span class="pat-appt-booking-type pat-appt-data">${esc(bookingType)}</span></td>
                    <td>
                        <span class="sq-status-badge pat-appt-data ${statusClass}">
                            ${esc(status || 'Status unavailable')}
                        </span>
                    </td>
                    <td>
                        <div class="staff-appointment-row-actions" style="justify-content:center;">
                            ${status === 'Scheduled' && !isPast && !isQueueBlocked ? `
                                <button type="button"
                                    class="staff-appointment-edit-button"
                                    title="Edit appointment"
                                    aria-label="Edit appointment"
                                    data-appointment-id="${appointmentId}"
                                    data-slot-id="${parseInt(appt.slot_id, 10)}"
                                    data-service-id="${parseInt(appt.service_id, 10)}"
                                    data-date="${esc(appt.appointment_date)}"
                                    data-remarks="${esc(remarks)}"
                                    onclick="openAppointmentEdit(this)">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                    <span>Edit</span>
                                </button>
                                <button type="button"
                                    class="staff-appointment-cancel-button danger"
                                    title="Cancel Appointment"
                                    aria-label="Cancel appointment"
                                    onclick="openCancelModal(${appointmentId}, '${esc(formatDate(appt.appointment_date))}')">
                                    <i class="bi bi-x-circle" aria-hidden="true"></i>
                                    <span>Cancel</span>
                                </button>
                            ` : '<span style="color:#94a3b8; font-size: var(--fs-caption);">—</span>'}
                        </div>
                    </td>
                </tr>`;
        }

        function showLoading() {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="9" class="pat-appt-empty">
                        <i class="bi bi-hourglass-split" style="font-size: 2rem; color: #94a3b8;"></i>
                        <strong>Loading appointments...</strong>
                    </td>
                </tr>`;
        }

        function showError(message) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="9" class="pat-appt-empty">
                        <i class="bi bi-exclamation-triangle" style="font-size: 2rem; color: #dc2626;"></i>
                        <strong>Unable to load appointments</strong>
                        <span>${esc(message)}</span>
                    </td>
                </tr>`;
        }

        function showEmpty() {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="9" class="pat-appt-empty">
                        <i class="bi bi-calendar-x"></i>
                        <strong>No appointments yet</strong>
                        <p>Schedule a consultation to see its date, time, type, and doctor details here.</p>
                    </td>
                </tr>`;
        }

        function showNoResults() {
            return `
                <tr id="patientApptNoResults">
                    <td colspan="9" class="pat-appt-empty">
                        <i class="bi bi-calendar-x"></i>
                        <strong>No appointments match these filters</strong>
                        <p>Try changing or clearing your search and filters.</p>
                    </td>
                </tr>`;
        }

        function render(data) {
            totalCount = data.meta.total_count;
            const appointments = data.appointments;

            if (resultsCount) {
                const plural = totalCount === 1 ? '' : 's';
                resultsCount.textContent = `Showing ${data.meta.filtered_count.toLocaleString()} of ${totalCount.toLocaleString()} appointment${plural}`;
            }

            const hasFilter = (searchInput?.value.trim() !== '') || (readDateFilter() !== '');
            if (resetLink) resetLink.hidden = !hasFilter;

            if (appointments.length === 0 && totalCount === 0) {
                showEmpty();
            } else if (appointments.length === 0) {
                tableBody.innerHTML = showNoResults();
            } else {
                tableBody.innerHTML = appointments.map(buildRow).join('') + showNoResults();
                const nr = document.getElementById('patientApptNoResults');
                if (nr) nr.hidden = true;
            }

            checkOverflow();
        }

        function checkOverflow() {
            if (tableWrapper && scrollHint) {
                scrollHint.hidden = tableWrapper.scrollWidth <= tableWrapper.clientWidth;
            }
        }

        async function load() {
            const search = searchInput?.value.trim() ?? '';
            const date = readDateFilter();
            syncFilterUrl(search, date);

            showLoading();

            try {
                const data = await fetchAppointments(search, date);
                render(data);
            } catch (err) {
                console.error('Appointment fetch error:', err);
                showError(err.message || 'Please try again later.');
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(load, 300);
            });
        }

        if (dateInput) {
            dateInput.addEventListener('change', load);
        }

        if (resetLink) {
            resetLink.addEventListener('click', (e) => {
                e.preventDefault();
                if (searchInput) searchInput.value = '';
                if (dateInput) {
                    dateInput.value = '';
                    delete dateInput.dataset.date;
                }
                if (window.PageStateManager) {
                    const namespace = 'patient_appointment';
                    window.PageStateManager.clearNamespace(namespace);
                }
                load();
            });
        }

        window.addEventListener('resize', checkOverflow);

        tableBody.addEventListener('click', (event) => {

        });

        load();
    }

    const wrapper = document.getElementById('pediatricianAppointmentTableWrapper');
    const hint = document.getElementById('pediatricianAppointmentScrollHint');
    const table = document.getElementById('pediatricianAppointmentTable');
    if (wrapper && hint) {
        let frameRequest = null;

        function updateHint() {
            frameRequest = null;
            hint.hidden = (wrapper.scrollWidth - wrapper.clientWidth) <= 1;
        }

        function scheduleUpdateHint() {
            if (frameRequest !== null) return;
            frameRequest = requestAnimationFrame(updateHint);
        }

        updateHint();
        window.addEventListener('resize', scheduleUpdateHint);

        if (table && typeof ResizeObserver === 'function') {
            const observer = new ResizeObserver(scheduleUpdateHint);
            observer.observe(table);
            observer.observe(wrapper);
        }

        if (table && typeof MutationObserver === 'function') {
            new MutationObserver(scheduleUpdateHint).observe(table, {
                attributes: true,
                attributeFilter: ['hidden', 'style', 'class'],
                subtree: true
            });
        }
    }
})();
