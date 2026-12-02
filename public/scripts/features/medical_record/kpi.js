(function () {
    'use strict';

    const API_URL = window.MEDREC_API_URL || '/api/pediatrician/medical-records';
    const pediatricianId = window.PEDIATRICIAN_FILTER_ID || null;

    const elPatients      = document.getElementById('medrecKpiPatients');
    const elEncounters    = document.getElementById('medrecKpiEncounters');
    const elCompleted     = document.getElementById('medrecKpiCompleted');
    const elPrescriptions = document.getElementById('medrecKpiPrescriptions');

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
            if (elPatients)      elPatients.textContent      = fmt(d.totalPatients);
            if (elEncounters)    elEncounters.textContent    = fmt(d.totalEncounters);
            if (elCompleted)     elCompleted.textContent     = fmt(d.completedCheckups);
            if (elPrescriptions) elPrescriptions.textContent = fmt(d.activePrescriptions);

        } catch (err) {
            console.error('KPI fetch error:', err);
            [elPatients, elEncounters, elCompleted, elPrescriptions].forEach(el => {
                if (el) el.textContent = '—';
            });
        }
    }

    loadKpi();

})();
