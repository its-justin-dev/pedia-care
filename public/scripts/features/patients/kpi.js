(function () {
    'use strict';

    const API_URL = window.PATIENTS_API_URL || '/api/patients';
    const pediatricianId = window.PEDIATRICIAN_FILTER_ID || null;

    function fmt(n) {
        return Number(n ?? 0).toLocaleString();
    }

    async function loadKpi() {
        try {
            const url = new URL(`${API_URL}?action=get_kpi`, window.location.origin);
            if (pediatricianId) {
                url.searchParams.append('pediatrician_id', pediatricianId);
            }

            const res = await fetch(url.toString(), {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!res.ok) throw new Error(`Server error ${res.status}`);

            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to load KPI');

            const d = json.data;

            const elTotal = document.getElementById('patientsKpiTotal');
            const elMale = document.getElementById('patientsKpiMale');
            const elFemale = document.getElementById('patientsKpiFemale');

            if (elTotal) elTotal.textContent = fmt(d.total ?? 0);
            if (elMale) elMale.textContent = fmt(d.male ?? 0);
            if (elFemale) elFemale.textContent = fmt(d.female ?? 0);

        } catch (err) {
            console.error('Patients KPI fetch error:', err);

            document.querySelectorAll('[id^="patientsKpi"]').forEach(el => {
                el.textContent = '—';
            });
        }
    }

    loadKpi();
})();
