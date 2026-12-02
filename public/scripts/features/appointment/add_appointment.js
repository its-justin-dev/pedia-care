(function () {
    const form = document.getElementById('bookApptForm');
    if (!form) return;

    const payload = window.PC_BOOKING_PAYLOAD || { today: '', calendar: {}, slots: {} };
    const calendarData = payload.calendar || {};
    const slotData = payload.slots || {};

    const slotField = document.getElementById('bookSlotId');
    const typeButtons = Array.from(form.querySelectorAll('.bk-type'));
    const noCal = document.getElementById('bkNoCalendar');
    const calendarStage = document.getElementById('bkCalendarStage');
    const dateHint = document.getElementById('bkDateHint');
    const dateHintText = document.getElementById('bkDateHintText');
    const calendar = document.getElementById('bkCalendar');
    const dayNote = document.getElementById('bkDayNote');
    const dayNoteText = document.getElementById('bkDayNoteText');
    const slotHint = document.getElementById('bkSlotHint');
    const timeEl = document.getElementById('bkTimeCalendar');
    const sumType = document.getElementById('bkSumType');
    const sumDoctor = document.getElementById('bkSumDoctor');
    const sumDate = document.getElementById('bkSumDate');
    const sumTime = document.getElementById('bkSumTime');
    const statusTextEl = document.getElementById('bkStatusText');
    const submitBtn = document.getElementById('bkSubmit');
    const backBtn = document.getElementById('bkBack');
    const continueBtn = document.getElementById('bkContinue');
    const stepEls = Array.from(form.querySelectorAll('.bk-reg-stepper .reg-stepper-item[data-step]'));
    const sections = Array.from(form.querySelectorAll('.bk-section[data-step]'));

    const state = { type: '', serviceId: 0, doctorId: 0, doctorName: '', date: '', slotId: 0, slotLabel: '' };
    let activeStep = 1;
    const stateManager = window.PageStateManager;
    const stateNamespace = `appointment-booking-${form.dataset.patientId || 'patient'}`;
    const stateKey = 'draft';
    if (window.PC_BOOKING_COMPLETED && stateManager) {
        stateManager.clearNamespace(stateNamespace);
    }
    const savedDraft = stateManager ? stateManager.get(stateNamespace, stateKey, null) : null;
    let hasRestoredDraft = false;
    let editingAppointment = null;
    let pendingAppointmentEdit = null;
    let confirmationPending = false;
    let submissionConfirmed = false;

    const scrollContainer = form.querySelector('.bk-body');

    function saveDraft() {
        if (!stateManager) return;
        stateManager.set(stateNamespace, stateKey, {
            serviceId: state.serviceId,
            doctorId: state.doctorId,
            date: state.date,
            slotId: state.slotId,
            remarks: document.getElementById('bookRemarks').value,
            activeStep,
            appointmentId: editingAppointment ? editingAppointment.appointmentId : 0,
            editSlotId: editingAppointment ? editingAppointment.slotId : 0,
            editDate: editingAppointment ? editingAppointment.date : ''
        });
    }

    function firstUnfinishedStep() {
        if (!state.serviceId) return 1;
        if (!state.date) return 2;
        if (!state.slotId) return 3;
        return 4;
    }

    function validateCurrentStep() {
        if (activeStep === 1 && !state.serviceId) {
            if (window.Alert?.toastWarning) window.Alert.toastWarning('Please select a consultation service to continue.');
            return false;
        } else if (activeStep === 2 && !state.date) {
            if (window.Alert?.toastWarning) window.Alert.toastWarning('Please choose an available appointment date to continue.');
            return false;
        } else if (activeStep === 3 && !state.slotId) {
            if (window.Alert?.toastWarning) window.Alert.toastWarning('Please choose an available time slot to continue.');
            return false;
        }
        return true;
    }

    function setStep(step) {
        activeStep = Math.min(4, Math.max(1, step));
        sections.forEach((section) => {
            section.hidden = Number(section.dataset.step) !== activeStep;
        });

        if (backBtn) backBtn.hidden = activeStep <= 1;
        if (continueBtn) continueBtn.hidden = activeStep >= 4;

        if (scrollContainer) {
            scrollContainer.scrollTo({ top: 0, behavior: 'smooth' });
        }

        if (activeStep === 2) {
            window.requestAnimationFrame(() => {
                if (dateCal) {
                    dateCal.render();
                    dateCal.updateSize();
                }
            });
        }

        refresh();
        saveDraft();
    }

    if (continueBtn) {
        continueBtn.addEventListener('click', () => {
            if (!validateCurrentStep()) return;
            setStep(activeStep + 1);
        });
    }

    if (backBtn) {
        backBtn.addEventListener('click', () => {
            setStep(activeStep - 1);
        });
    }

    function bindStepperClicks() {
        stepEls.forEach((el) => {
            el.style.cursor = 'pointer';
            el.addEventListener('click', () => {
                const target = parseInt(el.dataset.step, 10);
                if (target < activeStep) {
                    setStep(target);
                } else if (target > activeStep) {
                    const unfinished = firstUnfinishedStep();
                    if (target > unfinished) {
                        if (unfinished === 1) {
                            if (window.Alert?.toastWarning) window.Alert.toastWarning('Please select a consultation service to continue.');
                        } else if (unfinished === 2) {
                            if (window.Alert?.toastWarning) window.Alert.toastWarning('Please choose an available appointment date to continue.');
                        } else if (unfinished === 3) {
                            if (window.Alert?.toastWarning) window.Alert.toastWarning('Please choose an available time slot to continue.');
                        }
                        setStep(unfinished);
                    } else {
                        setStep(target);
                    }
                }
            });
        });
    }
    bindStepperClicks();

    const time12 = (hhmm) => {
        if (!hhmm || typeof hhmm !== 'string') {
            return 'Time unavailable';
        }
        if (/\b(?:AM|PM)\b/i.test(hhmm)) {
            return hhmm;
        }
        const match = hhmm.match(/^(\d{1,2}):(\d{2})/);
        if (!match) {
            return 'Time unavailable';
        }
        const h = Number(match[1]);
        const m = Number(match[2]);
        if (Number.isNaN(h) || Number.isNaN(m)) {
            return 'Time unavailable';
        }
        const hour12 = h % 12 === 0 ? 12 : h % 12;
        const minute = String(m).padStart(2, '0');
        const meridiem = h >= 12 ? 'PM' : 'AM';
        return `${hour12}:${minute} ${meridiem}`;
    };
    const longDate = (s) => {
        const [y, m, d] = s.split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    };
    const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const addDay = (s) => { const [y, m, d] = s.split('-').map(Number); return ymd(new Date(y, m - 1, d + 1)); };
    const dayKind = (info) => {
        if (!info || !info.open) return 'closed';
        const a = Number(info.available || 0);
        return a <= 0 ? 'full' : (a <= 3 ? 'limited' : 'open');
    };
    const slotsForDoctor = (date, doctorId = state.doctorId) => {
        if (!date || Number(doctorId) <= 0) return [];
        return (slotData[date] || []).filter(
            (slot) => Number(slot.doctorId) === Number(doctorId)
        );
    };
    function dayInfoForDoctor(date, doctorId = state.doctorId) {
        const clinicDay = calendarData[date];
        const selectedDoctorId = Number(doctorId);
        if (!clinicDay || selectedDoctorId <= 0) return null;

        const doctorSlots = slotsForDoctor(date, selectedDoctorId);
        const capacitySlots = doctorSlots.filter((slot) => slot.state !== 'blocked');
        return {
            ...clinicDay,
            open: clinicDay.open && capacitySlots.length > 0,
            total: capacitySlots.length,
            available: doctorSlots.filter((slot) => slot.state === 'available').length,
            booked: doctorSlots.filter((slot) => slot.state === 'filled').length
        };
    }
    function updateCalendarAvailability() {
        const hasDoctor = state.serviceId > 0 && state.doctorId > 0;
        calendarStage.hidden = !hasDoctor;
        calendar.inert = !hasDoctor;
        noCal.hidden = !hasDoctor || Object.keys(calendarData).length > 0;
        if (dateHint && dateHintText) {
            dateHint.hidden = hasDoctor;
            dateHintText.textContent = state.serviceId <= 0
                ? 'Select a service to see available dates.'
                : 'No pediatrician is assigned to this service. Please choose another service.';
        }
    }
    function buildDateEvents() {
        if (state.doctorId <= 0) return [];

        return Object.keys(calendarData).map((date) => {
            const info = dayInfoForDoctor(date, state.doctorId);
            const kind = dayKind(info);
            if (kind === 'closed') {
                return { start: date, display: 'background', classNames: ['bk-bg-closed'] };
            }
            return {
                start: date,
                allDay: true,
                title: kind === 'full' ? 'Fully booked' : `${info.available} free`,
                classNames: ['bk-ev-' + kind],
                extendedProps: { date, kind }
            };
        });
    }

    function refresh() {
        sumType.textContent = state.type || '—';
        sumDoctor.textContent = state.doctorName ? `Dr. ${state.doctorName}` : 'Doctor not assigned';
        sumDoctor.hidden = state.serviceId <= 0;
        sumDate.textContent = state.date ? longDate(state.date) : '—';
        sumTime.textContent = state.slotLabel || '—';
        const ready = form.querySelector('input[name="service_id"]:checked')
            && state.date
            && state.slotId > 0
            && Number(slotField.value) === state.slotId;
        const canSubmit = Boolean(ready) && activeStep === 4;
        submitBtn.hidden = !canSubmit;
        submitBtn.disabled = !canSubmit;
        const msg = ready && activeStep === 4 ? 'Ready to schedule.'
            : ready ? 'Review your appointment details in step 4 to schedule.'
            : !state.type ? 'Select a service, date and time slot.'
            : !state.date ? 'Pick an appointment date.'
            : 'Pick an available time slot.';
        if (statusTextEl) statusTextEl.textContent = msg;

        stepEls.forEach((el) => {
            const n = parseInt(el.dataset.step, 10);
            const badge = el.querySelector('.reg-step-badge');
            const isCompletedStep = n < activeStep;
            el.classList.toggle('active', n === activeStep);
            el.classList.toggle('completed', isCompletedStep);
            if (badge) {
                badge.innerHTML = isCompletedStep ? '<i class="bi bi-check-lg" aria-hidden="true"></i>' : String(n);
            }
            const line = document.getElementById('bkStepLine' + n);
            if (line) {
                line.classList.toggle('completed', n < activeStep);
            }
        });

    }

    form.addEventListener('submit', async (event) => {
        refresh();
        if (activeStep !== 4 || submitBtn.disabled) {
            event.preventDefault();
            return;
        }

        if (submissionConfirmed) {
            submissionConfirmed = false;
            return;
        }

        event.preventDefault();
        if (confirmationPending) return;
        confirmationPending = true;

        const isEditing = form.querySelector('[name="action"]').value === 'edit_appointment';
        const title = isEditing ? 'Save appointment changes?' : 'Confirm appointment?';
        const type = sumType.textContent.trim();
        const date = sumDate.textContent.trim();
        const time = sumTime.textContent.trim();
        const details = [type, date, time].filter(Boolean).join(' · ');
        const confirmOptions = {
            title,
            text: details ? `${isEditing ? 'Save these changes to' : 'Book'}: ${details}` : 'Please confirm before saving.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: isEditing ? 'Save Changes' : 'Confirm Booking',
            cancelButtonText: 'Review',
            confirmButtonColor: '#0284c7',
            reverseButtons: true
        };

        const confirmation = window.Swal && typeof window.Swal.fire === 'function'
            ? window.Swal.fire(confirmOptions).then((result) => result.isConfirmed)
            : Promise.resolve(window.confirm(`${title}\n${confirmOptions.text}`));

        confirmation.then(async (confirmed) => {
            confirmationPending = false;
            if (!confirmed) return;
            submissionConfirmed = true;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const apiUrl = window.APPOINTMENT_API_URL || '/api/appointments';
            const patientId = parseInt(form.dataset.patientId || '0', 10);

            const payload = {
                action: isEditing ? 'update_waiting_appointment' : 'book_appointment',
                patient_id: patientId,
                slot_id: parseInt(slotField.value || '0', 10),
                service_id: parseInt(form.querySelector('input[name="service_id"]:checked')?.value || '0', 10),
                remarks: document.getElementById('bookRemarks').value || ''
            };

            if (isEditing) {
                payload.appointment_id = parseInt(document.getElementById('bookAppointmentId').value || '0', 10);
            }

            try {
                submitBtn.disabled = true;
                submitBtn.querySelector('span').textContent = isEditing ? 'Saving changes…' : 'Booking…';

                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify(payload)
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.error || (isEditing ? 'Failed to update appointment.' : 'Failed to book appointment.'));
                }

                window.Alert?.toastSuccess(
                    isEditing
                        ? 'Appointment APT-' + String(payload.appointment_id).padStart(5, '0') + ' was updated successfully.'
                        : 'Your consultation appointment has been scheduled successfully! Please arrive 10 minutes before your slot to check in at the reception desk.'
                );

                closeDrawer('bookAppointmentDrawer');
                if (window.DrawerStateManager) {
                    window.DrawerStateManager.clear('bookAppointmentDrawer');
                }

                if (stateManager) {
                    stateManager.clearNamespace(stateNamespace);
                }

                setTimeout(() => {
                    window.location.href = window.location.pathname;
                }, 1500);

            } catch (error) {
                console.error('Appointment API error:', error);
                window.Alert?.toastError(error.message || (isEditing ? 'Failed to update appointment. Please try again.' : 'Failed to book appointment. Please try again.'));
                submitBtn.disabled = false;
                submitBtn.querySelector('span').textContent = isEditing ? 'Save Changes' : 'Schedule Appointment';
                submissionConfirmed = false;
            }
        });
    });

    typeButtons.forEach((btn) => btn.addEventListener('click', () => {
        if (btn.classList.contains('is-disabled') || btn.querySelector('.bk-type-radio')?.disabled) {
            return;
        }
        const nextDoctorId = Number(btn.dataset.doctorId) || 0;
        const doctorChanged = state.doctorId !== nextDoctorId;
        typeButtons.forEach((b) => b.classList.remove('is-selected'));
        btn.classList.add('is-selected');
        const radio = btn.querySelector('.bk-type-radio');
        if (radio) radio.checked = true;
        state.type = btn.dataset.value;
        state.serviceId = parseInt(radio?.value || '0', 10);
        state.doctorId = nextDoctorId;
        state.doctorName = btn.dataset.doctorName || '';
        if (doctorChanged) {
            state.date = '';
            state.slotId = 0;
            state.slotLabel = '';
            slotField.value = '0';
            dayNote.hidden = true;
            showSlots();
        }
        updateCalendarAvailability();
        refreshDateCalendar();
        refresh();
        saveDraft();
    }));

    if (typeof FullCalendar === 'undefined') return;

    const dateCal = new FullCalendar.Calendar(document.getElementById('bkCalendar'), {
        initialView: 'dayGridMonth',
        height: 'auto',
        firstDay: 1,
        fixedWeekCount: false,
        showNonCurrentDates: false,
        dayMaxEvents: 1,
        headerToolbar: { left: 'prev', center: 'title', right: 'next' },
        validRange: { start: payload.today || undefined, end: payload.last ? addDay(payload.last) : undefined },
        events: buildDateEvents(),
        dayCellClassNames: (arg) => {
            const d = ymd(arg.date);
            const cls = ['bk-cell-' + dayKind(dayInfoForDoctor(d))];
            if (d === state.date) cls.push('bk-cell-selected');
            return cls;
        },
        dateClick: (arg) => pickDate(arg.dateStr),
        eventClick: (arg) => { if (arg.event.extendedProps.date) pickDate(arg.event.extendedProps.date); }
    });

    function refreshDateCalendar() {
        dateCal.removeAllEvents();
        dateCal.addEventSource(buildDateEvents());
        dateCal.render();
    }

    function pickDate(date) {
        if (state.serviceId <= 0 || state.doctorId <= 0) {
            if (window.Alert?.toastWarning) {
                window.Alert.toastWarning('Please select the service and pediatrician before choosing a date.');
            }
            return;
        }

        const info = dayInfoForDoctor(date);
        const kind = dayKind(info);
        if (kind !== 'open' && kind !== 'limited') {
            if (window.Alert?.toastWarning) {
                if (kind === 'full') {
                    window.Alert.toastWarning('This date is fully booked. Please choose another date.');
                } else {
                    window.Alert.toastWarning('Clinic is closed on this date. Please choose an available date.');
                }
            }
            return;
        }

        state.date = date;
        state.slotId = 0;
        state.slotLabel = '';
        slotField.value = '0';
        saveDraft();

        const hours = info.opening && info.closing ? ` · ${time12(info.opening)} – ${time12(info.closing)}` : '';
        const noteStr = `${longDate(date)}${hours} · ${info.available} of ${info.total} slot(s) free${info.notes ? ' · ' + info.notes : ''}`;
        dayNote.hidden = false;
        if (dayNoteText) dayNoteText.textContent = noteStr;

        dateCal.render();
        showSlots();
        refresh();
    }

    const NOON = '12:00';
    const colAm = document.getElementById('bkColAm');
    const colPm = document.getElementById('bkColPm');
    const gridAm = document.getElementById('bkGridAm');
    const gridPm = document.getElementById('bkGridPm');
    const countAm = document.getElementById('bkCountAm');
    const countPm = document.getElementById('bkCountPm');

    function splitSlots(date) {
        const list = slotsForDoctor(date);
        return {
            am: list.filter((s) => s.startOrder < NOON),
            pm: list.filter((s) => s.startOrder >= NOON)
        };
    }

    function createSlotBtn(s) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'bk-slot-btn';
        btn.dataset.slotId = String(s.id);

        const label = `${time12(s.start)} – ${time12(s.end)}`;
        const isEditableCurrentSlot = editingAppointment
            && Number(editingAppointment.slotId) === Number(s.id);
        const isFree = s.state === 'available' || isEditableCurrentSlot;
        const isSelected = s.id === state.slotId;

        if (isSelected) {
            btn.classList.add('is-selected');
        }

        if (!isFree) {
            btn.classList.add('is-filled');
            btn.disabled = true;
            btn.title = s.state === 'filled' ? 'This slot already has an appointment.' : 'This slot is unavailable.';
            btn.innerHTML = `
                <span class="bk-slot-time">${label}</span>
                <span class="bk-slot-tag filled">${s.state === 'filled' ? 'Filled' : 'Unavailable'}</span>
            `;
        } else {
            btn.innerHTML = `
                <span class="bk-slot-time">${label}</span>
                <span class="bk-slot-tag available">Available</span>
            `;
            btn.addEventListener('click', () => {
                timeEl.querySelectorAll('.bk-slot-btn').forEach((b) => b.classList.remove('is-selected'));
                btn.classList.add('is-selected');
                state.slotId = s.id;
                state.slotLabel = label;
                slotField.value = String(s.id);
                saveDraft();
                refresh();
            });
        }

        return btn;
    }

    function showSlots() {
        const list = slotsForDoctor(state.date, state.doctorId);
        if (!state.date || !list.length) {
            slotHint.style.display = 'flex';
            slotHint.querySelector('.bk-empty-text').textContent = state.date
                ? 'No time slots are published for this doctor on this date.'
                : 'Select a service and an available date to see time slots.';
            slotHint.querySelector('i').className = state.date ? 'bi bi-calendar-x' : 'bi bi-calendar3';
            timeEl.hidden = true;
            timeEl.style.display = 'none';
            return;
        }

        slotHint.style.display = 'none';
        timeEl.hidden = false;
        timeEl.style.display = 'grid';

        const parts = splitSlots(state.date);
        const hasAm = parts.am.length > 0;
        const hasPm = parts.pm.length > 0;

        if (hasAm) {
            colAm.hidden = false;
            colAm.style.display = 'flex';
            const freeAm = parts.am.filter((s) => s.state === 'available').length;
            countAm.textContent = `${freeAm}/${parts.am.length} available`;
            gridAm.innerHTML = '';
            parts.am.forEach((s) => gridAm.appendChild(createSlotBtn(s)));
        } else {
            colAm.hidden = true;
            colAm.style.display = 'none';
            gridAm.innerHTML = '';
        }

        if (hasPm) {
            colPm.hidden = false;
            colPm.style.display = 'flex';
            const freePm = parts.pm.filter((s) => s.state === 'available').length;
            countPm.textContent = `${freePm}/${parts.pm.length} available`;
            gridPm.innerHTML = '';
            parts.pm.forEach((s) => gridPm.appendChild(createSlotBtn(s)));
        } else {
            colPm.hidden = true;
            colPm.style.display = 'none';
            gridPm.innerHTML = '';
        }

        if (hasAm && hasPm) {
            timeEl.classList.remove('is-single-col');
        } else {
            timeEl.classList.add('is-single-col');
        }
    }

    function restoreEditingSlotState() {
        if (!editingAppointment || !editingAppointment.originalSlotState) return;
        const slot = (slotData[editingAppointment.date] || []).find(
            (item) => Number(item.id) === Number(editingAppointment.slotId)
        );
        if (slot) slot.state = editingAppointment.originalSlotState;
        editingAppointment.originalSlotState = '';
    }

    function reset() {
        restoreEditingSlotState();
        state.type = ''; state.serviceId = 0; state.doctorId = 0; state.doctorName = ''; state.date = ''; state.slotId = 0; state.slotLabel = '';
        editingAppointment = null;
        activeStep = 1;
        if (scrollContainer) scrollContainer.scrollTop = 0;
        slotField.value = '0';
        document.getElementById('bookAppointmentId').value = '0';
        form.querySelector('[name="action"]').value = 'book';
        document.getElementById('bkSubmitLabel').textContent = 'Schedule Appointment';
        const drawerTitleEl = document.querySelector('#bookAppointmentDrawer .pc-drawer-title');
        if (drawerTitleEl) {
            drawerTitleEl.innerHTML = '<i class="bi bi-calendar-plus-fill"></i> Book Appointment';
        }
        typeButtons.forEach((btn) => {
            const radio = btn.querySelector('.bk-type-radio');
            if (radio) radio.checked = false;
        });
        typeButtons.forEach((b) => b.classList.remove('is-selected'));
        document.getElementById('bookRemarks').value = '';
        dayNote.hidden = true;
        updateCalendarAvailability();

        stepEls.forEach((el) => {
            const n = parseInt(el.dataset.step, 10);
            el.classList.remove('active', 'completed');
            el.querySelector('.reg-step-badge').innerHTML = String(n);
            const line = document.getElementById('bkStepLine' + n);
            if (line) line.classList.remove('completed');
        });
        showSlots();
        refreshDateCalendar();
        setStep(1);
    }

    function restoreDraft() {
        if (!savedDraft || typeof savedDraft !== 'object') return;

        const savedTypeId = Number(savedDraft.serviceId);
        const selectedTypeButton = typeButtons.find(
            (btn) => Number(btn.querySelector('.bk-type-radio').value) === savedTypeId
        );
        if (selectedTypeButton) {
            const radio = selectedTypeButton.querySelector('.bk-type-radio');
            radio.checked = true;
            selectedTypeButton.classList.add('is-selected');
            state.type = selectedTypeButton.dataset.value;
            state.serviceId = savedTypeId;
            state.doctorId = Number(selectedTypeButton.dataset.doctorId) || 0;
            state.doctorName = selectedTypeButton.dataset.doctorName || '';
        }
        updateCalendarAvailability();

        const remarks = document.getElementById('bookRemarks');
        if (typeof savedDraft.remarks === 'string') remarks.value = savedDraft.remarks;
        const savedAppointmentId = Number(savedDraft.appointmentId);
        if (Number.isInteger(savedAppointmentId) && savedAppointmentId > 0) {
            editingAppointment = {
                appointmentId: savedAppointmentId,
                slotId: Number(savedDraft.editSlotId) || 0,
                date: typeof savedDraft.editDate === 'string' ? savedDraft.editDate : '',
                originalSlotState: ''
            };
            form.querySelector('[name="action"]').value = 'edit_appointment';
            document.getElementById('bookAppointmentId').value = String(savedAppointmentId);
            document.getElementById('bkSubmitLabel').textContent = 'Save Changes';
            const editableSlot = (slotData[editingAppointment.date] || []).find(
                (slot) => Number(slot.id) === editingAppointment.slotId
                    && Number(slot.doctorId) === state.doctorId
            );
            if (editableSlot && editableSlot.state !== 'available') {
                editingAppointment.originalSlotState = editableSlot.state;
                editableSlot.state = 'available';
            }
        }

        const savedDate = typeof savedDraft.date === 'string' ? savedDraft.date : '';
        refreshDateCalendar();
        const dayInfo = dayInfoForDoctor(savedDate);
        if (dayInfo && ['open', 'limited'].includes(dayKind(dayInfo))) {
            state.date = savedDate;
            const hours = dayInfo.opening && dayInfo.closing ? ` · ${time12(dayInfo.opening)} – ${time12(dayInfo.closing)}` : '';
            const note = `${longDate(savedDate)}${hours} · ${dayInfo.available} of ${dayInfo.total} slot(s) free${dayInfo.notes ? ' · ' + dayInfo.notes : ''}`;
            dayNote.hidden = false;
            if (dayNoteText) dayNoteText.textContent = note;

            const savedSlotId = Number(savedDraft.slotId);
            const savedSlot = (slotData[savedDate] || []).find(
                (slot) => Number(slot.id) === savedSlotId
                    && Number(slot.doctorId) === state.doctorId
                    && (slot.state === 'available' || (editingAppointment && Number(editingAppointment.slotId) === savedSlotId))
            );
            if (savedSlot) {
                state.slotId = savedSlot.id;
                state.slotLabel = `${time12(savedSlot.start)} – ${time12(savedSlot.end)}`;
                slotField.value = String(savedSlot.id);
            }
        }

        const stepLimit = state.serviceId === 0 ? 1 : state.date === '' ? 2 : state.slotId === 0 ? 3 : 4;
        const savedStep = Number(savedDraft.activeStep);
        activeStep = Number.isInteger(savedStep) ? Math.max(1, Math.min(savedStep, 4, stepLimit)) : stepLimit;
        hasRestoredDraft = state.serviceId > 0 || state.date !== '' || state.slotId > 0 || remarks.value !== '';
        dateCal.gotoDate(state.date || payload.today);
        showSlots();
        setStep(activeStep);
    }

    function applyAppointmentEdit(appointment) {
        restoreEditingSlotState();
        editingAppointment = {
            appointmentId: Number(appointment.appointmentId),
            slotId: Number(appointment.slotId),
            date: appointment.date || '',
            originalSlotState: ''
        };
        state.type = '';
        state.serviceId = 0;
        state.doctorId = 0;
        state.doctorName = '';
        state.date = '';
        state.slotId = 0;
        state.slotLabel = '';
        slotField.value = '0';

        form.querySelector('[name="action"]').value = 'edit_appointment';
        document.getElementById('bookAppointmentId').value = String(editingAppointment.appointmentId);
        document.getElementById('bkSubmitLabel').textContent = 'Save Changes';
        const drawerTitleEl = document.querySelector('#bookAppointmentDrawer .pc-drawer-title');
        if (drawerTitleEl) {
            drawerTitleEl.innerHTML = '<i class="bi bi-pencil-square"></i> Edit Clinical Consultation';
        }

        typeButtons.forEach((button) => {
            button.classList.remove('is-selected');
            button.querySelector('.bk-type-radio').checked = false;
        });
        const typeButton = typeButtons.find(
            (button) => Number(button.querySelector('.bk-type-radio').value) === Number(appointment.serviceId)
        );
        if (typeButton) {
            typeButton.classList.add('is-selected');
            typeButton.querySelector('.bk-type-radio').checked = true;
            state.type = typeButton.dataset.value;
            state.serviceId = Number(appointment.serviceId);
            state.doctorId = Number(typeButton.dataset.doctorId) || 0;
            state.doctorName = typeButton.dataset.doctorName || '';
        }
        updateCalendarAvailability();

        document.getElementById('bookRemarks').value = appointment.remarks || '';
        state.date = appointment.date || '';
        state.slotId = editingAppointment.slotId;
        state.slotLabel = '';
        const selectedSlot = (slotData[state.date] || []).find(
            (slot) => Number(slot.id) === editingAppointment.slotId
                && Number(slot.doctorId) === state.doctorId
        );
        if (selectedSlot) {
            editingAppointment.originalSlotState = selectedSlot.state;
            state.slotLabel = `${time12(selectedSlot.start)} – ${time12(selectedSlot.end)}`;
            slotField.value = String(selectedSlot.id);
            selectedSlot.state = 'available';
        } else {
            state.slotId = 0;
        }
        refreshDateCalendar();
        const dateInfo = dayInfoForDoctor(state.date);
        const noteHours = dateInfo && dateInfo.opening && dateInfo.closing
            ? ` · ${time12(dateInfo.opening)} – ${time12(dateInfo.closing)}`
            : '';
        if (dateInfo) {
            dayNote.hidden = false;
            if (dayNoteText) {
                dayNoteText.textContent = `${longDate(state.date)}${noteHours} · ${dateInfo.available} of ${dateInfo.total} slot(s) free${dateInfo.notes ? ' · ' + dateInfo.notes : ''}`;
            }
        }
        if (!selectedSlot) {
            dayNote.hidden = true;
        }
        hasRestoredDraft = true;
        dateCal.gotoDate(state.date || payload.today);
        showSlots();
        setStep(1);
    }

    window.openAppointmentEdit = function (button) {
        pendingAppointmentEdit = {
            appointmentId: Number(button.dataset.appointmentId),
            slotId: Number(button.dataset.slotId),
            serviceId: Number(button.dataset.serviceId),
            date: button.dataset.date || '',
            remarks: button.dataset.remarks || ''
        };
        openDrawer('bookAppointmentDrawer');
    };

    window.openNewAppointmentBooking = function () {
        pendingAppointmentEdit = null;
        hasRestoredDraft = false;
        if (stateManager) stateManager.clearNamespace(stateNamespace);
        reset();
        openDrawer('bookAppointmentDrawer');
    };

    window.PC_APPLY_APPOINTMENT_EDIT = applyAppointmentEdit;

    const origOpen = window.openDrawer;
    window.openDrawer = function (id) {
        if (typeof origOpen === 'function') origOpen(id);
        if (id === 'bookAppointmentDrawer') {

            setTimeout(() => {
                dateCal.render();
                if (pendingAppointmentEdit) {
                    const appointment = pendingAppointmentEdit;
                    pendingAppointmentEdit = null;
                    applyAppointmentEdit(appointment);
                } else if (state.date) dateCal.gotoDate(state.date);
                else dateCal.today();
                dateCal.updateSize();
                if (hasRestoredDraft) {
                    setStep(activeStep);
                } else {
                    reset();
                    setStep(1);
                }
            }, 60);
        }
    };

    dateCal.render();
    showSlots();
    refresh();
    restoreDraft();
    document.getElementById('bookRemarks').addEventListener('input', saveDraft);

    const routePath = window.location.pathname.replace(/\/+$/, '');
    if (window.location.hash === '#book' || routePath.endsWith('/appointments/book')) {
        window.addEventListener('DOMContentLoaded', window.openNewAppointmentBooking, { once: true });
    }
})();

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('walkInAppointmentForm');
    if (!form) return;

    const payload = window.PC_WALKIN_BOOKING_PAYLOAD || { today: '', last: '', calendar: {}, slots: {} };
    const calendarData = payload.calendar || {};
    const slotData = payload.slots || {};
    const drawerId = 'walkInAppointmentDrawer';
    const wizardBody = document.getElementById('walkInWizardBody');
    const sections = Array.from(form.querySelectorAll('.staff-walkin-step'));
    const stepperItems = Array.from(form.querySelectorAll('.staff-walkin-stepper .reg-stepper-item'));
    const serviceCards = Array.from(form.querySelectorAll('.bk-type'));
    const dateField = document.getElementById('walkInAppointmentDate');
    const slotField = document.getElementById('walkInSlotId');
    const backButton = document.getElementById('walkInBack');
    const continueButton = document.getElementById('walkInContinue');
    const submitButton = document.getElementById('walkInSubmit');
    const statusText = document.getElementById('walkInStatusText');
    const dateHint = document.getElementById('walkInDateHint');
    const dateHintText = document.getElementById('walkInDateHintText');
    const calendarStage = document.getElementById('walkInCalendarStage');
    const noCalendar = document.getElementById('walkInNoCalendar');
    const dayNote = document.getElementById('walkInDayNote');
    const dayNoteText = document.getElementById('walkInDayNoteText');
    const slotHint = document.getElementById('walkInSlotHint');
    const timeCalendar = document.getElementById('walkInTimeCalendar');
    const calendarElement = document.getElementById('bkCalendar');
    const state = { step: 1, serviceId: 0, serviceName: '', doctorId: 0, doctorName: '', date: '', slotId: 0, slotLabel: '' };
    let calendar = null;
    let submitting = false;
    let confirmationPending = false;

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
        const [hourText, minuteText] = value.split(':');
        const hour = Number(hourText);
        return `${hour % 12 || 12}:${minuteText} ${hour >= 12 ? 'PM' : 'AM'}`;
    };
    const addDay = (value) => {
        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(year, month - 1, day + 1);
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };

    // The table is the editor; the numbered inputs beside it stay the values the step validates and
    // the form submits, so the range checks, FormData payload and review list all keep working.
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
        const container = document.getElementById('walkInVitalSignsRows');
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
            fromInputs[tableKey] = form.elements.namedItem(inputName)?.value ?? '';
        });
        table.setValues(fromInputs);
        markInvalidVitalCells();
        window.requestAnimationFrame(() => table.refreshLayout());
    }

    function setStep(step) {
        state.step = Math.min(6, Math.max(1, step));
        sections.forEach((section) => { section.hidden = Number(section.dataset.step) !== state.step; });
        stepperItems.forEach((item) => {
            const number = Number(item.dataset.step);
            item.classList.toggle('active', number === state.step);
            item.classList.toggle('completed', number < state.step);
            const badge = item.querySelector('.reg-step-badge');
            if (badge) badge.innerHTML = number < state.step ? '<i class="bi bi-check-lg" aria-hidden="true"></i>' : String(number);
            const line = document.getElementById(`walkInStepLine${number}`);
            if (line) line.classList.toggle('completed', number < state.step);
        });
        backButton.hidden = state.step <= 1;
        continueButton.hidden = state.step >= 6;
        submitButton.hidden = state.step !== 6;
        if (statusText) {
            statusText.textContent = state.step === 1 ? 'Enter patient and guardian information to begin.'
                : state.step === 2 ? 'Choose a service for the walk-in visit.'
                    : state.step === 3 ? 'Choose an available appointment date.'
                        : state.step === 4 ? 'Choose an available time slot.'
                            : state.step === 5 ? 'Record at least one patient vital-sign measurement.'
                                : 'Review the walk-in details and add the appointment.';
        }
        const currentSection = document.getElementById(`walkInStep${state.step}`);
        if (currentSection && wizardBody) wizardBody.scrollTo({ top: 0, behavior: 'smooth' });
        if (state.step === 3) {
            ensureCalendar();
            window.requestAnimationFrame(() => {
                calendar?.render();
                calendar?.updateSize();
            });
        }
        if (state.step === 5) showVitalSignsTable();
    }

    function validatePatientStep() {
        const patientSection = document.getElementById('walkInStep1');
        const invalid = Array.from(patientSection.querySelectorAll('[required]')).find((field) => !field.checkValidity());
        if (invalid) {
            invalid.reportValidity();
            if (window.Alert?.toastWarning) {
                const label = invalid.closest('.usr-form-group')?.querySelector('.usr-form-label')?.textContent?.replace(/\(required\)|\(optional\)/g, '').trim() || 'required patient fields';
                window.Alert.toastWarning(`Please fill out ${label}.`);
            }
            return false;
        }
        const photo = document.getElementById('walkInPhoto');
        if (!photo.files.length && !form.dataset.hasExistingPhoto) {
            photo.setCustomValidity('Choose a child profile photo to continue.');
            photo.reportValidity();
            photo.setCustomValidity('');
            if (window.Alert?.toastWarning) {
                window.Alert.toastWarning('Please upload a child profile photo to continue.');
            }
            return false;
        }

        const address = document.getElementById('walkInAddress');
        if (!address || address.value.trim() === '') {
            if (window.Alert?.toastWarning) window.Alert.toastWarning('Please fill out Residential address.');
            address?.focus();
            return false;
        }

        return true;
    }

    function firstUnfinishedStep() {
        if (!validatePatientStep()) return 1;
        if (!state.serviceId) return 2;
        if (!state.date) return 3;
        if (!state.slotId) return 4;
        if (!validateVitalSignsStep(false)) return 5;
        return 6;
    }

    function dayInfo(date) {
        const day = calendarData[date];
        if (!day || !state.doctorId) return null;
        const slots = (slotData[date] || []).filter((slot) => Number(slot.doctorId) === state.doctorId);
        const capacitySlots = slots.filter((slot) => slot.state !== 'blocked');
        const available = slots.filter((slot) => slot.state === 'available').length;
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
    }

    function renderSlots() {
        const morning = document.getElementById('walkInColAm');
        const afternoon = document.getElementById('walkInColPm');
        const gridAm = document.getElementById('walkInGridAm');
        const gridPm = document.getElementById('walkInGridPm');
        const countAm = document.getElementById('walkInCountAm');
        const countPm = document.getElementById('walkInCountPm');
        gridAm.replaceChildren();
        gridPm.replaceChildren();
        if (!state.date || !state.doctorId) {
            slotHint.hidden = false;
            timeCalendar.hidden = true;
            return;
        }
        const slots = (slotData[state.date] || []).filter((slot) => Number(slot.doctorId) === state.doctorId);
        const am = slots.filter((slot) => slot.startOrder < '12:00');
        const pm = slots.filter((slot) => slot.startOrder >= '12:00');
        const makeSlot = (slot) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'bk-slot-btn';
            button.dataset.slotId = String(slot.id);
            const available = slot.state === 'available';
            if (slot.id === state.slotId) button.classList.add('is-selected');
            if (!available) button.classList.add(slot.state === 'filled' ? 'is-filled' : 'is-unavailable');
            button.disabled = !available;
            const tag = slot.id === state.slotId ? 'Selected' : slot.state === 'filled' ? 'Filled' : available ? 'Available' : 'Unavailable';
            button.innerHTML = `<span class="bk-slot-time">${timeLabel(slot.start)} – ${timeLabel(slot.end)}</span><span class="bk-slot-tag ${available ? 'available' : 'filled'}">${tag}</span>`;
            button.addEventListener('click', () => {
                state.slotId = Number(slot.id);
                state.slotLabel = `${timeLabel(slot.start)} – ${timeLabel(slot.end)}`;
                slotField.value = String(slot.id);
                const step4Error = document.querySelector('[data-step-error="4"]');
                if (step4Error) step4Error.hidden = true;
                renderSlots();
                updateReview();
            });
            return button;
        };
        am.forEach((slot) => gridAm.append(makeSlot(slot)));
        pm.forEach((slot) => gridPm.append(makeSlot(slot)));
        morning.hidden = am.length === 0;
        afternoon.hidden = pm.length === 0;
        countAm.textContent = String(am.filter((slot) => slot.state === 'available').length);
        countPm.textContent = String(pm.filter((slot) => slot.state === 'available').length);
        slotHint.hidden = slots.some((slot) => slot.state === 'available');
        if (!slotHint.hidden) slotHint.querySelector('.bk-empty-text').textContent = 'No available slots on this date. Choose another date.';
        timeCalendar.hidden = !slots.length;
    }

    function pickDate(date) {
        const info = dayInfo(date);
        const kind = dayKind(info);
        if (!['open', 'limited'].includes(kind)) {
            if (window.Alert?.toastWarning) {
                if (kind === 'full') {
                    window.Alert.toastWarning('This date is fully booked. Please choose another date.');
                } else {
                    window.Alert.toastWarning('Clinic is closed on this date. Please choose an available date.');
                }
            }
            return;
        }
        state.date = date;
        state.slotId = 0;
        state.slotLabel = '';
        dateField.value = date;
        slotField.value = '0';
        const hours = info.opening && info.closing ? ` · ${timeLabel(info.opening)} – ${timeLabel(info.closing)}` : '';
        dayNote.hidden = false;
        dayNoteText.textContent = `${dateLabel(date)}${hours} · ${info.available} slot(s) available${info.notes ? ` · ${info.notes}` : ''}`;
        const step3Error = document.querySelector('[data-step-error="3"]');
        if (step3Error) step3Error.hidden = true;
        calendar.render();
        renderSlots();
        updateReview();
    }

    function updateReview() {
        const assignText = (id, value) => {
            const element = document.getElementById(id);
            if (element) element.textContent = value;
        };

        const getValue = (name) => form.elements.namedItem(name)?.value?.trim?.() || '';
        const patientName = [getValue('first_name'), getValue('middle_name'), getValue('last_name')].filter(Boolean).join(' ') || 'Patient Name';
        const guardianName = [getValue('guardian_first_name'), getValue('guardian_middle_name'), getValue('guardian_last_name')].filter(Boolean).join(' ') || 'Guardian Name';
        const patientContact = getValue('contact_number') || '—';
        const guardianContact = getValue('guardian_contact') || '—';
        const guardianRelationship = getValue('guardian_relationship') || '—';
        const birthDate = getValue('birth_date');
        const sex = getValue('sex') || '—';
        const bloodType = getValue('blood_type') || 'Unknown';
        const address = getValue('address') || '—';

        assignText('walkInReviewGuardian', guardianName);
        assignText('walkInReviewPatientId', 'WALK-IN');
        assignText('walkInReviewPatientName', patientName);
        assignText('walkInReviewBirthDate', birthDate ? dateLabel(birthDate) : '—');
        assignText('walkInReviewSex', sex);
        assignText('walkInReviewBloodType', bloodType);
        assignText('walkInReviewPatientContact', patientContact);
        assignText('walkInReviewAddress', address);
        assignText('walkInReviewGuardianDetail', guardianName);
        assignText('walkInReviewRelationship', guardianRelationship);
        assignText('walkInReviewGuardianContact', guardianContact);

        const vitalList = document.getElementById('walkInReviewVitalSigns');
        if (vitalList) {
            const readings = [
                ['temperature_c', 'Temperature', '°C'],
                ['pulse_rate_bpm', 'Pulse rate', 'bpm'],
                ['respiratory_rate_per_min', 'Respiratory rate', 'breaths/min'],
                ['oxygen_saturation_pct', 'Oxygen saturation', '%'],
                ['weight_kg', 'Weight', 'kg'],
                ['height_cm', 'Height / length', 'cm'],
                ['head_circumference_cm', 'Head circumference', 'cm'],
            ].filter(([name]) => getValue(name) !== '');
            const systolic = getValue('systolic_bp_mmhg');
            const diastolic = getValue('diastolic_bp_mmhg');
            if (systolic && diastolic) readings.splice(3, 0, ['__blood_pressure', 'Blood pressure', `${systolic}/${diastolic} mmHg`]);
            const notes = getValue('vital_notes');
            if (notes) readings.push(['__notes', 'Measurement notes', notes]);
            vitalList.replaceChildren();
            readings.forEach(([name, label, unit]) => {
                const item = document.createElement('li');
                const labelElement = document.createElement('span');
                const valueElement = document.createElement('strong');
                labelElement.textContent = label;
                valueElement.textContent = name.startsWith('__') ? unit : `${getValue(name)} ${unit}`;
                item.append(labelElement, valueElement);
                vitalList.append(item);
            });
            if (readings.length === 0) {
                const item = document.createElement('li');
                const labelElement = document.createElement('span');
                const valueElement = document.createElement('strong');
                labelElement.textContent = 'Measurements';
                valueElement.textContent = 'No vital signs recorded';
                item.append(labelElement, valueElement);
                vitalList.append(item);
            }
        }

        assignText('walkInSummaryService', state.serviceName || '—');
        const doctor = document.getElementById('walkInSummaryDoctor');
        if (doctor) {
            doctor.textContent = state.doctorName ? `Dr. ${state.doctorName}` : '—';
            doctor.hidden = !state.doctorName;
        }
        assignText('walkInSummaryDate', dateLabel(state.date));
        assignText('walkInSummaryTime', state.slotLabel || '—');
        const selectedSlot = (slotData[state.date] || []).find((slot) =>
            Number(slot.id) === state.slotId
            && Number(slot.calendarId) > 0
            && Number(slot.doctorId) === state.doctorId
        );
        const queueNumber = selectedSlot
            ? (slotData[state.date] || []).filter((slot) =>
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
        assignText('walkInSummaryQueueNumber', queueNumber > 0 ? `No. ${queueNumber}` : 'Select a time');

        const photo = document.getElementById('walkInPhoto');
        const reviewPhoto = document.getElementById('walkInReviewPhoto');
        const reviewPlaceholder = document.getElementById('walkInReviewPlaceholder');
        const file = photo && photo.files && photo.files[0] ? photo.files[0] : null;
        if (file && !state.photoPreviewUrl) {
            state.photoPreviewUrl = URL.createObjectURL(file);
        }
        if (state.photoPreviewUrl) {
            reviewPhoto.src = state.photoPreviewUrl;
            reviewPhoto.hidden = false;
            reviewPhoto.style.display = 'block';
            reviewPlaceholder.hidden = true;
            reviewPlaceholder.style.display = 'none';
        } else {
            reviewPhoto.removeAttribute('src');
            reviewPhoto.hidden = true;
            reviewPhoto.style.display = 'none';
            reviewPlaceholder.hidden = false;
            reviewPlaceholder.style.display = 'flex';
        }
    }

    function selectService(card) {
        if (card.classList.contains('is-disabled') || card.querySelector('.bk-type-radio')?.disabled) {
            return;
        }
        serviceCards.forEach((candidate) => candidate.classList.toggle('is-selected', candidate === card));
        const radio = card.querySelector('.bk-type-radio');
        radio.checked = true;
        state.serviceId = Number(radio.value);
        state.serviceName = card.dataset.value || '';
        state.doctorId = Number(card.dataset.doctorId) || 0;
        state.doctorName = card.dataset.doctorName || '';
        state.date = '';
        state.slotId = 0;
        state.slotLabel = '';
        dateField.value = '';
        slotField.value = '0';
        dayNote.hidden = true;
        updateCalendar();
        renderSlots();
        updateReview();
        const step2Error = document.querySelector('[data-step-error="2"]');
        if (step2Error) step2Error.hidden = true;
    }

    serviceCards.forEach((card) => {
        card.addEventListener('click', () => selectService(card));
        card.querySelector('.bk-type-radio').addEventListener('change', () => selectService(card));
    });

    function ensureCalendar() {
        if (calendar || typeof FullCalendar === 'undefined') return;
        calendar = new FullCalendar.Calendar(calendarElement, {
            initialView: 'dayGridMonth',
            initialDate: payload.initialDate || payload.today || undefined,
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

    function showDrawer() {
        if (typeof window.openDrawer === 'function') window.openDrawer(drawerId);
        else {
            document.getElementById(drawerId).classList.add('open');
            document.getElementById(`${drawerId}-overlay`).classList.add('open');
            document.body.classList.add('pc-drawer-lock');
        }
    }

    function validateCurrentStep() {
        if (state.step === 1) {
            return validatePatientStep();
        } else if (state.step === 2 && !state.serviceId) {
            const step2Error = document.querySelector('[data-step-error="2"]');
            if (step2Error) step2Error.hidden = false;
            if (window.Alert?.toastWarning) window.Alert.toastWarning('Select a service to continue.');
            return false;
        } else if (state.step === 3 && !state.date) {
            const step3Error = document.querySelector('[data-step-error="3"]');
            if (step3Error) step3Error.hidden = false;
            if (window.Alert?.toastWarning) window.Alert.toastWarning('Choose an available appointment date.');
            return false;
        } else if (state.step === 4 && !state.slotId) {
            const step4Error = document.querySelector('[data-step-error="4"]');
            if (step4Error) step4Error.hidden = false;
            if (window.Alert?.toastWarning) window.Alert.toastWarning('Select an available time slot.');
            return false;
        } else if (state.step === 5) {
            return validateVitalSignsStep();
        }
        return true;
    }

    function validateVitalSignsStep(showFeedback = true) {
        const measurementFields = Array.from(form.querySelectorAll('[data-vital-measurement]'));
        const enteredFields = measurementFields.filter((field) => field.value.trim() !== '');
        if (enteredFields.length === 0) {
            if (showFeedback) {
                if (window.Alert?.toastWarning) window.Alert.toastWarning('Enter at least one vital-sign measurement to continue.');
                focusVitalCell('temperature_c');
            }
            return false;
        }

        const invalidField = enteredFields.find((field) => !field.checkValidity());
        if (invalidField) {
            if (showFeedback) {
                invalidField.reportValidity();
                if (window.Alert?.toastWarning) window.Alert.toastWarning('Check the entered vital-sign value and its supported range.');
                focusVitalCell(invalidField.name, true);
            }
            return false;
        }

        const systolic = form.elements.namedItem('systolic_bp_mmhg')?.value.trim() || '';
        const diastolic = form.elements.namedItem('diastolic_bp_mmhg')?.value.trim() || '';
        if (Boolean(systolic) !== Boolean(diastolic)) {
            if (showFeedback) {
                if (window.Alert?.toastWarning) window.Alert.toastWarning('Enter both systolic and diastolic blood pressure values.');
                focusVitalCell(systolic ? 'diastolic_bp_mmhg' : 'systolic_bp_mmhg', true);
            }
            return false;
        }
        if (systolic && Number(diastolic) >= Number(systolic)) {
            if (showFeedback) {
                if (window.Alert?.toastWarning) window.Alert.toastWarning('Diastolic blood pressure must be lower than systolic pressure.');
                focusVitalCell('diastolic_bp_mmhg', true);
            }
            return false;
        }
        return true;
    }

    continueButton.addEventListener('click', () => {
        if (!validateCurrentStep()) return;
        if (state.step === 5) updateReview();
        setStep(state.step + 1);
    });
    backButton.addEventListener('click', () => setStep(state.step - 1));
    stepperItems.forEach((item) => item.addEventListener('click', () => {
        const target = Number(item.dataset.step);
        if (target < state.step) {
            setStep(target);
        } else if (target > state.step) {
            const unfinished = firstUnfinishedStep();
            if (target > unfinished) {
                if (unfinished === 1) {
                    validatePatientStep();
                } else if (unfinished === 2) {
                    const step2Error = document.querySelector('[data-step-error="2"]');
                    if (step2Error) step2Error.hidden = false;
                    if (window.Alert?.toastWarning) window.Alert.toastWarning('Select a service to continue.');
                } else if (unfinished === 3) {
                    const step3Error = document.querySelector('[data-step-error="3"]');
                    if (step3Error) step3Error.hidden = false;
                    if (window.Alert?.toastWarning) window.Alert.toastWarning('Choose an available appointment date.');
                } else if (unfinished === 4) {
                    const step4Error = document.querySelector('[data-step-error="4"]');
                    if (step4Error) step4Error.hidden = false;
                    if (window.Alert?.toastWarning) window.Alert.toastWarning('Select an available time slot.');
                } else if (unfinished === 5) {
                    validateVitalSignsStep();
                }
                setStep(unfinished);
            } else {
                if (target === 6) updateReview();
                setStep(target);
            }
        }
    }));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (state.step !== 6 || !state.serviceId || !state.date || !state.slotId) return;
        if (!validateVitalSignsStep()) {
            setStep(5);
            return;
        }
        if (!validatePatientStepForSubmit()) return;
        if (submitting || confirmationPending) return;
        confirmationPending = true;
        const confirmed = window.Swal?.fire
            ? await window.Swal.fire({
                title: 'Add walk-in appointment?',
                text: `${state.serviceName} · ${dateLabel(state.date)} · ${state.slotLabel}`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Add appointment',
                cancelButtonText: 'Review',
                confirmButtonColor: '#0284c7',
                reverseButtons: true
            }).then((result) => result.isConfirmed)
            : window.confirm('Add this walk-in appointment and issue its queue ticket?');
        confirmationPending = false;
        if (!confirmed) return;
        submitting = true;
        submitButton.disabled = true;
        submitButton.querySelector('span').textContent = 'Adding appointment…';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const apiUrl = window.APPOINTMENT_API_URL || '/api/appointments';

        try {
            const formData = new FormData(form);
            formData.append('action', 'create_walk_in_appointment');
            formData.append('service_id', String(state.serviceId));
            formData.append('slot_id', String(state.slotId));
            formData.append('appointment_date', state.date);

            const response = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': csrfToken
                },
                body: formData
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Failed to create walk-in appointment.');
            }

            window.Alert?.toastSuccess(
                'Walk-in appointment created. Queue number: ' + (result.queue_number || 'N/A') + '.'
            );

            if (window.DrawerStateManager) {
                window.DrawerStateManager.clear('walkInAppointmentDrawer');
            }

            const updatedDate = result.appointment_date || state.date;
            setTimeout(() => {
                window.location.href = window.location.pathname + '?date=' + encodeURIComponent(updatedDate);
            }, 1500);

        } catch (error) {
            console.error('Walk-in appointment API error:', error);
            window.Alert?.toastError(error.message || 'Failed to create walk-in appointment. Please try again.');
            submitting = false;
            submitButton.disabled = false;
            submitButton.querySelector('span').textContent = 'Add appointment';
        }
    });

    function validatePatientStepForSubmit() {
        const required = Array.from(document.getElementById('walkInStep1').querySelectorAll('[required]'));
        const invalid = required.find((field) => !field.checkValidity());
        if (invalid) {
            setStep(1);
            invalid.reportValidity();
            return false;
        }
        if (!document.getElementById('walkInPhoto').files.length) {
            setStep(1);
            document.getElementById('walkInPhoto').reportValidity();
            return false;
        }
        return true;
    }

    const photoInput = document.getElementById('walkInPhoto');
    photoInput?.addEventListener('change', () => {
        const file = photoInput.files && photoInput.files[0] ? photoInput.files[0] : null;
        const fileNameEl = document.getElementById('walkInPhotoFileName');
        if (fileNameEl) fileNameEl.textContent = file ? file.name : 'No file chosen';

        const preview = document.getElementById('walkInPhotoPreview');
        const placeholder = document.getElementById('walkInPhotoPlaceholder');
        const reviewPhoto = document.getElementById('walkInReviewPhoto');
        const reviewPlaceholder = document.getElementById('walkInReviewPlaceholder');

        if (file) {
            if (state.photoPreviewUrl) {
                try { URL.revokeObjectURL(state.photoPreviewUrl); } catch (_) {}
            }
            state.photoPreviewUrl = URL.createObjectURL(file);

            if (preview) {
                preview.src = state.photoPreviewUrl;
                preview.hidden = false;
                preview.style.display = 'block';
            }
            if (placeholder) {
                placeholder.hidden = true;
                placeholder.style.display = 'none';
            }
            if (reviewPhoto) {
                reviewPhoto.src = state.photoPreviewUrl;
                reviewPhoto.hidden = false;
                reviewPhoto.style.display = 'block';
            }
            if (reviewPlaceholder) {
                reviewPlaceholder.hidden = true;
                reviewPlaceholder.style.display = 'none';
            }
        } else {
            if (state.photoPreviewUrl) {
                try { URL.revokeObjectURL(state.photoPreviewUrl); } catch (_) {}
                state.photoPreviewUrl = '';
            }
            if (preview) {
                preview.removeAttribute('src');
                preview.hidden = true;
                preview.style.display = 'none';
            }
            if (placeholder) {
                placeholder.hidden = false;
                placeholder.style.display = 'flex';
            }
            if (reviewPhoto) {
                reviewPhoto.removeAttribute('src');
                reviewPhoto.hidden = true;
                reviewPhoto.style.display = 'none';
            }
            if (reviewPlaceholder) {
                reviewPlaceholder.hidden = false;
                reviewPlaceholder.style.display = 'flex';
            }
        }
    });

    form.querySelectorAll('[name="first_name"], [name="middle_name"], [name="last_name"], [name="guardian_first_name"], [name="guardian_middle_name"], [name="guardian_last_name"]').forEach((field) => field.addEventListener('input', updateReview));
    form.querySelectorAll('input[type="tel"]').forEach((field) => field.addEventListener('input', () => { field.value = field.value.replace(/\D/g, '').slice(0, 11); }));

    document.getElementById('openWalkInAppointment')?.addEventListener('click', showDrawer);
    document.getElementById(`${drawerId}-overlay`)?.addEventListener('click', () => window.closeDrawer?.(drawerId));
    document.querySelectorAll(`#${drawerId} [data-drawer-close]`).forEach((button) => button.addEventListener('click', () => window.closeDrawer?.(drawerId)));

    if (window.PC_WALKIN_ERROR) {
        showDrawer();
        if (window.Alert?.toastError) window.Alert.toastError(window.PC_WALKIN_ERROR, { position: 'top-end', timer: 5000, showConfirmButton: false });
    }
    if (window.PC_WALKIN_SUCCESS && window.Alert?.toastSuccess) {
        window.Alert.toastSuccess(window.PC_WALKIN_SUCCESS, { position: 'top-end', timer: 5000, showConfirmButton: false });
    }
    const restoredDate = dateField.value;
    const restoredSlotId = Number(slotField.value || 0);
    const restoredService = form.querySelector('input[name="service_id"]:checked');
    if (restoredService) {
        const restoredCard = restoredService.closest('.bk-type');
        if (restoredCard) selectService(restoredCard);
    }
    if (restoredDate && state.serviceId) {
        setStep(3);
        pickDate(restoredDate);
        const restoredSlot = (slotData[restoredDate] || []).find((slot) =>
            Number(slot.id) === restoredSlotId
            && Number(slot.doctorId) === state.doctorId
            && slot.state === 'available'
        );
        if (restoredSlot) {
            state.slotId = restoredSlotId;
            state.slotLabel = `${timeLabel(restoredSlot.start)} – ${timeLabel(restoredSlot.end)}`;
            renderSlots();
            updateReview();
        } else {
            slotField.value = '0';
            state.slotId = 0;
            state.slotLabel = '';
        }
    }
    setStep(1);
    updateReview();

    const clearStep1Btn = document.getElementById('walkInClearStep1');

    function step1HasData() {
        return [
            'walkInFirstName','walkInMiddleName','walkInLastName',
            'walkInBirthDate','walkInBirthTime','walkInContact',
            'walkInPhilhealth','walkInAddress',
            'walkInGuardianFirst','walkInGuardianMiddle',
            'walkInGuardianLast','walkInGuardianContact',
        ].some(id => { const el = document.getElementById(id); return el && el.value.trim() !== ''; });
    }

    function syncClearBtn() {
        if (!clearStep1Btn) return;
        clearStep1Btn.hidden = state.step !== 1 || !step1HasData();
    }

    function clearStep1() {
        ['walkInFirstName','walkInMiddleName','walkInLastName',
         'walkInBirthDate','walkInBirthTime','walkInContact',
         'walkInPhilhealth','walkInAddress',
         'walkInGuardianFirst','walkInGuardianMiddle',
         'walkInGuardianLast','walkInGuardianContact',
        ].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });

        const sexSel = document.getElementById('walkInSex');
        if (sexSel) sexSel.value = '';
        const btSel = document.getElementById('walkInBloodType');
        if (btSel) btSel.value = 'Unknown';
        const relSel = document.getElementById('walkInGuardianRelationship');
        if (relSel) relSel.value = '';

        const photo = document.getElementById('walkInPhoto');
        if (photo) { photo.value = ''; photo.setAttribute('required','required'); }
        const prev = document.getElementById('walkInPhotoPreview');
        if (prev) { prev.removeAttribute('src'); prev.hidden = true; prev.style.display = 'none'; }
        const phld = document.getElementById('walkInPhotoPlaceholder');
        if (phld) { phld.hidden = false; phld.style.display = 'flex'; }
        const pfn = document.getElementById('walkInPhotoFileName');
        if (pfn) pfn.textContent = 'No file chosen';
        if (state.photoPreviewUrl) {
            try { URL.revokeObjectURL(state.photoPreviewUrl); } catch (_) {}
            state.photoPreviewUrl = '';
        }

        const epid = document.getElementById('walkInExistingPatientId');
        if (epid) epid.value = '';
        delete form.dataset.existingPatientId;
        delete form.dataset.hasExistingPhoto;
        delete form.dataset.existingPatientPhoto;

        syncClearBtn();
        updateReview();
        if (wizardBody) wizardBody.scrollTo({ top: 0, behavior: 'smooth' });
        window.Alert?.toastInfo?.('Step 1 has been cleared.');

        document.querySelectorAll('.walkin-field-changed').forEach(el => el.classList.remove('walkin-field-changed'));
        document.querySelectorAll('.walkin-field-hint').forEach(el => el.remove());
        const notice = document.getElementById('walkInUpdateNotice');
        if (notice) notice.remove();
    }

    document.getElementById('walkInStep1')?.addEventListener('input', syncClearBtn);
    document.getElementById('walkInStep1')?.addEventListener('change', syncClearBtn);

    const _origSetStep = setStep;
    continueButton?.addEventListener('click', () => setTimeout(syncClearBtn, 0));
    backButton?.addEventListener('click', () => setTimeout(syncClearBtn, 0));

    clearStep1Btn?.addEventListener('click', () => {
        if (window.Swal) {
            window.Swal.fire({
                title: 'Clear patient information?',
                text: 'All data in Step 1 will be removed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, clear it',
                cancelButtonText: 'Keep it',
                confirmButtonColor: '#ef4444',
            }).then(r => { if (r.isConfirmed) clearStep1(); });
        } else {
            if (confirm('Clear all patient information in Step 1?')) clearStep1();
        }
    });

    window._walkInStep1ClearCheck = syncClearBtn;
});
