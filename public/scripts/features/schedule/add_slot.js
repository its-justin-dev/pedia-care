(function() {
    'use strict';

    const initializeAddSlotDrawer = () => {
        const drawer = document.getElementById('addSlotDrawer');
        const overlay = document.getElementById('addSlotDrawer-overlay');
        const drawerTitle = document.getElementById('addSlotDrawerTitle');
        const closeDrawerBtn = document.getElementById('closeAddSlotDrawer');
        const closeDrawerFooterBtn = document.getElementById('addSlotDrawerFooterCloseBtn');
        const addSlotBtn = document.getElementById('addSlotBtn');
        const addSlotForm = document.getElementById('addSlotForm');
        const slotCalendarDate = document.getElementById('slotCalendarDate');
        const displaySlotDate = document.getElementById('displaySlotDate');

        if (!drawer || !addSlotForm) return;

        const payload = window.PC_SCHEDULE_BOOKING_PAYLOAD || { today: '', last: '', calendar: {}, slots: {} };
        const calendarData = payload.calendar || {};
        const slotData = payload.slots || {};
        const role = window.PC_SCHEDULE_ROLE || 'staff';

        const helpers = window.PC_SCHEDULE_HELPERS || {};
        const slotsForDoctor = helpers.slotsForDoctor || ((date) => slotData[date] || []);

        const getCurrentDoctorId = () => Number(window.PC_SCHEDULE_DOCTOR_ID || 0);

        const openDrawer = (context = null) => {
            if (drawer) {
                drawer.classList.add('open');
                if (overlay) overlay.classList.add('open');
                drawer.setAttribute('aria-hidden', 'false');
                if (overlay) overlay.setAttribute('aria-hidden', 'false');
                document.body.classList.add('pc-drawer-lock');
                drawer.focus();

                if (window.DrawerStateManager) {
                    window.DrawerStateManager.onOpen('addSlotDrawer', context || undefined);
                }
            }
        };

        const pediatricianSelect = document.getElementById('slotPediatricianSelect');
        if (pediatricianSelect && role !== 'administrator') {
            const loadPediatricians = async () => {
                try {
                    const response = await fetch(window.PC_PEDIATRICIANS_API_URL || '/public/api/pediatricians_list_api.php');
                    const result = await response.json();

                    if (result.success && result.pediatricians) {
                        pediatricianSelect.innerHTML = '<option value="">-- Select Pediatrician --</option>';
                        result.pediatricians.forEach(p => {
                            const option = document.createElement('option');
                            option.value = p.pediatrician_id;
                            option.textContent = p.full_name;
                            pediatricianSelect.appendChild(option);
                        });

                        const currentDoctorId = getCurrentDoctorId();
                        if (currentDoctorId > 0) {
                            pediatricianSelect.value = currentDoctorId;
                        }
                    }
                } catch (error) {
                    console.error('Error loading pediatricians:', error);
                }
            };

            loadPediatricians();

            pediatricianSelect.addEventListener('change', (e) => {
                const selectedDoctorId = e.target.value;
                window.PC_SCHEDULE_DOCTOR_ID = Number(selectedDoctorId);

                const mainSelector = document.getElementById('pediatricianSelector');
                if (mainSelector) {
                    mainSelector.value = selectedDoctorId;
                }

                if (role === 'administrator' && window.PageStateManager) {
                    const storageKey = `${role}_schedule`;
                    window.PageStateManager.set(storageKey, 'selectedDoctorId', selectedDoctorId);
                }

                if (window.PC_SCHEDULE_RENDER_SLOTS && window.currentSelectedDate) {
                    window.PC_SCHEDULE_RENDER_SLOTS(window.currentSelectedDate);
                }
            });
        }

        const closeDrawer = () => {
            if (!drawer.classList.contains('open')) return;
            drawer.classList.remove('open');
            if (overlay) overlay.classList.remove('open');
            drawer.setAttribute('aria-hidden', 'true');
            if (overlay) overlay.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.pc-drawer.open')) document.body.classList.remove('pc-drawer-lock');

            if (window.DrawerStateManager) {
                window.DrawerStateManager.onClose('addSlotDrawer');
            }
        };

        const formatDateDisplay = (dateStr) => {
            const date = new Date(dateStr + 'T00:00:00');
            return date.toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        };

        if (addSlotBtn) {
            addSlotBtn.addEventListener('click', async () => {
                const selectedDate = window.currentSelectedDate || payload.today;

                if (!selectedDate) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError('Please select a date first.');
                    } else {
                        alert('Please select a date first.');
                    }
                    return;
                }

                if (role === 'administrator' && getCurrentDoctorId() === 0) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError('Please select a pediatrician from the dropdown above to add slots.');
                    } else {
                        alert('Please select a pediatrician from the dropdown above to add slots.');
                    }
                    return;
                }

                const clinicDay = calendarData[selectedDate];
                if (!clinicDay || !clinicDay.open) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError('Cannot add slots to a closed clinic day. Please ask admin to open this date first.');
                    } else {
                        alert('Cannot add slots to a closed clinic day.');
                    }
                    return;
                }

                const existingSlots = slotsForDoctor(selectedDate);
                const configuredDuration = clinicDay.slotDuration || 30;

                const openingTime = clinicDay.opening || '08:00';
                const closingTime = clinicDay.closing || '17:00';
                const breakStart = clinicDay.breakStart || null;
                const breakEnd = clinicDay.breakEnd || null;

                const timeToMinutes = (timeStr) => {
                    if (timeStr.includes('AM') || timeStr.includes('PM')) {
                        const parts = timeStr.trim().split(' ');
                        const timePart = parts[0];
                        const period = parts[1] || 'AM';
                        const [hours, minutes] = timePart.split(':').map(Number);
                        let hours24 = hours;
                        if (period === 'PM' && hours !== 12) {
                            hours24 = hours + 12;
                        } else if (period === 'AM' && hours === 12) {
                            hours24 = 0;
                        }
                        return hours24 * 60 + minutes;
                    }
                    const [hours, minutes] = timeStr.split(':').map(Number);
                    return hours * 60 + minutes;
                };

                const minutesToTime = (totalMinutes) => {
                    const hours = Math.floor(totalMinutes / 60);
                    const minutes = totalMinutes % 60;
                    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
                };

                const allPossibleSlots = [];
                const openingMinutes = timeToMinutes(openingTime);
                const closingMinutes = timeToMinutes(closingTime);
                const durationMinutes = configuredDuration;

                for (let time = openingMinutes; time + durationMinutes <= closingMinutes; time += durationMinutes) {
                    const slotStart = minutesToTime(time);
                    const slotEnd = minutesToTime(time + durationMinutes);

                    if (breakStart && breakEnd) {
                        const breakStartMinutes = timeToMinutes(breakStart);
                        const breakEndMinutes = timeToMinutes(breakEnd);
                        const slotStartMinutes = time;
                        const slotEndMinutes = time + durationMinutes;

                        if (slotStartMinutes < breakEndMinutes && slotEndMinutes > breakStartMinutes) {
                            continue;
                        }
                    }

                    allPossibleSlots.push({
                        start: slotStart,
                        end: slotEnd,
                        startMinutes: time,
                        endMinutes: time + durationMinutes
                    });
                }

                const availableSlots = allPossibleSlots.filter(possibleSlot => {
                    const hasOverlap = existingSlots.some(existingSlot => {
                        const existingStartMinutes = timeToMinutes(existingSlot.startOrder || existingSlot.start);
                        const existingEndMinutes = timeToMinutes(existingSlot.end);
                        const overlaps = possibleSlot.startMinutes < existingEndMinutes && possibleSlot.endMinutes > existingStartMinutes;
                        const exactMatch = possibleSlot.startMinutes === existingStartMinutes && possibleSlot.endMinutes === existingEndMinutes;
                        return overlaps || exactMatch;
                    });
                    return !hasOverlap;
                });

                const today = new Date().toISOString().split('T')[0];
                let filteredAvailableSlots = availableSlots;

                if (selectedDate === today) {
                    const now = new Date();
                    const currentMinutes = now.getHours() * 60 + now.getMinutes();
                    filteredAvailableSlots = availableSlots.filter(slot => {
                        return slot.startMinutes >= currentMinutes;
                    });
                }

                console.log('=== Add Slot Debug ===');
                console.log('Selected Date:', selectedDate);
                console.log('Today:', today);
                console.log('All Possible Slots:', allPossibleSlots.length);
                console.log('Available Slots (before time filter):', availableSlots.length);
                console.log('Filtered Available Slots:', filteredAvailableSlots.length);
                console.log('Filtered Slots:', filteredAvailableSlots);

                if (filteredAvailableSlots.length === 0) {
                    if (selectedDate === today && availableSlots.length > 0) {
                        const message = 'All time slots for today have already passed. Please select a future date.';
                        console.log('Toast Info:', message);
                        if (window.Alert && typeof window.Alert.toastInfo === 'function') {
                            window.Alert.toastInfo(message);
                        } else {
                            alert(message);
                        }
                    } else if (availableSlots.length === 0) {
                        const message = 'All time slots for this date have already been created. No additional slots can be added.';
                        console.log('Toast Info:', message);
                        if (window.Alert && typeof window.Alert.toastInfo === 'function') {
                            window.Alert.toastInfo(message);
                        } else {
                            alert(message);
                        }
                    } else {
                        const message = 'No available time slots that match the criteria.';
                        console.log('Toast Info:', message);
                        if (window.Alert && typeof window.Alert.toastInfo === 'function') {
                            window.Alert.toastInfo(message);
                        } else {
                            alert(message);
                        }
                    }
                    return;
                }

                slotCalendarDate.value = selectedDate;
                displaySlotDate.textContent = formatDateDisplay(selectedDate);
                drawerTitle.textContent = `Add Slot for ${formatDateDisplay(selectedDate)}`;

                addSlotForm.reset();
                document.getElementById('slotPediatricianId').value = getCurrentDoctorId();

                existingSlots.sort((a, b) => {
                    const timeA = a.startOrder || a.start;
                    const timeB = b.startOrder || b.start;
                    return timeA.localeCompare(timeB);
                });

                let suggestedStartTime = openingTime;
                let suggestedEndTime = minutesToTime(timeToMinutes(openingTime) + durationMinutes);

                if (filteredAvailableSlots.length > 0) {
                    suggestedStartTime = filteredAvailableSlots[0].start;
                    suggestedEndTime = filteredAvailableSlots[0].end;
                } else if (selectedDate === today && availableSlots.length > 0) {
                    suggestedStartTime = '';
                    suggestedEndTime = '';
                    if (window.Alert && typeof window.Alert.toastInfo === 'function') {
                        window.Alert.toastInfo('All available time slots for today have already passed. Please select a future date or manually enter a time.');
                    }
                }

                document.getElementById('slot_start_time').value = suggestedStartTime;
                document.getElementById('slot_end_time').value = suggestedEndTime;

                openDrawer({ date: selectedDate, doctorId: getCurrentDoctorId() });
            });
        }

        if (closeDrawerBtn) {
            closeDrawerBtn.addEventListener('click', closeDrawer);
        }

        if (closeDrawerFooterBtn) {
            closeDrawerFooterBtn.addEventListener('click', closeDrawer);
        }

        if (overlay) {
            overlay.addEventListener('click', closeDrawer);
        }

        if (addSlotForm) {
            addSlotForm.addEventListener('submit', async (e) => {
                e.preventDefault();

                const formData = new FormData(addSlotForm);
                const data = Object.fromEntries(formData.entries());

                if (role === 'administrator') {
                    data.pediatrician_id = getCurrentDoctorId();
                } else if (pediatricianSelect && pediatricianSelect.value) {
                    data.pediatrician_id = pediatricianSelect.value;
                }

                const selectedDate = data.calendar_date;
                const clinicDay = calendarData[selectedDate];

                if (!clinicDay || !clinicDay.open) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError('Cannot add slots to a closed clinic day.');
                    } else {
                        alert('Cannot add slots to a closed clinic day.');
                    }
                    return;
                }

                const configuredDuration = clinicDay.slotDuration || 30;
                const maxDuration = Math.min(configuredDuration * 4, 120);

                const startTime = data.start_time;
                const endTime = data.end_time;

                if (startTime >= endTime) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError('End time must be after start time.');
                    } else {
                        alert('End time must be after start time.');
                    }
                    return;
                }

                const openingTime = clinicDay.opening || '00:00';
                const closingTime = clinicDay.closing || '23:59';

                const formTimeToMinutes = (timeStr) => {
                    if (timeStr.includes('AM') || timeStr.includes('PM')) {
                        const parts = timeStr.trim().split(' ');
                        const timePart = parts[0];
                        const period = parts[1] || 'AM';
                        const [hours, minutes] = timePart.split(':').map(Number);
                        let hours24 = hours;
                        if (period === 'PM' && hours !== 12) {
                            hours24 = hours + 12;
                        } else if (period === 'AM' && hours === 12) {
                            hours24 = 0;
                        }
                        return hours24 * 60 + minutes;
                    }
                    const [hours, minutes] = timeStr.split(':').map(Number);
                    return hours * 60 + minutes;
                };

                const startMinutes = formTimeToMinutes(startTime);
                const endMinutes = formTimeToMinutes(endTime);
                const openingMinutes = formTimeToMinutes(openingTime);
                const closingMinutes = formTimeToMinutes(closingTime);

                if (startMinutes < openingMinutes) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError(`Slot start time (${startTime}) is before clinic opening time (${openingTime}).`);
                    } else {
                        alert(`Slot start time is before clinic opening time (${openingTime}).`);
                    }
                    return;
                }

                if (endMinutes > closingMinutes) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError(`Slot end time (${endTime}) is after clinic closing time (${closingTime}).`);
                    } else {
                        alert(`Slot end time is after clinic closing time (${closingTime}).`);
                    }
                    return;
                }

                const existingSlots = slotsForDoctor(selectedDate);

                const hasOverlap = existingSlots.some(slot => {
                    const slotStart = slot.startOrder || slot.start;
                    const slotEnd = slot.end;
                    const slotStartMinutes = formTimeToMinutes(slotStart);
                    const slotEndMinutes = formTimeToMinutes(slotEnd);
                    const newStartMinutes = formTimeToMinutes(startTime);
                    const newEndMinutes = formTimeToMinutes(endTime);
                    return newStartMinutes < slotEndMinutes && newEndMinutes > slotStartMinutes;
                });

                if (hasOverlap) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError('This time slot overlaps with an existing slot. Please choose a different time.');
                    } else {
                        alert('This time slot overlaps with an existing slot.');
                    }
                    return;
                }

                const durationMinutes = endMinutes - startMinutes;

                if (durationMinutes < 15) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError('Slot duration must be at least 15 minutes.');
                    } else {
                        alert('Slot duration must be at least 15 minutes.');
                    }
                    return;
                }

                if (durationMinutes > maxDuration) {
                    if (window.Alert && typeof window.Alert.toastError === 'function') {
                        window.Alert.toastError(`Slot duration cannot exceed ${maxDuration} minutes (configured: ${configuredDuration} min).`);
                    } else {
                        alert(`Slot duration cannot exceed ${maxDuration} minutes.`);
                    }
                    return;
                }

                if (clinicDay.breakStart && clinicDay.breakEnd) {
                    const breakStart = clinicDay.breakStart;
                    const breakEnd = clinicDay.breakEnd;
                    const breakStartMinutes = formTimeToMinutes(breakStart);
                    const breakEndMinutes = formTimeToMinutes(breakEnd);
                    const slotDuringBreak = (startMinutes < breakEndMinutes && endMinutes > breakStartMinutes);

                    if (slotDuringBreak) {
                        if (window.Alert && typeof window.Alert.toastError === 'function') {
                            window.Alert.toastError(`This time slot overlaps with break time (${breakStart} - ${breakEnd}). Please choose a different time.`);
                        } else {
                            alert(`This time slot overlaps with break time (${breakStart} - ${breakEnd}).`);
                        }
                        return;
                    }
                }

                const confirmOptions = {
                    title: 'Add Time Slot?',
                    text: `Add slot from ${startTime} to ${endTime} on ${displaySlotDate.textContent}?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0284c7',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Add It',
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

                if (!confirmed) {
                    return;
                }

                const submitBtn = addSlotForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    const btnText = submitBtn.querySelector('span') || submitBtn.childNodes[submitBtn.childNodes.length - 1];
                    if (btnText) btnText.textContent = ' Adding...';
                }

                try {
                    data.csrf_token = window.PC_CSRF_TOKEN || '';
                    data.action = 'add_slot';

                    const response = await fetch(window.PC_SLOTS_API_URL || '/public/api/slots_api.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    });

                    const result = await response.json();

                    if (result.success) {
                        if (window.Alert && typeof window.Alert.toastSuccess === 'function') {
                            window.Alert.toastSuccess(result.message || 'Slot added successfully!');
                        } else if (window.Swal) {
                            window.Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: result.message || 'Slot added successfully!',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }

                        if (window.DrawerStateManager) {
                            window.DrawerStateManager.clear('addSlotDrawer');
                        }

                        closeDrawer();

                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        const errorMsg = result.error || 'Failed to add slot. Please try again.';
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
                            if (btnText) btnText.textContent = ' Add Slot';
                        }
                    }
                } catch (error) {
                    console.error('Error adding slot:', error);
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
                        if (btnText) btnText.textContent = ' Add Slot';
                    }
                }
            });
        }

        if (window.DrawerStateManager) {
            const shouldRestore = window.DrawerStateManager.initialize('addSlotDrawer');
            const saved = shouldRestore ? window.DrawerStateManager.getData('addSlotDrawer') : null;
            if (saved?.date) {
                slotCalendarDate.value = saved.date;
                displaySlotDate.textContent = formatDateDisplay(saved.date);
                drawerTitle.textContent = `Add Slot for ${formatDateDisplay(saved.date)}`;
                const doctorField = document.getElementById('slotPediatricianId');
                if (doctorField) doctorField.value = String(saved.doctorId || getCurrentDoctorId());
                window.DrawerStateManager.restoreFormState('addSlotDrawer');
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeAddSlotDrawer);
    } else {
        initializeAddSlotDrawer();
    }
})();
