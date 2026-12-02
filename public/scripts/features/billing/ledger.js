(function () {
    'use strict';

    const API_URL = window.BILLING_LEDGER_API_URL || '/api/billing';
    const RESET_URL = window.BILLING_LEDGER_RESET_URL || '/staff/billing';
    const pediatricianId = window.PEDIATRICIAN_FILTER_ID || null;
    const userRole = window.APPOINTMENT_ROLE || 'staff';

    const form = document.getElementById('billingLedgerForm');
    const searchInput = document.getElementById('billingSearchInput');
    const countEl = document.getElementById('billingLedgerCount');
    const tableBody = document.getElementById('billingLedgerBody');
    const pagination = document.getElementById('billingLedgerPagination');
    const scrollHint = document.getElementById('billingLedgerScrollHint');
    const tableWrapper = document.getElementById('billingLedgerTableWrapper');

    let debounceTimer = null;
    let currentPage = 1;
    let requestSeq = 0;
    let pendingInvoiceNumber = '';
    async function fetchLedger(search, page) {
        const params = new URLSearchParams({ action: 'get_ledger', page: String(page) });
        if (search) params.set('search', search);
        if (pediatricianId) params.set('pediatrician_id', pediatricianId);

        const res = await fetch(`${API_URL}?${params}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
        });

        if (!res.ok) throw new Error(`Server error ${res.status}`);

        const json = await res.json();
        if (!json.success) throw new Error(json.error || 'Failed to load invoices');

        return json.data;
    }

    function esc(value) {
        const d = document.createElement('div');
        d.textContent = String(value ?? '');
        return d.innerHTML;
    }

    function formatDate(value) {
        const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''));
        if (!m) return null;
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const month = months[parseInt(m[2], 10) - 1];
        return month + ' ' + parseInt(m[3], 10) + ', ' + m[1];
    }

    function formatAmount(amount) {
        const n = Number(amount) || 0;
        return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function buildRow(inv) {
        const appointmentId = Number(inv.appointment_id) || 0;
        const patientId = Number(inv.patient_id) || 0;
        const invoiceId = Number(inv.invoice_id) || 0;
        const status = String(inv.status || '');
        const statusClass = esc(status.toLowerCase());
        const canEdit = status === 'Draft';

        let lastPayment = inv.latest_payment_method
            ? esc(String(inv.latest_payment_method))
            : 'No completed payment';
        const paidDate = formatDate(inv.last_paid_at);
        if (paidDate) lastPayment += ' · ' + paidDate;

        const balanceDue = status === 'Issued' ? formatAmount(inv.balance_due) : '—';

        const appointmentData = JSON.stringify({
            appointment_id: appointmentId,
            patient_id: patientId,
            patient_first_name: inv.patient_first_name || '',
            patient_middle_name: inv.patient_middle_name || '',
            patient_last_name: inv.patient_last_name || '',
            patient_name: inv.patient_name || '',
            patient_record_id: patientId,
            appointment_date: inv.appointment_date || '',
            service_name: inv.service_name || '',
            doctor_name: inv.doctor_name || '',
            status: inv.appointment_status || '',
            birth_date: inv.birth_date || '',
            sex: inv.sex || '',
            blood_type: inv.blood_type || '',
            philhealth_no: inv.philhealth_no || '',
            patient_photo_url: inv.patient_photo_url ? (inv.patient_photo_url.startsWith('http') || inv.patient_photo_url.startsWith('/') ? inv.patient_photo_url : '/' + inv.patient_photo_url.replace(/^\/+/, '')) : ''
        });

        const canShowEdit = canEdit && userRole !== 'Pediatrician';

        const actionsHtml = `
            <div class="billing-row-actions">
                <button type="button" class="billing-view-invoice-btn" data-invoice-id="${invoiceId}" data-appointment='${esc(appointmentData)}' title="View invoice" onclick="this.closest('tr').querySelector('.billing-invoice-button').click()">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    <span>View Invoice</span>
                </button>
                ${canShowEdit
                    ? `<button type="button" class="billing-edit-invoice-btn" data-invoice-id="${invoiceId}" title="Edit invoice">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        <span>Edit</span>
                       </button>`
                    : ``
                }
            </div>
            <button type="button" class="billing-invoice-button" data-invoice-id="${invoiceId}" data-invoice-number="${esc(inv.invoice_number || '')}" data-appointment='${esc(appointmentData)}' hidden></button>`;

        return `
            <tr>
                <td>
                    <strong class="billing-invoice-number">${esc(inv.invoice_number || `INV-${String(invoiceId).padStart(5, '0')}`)}</strong>
                    <span class="billing-row-sub">Appt. APT-${String(appointmentId).padStart(5, '0')}</span>
                </td>
                <td>
                    <strong class="billing-patient-name">${esc(inv.patient_name || 'Patient')}</strong>
                    <span class="billing-row-sub">Patient PT-${String(patientId).padStart(5, '0')}</span>
                </td>
                <td>${esc(formatDate(inv.appointment_date) || '—')}</td>
                <td>${esc(formatDate(inv.created_at) || '—')}</td>
                <td><span class="billing-status billing-status-${statusClass}">${esc(status)}</span></td>
                <td class="billing-amount-cell">${formatAmount(inv.total_amount)}</td>
                <td class="billing-amount-cell">${formatAmount(inv.paid_amount)}</td>
                <td class="billing-amount-cell billing-balance-cell">${balanceDue}</td>
                <td>${lastPayment}</td>
                <td class="billing-actions-cell">${actionsHtml}</td>
            </tr>`;
    }

    function showLoading() {
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="billing-ledger-empty">
                    <i class="bi bi-hourglass-split medrec-loading-spin billing-ledger-empty-icon" aria-hidden="true"></i>
                    <strong class="billing-ledger-empty-title">Loading invoices...</strong>
                </td>
            </tr>`;
    }

    function showError(message) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="billing-ledger-empty">
                    <i class="bi bi-exclamation-triangle billing-ledger-empty-icon" aria-hidden="true"></i>
                    <strong class="billing-ledger-empty-title">Unable to load invoices</strong>
                    <span class="billing-ledger-empty-sub">${esc(message)}</span>
                </td>
            </tr>`;
    }

    function buildPageUrl(page, search) {
        const params = new URLSearchParams();
        if (search) params.set('search', search);
        params.set('page', String(page));
        return RESET_URL + '?' + params.toString();
    }

    function renderPagination(page, pageCount, search) {
        if (!pagination) return;
        if (pageCount <= 1) {
            pagination.hidden = true;
            pagination.innerHTML = '';
            return;
        }
        pagination.hidden = false;
        pagination.innerHTML = `
            <span>Page ${page} of ${pageCount}</span>
            <div>
                ${page > 1 ? `<a class="billing-page-button" href="${esc(buildPageUrl(page - 1, search))}" data-page="${page - 1}" aria-label="Previous page"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>` : ''}
                ${page < pageCount ? `<a class="billing-page-button" href="${esc(buildPageUrl(page + 1, search))}" data-page="${page + 1}" aria-label="Next page"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>` : ''}
            </div>`;
    }

    function render(data) {
        const rows = data.rows || [];
        const total = Number(data.total) || 0;
        currentPage = Number(data.page) || 1;
        const pageSize = Number(data.pageSize) || 25;
        const pageCount = Number(data.pageCount) || 1;
        const first = total > 0 ? ((currentPage - 1) * pageSize) + 1 : 0;
        const last = Math.min(currentPage * pageSize, total);

        if (countEl) {
            countEl.textContent = `Showing ${first}–${last} of ${total} invoices`;
        }

        const search = String(data.filters?.search ?? (searchInput ? searchInput.value : '')).trim();

        if (rows.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="10" class="billing-ledger-empty">
                        <i class="bi bi-folder2-open billing-ledger-empty-icon" aria-hidden="true"></i>
                        <strong class="billing-ledger-empty-title">${search === '' ? 'No invoices recorded yet' : 'No invoices match your search'}</strong>
                        ${search === '' ? '' : '<span class="billing-ledger-empty-sub">Try adjusting your search term.</span>'}
                    </td>
                </tr>`;
        } else {
            tableBody.innerHTML = rows.map(buildRow).join('');
        }

        renderPagination(currentPage, pageCount, search);
        checkOverflow();
        autoOpenPendingInvoice(rows);
    }

    function load(page) {
        const seq = ++requestSeq;
        currentPage = page || 1;

        const search = searchInput ? searchInput.value.trim() : '';

        showLoading();

        fetchLedger(search, currentPage)
            .then((data) => {
                if (seq !== requestSeq) return;                render(data);
            })
            .catch((err) => {
                if (seq !== requestSeq) return;
                console.error('Billing ledger fetch error:', err);
                showError(err.message || 'Please refresh and try again.');
            });
    }

    if (form) {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(debounceTimer);
            load(1);
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => load(1), 300);
        });
    }

    if (pagination) {
        pagination.addEventListener('click', (e) => {
            const link = e.target.closest('[data-page]');
            if (!link) return;
            e.preventDefault();
            const page = parseInt(link.getAttribute('data-page'), 10);
            if (!Number.isNaN(page) && page >= 1) {
                clearTimeout(debounceTimer);
                load(page);
            }
        });
    }

    document.addEventListener('click', (e) => {
        const invoiceButton = e.target.closest('.billing-invoice-button');
        if (!invoiceButton) return;

        try {
            const appointmentData = invoiceButton.dataset.appointment;
            if (!appointmentData) {
                throw new Error('Appointment data not found');
            }

            const data = JSON.parse(appointmentData);
            const event = new CustomEvent('openBillingInvoice', { detail: data });
            document.dispatchEvent(event);
        } catch (err) {
            console.error('Failed to open invoice drawer:', err);
            if (window.Alert) {
                window.Alert.toastError('Could not open invoice details. Please try again.');
            }
        }
    });

    function checkOverflow() {
        if (tableWrapper && scrollHint) {
            scrollHint.hidden = tableWrapper.scrollWidth <= tableWrapper.clientWidth;
        }
    }

    window.addEventListener('resize', checkOverflow);

    const table = tableWrapper?.querySelector('table');
    if (table && typeof ResizeObserver === 'function') {
        const observer = new ResizeObserver(checkOverflow);
        observer.observe(table);
        observer.observe(tableWrapper);
    }

    async function refreshSummary() {
        try {
            const res = await fetch(`${API_URL}?action=get_summary`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!res.ok) return;

            const json = await res.json();
            if (!json.success || !Array.isArray(json.data?.metrics)) return;

            json.data.metrics.forEach((metric) => {
                const valueEl = document.getElementById(metric.id);
                if (valueEl) valueEl.textContent = metric.value;

                const subEl = document.getElementById(`${metric.id}Sub`);
                if (subEl) subEl.textContent = metric.sub;
            });
        } catch (err) {
            console.error('Failed to refresh billing summary:', err);
        }
    }

    window.BillingLedger = {
        reload: () => load(currentPage),
        loadPage: (page) => load(page),
        refreshSummary,
    };

    const urlParams = new URLSearchParams(window.location.search);
    pendingInvoiceNumber = (urlParams.get('invoice') || '').trim();

    if (pendingInvoiceNumber && searchInput) {
        searchInput.value = pendingInvoiceNumber;
    } else if (!pendingInvoiceNumber) {
        const searchParam = (urlParams.get('search') || '').trim();
        if (searchParam && searchInput) searchInput.value = searchParam;
    }
    load(1);

    function autoOpenPendingInvoice(rows) {
        if (!pendingInvoiceNumber) return;
        const target = pendingInvoiceNumber;
        pendingInvoiceNumber = '';
        const buttons = Array.from(tableBody.querySelectorAll('.billing-invoice-button'));
        const match = buttons.find(btn =>
            (btn.dataset.invoiceNumber || '').toLowerCase() === target.toLowerCase()
        ) || (buttons.length === 1 ? buttons[0] : null);

        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', window.location.pathname + '?search=' + encodeURIComponent(target));
        }

        if (!match) {
            window.Alert?.toastError?.(`Invoice ${target} was not found.`);
            return;
        }
        requestAnimationFrame(() => match.click());
    }
})();
