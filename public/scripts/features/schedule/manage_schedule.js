(function() {
    'use strict';

    const initializeManageScheduleDrawer = () => {
        const manageCalendarDrawer = document.getElementById('manageCalendarDrawer');
        const manageCalendarDrawerOverlay = document.getElementById('manageCalendarDrawer-overlay');
        const manageCalendarDrawerTitle = document.getElementById('manageCalendarDrawerTitle');
        const closeManageCalendarDrawerBtn = document.getElementById('closeManageCalendarDrawer');
        const closeManageCalendarDrawerFooterBtn = document.getElementById('manageCalendarDrawerFooterCloseBtn');
        const manageCalendarForm = document.getElementById('manageCalendarForm');
        const manageCalendarDate = document.getElementById('manageCalendarDate');
        const displayManageCalendarDate = document.getElementById('displayManageCalendarDate');
        const manageCalendarCsrfToken = document.getElementById('manageCalendarCsrfToken');

        if (!manageCalendarDrawer || !manageCalendarForm) return;

        const payload = window.PC_SCHEDULE_BOOKING_PAYLOAD || { today: '', last: '', calendar: {}, slots: {} };
        const calendarData = payload.calendar || {};

        const formatDateDisplay = (dateStr) => {
            const date = new Date(dateStr + 'T00:00:00');
            return date.toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        };

        const openManageCalendarDrawer = (context = null) => {
            if (manageCalendarDrawer) {
                manageCalendarDrawer.classList.add('open');
                if (manageCalendarDrawerOverlay) manageCalendarDrawerOverlay.classList.add('open');
                manageCalendarDrawer.setAttribute('aria-hidden', 'false');
                if (manageCalendarDrawerOverlay) manageCalendarDrawerOverlay.setAttribute('aria-hidden', 'false');
                document.body.classList.add('pc-drawer-lock');
                manageCalendarDrawer.focus();

                if (window.DrawerStateManager) {
                    window.DrawerStateManager.onOpen('manageCalendarDrawer', context || undefined);
                }
            }
        };

        const closeManageCalendarDrawer = () => {
            if (!manageCalendarDrawer.classList.contains('open')) return;
            manageCalendarDrawer.classList.remove('open');
            if (manageCalendarDrawerOverlay) manageCalendarDrawerOverlay.classList.remove('open');
            manageCalendarDrawer.setAttribute('aria-hidden', 'true');
            if (manageCalendarDrawerOverlay) manageCalendarDrawerOverlay.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.pc-drawer.open')) document.body.classList.remove('pc-drawer-lock');

            if (window.DrawerStateManager) {
                window.DrawerStateManager.onClose('manageCalendarDrawer');
            }
        };

        if (closeManageCalendarDrawerBtn) {
            closeManageCalendarDrawerBtn.addEventListener('click', closeManageCalendarDrawer);
        }

        if (closeManageCalendarDrawerFooterBtn) {
            closeManageCalendarDrawerFooterBtn.addEventListener('click', closeManageCalendarDrawer);
        }

        if (manageCalendarDrawerOverlay) {
            manageCalendarDrawerOverlay.addEventListener('click', closeManageCalendarDrawer);
        }

        document.addEventListener('scheduleDateClick', (e) => {
            const dateStr = e.detail.date;
            const clinicDay = e.detail.calendarData;

            if (manageCalendarDate && displayManageCalendarDate && manageCalendarCsrfToken) {
                manageCalendarDate.value = dateStr;
                displayManageCalendarDate.textContent = formatDateDisplay(dateStr);
                manageCalendarCsrfToken.value = window.PC_CSRF_TOKEN || '';
                manageCalendarDrawerTitle.textContent = `Manage Schedule for ${formatDateDisplay(dateStr)}`;

                if (manageCalendarForm) manageCalendarForm.reset();
                manageCalendarCsrfToken.value = window.PC_CSRF_TOKEN || '';
                manageCalendarDate.value = dateStr;

                if (clinicDay) {
                    document.getElementById('manageIsOpen').value = clinicDay.open ? '1' : '0';
                    document.getElementById('manageAvailabilityStatus').value = clinicDay.status || 'Full Day';
                    document.getElementById('manageOpeningTime').value = clinicDay.opening || '08:00';
                    document.getElementById('manageClosingTime').value = clinicDay.closing || '17:00';
                    document.getElementById('manageBreakStartTime').value = clinicDay.breakStart || '12:00';
                    document.getElementById('manageBreakEndTime').value = clinicDay.breakEnd || '13:00';
                    document.getElementById('manageSlotDuration').value = clinicDay.slotDuration || 30;
                    document.getElementById('manageMaxAppointments').value = clinicDay.maxAppointments || 1;
                    document.getElementById('manageHolidayTitle').value = clinicDay.holidayTitle || '';
                    document.getElementById('manageNotes').value = clinicDay.notes || '';
                } else {
                    document.getElementById('manageIsOpen').value = '1';
                    document.getElementById('manageAvailabilityStatus').value = 'Full Day';
                    document.getElementById('manageOpeningTime').value = '08:00';
                    document.getElementById('manageClosingTime').value = '17:00';
                    document.getElementById('manageBreakStartTime').value = '12:00';
                    document.getElementById('manageBreakEndTime').value = '13:00';
                    document.getElementById('manageSlotDuration').value = '30';
                    document.getElementById('manageMaxAppointments').value = '1';
                    document.getElementById('manageHolidayTitle').value = '';
                    document.getElementById('manageNotes').value = '';
                }

                openManageCalendarDrawer({ date: dateStr, clinicDay: clinicDay || null });
            }
        });

        if (manageCalendarForm) {
            manageCalendarForm.addEventListener('submit', async (e) => {
                e.preventDefault();

                const selectedDate = displayManageCalendarDate?.textContent.trim() || 'the selected date';
                const confirmation = window.Swal && typeof window.Swal.fire === 'function'
                    ? await window.Swal.fire({
                        title: 'Save this schedule?',
                        text: `Confirm the schedule for ${selectedDate}.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Save Schedule',
                        cancelButtonText: 'Review',
                        confirmButtonColor: '#0284c7',
                        reverseButtons: true
                    }).then((result) => result.isConfirmed)
                    : window.confirm(`Save the schedule for ${selectedDate}?`);

                if (!confirmation) return;

                const formData = new FormData(manageCalendarForm);
                const data = Object.fromEntries(formData.entries());

                const submitBtn = manageCalendarForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    const btnText = submitBtn.querySelector('span') || submitBtn.childNodes[submitBtn.childNodes.length - 1];
                    if (btnText) btnText.textContent = ' Saving...';
                }

                try {
                    const response = await fetch(window.PC_CALENDAR_API_URL || '/public/api/calendar_api.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    });

                    const result = await response.json();

                    if (result.success) {
                        if (window.Alert && typeof window.Alert.toastSuccess === 'function') {
                            window.Alert.toastSuccess(result.message || 'Schedule saved successfully!');
                        } else if (window.Swal) {
                            window.Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: result.message || 'Schedule saved successfully!',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }

                        if (window.DrawerStateManager) {
                            window.DrawerStateManager.clear('manageCalendarDrawer');
                        }

                        closeManageCalendarDrawer();

                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        const errorMsg = result.error || 'Failed to save schedule. Please try again.';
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

                        if (submitBtn) {
                            submitBtn.disabled = false;
                            const btnText = submitBtn.querySelector('span') || submitBtn.childNodes[submitBtn.childNodes.length - 1];
                            if (btnText) btnText.textContent = ' Save Schedule';
                        }
                    }
                } catch (error) {
                    console.error('Error saving schedule:', error);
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

                    if (submitBtn) {
                        submitBtn.disabled = false;
                        const btnText = submitBtn.querySelector('span') || submitBtn.childNodes[submitBtn.childNodes.length - 1];
                        if (btnText) btnText.textContent = ' Save Schedule';
                    }
                }
            });
        }

        if (window.DrawerStateManager) {
            const shouldRestore = window.DrawerStateManager.initialize('manageCalendarDrawer');
            const saved = shouldRestore ? window.DrawerStateManager.getData('manageCalendarDrawer') : null;
            if (saved?.date) {
                document.dispatchEvent(new CustomEvent('scheduleDateClick', {
                    detail: { date: saved.date, calendarData: saved.clinicDay || null }
                }));
                window.DrawerStateManager.restoreFormState('manageCalendarDrawer');
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeManageScheduleDrawer);
    } else {
        initializeManageScheduleDrawer();
    }
})();
