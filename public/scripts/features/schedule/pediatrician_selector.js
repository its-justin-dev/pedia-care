(function() {
    'use strict';

    const initializePediatricianSelector = () => {
        const pediatricianSelector = document.getElementById('pediatricianSelector');
        if (!pediatricianSelector) return;

        const payload = window.PC_SCHEDULE_BOOKING_PAYLOAD || { today: '', last: '', calendar: {}, slots: {} };
        const slotData = payload.slots || {};
        let pediatricians = [];

        const loadPediatricians = async () => {
            try {
                const response = await fetch(window.PC_PEDIATRICIANS_API_URL || '/public/api/pediatricians_list_api.php');
                const result = await response.json();

                if (result.success && result.pediatricians) {
                    pediatricians = result.pediatricians.map(p => ({
                        id: p.pediatrician_id,
                        name: p.full_name
                    }));
                } else {
                    const doctorMap = new Map();
                    Object.values(slotData).forEach(daySlots => {
                        daySlots.forEach(slot => {
                            const doctorId = slot.doctorId;
                            if (doctorId && !doctorMap.has(doctorId)) {
                                doctorMap.set(doctorId, {
                                    id: doctorId,
                                    name: `Pediatrician ${doctorId}`
                                });
                            }
                        });
                    });

                    if (doctorMap.size > 0) {
                        pediatricians = Array.from(doctorMap.values());
                    } else {
                        try {
                            const fallbackResponse = await fetch(window.PC_PEDIATRICIANS_API_URL || '/public/api/pediatricians_list_api.php', {
                                method: 'GET',
                                headers: { 'Cache-Control': 'no-cache' }
                            });
                            const fallbackResult = await fallbackResponse.json();
                            if (fallbackResult.success && fallbackResult.pediatricians) {
                                pediatricians = fallbackResult.pediatricians.map(p => ({
                                    id: p.pediatrician_id,
                                    name: p.full_name
                                }));
                            }
                        } catch (fallbackError) {
                            console.error('Fallback pediatrician load also failed:', fallbackError);
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading pediatricians:', error);
                const doctorMap = new Map();
                Object.values(slotData).forEach(daySlots => {
                    daySlots.forEach(slot => {
                        const doctorId = slot.doctorId;
                        if (doctorId && !doctorMap.has(doctorId)) {
                            doctorMap.set(doctorId, {
                                id: doctorId,
                                name: `Pediatrician ${doctorId}`
                            });
                        }
                    });
                });

                if (doctorMap.size > 0) {
                    pediatricians = Array.from(doctorMap.values());
                }
            }

            pediatricianSelector.innerHTML = '<option value="">-- Select a Pediatrician --</option>';

            if (pediatricians.length === 0) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'No pediatricians available';
                option.disabled = true;
                option.selected = true;
                pediatricianSelector.appendChild(option);
            } else {
                pediatricians.forEach(doctor => {
                    const option = document.createElement('option');
                    option.value = doctor.id;
                    option.textContent = doctor.name;
                    pediatricianSelector.appendChild(option);
                });
            }

            return pediatricians;
        };

        loadPediatricians().then(() => {
            const role = window.PC_SCHEDULE_ROLE || 'staff';
            const storageKey = `${role}_schedule`;

            if (window.PageStateManager && role === 'administrator') {
                const savedDoctorId = window.PageStateManager.get(storageKey, 'selectedDoctorId', null);
                if (savedDoctorId) {
                    pediatricianSelector.value = savedDoctorId;
                    window.PC_SCHEDULE_DOCTOR_ID = Number(savedDoctorId);
                }
            }

            if (window.PC_SCHEDULE_RENDER_SLOTS && window.currentSelectedDate) {
                window.PC_SCHEDULE_RENDER_SLOTS(window.currentSelectedDate);
            }
        });

        pediatricianSelector.addEventListener('change', (e) => {
            const selectedDoctorId = e.target.value;
            window.PC_SCHEDULE_DOCTOR_ID = Number(selectedDoctorId);

            const role = window.PC_SCHEDULE_ROLE || 'staff';
            if (role === 'administrator' && window.PageStateManager) {
                const storageKey = `${role}_schedule`;
                window.PageStateManager.set(storageKey, 'selectedDoctorId', selectedDoctorId);
            }

            if (window.PC_SCHEDULE_RENDER_SLOTS && window.currentSelectedDate) {
                window.PC_SCHEDULE_RENDER_SLOTS(window.currentSelectedDate);
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializePediatricianSelector);
    } else {
        initializePediatricianSelector();
    }
})();
