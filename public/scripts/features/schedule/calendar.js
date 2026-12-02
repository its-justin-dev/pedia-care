(function() {
    'use strict';

    const initializeCalendar = () => {
        const payload = window.PC_SCHEDULE_BOOKING_PAYLOAD || { today: '', last: '', calendar: {}, slots: {} };
        const calendarData = payload.calendar || {};
        const slotData = payload.slots || {};
        const role = window.PC_SCHEDULE_ROLE || 'staff';

        const ymd = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        const localToday = ymd(new Date());
        const addDay = (value) => {
            if (!value) return undefined;
            const [year, month, day] = value.split('-').map(Number);
            return ymd(new Date(year, month - 1, day + 1));
        };

        const getCurrentDoctorId = () => Number(window.PC_SCHEDULE_DOCTOR_ID || 0);

        const slotsForDoctor = (date) => {
            const allSlots = slotData[date] || [];
            const currentDoctorId = getCurrentDoctorId();
            if (currentDoctorId > 0) {
                return allSlots.filter((slot) => Number(slot.doctorId) === currentDoctorId);
            }
            return allSlots;
        };

        const dayInfo = (date) => {
            const clinicDay = calendarData[date];
            const allSlots = slotData[date] || [];

            if (!clinicDay || !clinicDay.open) {
                const capacitySlots = allSlots.filter((slot) => slot.state !== 'blocked');
                return {
                    open: false,
                    total: capacitySlots.length,
                    available: 0,
                    booked: allSlots.filter((slot) => slot.state === 'filled').length,
                    notes: clinicDay ? (clinicDay.notes || '') : ''
                };
            }

            const capacitySlots = allSlots.filter((slot) => slot.state !== 'blocked');
            return {
                open: clinicDay.open && capacitySlots.length > 0,
                total: capacitySlots.length,
                available: allSlots.filter((slot) => slot.state === 'available').length,
                booked: allSlots.filter((slot) => slot.state === 'filled').length,
                notes: clinicDay.notes || ''
            };
        };

        const dayKind = (info) => {
            if (!info || !info.open) {
                return (info && info.total > 0) ? 'full' : 'closed';
            }
            const available = Number(info.available || 0);
            return available <= 0 ? 'full' : (available <= 3 ? 'limited' : 'open');
        };

        const buildDateEvents = () => {
            return Object.keys(calendarData).map((date) => {
                const info = dayInfo(date);
                const kind = dayKind(info);
                if (kind === 'closed') {
                    return { start: date, display: 'background', classNames: ['bk-bg-closed'] };
                }
                return {
                    start: date,
                    allDay: true,
                    title: kind === 'full' ? 'Fully booked' : `${info.available} Slots`,
                    classNames: ['bk-ev-' + kind],
                    extendedProps: { date: date, kind: kind }
                };
            });
        };

        const initCalendar = () => {
            if (typeof FullCalendar === 'undefined') {
                console.error('FullCalendar is not loaded');
                return;
            }
            const calendarElement = document.getElementById('bkCalendar');
            if (!calendarElement) {
                console.error('Calendar element #bkCalendar not found');
                return;
            }

            const storageKey = `${role}_schedule`;
            let initialDate = payload.today || '';
            if (window.PageStateManager) {
                const savedDate = window.PageStateManager.get(storageKey, 'selectedDate', null);
                const savedCalendarViewDate = window.PageStateManager.get(storageKey, 'calendarViewDate', null);

                if (savedDate && savedDate >= payload.first && savedDate <= payload.last) {
                    initialDate = savedDate;
                } else if (savedCalendarViewDate && savedCalendarViewDate >= payload.first && savedCalendarViewDate <= payload.last) {
                    initialDate = savedCalendarViewDate;
                }
            }

            const calendar = new FullCalendar.Calendar(calendarElement, {
                initialView: 'dayGridMonth',
                initialDate: initialDate,
                height: 'auto',
                firstDay: 1,
                fixedWeekCount: false,
                showNonCurrentDates: false,
                dayMaxEvents: 1,
                headerToolbar: { left: 'prev', center: 'title', right: 'next' },
                validRange: { end: payload.last ? addDay(payload.last) : undefined },
                events: buildDateEvents(),
                datesSet: (arg) => {
                    const currentDate = ymd(arg.view.currentStart);
                    if (window.PageStateManager) {
                        window.PageStateManager.set(storageKey, 'calendarViewDate', currentDate);
                    }
                },
                dateClick: function(info) {
                    info.jsEvent.preventDefault();
                    info.jsEvent.stopPropagation();

                    const dateStr = info.dateStr;

                    if (window.PageStateManager) {
                        window.PageStateManager.set(storageKey, 'selectedDate', dateStr);
                    }

                    const event = new CustomEvent('scheduleDateClick', {
                        detail: { date: dateStr, calendarData: calendarData[dateStr] }
                    });
                    document.dispatchEvent(event);
                },
                dayCellClassNames: (arg) => {
                    const date = ymd(arg.date);
                    const kind = dayKind(dayInfo(date));
                    const classes = ['bk-cell-' + kind];
                    if (kind === 'closed' && date >= localToday) classes.push('is-future');
                    return classes;
                }
            });

            calendar.render();

            calendarElement.addEventListener('click', (event) => {
                const cell = event.target.closest('.fc-daygrid-day[data-date]');
                if (cell && cell.dataset.date && cell.dataset.date >= localToday) {
                    const dateStr = cell.dataset.date;
                    if (window.PageStateManager) {
                        window.PageStateManager.set(storageKey, 'selectedDate', dateStr);
                    }
                    const event = new CustomEvent('scheduleDateClick', {
                        detail: { date: dateStr, calendarData: calendarData[dateStr] }
                    });
                    document.dispatchEvent(event);
                }
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initCalendar);
        } else {
            setTimeout(initCalendar, 100);
        }

        window.PC_SCHEDULE_HELPERS = {
            slotsForDoctor,
            dayInfo,
            dayKind,
            ymd,
            localToday,
            addDay,
            calendarData,
            slotData,
            getCurrentDoctorId,
            role
        };
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeCalendar);
    } else {
        setTimeout(initializeCalendar, 100);
    }
})();
