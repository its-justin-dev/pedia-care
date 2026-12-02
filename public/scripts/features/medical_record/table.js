(function () {
    'use strict';

    const API_URL = window.MEDREC_API_URL || '/api/pediatrician/medical-records';
    const pediatricianId = window.PEDIATRICIAN_FILTER_ID || null;

    const tableBody    = document.getElementById('medrecTableBody');
    const searchInput  = document.getElementById('medrecSearchInput');
    const resetLink    = document.getElementById('medrecFilterReset');
    const resultCount  = document.getElementById('medrecResultCount');
    const scrollHint   = document.getElementById('medrecScrollHint');
    const tableWrapper = document.getElementById('medrecTableWrapper');

    let debounceTimer = null;
    let totalCount    = 0;

    async function fetchRecords(search) {
        const params = new URLSearchParams({ action: 'get_records' });
        if (search) params.set('search', search);
        if (pediatricianId) params.set('pediatrician_id', pediatricianId);

        const res = await fetch(`${API_URL}?${params}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
        });

        if (!res.ok) throw new Error(`Server error ${res.status}`);

        const json = await res.json();
        if (!json.success) throw new Error(json.error || 'Failed to load records');

        return json.data;
    }

    function esc(text) {
        const d = document.createElement('div');
        d.textContent = String(text ?? '');
        return d.innerHTML;
    }

    function buildAvatar(rec) {
        const sexClass = rec.sex === 'Female' ? 'is-female' : '';
        const initials = esc(((rec.first_name?.[0] ?? '') + (rec.last_name?.[0] ?? '')).toUpperCase());
        const fullName = esc([rec.first_name, rec.middle_name, rec.last_name].filter(Boolean).join(' '));
        const inner    = rec.photo_url
            ? `<img src="${esc(rec.photo_url)}" alt="${fullName}" loading="lazy">`
            : `<span class="medrec-avatar-initials">${initials}</span>`;
        return `<div class="medrec-avatar">${inner}<span class="medrec-sex-dot ${sexClass}" title="${esc(rec.sex)}"></span></div>`;
    }

    function buildRow(rec) {
        const fullName    = esc([rec.first_name, rec.middle_name, rec.last_name].filter(Boolean).join(' '));
        const lastDate    = rec.last_visit.date    ? esc(rec.last_visit.date)    : '—';
        const lastService = rec.last_visit.service ? esc(rec.last_visit.service) : null;
        const weight      = rec.vitals.weight ? `<span class="medrec-vital-value">${esc(rec.vitals.weight)}</span>` : '<span class="medrec-vital-empty">—</span>';
        const height      = rec.vitals.height ? `<span class="medrec-vital-value">${esc(rec.vitals.height)}</span>` : '<span class="medrec-vital-empty">—</span>';

        return `
            <tr class="medrec-row">
                <td>
                    <div class="medrec-patient-cell">
                        ${buildAvatar(rec)}
                        <div class="medrec-patient-info">
                            <div class="medrec-patient-name" title="${fullName}">${fullName}</div>
                        </div>
                    </div>
                </td>
                <td><span class="medrec-visit-count">${esc(rec.age || '—')}</span></td>
                <td><span class="medrec-visit-count">${esc(rec.sex || '—')}</span></td>
                <td><span class="medrec-visit-count">${rec.appointments.total}</span></td>
                <td><span class="medrec-visit-date">${lastDate}</span></td>
                <td>${lastService ? `<span class="medrec-visit-date">${lastService}</span>` : '<span class="medrec-vital-empty">—</span>'}</td>
                <td>${weight}</td>
                <td>${height}</td>
                <td style="text-align:right;">
                    <button type="button" class="medrec-view-btn"
                        title="View full medical record for ${fullName}"
                        aria-label="View medical record for ${fullName}"
                        data-patient-id="${esc(rec.patient_id)}"
                        onclick="if (typeof openDrawer === 'function') openDrawer('patientRecordDrawer')">
                        <i class="bi bi-folder2-open" aria-hidden="true"></i>
                        View Record
                    </button>
                </td>
            </tr>`;
    }

    function showLoading() {
        tableBody.innerHTML = `
            <tr>
                <td colspan="9" class="medrec-empty">
                    <i class="bi bi-hourglass-split medrec-loading-spin medrec-empty-icon"></i>
                    <strong class="medrec-empty-title">Loading medical records...</strong>
                </td>
            </tr>`;
    }

    function showError(message) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="9" class="medrec-empty">
                    <i class="bi bi-exclamation-triangle medrec-empty-icon" style="color:#dc2626;"></i>
                    <strong class="medrec-empty-title">Unable to load medical records</strong>
                    <span class="medrec-empty-sub">${esc(message)}</span>
                </td>
            </tr>`;
    }

    function showEmpty() {
        tableBody.innerHTML = `
            <tr>
                <td colspan="9" class="medrec-empty">
                    <i class="bi bi-folder2-open medrec-empty-icon"></i>
                    <strong class="medrec-empty-title">No patient records yet</strong>
                    <span class="medrec-empty-sub">Patients handled by you will appear here once appointments have been booked and attended.</span>
                </td>
            </tr>`;
    }

    function showNoResults() {
        return `
            <tr id="medrecNoResults">
                <td colspan="9" class="medrec-empty">
                    <i class="bi bi-search medrec-empty-icon"></i>
                    <strong class="medrec-empty-title">No patients match these filters</strong>
                    <span class="medrec-empty-sub">Try adjusting your search term or clearing the active filters.</span>
                </td>
            </tr>`;
    }

    function render(data) {
        totalCount = data.meta.total_count;
        const records = data.records;

        if (resultCount) {
            const plural = totalCount === 1 ? '' : 's';
            resultCount.textContent = `Showing ${data.meta.filtered_count.toLocaleString()} of ${totalCount.toLocaleString()} patient${plural}`;
        }

        const hasFilter = (searchInput?.value.trim() !== '');
        if (resetLink) resetLink.hidden = !hasFilter;

        if (records.length === 0 && totalCount === 0) {
            showEmpty();
        } else if (records.length === 0) {
            tableBody.innerHTML = showNoResults();
        } else {
            tableBody.innerHTML = records.map(buildRow).join('') + showNoResults();
            const nr = document.getElementById('medrecNoResults');
            if (nr) nr.hidden = true;
        }

        checkOverflow();
    }

    async function load() {
        const search = searchInput?.value.trim() ?? '';

        showLoading();

        try {
            const data = await fetchRecords(search);
            render(data);
        } catch (err) {
            console.error('Medical record fetch error:', err);
            showError(err.message || 'Please try again later.');
        }
    }

    function checkOverflow() {
        if (tableWrapper && scrollHint) {
            scrollHint.hidden = tableWrapper.scrollWidth <= tableWrapper.clientWidth;
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(load, 300);
        });
    }

    if (resetLink) {
        resetLink.addEventListener('click', (e) => {
            e.preventDefault();
            if (searchInput) searchInput.value = '';
            load();
        });
    }

    window.addEventListener('resize', checkOverflow);

    load();

})();
