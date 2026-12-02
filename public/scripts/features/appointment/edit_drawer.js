(function () {

    document.addEventListener('openAppointmentEditor', (event) => {
        const form = document.getElementById('staffAppointmentEditForm');
        if (!form) {
            console.error('Edit form not found');
            return;
        }
        try {
            const { data, userRole, hasQueue } = event.detail;
            if (userRole) {
                form.dataset.userRole = userRole;
            }
            if (hasQueue !== undefined) {
                data._hasQueue = hasQueue;
            }
            openEditor(data, null);
        } catch (error) {
            console.error('Could not load appointment for editing.', error);
            window.Alert?.toastError('Appointment details could not be opened. Refresh and try again.');
        }
    });

    const form = document.getElementById('staffAppointmentEditForm');
    if (!form) return;

    const drawerId = 'staffAppointmentEditDrawer';
    const drawer = document.getElementById(drawerId);
    const overlay = document.getElementById(`${drawerId}-overlay`);
    const payload = window.PC_WALKIN_BOOKING_PAYLOAD || { today: '', last: '', calendar: {}, slots: {} };
    const calendarData = payload.calendar || {};
    const slotData = payload.slots || {};
    const sections = Array.from(form.querySelectorAll('.staff-appointment-edit-step'));
    const stepperItems = Array.from(form.querySelectorAll('.staff-appointment-edit-stepper .reg-stepper-item'));
    const serviceCards = Array.from(form.querySelectorAll('.bk-type'));
    const wizardBody = document.getElementById('staffAppointmentEditWizardBody');
    const appointmentIdField = document.getElementById('staffAppointmentEditId');
    const slotIdField = document.getElementById('staffAppointmentEditSlotId');
    const statusField = document.getElementById('staffAppointmentEditStatus');
    const statusNote = document.getElementById('staffAppointmentEditStatusNote');
    const remarksField = document.getElementById('staffAppointmentEditRemarks');
    const submitButton = document.getElementById('staffAppointmentEditSubmit');
    const backButton = document.getElementById('staffAppointmentEditBack');
    const continueButton = document.getElementById('staffAppointmentEditContinue');
    const feedback = document.getElementById('staffAppointmentEditFeedback');
    const dateValue = document.getElementById('staffAppointmentEditDateValue');
    const calendarStage = document.getElementById('staffAppointmentEditCalendarStage');
    const dateHint = document.getElementById('staffAppointmentEditDateHint');
    const dateHintText = document.getElementById('staffAppointmentEditDateHintText');
    const noCalendar = document.getElementById('staffAppointmentEditNoCalendar');
    const dayNote = document.getElementById('staffAppointmentEditDayNote');
    const dayNoteText = document.getElementById('staffAppointmentEditDayNoteText');
    const slotHint = document.getElementById('staffAppointmentEditSlotHint');
    const timeCalendar = document.getElementById('staffAppointmentEditTimeCalendar');
    const calendarElement = document.getElementById('staffAppointmentEditCalendar');
    function isPediatricianUser() {
        const role = (form.dataset.userRole || '').trim().toLowerCase();
        return role === 'pediatrician';
    }

    function isStep5Available() {
        if (!isPediatricianUser()) return true;
        if (!activeAppointment) return false;
        if (activeAppointment._hasQueue !== undefined) {
            return Boolean(activeAppointment._hasQueue);
        }
        const qNum = parseInt(activeAppointment.queue_number, 10);
        const qStatus = String(activeAppointment.queue_status || '').trim().toLowerCase();

        const hasValidQueueNum = !isNaN(qNum) && qNum > 0;
        const hasValidQueueStatus = qStatus !== '' && qStatus !== 'not checked in' && qStatus !== 'null';
        return hasValidQueueNum && hasValidQueueStatus;
    }

    const state = { step: 2, serviceId: 0, serviceName: '', doctorId: 0, doctorName: '', date: '', slotId: 0, slotLabel: '' };
    let activeAppointment = null;
    let calendar = null;
    let submitting = false;
    let confirmationPending = false;
    const role = (form.dataset.userRole || 'staff').toLowerCase();
    const namespace = `${role === 'administrator' ? 'admin' : role}_appointment_edit`;

    function decodeJSON(encoded) {
        return JSON.parse(decodeURIComponent(atob(encoded)));
    }

    const dateLabel = (value) => {
        if (!value) return '—';
        const [year, month, day] = value.split('-').map(Number);
        return new Date(year, month - 1, day).toLocaleDateString('en-US', {
            weekday: 'long', month: 'long', day: 'numeric', year: 'numeric'
        });
    };
    const timeLabel = (value) => {
        if (value.includes('AM') || value.includes('PM')) {
            return value;
        }
        if (!value || typeof value !== 'string') {
            return 'Time unavailable';
        }
        const match = value.match(/^(\d{1,2}):(\d{2})/);
        if (!match) {
            return 'Time unavailable';
        }
        const hour = Number(match[1]);
        const minute = Number(match[2]);
        if (Number.isNaN(hour) || Number.isNaN(minute)) {
            return 'Time unavailable';
        }
        const hour12 = hour % 12 === 0 ? 12 : hour % 12;
        const minuteStr = String(minute).padStart(2, '0');
        const meridiem = hour >= 12 ? 'PM' : 'AM';
        return `${hour12}:${minuteStr} ${meridiem}`;
    };
    const addDay = (value) => {
        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(year, month - 1, day + 1);
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };
    const fullName = (record, fields) => fields.map((field) => String(record[field] || '').trim()).filter(Boolean).join(' ') || '—';

    function saveState() {
        if (window.PageStateManager && activeAppointment) {
            window.PageStateManager.set(namespace, 'appointmentId', Number(activeAppointment.appointment_id));
            window.PageStateManager.set(namespace, 'step', state.step);
            window.PageStateManager.set(namespace, 'serviceId', state.serviceId);
            window.PageStateManager.set(namespace, 'serviceName', state.serviceName);
            window.PageStateManager.set(namespace, 'doctorId', state.doctorId);
            window.PageStateManager.set(namespace, 'doctorName', state.doctorName);
            window.PageStateManager.set(namespace, 'date', state.date);
            window.PageStateManager.set(namespace, 'slotId', state.slotId);
            window.PageStateManager.set(namespace, 'slotLabel', state.slotLabel);
        }
    }

    function restoreState() {
        if (!window.PageStateManager) return false;
        const savedAppointmentId = window.PageStateManager.get(namespace, 'appointmentId', null);
        if (!savedAppointmentId) return false;
        return savedAppointmentId;
    }

    function clearState() {
        if (window.PageStateManager) {
            window.PageStateManager.clearNamespace(namespace);
        }
    }

    function slotsForDate(date) {
        const slots = [...(slotData[date] || [])];
        if (activeAppointment
            && Number(activeAppointment.slot_id) === state.slotId
            && date === state.date
            && !slots.some((slot) => Number(slot.id) === state.slotId)) {
            slots.push({
                id: state.slotId,
                calendarId: Number(activeAppointment.calendar_id || 0),
                doctorId: Number(activeAppointment.pediatrician_id || activeAppointment.doctor_id || 0),
                start: String(activeAppointment.start_time || '').slice(0, 5),
                startOrder: activeAppointment.start_time || '',
                end: String(activeAppointment.end_time || '').slice(0, 5),
                state: 'filled'
            });
        }
        return slots.filter((slot) => Number(slot.doctorId) === state.doctorId);
    }

    function isCurrentSlot(slot) {
        return Boolean(activeAppointment)
            && Number(slot.id) === Number(activeAppointment.slot_id)
            && Number(state.serviceId) === Number(activeAppointment.service_id)
            && state.date === String(activeAppointment.appointment_date || '').slice(0, 10);
    }

    function dayInfo(date) {
        const day = calendarData[date];
        if (!day || !state.doctorId) return null;
        const slots = slotsForDate(date);
        const capacitySlots = slots.filter((slot) => slot.state !== 'blocked' || isCurrentSlot(slot));
        const available = slots.filter((slot) => slot.state === 'available' || isCurrentSlot(slot)).length;
        return { ...day, open: day.open && capacitySlots.length > 0, available, total: capacitySlots.length };
    }

    function dayKind(info) {
        if (!info || !info.open) return 'closed';
        const available = Number(info.available || 0);
        return available <= 0 ? 'full' : (available <= 3 ? 'limited' : 'open');
    }

    function calendarEvents() {
        if (!state.doctorId) return [];
        return Object.keys(calendarData).map((date) => {
            const info = dayInfo(date);
            const kind = dayKind(info);
            if (kind === 'closed') return { start: date, display: 'background', classNames: ['bk-bg-closed'] };
            return {
                start: date,
                allDay: true,
                title: kind === 'full' ? 'Fully booked' : `${info.available} free`,
                classNames: [`bk-ev-${kind}`],
                extendedProps: { date }
            };
        });
    }

    function updateCalendar() {
        const hasService = state.serviceId > 0 && state.doctorId > 0;
        dateHint.hidden = hasService;
        if (dateHintText) dateHintText.textContent = state.serviceId ? 'This service has no assigned pediatrician.' : 'Select a service first to see available dates.';
        calendarStage.hidden = !hasService;
        calendarElement.inert = !hasService;
        noCalendar.hidden = !hasService || Object.keys(calendarData).length > 0;
        if (!calendar) return;
        calendar.removeAllEvents();
        calendar.addEventSource(calendarEvents());
        calendar.render();
        calendar.updateSize();
        if (state.date) calendar.gotoDate(state.date);
    }

    function ensureCalendar() {
        if (calendar || typeof FullCalendar === 'undefined') return;
        calendar = new FullCalendar.Calendar(calendarElement, {
            initialView: 'dayGridMonth',
            initialDate: state.date || payload.initialDate || payload.today || undefined,
            height: 'auto',
            firstDay: 1,
            fixedWeekCount: false,
            showNonCurrentDates: false,
            dayMaxEvents: 1,
            headerToolbar: { left: 'prev', center: 'title', right: 'next' },
            validRange: { start: payload.today || undefined, end: payload.last ? addDay(payload.last) : undefined },
            events: calendarEvents(),
            dayCellClassNames: (arg) => {
                const date = `${arg.date.getFullYear()}-${String(arg.date.getMonth() + 1).padStart(2, '0')}-${String(arg.date.getDate()).padStart(2, '0')}`;
                const classes = [`bk-cell-${dayKind(dayInfo(date))}`];
                if (date === state.date) classes.push('bk-cell-selected');
                return classes;
            },
            dateClick: (arg) => pickDate(arg.dateStr),
            eventClick: (arg) => { if (arg.event.extendedProps.date) pickDate(arg.event.extendedProps.date); }
        });
    }

    // The table is the editor; the numbered inputs beside it stay the values the step validates and
    // the payload is built from, so the range checks and the saved vital_signs object are untouched.
    // Pairs are the shared component's row id, then the input name that row writes to.
    const VITAL_TABLE_FIELDS = [
        ['vt_temperature_c', 'temperature_c'],
        ['vt_pulse_rate_bpm', 'pulse_rate_bpm'],
        ['vt_respiratory_rate_per_min', 'respiratory_rate_per_min'],
        ['vt_systolic_bp_mmhg', 'systolic_bp_mmhg'],
        ['vt_diastolic_bp_mmhg', 'diastolic_bp_mmhg'],
        ['vt_oxygen_saturation_pct', 'oxygen_saturation_pct'],
        ['vt_weight_kg', 'weight_kg'],
        ['vt_height_cm', 'height_cm'],
        ['vt_head_circumference_cm', 'head_circumference_cm'],
    ];
    let vitalSignsTable = null;

    function getVitalSignsTable() {
        if (vitalSignsTable) return vitalSignsTable;
        const container = document.getElementById('staffAppointmentEditVitalSignsRows');
        if (!container || !window.VitalSignsTable) return null;
        vitalSignsTable = window.VitalSignsTable.mount(container, {
            onChange: () => {
                const values = window.VitalSignsTable.getInstance(container)?.getValues() || {};
                VITAL_TABLE_FIELDS.forEach(([tableKey, inputName]) => {
                    const input = form.elements.namedItem(inputName);
                    const next = values[tableKey] ?? '';
                    if (!input || input.value === next) return;
                    input.value = next;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                });
                markInvalidVitalCells();
            }
        });
        return vitalSignsTable;
    }

    // Tabulator only resolves a row once it has rendered, and getRow() warns on every miss, so the
    // rendered check keeps the pre-render seeding pass quiet.
    function vitalRow(inputName) {
        const [tableKey] = VITAL_TABLE_FIELDS.find(([, name]) => name === inputName) || [];
        if (!tableKey || !vitalSignsTable?.element?.querySelector('.tabulator-row')) return null;
        return vitalSignsTable.table.getRow(tableKey) || null;
    }

    function vitalValueCell(inputName) {
        return vitalRow(inputName)?.getElement?.().querySelector('[tabulator-field="value"]') || null;
    }

    function markInvalidVitalCells() {
        VITAL_TABLE_FIELDS.forEach(([, inputName]) => {
            const input = form.elements.namedItem(inputName);
            const cell = vitalValueCell(inputName);
            if (!input || !cell) return;
            cell.classList.toggle('rx-pedia-cell-invalid', input.value.trim() !== '' && !input.checkValidity());
        });
    }

    // A hidden mirror can neither raise a native bubble nor take focus, so its row carries the
    // highlight and opens for editing instead.
    function focusVitalCell(inputName, highlight = false) {
        const row = vitalRow(inputName);
        if (!row) {
            form.elements.namedItem(inputName)?.focus();
            return;
        }
        vitalValueCell(inputName)?.classList.toggle('rx-pedia-cell-invalid', highlight);
        try {
            row.getCells().find((cell) => cell.getColumn().getField() === 'value')?.edit();
        } catch (error) {
            console.error('Could not open the vital sign for editing:', error);
        }
    }

    function showVitalSignsTable() {
        const table = getVitalSignsTable();
        if (!table) return;
        const fromInputs = {};
        VITAL_TABLE_FIELDS.forEach(([tableKey, inputName]) => {
            fromInputs[tableKey] = vitalValue(inputName);
        });
        table.setValues(fromInputs);
        markInvalidVitalCells();
        window.requestAnimationFrame(() => table.refreshLayout());
    }

    function setStep(step) {
        state.step = Math.min(6, Math.max(2, step));
        const step5Avail = isStep5Available();

        if (!step5Avail && state.step === 5) {
            state.step = 6;
        }
        saveState();

        sections.forEach((section) => { section.hidden = Number(section.dataset.step) !== state.step; });
        stepperItems.forEach((item) => {
            const number = Number(item.dataset.step);
            if (number === 5 && !step5Avail) {
                item.hidden = true;
                item.classList.add('is-hidden');
                item.style.setProperty('display', 'none', 'important');
                return;
            }
            item.hidden = false;
            item.classList.remove('is-hidden');
            item.style.removeProperty('display');
            item.classList.toggle('active', number === state.step);
            item.classList.toggle('completed', number < state.step);
            const badge = item.querySelector('.reg-step-badge');
            if (badge) badge.innerHTML = number < state.step ? '<i class="bi bi-check-lg" aria-hidden="true"></i>' : String(number);
            const line = document.getElementById(`staffAppointmentEditStepLine${number}`);
            if (line) line.classList.toggle('completed', number < state.step);
        });

        const stepLine4 = document.getElementById('staffAppointmentEditStepLine4');
        const stepLine5 = document.getElementById('staffAppointmentEditStepLine5');
        if (!step5Avail) {
            if (stepLine5) {
                stepLine5.hidden = true;
                stepLine5.classList.add('is-hidden');
                stepLine5.style.setProperty('display', 'none', 'important');
            }
            if (stepLine4) stepLine4.classList.toggle('completed', state.step === 6);
        } else {
            if (stepLine5) {
                stepLine5.hidden = false;
                stepLine5.classList.remove('is-hidden');
                stepLine5.style.removeProperty('display');
            }
        }

        backButton.hidden = state.step <= 2;
        continueButton.hidden = state.step >= 6;
        submitButton.hidden = state.step !== 6;
        if (feedback) {
            feedback.textContent = state.step === 2 ? 'Choose a service for this appointment.'
                : state.step === 3 ? 'Choose an available appointment date.'
                    : state.step === 4 ? 'Choose an available time slot.'
                        : state.step === 5 ? 'Review or update the patient vital signs.'
                            : 'Review the appointment changes before saving.';
        }
        if (wizardBody) wizardBody.scrollTo({ top: 0, behavior: 'smooth' });
        if (state.step === 3) {
            ensureCalendar();
            window.requestAnimationFrame(() => { calendar?.render(); calendar?.updateSize(); });
        }
        if (state.step === 5 && step5Avail) showVitalSignsTable();
    }

    function renderSlots() {
        const morning = document.getElementById('staffAppointmentEditColAm');
        const afternoon = document.getElementById('staffAppointmentEditColPm');
        const gridAm = document.getElementById('staffAppointmentEditGridAm');
        const gridPm = document.getElementById('staffAppointmentEditGridPm');
        const countAm = document.getElementById('staffAppointmentEditCountAm');
        const countPm = document.getElementById('staffAppointmentEditCountPm');
        gridAm.replaceChildren();
        gridPm.replaceChildren();
        if (!state.date || !state.doctorId) {
            slotHint.hidden = false;
            timeCalendar.hidden = true;
            return;
        }

        const slots = slotsForDate(state.date);
        const morningSlots = slots.filter((slot) => slot.startOrder < '12:00');
        const afternoonSlots = slots.filter((slot) => slot.startOrder >= '12:00');
        const createSlotButton = (slot) => {
            const button = document.createElement('button');
            const current = isCurrentSlot(slot);
            const available = slot.state === 'available' || current;
            button.type = 'button';
            button.className = 'bk-slot-btn';
            button.dataset.slotId = String(slot.id);
            if (Number(slot.id) === state.slotId) button.classList.add('is-selected');
            if (!available) button.classList.add(slot.state === 'filled' ? 'is-filled' : 'is-unavailable');
            button.disabled = !available;
            const tag = Number(slot.id) === state.slotId ? 'Selected' : current ? 'Current' : slot.state === 'filled' ? 'Filled' : available ? 'Available' : 'Unavailable';
            button.innerHTML = `<span class="bk-slot-time">${timeLabel(slot.start)} – ${timeLabel(slot.end)}</span><span class="bk-slot-tag ${available ? 'available' : 'filled'}">${tag}</span>`;
            button.addEventListener('click', () => {
                state.slotId = Number(slot.id);
                state.slotLabel = `${timeLabel(slot.start)} – ${timeLabel(slot.end)}`;
                slotIdField.value = String(slot.id);
                renderSlots();
                updateReview();
                saveState();
            });
            return button;
        };
        morningSlots.forEach((slot) => gridAm.append(createSlotButton(slot)));
        afternoonSlots.forEach((slot) => gridPm.append(createSlotButton(slot)));
        morning.hidden = morningSlots.length === 0;
        afternoon.hidden = afternoonSlots.length === 0;
        countAm.textContent = String(morningSlots.filter((slot) => slot.state === 'available' || isCurrentSlot(slot)).length);
        countPm.textContent = String(afternoonSlots.filter((slot) => slot.state === 'available' || isCurrentSlot(slot)).length);
        slotHint.hidden = slots.some((slot) => slot.state === 'available' || isCurrentSlot(slot));
        if (!slotHint.hidden) slotHint.querySelector('.bk-empty-text').textContent = 'No available slots on this date. Choose another date.';
        timeCalendar.hidden = slots.length === 0;
    }

    function pickDate(date) {
        const info = dayInfo(date);
        if (!info || !info.open || info.available <= 0) {
            window.Alert?.toastWarning('Choose a date with an available appointment slot.');
            return;
        }
        const dateChanged = state.date !== date;
        state.date = date;
        dateValue.value = date;
        if (dateChanged) {
            if (activeAppointment && String(activeAppointment.appointment_date || '').slice(0, 10) === date) {
                state.slotId = Number(activeAppointment.slot_id || 0);
                state.slotLabel = `${timeLabel(activeAppointment.start_time)} – ${timeLabel(activeAppointment.end_time)}`;
                slotIdField.value = String(state.slotId);
            } else {
                state.slotId = 0;
                state.slotLabel = '';
                slotIdField.value = '0';
            }
        }
        const day = calendarData[date];
        const hours = day.opening && day.closing ? ` · ${timeLabel(day.opening)} – ${timeLabel(day.closing)}` : '';
        dayNote.hidden = false;
        dayNoteText.textContent = `${dateLabel(date)}${hours} · ${info.available} slot(s) available${day.notes ? ` · ${day.notes}` : ''}`;
        calendar?.render();
        renderSlots();
        updateReview();
        saveState();
    }

    function selectService(card) {
        if (card.classList.contains('is-disabled') || card.querySelector('.bk-type-radio')?.disabled) return;
        const radio = card.querySelector('.bk-type-radio');
        const nextServiceId = Number(radio.value);
        if (nextServiceId !== state.serviceId) {
            state.date = '';
            state.slotId = 0;
            state.slotLabel = '';
            dateValue.value = '';
            slotIdField.value = '0';
            dayNote.hidden = true;
        }
        serviceCards.forEach((candidate) => candidate.classList.toggle('is-selected', candidate === card));
        radio.checked = true;
        state.serviceId = nextServiceId;
        state.serviceName = card.dataset.value || '';
        state.doctorId = Number(card.dataset.doctorId) || 0;
        state.doctorName = card.dataset.doctorName || '';
        updateCalendar();
        renderSlots();
        updateReview();
        saveState();
    }

    function assignText(id, value) {
        const element = document.getElementById(id);
        if (element) element.textContent = value;
    }

    function updateStatusNote() {
        if (!statusField || !statusNote) return;
        const terminal = ['Completed', 'Cancelled', 'Missed'].includes(statusField.value);
        statusNote.textContent = terminal
            ? 'Terminal status changes apply to the current schedule. Save any schedule change separately first.'
            : statusField.value === 'Arrived'
                ? 'Arrived appointments are added to the doctor’s waiting queue.'
                : 'Scheduled appointments are not checked in to the queue.';
    }

    function updateReview() {
        if (!activeAppointment) return;
        const patientName = fullName(activeAppointment, ['patient_first_name', 'patient_middle_name', 'patient_last_name']);
        assignText('staffAppointmentEditPatientIdValue', activeAppointment.patient_record_id ? `PAT-${activeAppointment.patient_record_id}` : '—');
        assignText('staffAppointmentEditPatientNameValue', patientName);
        assignText('staffAppointmentEditBirthDate', activeAppointment.birth_date ? dateLabel(String(activeAppointment.birth_date).slice(0, 10)) : '—');
        assignText('staffAppointmentEditSex', activeAppointment.sex || '—');
        assignText('staffAppointmentEditBloodType', activeAppointment.blood_type || 'Unknown');
        assignText('staffAppointmentEditContact', activeAppointment.patient_contact || '—');
        assignText('staffAppointmentEditAddress', activeAppointment.patient_address || '—');
        const guardianName = fullName(activeAppointment, ['guardian_first_name', 'guardian_middle_name', 'guardian_last_name']);
        assignText('staffAppointmentEditGuardian', guardianName);
        assignText('staffAppointmentEditGuardianDetail', guardianName);
        assignText('staffAppointmentEditRelationship', activeAppointment.guardian_relationship || '—');
        assignText('staffAppointmentEditGuardianContact', activeAppointment.guardian_contact || '—');
        assignText('staffAppointmentEditSummaryService', state.serviceName || '—');
        assignText('staffAppointmentEditSummaryDate', dateLabel(state.date));
        assignText('staffAppointmentEditSummaryTime', state.slotLabel || '—');
        const selectedSlot = slotsForDate(state.date).find((slot) => Number(slot.id) === state.slotId);
        const queuePreview = selectedSlot
            ? slotsForDate(state.date).filter((slot) =>
                Number(slot.calendarId) === Number(selectedSlot.calendarId)
                && Number(slot.doctorId) === state.doctorId
                && (
                    (slot.startOrder || slot.start) < (selectedSlot.startOrder || selectedSlot.start)
                    || (
                        (slot.startOrder || slot.start) === (selectedSlot.startOrder || selectedSlot.start)
                        && Number(slot.id) <= Number(selectedSlot.id)
                    )
                )
            ).length
            : 0;
        const nextStatus = statusField ? statusField.value : (activeAppointment.status || 'Scheduled');
        const queueNumber = nextStatus === 'Arrived'
            ? queuePreview
            : ['Cancelled', 'Scheduled'].includes(nextStatus)
                ? 0
                : Number(activeAppointment.queue_number || 0);
        const nextQueueStatus = nextStatus === 'Arrived' ? 'Waiting'
            : nextStatus === 'Completed' ? 'Done'
                : nextStatus === 'Missed' ? 'Skipped'
                    : nextStatus === 'Cancelled' || nextStatus === 'Scheduled' ? 'Not checked in'
                        : (activeAppointment.queue_status || 'Not checked in');
        assignText('staffAppointmentEditSummaryQueue', queueNumber > 0 ? `No. ${queueNumber}` : '—');
        assignText('staffAppointmentEditSummaryQueueStatus', nextQueueStatus);
        assignText('staffAppointmentEditNumber', `APT-${String(activeAppointment.appointment_id).padStart(5, '0')}`);
        assignText('staffAppointmentEditBookingType', activeAppointment.booking_type || '—');
        assignText('staffAppointmentEditQueueDetail', nextQueueStatus);
        const doctor = document.getElementById('staffAppointmentEditSummaryDoctor');
        if (doctor) {
            doctor.textContent = state.doctorName ? `Dr. ${state.doctorName}` : '';
            doctor.hidden = !state.doctorName;
        }
        const photo = document.getElementById('staffAppointmentEditPhoto');
        const placeholder = document.getElementById('staffAppointmentEditPhotoPlaceholder');
        if (activeAppointment.patient_photo_url) {
            photo.src = activeAppointment.patient_photo_url;
            photo.hidden = false;
            placeholder.hidden = true;
        } else {
            photo.removeAttribute('src');
            photo.hidden = true;
            placeholder.hidden = false;
        }
        window.PatientInformation?.setButton(
            photo.closest('.ph-national-id'),
            activeAppointment.patient_id || activeAppointment.patient_record_id
        );
        updateStatusNote();
        updateVitalSignsReview();
    }

    function vitalValue(name) {
        return String(form.elements.namedItem(name)?.value || '').trim();
    }

    function updateVitalSignsReview() {
        const vitalList = document.getElementById('staffAppointmentEditReviewVitalSigns');
        if (!vitalList) return;

        const readings = [
            ['temperature_c', 'Temperature', '°C'],
            ['pulse_rate_bpm', 'Pulse rate', 'bpm'],
            ['respiratory_rate_per_min', 'Respiratory rate', 'breaths/min'],
            ['oxygen_saturation_pct', 'Oxygen saturation', '%'],
            ['weight_kg', 'Weight', 'kg'],
            ['height_cm', 'Height / length', 'cm'],
            ['head_circumference_cm', 'Head circumference', 'cm'],
        ].filter(([name]) => vitalValue(name) !== '');
        const systolic = vitalValue('systolic_bp_mmhg');
        const diastolic = vitalValue('diastolic_bp_mmhg');
        if (systolic && diastolic) readings.splice(3, 0, ['__blood_pressure', 'Blood pressure', `${systolic}/${diastolic} mmHg`]);
        const notes = vitalValue('vital_notes');
        if (notes) readings.push(['__notes', 'Measurement notes', notes]);

        vitalList.replaceChildren();
        readings.forEach(([name, label, unit]) => {
            const item = document.createElement('li');
            const labelElement = document.createElement('span');
            const valueElement = document.createElement('strong');
            labelElement.textContent = label;
            valueElement.textContent = name.startsWith('__') ? unit : `${vitalValue(name)} ${unit}`;
            item.append(labelElement, valueElement);
            vitalList.append(item);
        });
        if (readings.length === 0) {
            const item = document.createElement('li');
            const labelElement = document.createElement('span');
            const valueElement = document.createElement('strong');
            if (isPediatricianUser() && !isStep5Available()) {
                labelElement.textContent = 'Triage Status';
                valueElement.textContent = 'To be measured by staff at clinic arrival / check-in';
            } else {
                labelElement.textContent = 'Measurements';
                valueElement.textContent = 'No vital signs recorded';
            }
            item.append(labelElement, valueElement);
            vitalList.append(item);
        }
    }

    function validateStep(step) {
        if (step === 2 && !state.serviceId) {
            window.Alert?.toastWarning('Select a service to continue.');
            return false;
        }
        if (step === 3 && !state.date) {
            window.Alert?.toastWarning('Choose an available appointment date.');
            return false;
        }
        if (step === 4 && !state.slotId) {
            window.Alert?.toastWarning('Select an available time slot.');
            return false;
        }
        if (step === 5) {
            if (!isStep5Available()) {
                return true;
            }
            const measurementFields = Array.from(form.querySelectorAll('[data-vital-measurement]'));
            const enteredFields = measurementFields.filter((field) => field.value.trim() !== '');
            if (enteredFields.length === 0) {
                window.Alert?.toastWarning('Enter at least one vital-sign measurement to continue.');
                focusVitalCell('temperature_c');
                return false;
            }
            const invalidField = enteredFields.find((field) => !field.checkValidity());
            if (invalidField) {
                invalidField.reportValidity();
                window.Alert?.toastWarning('Check the entered vital-sign value and its supported range.');
                focusVitalCell(invalidField.name, true);
                return false;
            }
            const systolic = vitalValue('systolic_bp_mmhg');
            const diastolic = vitalValue('diastolic_bp_mmhg');
            if (Boolean(systolic) !== Boolean(diastolic)) {
                window.Alert?.toastWarning('Enter both systolic and diastolic blood pressure values.');
                focusVitalCell(systolic ? 'diastolic_bp_mmhg' : 'systolic_bp_mmhg', true);
                return false;
            }
            if (systolic && Number(diastolic) >= Number(systolic)) {
                window.Alert?.toastWarning('Diastolic blood pressure must be lower than systolic pressure.');
                focusVitalCell('diastolic_bp_mmhg', true);
                return false;
            }
        }
        return true;
    }

    function openEditor(record, opener) {
        activeAppointment = record;
        submitting = false;
        confirmationPending = false;
        appointmentIdField.value = String(record.appointment_id || '');
        remarksField.value = record.remarks || '';
        if (statusField) statusField.value = record.status || 'Scheduled';
        [
            'temperature_c', 'pulse_rate_bpm', 'respiratory_rate_per_min',
            'systolic_bp_mmhg', 'diastolic_bp_mmhg', 'oxygen_saturation_pct',
            'weight_kg', 'height_cm', 'head_circumference_cm',
        ].forEach((field) => {
            const input = form.elements.namedItem(field);
            if (input) {
                const val = record[field];
                input.value = (val !== null && val !== undefined && val !== '') ? String(val) : '';
            }
        });
        const vitalNotesField = form.elements.namedItem('vital_notes');
        if (vitalNotesField) vitalNotesField.value = record.vital_notes ?? '';
        updateVitalSignsReview();

        state.serviceId = Number(record.service_id || 0);
        state.date = String(record.appointment_date || '').slice(0, 10);
        state.slotId = Number(record.slot_id || 0);
        state.slotLabel = `${timeLabel(record.start_time)} – ${timeLabel(record.end_time)}`;
        dateValue.value = state.date;
        slotIdField.value = String(state.slotId);
        const selectedCard = serviceCards.find((card) => Number(card.querySelector('.bk-type-radio')?.value) === state.serviceId);
        if (selectedCard) {
            serviceCards.forEach((card) => card.classList.toggle('is-selected', card === selectedCard));
            selectedCard.querySelector('.bk-type-radio').checked = true;
            state.serviceName = selectedCard.dataset.value || record.service_name || '';
            state.doctorId = Number(selectedCard.dataset.doctorId) || 0;
            state.doctorName = selectedCard.dataset.doctorName || '';
        } else {
            state.serviceName = record.service_name || '';
            state.doctorId = Number(record.pediatrician_id || record.doctor_id || 0);
            state.doctorName = record.doctor_name || '';
        }
        updateCalendar();
        renderSlots();
        if (state.date) pickDate(state.date);
        updateReview();

        setStep(String(record.status || 'Scheduled').trim().toLowerCase() === 'scheduled' ? 5 : 6);

        if (typeof window.openDrawer === 'function') {
            window.openDrawer(drawerId);
        } else {
            drawer.classList.add('open');
            drawer.setAttribute('aria-hidden', 'false');
            overlay.classList.add('open');
            document.body.classList.add('pc-drawer-lock');
        }

        if (window.DrawerStateManager) {
            window.DrawerStateManager.onOpen(drawerId, record);
        }

        drawer.dataset.openerId = opener?.id || '';
    }

    function closeEditor() {
        if (typeof window.closeDrawer === 'function') window.closeDrawer(drawerId);
        else {
            drawer.classList.remove('open');
            drawer.setAttribute('aria-hidden', 'true');
            overlay.classList.remove('open');
            document.body.classList.remove('pc-drawer-lock');
        }

        if (window.DrawerStateManager) {
            window.DrawerStateManager.onClose(drawerId);
        }

        const openerId = drawer.dataset.openerId;
        if (openerId) document.getElementById(openerId)?.focus();
    }

    function ensureCalendar() {
        if (calendar || typeof FullCalendar === 'undefined') return;
        calendar = new FullCalendar.Calendar(calendarElement, {
            initialView: 'dayGridMonth',
            initialDate: state.date || payload.initialDate || payload.today || undefined,
            height: 'auto',
            firstDay: 1,
            fixedWeekCount: false,
            showNonCurrentDates: false,
            dayMaxEvents: 1,
            headerToolbar: { left: 'prev', center: 'title', right: 'next' },
            validRange: { start: payload.today || undefined, end: payload.last ? addDay(payload.last) : undefined },
            events: calendarEvents(),
            dayCellClassNames: (arg) => {
                const date = `${arg.date.getFullYear()}-${String(arg.date.getMonth() + 1).padStart(2, '0')}-${String(arg.date.getDate()).padStart(2, '0')}`;
                const classes = [`bk-cell-${dayKind(dayInfo(date))}`];
                if (date === state.date) classes.push('bk-cell-selected');
                return classes;
            },
            dateClick: (arg) => pickDate(arg.dateStr),
            eventClick: (arg) => { if (arg.event.extendedProps.date) pickDate(arg.event.extendedProps.date); }
        });
    }

    serviceCards.forEach((card) => {
        card.addEventListener('click', () => selectService(card));
        card.querySelector('.bk-type-radio')?.addEventListener('change', () => selectService(card));
    });
    continueButton.addEventListener('click', () => {
        if (!validateStep(state.step)) return;
        const step5Avail = isStep5Available();
        let nextStep = state.step + 1;
        if (!step5Avail && state.step === 4) {
            nextStep = 6;
            updateReview();
        } else if (state.step === 5) {
            updateReview();
        }
        setStep(nextStep);
    });
    backButton.addEventListener('click', () => {
        const step5Avail = isStep5Available();
        let prevStep = state.step - 1;
        if (!step5Avail && state.step === 6) {
            prevStep = 4;
        }
        setStep(prevStep);
    });
    stepperItems.forEach((item) => item.addEventListener('click', () => {
        const target = Number(item.dataset.step);
        if (target === 5 && !isStep5Available()) return;
        if (target < state.step) {
            setStep(target);
            return;
        }
        for (let step = state.step; step < target; step += 1) {
            if (!validateStep(step)) return;
        }
        setStep(target);
    }));
    if (statusField) statusField.addEventListener('change', updateReview);
    form.querySelectorAll('[data-vital-measurement], [name="vital_notes"]').forEach((field) => {
        field.addEventListener('input', updateVitalSignsReview);
    });
    overlay.addEventListener('click', closeEditor);
    drawer.querySelectorAll('[data-staff-edit-close]').forEach((button) => button.addEventListener('click', closeEditor));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!activeAppointment || state.step !== 6 || submitting || confirmationPending) return;
        if (!validateStep(2) || !validateStep(3) || !validateStep(4)) return;
        if (isStep5Available() && !validateStep(5)) {
            setStep(5);
            form.querySelector('[data-vital-measurement]')?.focus();
            return;
        }
        const status = statusField ? statusField.value : (activeAppointment.status || 'Scheduled');
        if (['Completed', 'Cancelled', 'Missed'].includes(status)
            && (state.slotId !== Number(activeAppointment.slot_id) || state.serviceId !== Number(activeAppointment.service_id))) {
            window.Alert?.toastWarning('Save schedule changes before setting a terminal appointment status.');
            return;
        }

        confirmationPending = true;
        const details = `${state.serviceName} · ${dateLabel(state.date)} · ${state.slotLabel} · ${status}`;
        const confirmed = window.Swal?.fire
            ? await window.Swal.fire({
                title: `Save changes to APT-${String(activeAppointment.appointment_id).padStart(5, '0')}?`,
                text: details,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Save changes',
                cancelButtonText: 'Review',
                confirmButtonColor: '#0284c7',
                reverseButtons: true
            }).then((result) => result.isConfirmed)
            : window.confirm(`Save appointment changes?\n${details}`);
        confirmationPending = false;
        if (!confirmed) return;

        submitting = true;
        submitButton.disabled = true;
        submitButton.querySelector('span').textContent = 'Saving changes…';

        const vitalSigns = {};
        if (isStep5Available()) {
            vitalSigns.temperature_c = vitalValue('temperature_c');
            vitalSigns.pulse_rate_bpm = vitalValue('pulse_rate_bpm');
            vitalSigns.respiratory_rate_per_min = vitalValue('respiratory_rate_per_min');
            vitalSigns.systolic_bp_mmhg = vitalValue('systolic_bp_mmhg');
            vitalSigns.diastolic_bp_mmhg = vitalValue('diastolic_bp_mmhg');
            vitalSigns.oxygen_saturation_pct = vitalValue('oxygen_saturation_pct');
            vitalSigns.weight_kg = vitalValue('weight_kg');
            vitalSigns.height_cm = vitalValue('height_cm');
            vitalSigns.head_circumference_cm = vitalValue('head_circumference_cm');
            vitalSigns.notes = vitalValue('vital_notes');
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const apiUrl = window.APPOINTMENT_API_URL || '/api/appointments';

        try {
            const response = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    action: 'update_staff_appointment',
                    appointment_id: Number(activeAppointment.appointment_id),
                    slot_id: state.slotId,
                    service_id: state.serviceId,
                    status: status,
                    remarks: remarksField.value,
                    vital_signs: vitalSigns
                })
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Failed to update appointment.');
            }

            window.Alert?.toastSuccess(result.message || 'Appointment updated successfully.');

            if (window.DrawerStateManager) {
                window.DrawerStateManager.clear(drawerId);
            }
            clearState();

            const updatedDate = result.appointment_date || state.date;
            const currentPage = window.location.pathname;
            const url = new URL(window.location.href);
            url.searchParams.set('date', updatedDate);

            setTimeout(() => {
                window.location.href = url.toString();
            }, 1500);

        } catch (error) {
            console.error('Appointment update error:', error);
            window.Alert?.toastError(error.message || 'Failed to update appointment. Please try again.');
            submitting = false;
            submitButton.disabled = false;
            submitButton.querySelector('span').textContent = 'Save changes';
        }
    });

    document.addEventListener('click', (event) => {
        const editButton = event.target.closest('.staff-appointment-edit-button');
        if (!editButton) return;
        try {
            const data = decodeJSON(editButton.dataset.appointment || '{}');
            if (editButton.dataset.userRole) {
                form.dataset.userRole = editButton.dataset.userRole;
            }
            if (editButton.dataset.hasQueue !== undefined) {
                data._hasQueue = editButton.dataset.hasQueue === '1';
            }
            openEditor(data, editButton);
        } catch (error) {
            console.error('Could not load appointment for editing.', error);
            window.Alert?.toastError('Appointment details could not be opened. Refresh and try again.');
        }
    });

    const flash = window.PC_PEDIATRICIAN_APPOINTMENT_EDIT_FLASH || window.PC_STAFF_APPOINTMENT_EDIT_FLASH;
    if (flash?.message && window.Alert) {
        const options = { position: 'top-end', timer: 4500, showConfirmButton: false, timerProgressBar: true };
        flash.type === 'success'
            ? window.Alert.toastSuccess(flash.message, options)
            : window.Alert.toastError(flash.message, options);
    }

    if (window.DrawerStateManager) {
        const shouldRestore = window.DrawerStateManager.initialize(drawerId);
        if (shouldRestore) {
            const savedRecord = window.DrawerStateManager.getData(drawerId);
            const savedAppointmentId = restoreState();
            const restoreEditor = (record) => {
                if (!record) return;
                openEditor(record, null);

                if (window.PageStateManager) {
                    state.step = Number(window.PageStateManager.get(namespace, 'step', state.step)) || state.step;
                    state.serviceId = Number(window.PageStateManager.get(namespace, 'serviceId', state.serviceId)) || state.serviceId;
                    state.serviceName = window.PageStateManager.get(namespace, 'serviceName', state.serviceName);
                    state.doctorId = Number(window.PageStateManager.get(namespace, 'doctorId', state.doctorId)) || state.doctorId;
                    state.doctorName = window.PageStateManager.get(namespace, 'doctorName', state.doctorName);
                    state.date = window.PageStateManager.get(namespace, 'date', state.date);
                    state.slotId = Number(window.PageStateManager.get(namespace, 'slotId', state.slotId)) || state.slotId;
                    state.slotLabel = window.PageStateManager.get(namespace, 'slotLabel', state.slotLabel);
                }

                updateCalendar();
                renderSlots();
                if (state.date) pickDate(state.date);
                updateReview();
                setStep(state.step);
                window.DrawerStateManager.restoreFormState(drawerId);
                // restoreFormState writes saved edits straight into the inputs after setStep has
                // already seeded the table, so the table has to be re-read or it shows the record's
                // stored values instead of the unsaved ones the drawer comes back with.
                if (state.step === 5 && isStep5Available()) showVitalSignsTable();
            };

            if (savedRecord?.appointment_id) {
                restoreEditor(savedRecord);
            } else if (savedAppointmentId) {
                const apiUrl = new URL(window.APPOINTMENT_API_URL || '/api/appointments', window.location.origin);
                apiUrl.searchParams.set('action', 'get_appointment');
                apiUrl.searchParams.set('appointment_id', String(savedAppointmentId));
                fetch(apiUrl.toString(), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then((response) => response.json())
                    .then((result) => {
                        if (result.success && result.data) restoreEditor(result.data);
                    })
                    .catch((error) => console.error('Could not restore the appointment editor.', error));
            }
        }
    }
})();
