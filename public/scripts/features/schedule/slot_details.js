(function() {
    'use strict';

    const initializeSlotDetails = () => {
        const selectedDateTitle = document.getElementById('pcScheduleSelectedDate');
        const selectedSummary = document.getElementById('pcScheduleSelectedSummary');
        const selectedSlotPanel = document.getElementById('pcScheduleSlotDetails');
        const slotTimeCalendar = document.getElementById('bkTimeCalendar');
        const slotColAm = document.getElementById('bkColAm');
        const slotGridAm = document.getElementById('bkGridAm');
        const slotCountAm = document.getElementById('bkCountAm');
        const slotColPm = document.getElementById('bkColPm');
        const slotGridPm = document.getElementById('bkGridPm');
        const slotCountPm = document.getElementById('bkCountPm');
        const addSlotBtn = document.getElementById('addSlotBtn');

        if (!selectedSlotPanel) return;

        const payload = window.PC_SCHEDULE_BOOKING_PAYLOAD || { today: '', last: '', calendar: {}, slots: {} };
        const calendarData = payload.calendar || {};
        const slotData = payload.slots || {};
        const role = window.PC_SCHEDULE_ROLE || 'staff';

        const helpers = window.PC_SCHEDULE_HELPERS || {};
        const slotsForDoctor = helpers.slotsForDoctor || ((date) => slotData[date] || []);

        const getCurrentDoctorId = () => Number(window.PC_SCHEDULE_DOCTOR_ID || 0);

        const NOON = '12:00:00';

        const renderSlotButton = (slot) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'bk-slot-with-actions';

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'bk-slot-btn';
            button.dataset.slotId = String(slot.id);
            const label = `${slot.start} - ${slot.end}`;
            const stateLabel = String(slot.state || '').toLowerCase();
            const isFree = stateLabel === 'available';

            if (stateLabel !== 'available') {
                button.classList.add('is-filled');
                button.disabled = true;
                button.title = stateLabel === 'filled'
                    ? 'This slot already has an appointment.'
                    : 'This slot is unavailable.';
                button.innerHTML = `
                    <span class="bk-slot-time">${label}</span>
                    <span class="bk-slot-tag filled">${stateLabel === 'filled' ? 'Filled' : 'Unavailable'}</span>
                `;
            } else {
                button.innerHTML = `
                    <span class="bk-slot-time">${label}</span>
                    <span class="bk-slot-tag available">Available</span>
                `;

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'bk-slot-remove';
                removeBtn.innerHTML = '<i class="bi bi-trash"></i> Remove';
                removeBtn.title = 'Remove this slot';
                removeBtn.dataset.slotId = String(slot.id);

                removeBtn.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    const slotId = removeBtn.dataset.slotId;

                    const confirmOptions = {
                        title: 'Remove Slot?',
                        text: `Are you sure you want to remove the slot ${label}?`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Yes, Remove It',
                        cancelButtonText: 'Cancel',
                        reverseButtons: true
                    };

                    let confirmed = false;
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        const result = await window.Swal.fire(confirmOptions);
                        confirmed = result.isConfirmed;
                    } else {
                        confirmed = window.confirm(`${confirmOptions.title}\n${confirmOptions.text}`);
                    }

                    if (!confirmed) return;

                    removeBtn.disabled = true;
                    removeBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Removing...';

                    try {
                        const response = await fetch(window.PC_SLOTS_API_URL || '/public/api/slots_api.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                action: 'delete_slot',
                                slot_id: slotId,
                                csrf_token: window.PC_CSRF_TOKEN || ''
                            })
                        });

                        const result = await response.json();

                        if (result.success) {
                            if (window.Alert && typeof window.Alert.toastSuccess === 'function') {
                                window.Alert.toastSuccess(result.message || 'Slot removed successfully!');
                            } else if (window.Swal) {
                                window.Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: result.message || 'Slot removed successfully!',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            }

                            setTimeout(() => {
                                location.reload();
                            }, 1000);
                        } else {
                            if (window.Alert && typeof window.Alert.toastError === 'function') {
                                window.Alert.toastError(result.error || 'Failed to remove slot.');
                            } else if (window.Swal) {
                                window.Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: result.error || 'Failed to remove slot.'
                                });
                            } else {
                                alert(result.error || 'Failed to remove slot.');
                            }

                            removeBtn.disabled = false;
                            removeBtn.innerHTML = '<i class="bi bi-trash"></i> Remove';
                        }
                    } catch (error) {
                        console.error('Error removing slot:', error);
                        const errorMsg = 'Network error. Please check your connection and try again.';

                        if (window.Alert && typeof window.Alert.toastError === 'function') {
                            window.Alert.toastError(errorMsg);
                        } else if (window.Swal) {
                            window.Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: errorMsg
                            });
                        } else {
                            alert(errorMsg);
                        }

                        removeBtn.disabled = false;
                        removeBtn.innerHTML = '<i class="bi bi-trash"></i> Remove';
                    }
                });

                wrapper.appendChild(button);
                wrapper.appendChild(removeBtn);
            }

            if (slot.appointmentId) {
                button.title = `Appointment #${slot.appointmentId}${slot.appointmentStatus ? ' - ' + slot.appointmentStatus : ''}`;
            }

            if (stateLabel !== 'available') {
                return button;
            }

            return wrapper;
        };

        const renderSlots = (date) => {
            console.log('renderSlots called with date:', date);
            console.log('selectedSlotPanel:', selectedSlotPanel);
            console.log('selectedDateTitle:', selectedDateTitle);
            console.log('slotTimeCalendar:', slotTimeCalendar);
            console.log('slotGridAm:', slotGridAm);
            console.log('slotGridPm:', slotGridPm);

            if (!selectedSlotPanel || !selectedDateTitle || !slotTimeCalendar || !slotGridAm || !slotGridPm) {
                console.log('Missing required elements, returning');
                return;
            }

            window.currentSelectedDate = date;

            const storageKey = `${role}_schedule`;
            if (window.PageStateManager) {
                window.PageStateManager.set(storageKey, 'selectedDate', date);
            }

            const hasCalendarData = calendarData && calendarData[date];

            if (role === 'administrator' && getCurrentDoctorId() === 0) {
                selectedDateTitle.textContent = `Slots for ${date}`;
                selectedSummary.textContent = 'Please select a pediatrician from the dropdown above to view their time slots.';
                selectedSlotPanel.hidden = false;
                slotTimeCalendar.hidden = true;
                slotColAm.hidden = true;
                slotColPm.hidden = true;
                slotGridAm.innerHTML = '';
                slotGridPm.innerHTML = '';

                const emptyFallback = `
                    <div class="bk-empty">
                        <div class="bk-empty-icon">
                            <i class="bi bi-person"></i>
                        </div>
                        <div class="bk-empty-text">
                            Select a pediatrician to view their available time slots.
                        </div>
                    </div>
                `;
                slotGridAm.innerHTML = emptyFallback;
                slotGridPm.innerHTML = emptyFallback;

                if (addSlotBtn) {
                    addSlotBtn.hidden = true;
                }
                return;
            }

            if (addSlotBtn) {
                addSlotBtn.hidden = !hasCalendarData;
            }

            const list = slotsForDoctor(date);
            selectedDateTitle.textContent = `Slots for ${date}`;
            selectedSummary.textContent = hasCalendarData
                ? (list.length
                    ? `${list.length} slot(s) found for this date.`
                    : 'No slots found for this date.')
                : 'No schedule configured for this date.';
            selectedSlotPanel.hidden = false;

            slotTimeCalendar.hidden = list.length === 0;

            slotGridAm.innerHTML = '';
            slotGridPm.innerHTML = '';

            if (!list.length) {
                slotColAm.hidden = false;
                slotColPm.hidden = false;
                slotCountAm.textContent = '0';
                slotCountPm.textContent = '0';

                const emptyFallback = `
                    <div class="bk-empty">
                        <div class="bk-empty-icon">
                            <i class="bi bi-calendar-x"></i>
                        </div>
                        <div class="bk-empty-text">
                            No slots available for this date. Click "Add Slot" to create time slots.
                        </div>
                    </div>
                `;

                slotGridAm.innerHTML = emptyFallback;
                slotGridPm.innerHTML = emptyFallback;
                return;
            }

            const parts = {
                am: list.filter((slot) => slot.startOrder < NOON),
                pm: list.filter((slot) => slot.startOrder >= NOON),
            };

            if (parts.am.length > 0) {
                slotColAm.hidden = false;
                slotCountAm.textContent = parts.am.length;
                parts.am.forEach((slot) => {
                    const slotElement = renderSlotButton(slot);
                    slotGridAm.appendChild(slotElement);
                });
            } else {
                slotColAm.hidden = true;
            }

            if (parts.pm.length > 0) {
                slotColPm.hidden = false;
                slotCountPm.textContent = parts.pm.length;
                parts.pm.forEach((slot) => {
                    const slotElement = renderSlotButton(slot);
                    slotGridPm.appendChild(slotElement);
                });
            } else {
                slotColPm.hidden = true;
            }
        };

        document.addEventListener('scheduleDateClick', (e) => {
            console.log('scheduleDateClick event received:', e.detail);
            renderSlots(e.detail.date);
        });

        const initializeInitialState = () => {
            const today = new Date();
            const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

            const storageKey = `${role}_schedule`;
            let selectedDateStr = todayStr;

            if (window.PageStateManager) {
                const savedDate = window.PageStateManager.get(storageKey, 'selectedDate', null);
                if (savedDate && savedDate >= payload.first && savedDate <= payload.last) {
                    selectedDateStr = savedDate;
                }
            }

            renderSlots(selectedDateStr);
        };

        initializeInitialState();

        window.PC_SCHEDULE_RENDER_SLOTS = renderSlots;
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeSlotDetails);
    } else {
        initializeSlotDetails();
    }
})();
