(function () {
    'use strict';

    const picker = document.querySelector('.pediatrician-appointment-date-picker');
    if (!picker) return;

    const input = picker.querySelector('input[name="date"]');
    const calendarElement = document.getElementById('pediatricianAppointmentDateCalendar');
    const calendarView = document.getElementById('pediatricianAppointmentDateCalendarView');
    if (!input || !calendarElement || !calendarView) return;

    let dateCounts = {};
    try {
        const raw = picker.dataset.appointmentCounts || window.PC_APPOINTMENT_DATE_COUNTS || '{}';
        dateCounts = typeof raw === 'string' ? JSON.parse(raw) : raw;
    } catch (error) {
        console.error('Failed to parse appointment date counts:', error);
        dateCounts = {};
    }

    let calendar = null;

    const ISO = /^\d{4}-\d{2}-\d{2}$/;

    function ymd(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    }

    function parseIso(iso) {
        const [year, month, day] = String(iso).split('-').map(Number);
        const parsed = new Date(year, month - 1, day);
        return ymd(parsed) === iso ? parsed : null;
    }

    function todayIso() {
        return ymd(new Date());
    }

    function displayLabel(iso) {
        const parsed = parseIso(iso);
        if (!parsed) return '';
        return parsed.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
    }

    function setSelected(iso) {
        if (iso) {
            input.dataset.date = iso;
            input.value = displayLabel(iso);
        } else {
            delete input.dataset.date;
            input.value = '';
        }
        highlightSelected();
    }

    if (ISO.test(String(input.value).trim())) {
        setSelected(String(input.value).trim());
    }

    function countFor(dateKey) {
        const info = dateCounts[dateKey];
        return info ? (parseInt(info.total, 10) || 0) : 0;
    }

    function highlightSelected() {
        const selected = input.dataset.date || '';
        Array.prototype.forEach.call(calendarView.querySelectorAll('.fc-daygrid-day'), (cell) => {
            cell.classList.toggle('pc-day-selected', Boolean(selected) && cell.dataset.date === selected);
        });
    }

    function annotateDateCounts() {
        const cells = calendarView.querySelectorAll('.fc-daygrid-day');
        if (!cells.length) return;

        Array.prototype.forEach.call(cells, (cell) => {
            const existing = cell.querySelector('.pc-day-count');
            if (existing) existing.remove();

            const date = cell.dataset.date;
            if (!date) return;

            const total = countFor(date);
            if (total <= 0) return;
            const frame = cell.querySelector('.fc-daygrid-day-frame') || cell;
            const top = cell.querySelector('.fc-daygrid-day-top') || frame;
            const badge = document.createElement('span');
            badge.className = 'pc-day-count pc-day-badge has-appts';
            badge.textContent = String(total);

            const services = dateCounts[date].services || {};
            const summary = Object.entries(services)
                .map(([service, count]) => `${service}: ${count}`)
                .join(', ');
            badge.title = total === 1 ? '1 appointment' : `${total} appointments`;
            cell.title = summary ? `${badge.title} — ${summary}` : badge.title;

            top.appendChild(badge);
        });

        highlightSelected();
    }

    function closeCalendar() {
        calendarElement.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        picker.classList.remove('is-open');
    }

    const GAP = 8;
    const EDGE = 12;

    function positionCalendar() {
        if (calendarElement.hidden) return;
        calendarElement.style.position = 'fixed';

        const anchor = picker.getBoundingClientRect();
        const width = calendarElement.offsetWidth;
        const height = calendarElement.offsetHeight;
        const viewportW = document.documentElement.clientWidth;
        const viewportH = document.documentElement.clientHeight;

        let top = anchor.bottom + GAP;
        if (top + height > viewportH - EDGE && anchor.top - GAP - height >= EDGE) {
            top = anchor.top - GAP - height;
        }
        let left = anchor.left;
        if (left + width > viewportW - EDGE) left = viewportW - EDGE - width;

        calendarElement.style.top = `${Math.round(Math.max(EDGE, Math.min(top, viewportH - EDGE - height)))}px`;
        calendarElement.style.left = `${Math.round(Math.max(EDGE, Math.min(left, viewportW - EDGE - width)))}px`;
    }

    function openCalendar() {
        calendarElement.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        picker.classList.add('is-open');
        positionCalendar();

        if (!calendar) {
            if (typeof FullCalendar === 'undefined') {
                console.error('The appointment date calendar could not be loaded.');
                closeCalendar();
                return;
            }

            calendar = new FullCalendar.Calendar(calendarView, {
                initialView: 'dayGridMonth',
                initialDate: input.dataset.date || todayIso(),
                height: 'auto',
                firstDay: 1,
                fixedWeekCount: false,
                showNonCurrentDates: true,
                events: [],
                headerToolbar: { left: 'prev', center: 'title', right: 'next' },
                datesSet: () => setTimeout(() => { annotateDateCounts(); positionCalendar(); }, 0),
                dateClick: (info) => selectDate(info.dateStr)
            });
            calendar.render();
            annotateDateCounts();
            positionCalendar();
            return;
        }

        calendar.gotoDate(input.dataset.date || todayIso());
        annotateDateCounts();
        positionCalendar();
    }

    function selectDate(iso) {
        if (!ISO.test(iso)) return;
        if (iso === input.dataset.date) {
            closeCalendar();
            return;
        }
        setSelected(iso);
        closeCalendar();
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    calendarView.addEventListener('click', (event) => {
        const cell = event.target.closest('.fc-daygrid-day[data-date]');
        if (cell) selectDate(cell.dataset.date);
    });

    input.addEventListener('focus', openCalendar);
    input.addEventListener('click', openCalendar);

    document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) closeCalendar();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !calendarElement.hidden) {
            closeCalendar();
            input.blur();
        }
    });

    window.addEventListener('scroll', positionCalendar, true);
    window.addEventListener('resize', positionCalendar);
})();
