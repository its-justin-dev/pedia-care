document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('pediatricianAppointmentFilterForm');
    const resultsCount = document.getElementById('pediatricianAppointmentResultsCount');
    if (!filterForm || !resultsCount) return;

    const searchInput = filterForm.elements.namedItem('search');
    const dateInput = filterForm.elements.namedItem('date');
    const statusSelect = filterForm.elements.namedItem('status');
    const serviceSelect = filterForm.elements.namedItem('service_id');
    const doctorSelect = filterForm.elements.namedItem('doctor_id');
    const resetLink = document.getElementById('pediatricianAppointmentFilterReset');
    const noResultsRow = document.getElementById('pediatricianAppointmentNoResults');
    const rows = Array.from(document.querySelectorAll('.pediatrician-appointment-table .pediatrician-appointment-row'));
    const totalCount = rows.length;
    let submitDateChange = false;

    function updateFilterUrl(search, date, status, serviceId, doctorId) {
        const url = new URL(window.location.href);
        const preserveAllDates = !date && url.searchParams.has('date');
        [['search', search], ['date', date], ['status', status], ['service_id', serviceId], ['doctor_id', doctorId]].forEach(([key, value]) => {
            if (value) url.searchParams.set(key, value);
            else if (key === 'date' && preserveAllDates) url.searchParams.set(key, '');
            else url.searchParams.delete(key);
        });
        url.searchParams.delete('page');
        window.history.replaceState({}, '', url);
    }

    function applyFilters() {
        const search = searchInput ? searchInput.value.trim().toLocaleLowerCase() : '';
        const date = dateInput ? dateInput.value : '';
        const status = statusSelect ? statusSelect.value.toLocaleLowerCase() : '';
        const serviceId = serviceSelect ? serviceSelect.value : '';
        const doctorId = doctorSelect ? doctorSelect.value : '';
        let visibleCount = 0;

        rows.forEach((row) => {
            const matches = (!search || (row.dataset.search && row.dataset.search.includes(search)))
                && (!date || row.dataset.date === date)
                && (!status || row.dataset.status === status)
                && (!serviceId || row.dataset.serviceId === serviceId)
                && (!doctorId || row.dataset.doctorId === doctorId);
            row.hidden = !matches;
            if (matches) visibleCount++;
        });

        if (noResultsRow) noResultsRow.hidden = visibleCount > 0;
        resultsCount.textContent = `Showing ${visibleCount.toLocaleString()} of ${totalCount.toLocaleString()} appointment${totalCount === 1 ? '' : 's'}`;
        if (resetLink) {
            resetLink.hidden = !search && !date && !status && !serviceId && !doctorId;
        }
        updateFilterUrl(search, date, statusSelect ? statusSelect.value : '', serviceId, doctorId);
    }

    filterForm.addEventListener('submit', (event) => {
        if (submitDateChange) return;
        event.preventDefault();
        applyFilters();
    });
    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (dateInput) {
        dateInput.addEventListener('change', () => {
            submitDateChange = true;
            filterForm.requestSubmit();
        });
    }
    if (statusSelect) statusSelect.addEventListener('change', applyFilters);
    if (serviceSelect) serviceSelect.addEventListener('change', applyFilters);
    if (doctorSelect) doctorSelect.addEventListener('change', applyFilters);
    if (resetLink) {
        resetLink.addEventListener('click', (event) => {
            if (dateInput && dateInput.value) return;
            event.preventDefault();
            if (searchInput) searchInput.value = '';
            if (dateInput) dateInput.value = '';
            if (statusSelect) statusSelect.value = '';
            if (serviceSelect) serviceSelect.value = '';
            if (doctorSelect) doctorSelect.value = '';
            applyFilters();
        });
    }

    applyFilters();
});
