(function () {
    'use strict';

    const API_URL = window.APPOINTMENT_API_URL || '/api/appointments';
    const ROLE = window.APPOINTMENT_ROLE || 'staff';
    const isPatient = ROLE === 'patient';

    function fmt(n) {
        return Number(n ?? 0).toLocaleString();
    }

    async function loadKpi() {
        try {
            const res = await fetch(`${API_URL}?action=get_kpi`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!res.ok) throw new Error(`Server error ${res.status}`);

            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to load KPI');

            const d = json.data;

            if (isPatient) {

                const elTotal = document.getElementById('appointmentKpiTotal');
                const elUpcoming = document.getElementById('appointmentKpiUpcoming');
                const elCompleted = document.getElementById('appointmentKpiCompleted');
                const elCancelledMissed = document.getElementById('appointmentKpiCancelledMissed');
                const elCancelledMissedSub = document.getElementById('appointmentKpiCancelledMissedSub');

                if (elTotal) elTotal.textContent = fmt(d.total_bookings ?? 0);
                if (elUpcoming) elUpcoming.textContent = fmt(d.upcoming ?? 0);
                if (elCompleted) elCompleted.textContent = fmt(d.completed ?? 0);
                if (elCancelledMissed) elCancelledMissed.textContent = fmt((d.cancelled ?? 0) + (d.missed ?? 0));
                if (elCancelledMissedSub) {
                    elCancelledMissedSub.textContent = `${fmt(d.cancelled ?? 0)} Cancelled • ${fmt(d.missed ?? 0)} Missed`;
                }
            } else {

                const normalizedRole = String(ROLE).toLowerCase();
                const statuses = ['Scheduled', 'Completed', 'Cancelled', 'Missed'];
                if (['staff', 'receptionist', 'administrator'].includes(normalizedRole)) {
                    statuses.splice(1, 0, 'Arrived');
                }

                statuses.forEach(status => {
                    const el = document.getElementById(`appointmentKpi${status}`);
                    if (el) el.textContent = fmt(d[status.toLowerCase()] ?? 0);
                });
            }

        } catch (err) {
            console.error('Appointment KPI fetch error:', err);

            document.querySelectorAll('[id^="appointmentKpi"]').forEach(el => {
                el.textContent = '—';
            });
        }
    }

    window.refreshAppointmentKpi = loadKpi;
    document.addEventListener('appointmentStatusUpdated', loadKpi);

    loadKpi();
})();
