(function () {
    'use strict';

    // Clinic details come from .env via window.PC_APP_CONFIG (see components/app_config_script.php).
    const clinicCfg = () => (window.PC_APP_CONFIG && window.PC_APP_CONFIG.clinic) || {};
    const CLINIC_NAME    = () => clinicCfg().name || '';
    const CLINIC_ADDRESS = () => clinicCfg().address || '';
    const CLINIC_TEL     = () => clinicCfg().phone || '';
    const CLINIC_EMAIL   = () => clinicCfg().email || '';

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    function init() {
        document.addEventListener('printOfficialReceipt', (e) => {
            if (e.detail) printReceipt(e.detail);
        });
    }

    function fmt(value) {
        const n = parseFloat(value) || 0;
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP',
            minimumFractionDigits: 2,
        }).format(n);
    }

    function fmtDate(value) {
        if (!value) return '—';
        const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value));
        if (!m) return String(value);
        const months = ['January','February','March','April','May','June',
                        'July','August','September','October','November','December'];
        return `${months[parseInt(m[2],10)-1]} ${parseInt(m[3],10)}, ${m[1]}`;
    }

    function fmtDatetime(value) {
        if (!value) return '—';
        const d = new Date(value);
        if (isNaN(d.getTime())) return fmtDate(value);
        return d.toLocaleDateString('en-PH', {
            year: 'numeric', month: 'long', day: 'numeric',
            hour: '2-digit', minute: '2-digit', hour12: true,
        });
    }

    function esc(str) {
        return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;')
                                .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function fullName(data) {
        return [data.patient_first_name, data.patient_middle_name, data.patient_last_name]
            .map(s => String(s || '').trim()).filter(Boolean).join(' ') || '—';
    }

    function buildReceiptHTML(payment, invoice, appointment) {
        const patientName  = fullName(appointment);
        const patientId    = `PT-${String(appointment.patient_record_id || appointment.patient_id || '').padStart(5, '0')}`;
        const appointmentNo= String(appointment.appointment_id || '').padStart(5, '0');
        const invoiceNo    = invoice.invoice_number || `INV-${String(invoice.invoice_id||'').padStart(5,'0')}`;
        const orNumber     = payment.receipt_number || '—';
        const paymentDate  = fmtDatetime(payment.paid_at);
        const paymentMethod= payment.payment_method || '—';
        const refNo        = payment.payment_reference || null;
        const amount       = parseFloat(payment.amount) || 0;
        const totalAmount  = parseFloat(invoice.total_amount) || 0;
        const prevPaid     = Math.max(0, parseFloat(invoice.paid_amount || 0) - amount);
        const newBalance   = Math.max(0, totalAmount - (prevPaid + amount));
        const service      = appointment.service_name || '—';
        const doctorName   = appointment.doctor_name ? `Dr. ${appointment.doctor_name}` : '—';
        const apptDate     = fmtDate(appointment.appointment_date);

        const items = Array.isArray(invoice.items) ? invoice.items : [];

        const itemsHTML = items.length
            ? items.map(it => `
                <tr>
                    <td class="or-item-desc">
                        <span class="or-item-name">${esc(it.description || '—')}</span>
                        <span class="or-item-cat">${esc(it.category_name || '')}</span>
                    </td>
                    <td class="or-item-qty">${parseFloat(it.quantity)||0}</td>
                    <td class="or-item-price">${fmt(it.unit_price)}</td>
                    <td class="or-item-total">${fmt((parseFloat(it.quantity)||0)*(parseFloat(it.unit_price)||0))}</td>
                </tr>`).join('')
            : `<tr><td colspan="4" class="or-items-none">No itemized charges on record.</td></tr>`;

        const now = new Date();
        const printedAt = now.toLocaleDateString('en-PH', {
            year:'numeric', month:'long', day:'numeric',
            hour:'2-digit', minute:'2-digit', hour12:true,
        });

        return `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Receipt ${esc(orNumber)}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            font-size: 12px;
            color: #0f172a;
            background: #fff;
            padding: 0;
        }

        .or-page {
            width: 100%;
            max-width: 680px;
            margin: 0 auto;
            padding: 32px 36px;
        }

        /* ── Header ─────────────────────────────────────────────────── */
        .or-header {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 18px;
            border-bottom: 3px solid #0369a1;
            margin-bottom: 18px;
        }

        .or-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            border-radius: 12px;
            background: #0369a1;
            color: #fff;
            font-size: 26px;
        }

        .or-clinic-info { flex: 1; }

        .or-clinic-name {
            font-size: 18px;
            font-weight: 800;
            color: #0369a1;
            line-height: 1.1;
        }

        .or-clinic-tagline {
            font-size: 10px;
            color: #475569;
            font-style: italic;
            margin-top: 2px;
        }

        .or-clinic-contact {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
            line-height: 1.6;
        }

        .or-title-block {
            text-align: right;
            flex-shrink: 0;
        }

        .or-doc-label {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #64748b;
        }

        .or-doc-title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
        }

        .or-number {
            font-size: 13px;
            font-weight: 700;
            color: #0369a1;
            margin-top: 4px;
            font-family: 'Courier New', monospace;
        }

        /* ── Meta row ───────────────────────────────────────────────── */
        .or-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 20px;
            padding: 14px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            margin-bottom: 18px;
        }

        .or-meta-field {}

        .or-meta-label {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #94a3b8;
            display: block;
            margin-bottom: 2px;
        }

        .or-meta-value {
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
        }

        .or-meta-value.primary { color: #0369a1; font-family: 'Courier New', monospace; }

        /* ── Items table ────────────────────────────────────────────── */
        .or-items-section { margin-bottom: 16px; }

        .or-section-title {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 8px;
        }

        .or-items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
        }

        .or-items-table thead tr {
            background: #0369a1;
            color: #fff;
        }

        .or-items-table thead th {
            padding: 7px 10px;
            text-align: left;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .or-items-table thead th.or-item-qty,
        .or-items-table thead th.or-item-price,
        .or-items-table thead th.or-item-total { text-align: right; }

        .or-items-table tbody tr:nth-child(even) { background: #f8fafc; }

        .or-items-table tbody td {
            padding: 7px 10px;
            vertical-align: top;
            border-bottom: 1px solid #e2e8f0;
        }

        .or-item-desc { width: 50%; }
        .or-item-name { display: block; font-weight: 600; }
        .or-item-cat  { display: block; font-size: 10px; color: #64748b; }
        .or-item-qty, .or-item-price, .or-item-total { text-align: right; white-space: nowrap; }
        .or-item-total { font-weight: 700; }
        .or-items-none { text-align: center; color: #94a3b8; font-style: italic; padding: 12px; }

        /* ── Totals ─────────────────────────────────────────────────── */
        .or-totals {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 5px;
            margin-bottom: 20px;
        }

        .or-total-row {
            display: flex;
            gap: 32px;
            font-size: 12px;
        }

        .or-total-label {
            color: #64748b;
            min-width: 130px;
            text-align: right;
        }

        .or-total-value {
            min-width: 100px;
            text-align: right;
            font-weight: 600;
        }

        .or-total-row.or-total-paid-now {
            padding-top: 6px;
            border-top: 2px solid #0369a1;
            margin-top: 2px;
        }

        .or-total-row.or-total-paid-now .or-total-label,
        .or-total-row.or-total-paid-now .or-total-value {
            font-size: 15px;
            font-weight: 800;
            color: #0369a1;
        }

        .or-total-row.or-balance .or-total-value {
            color: ${newBalance > 0 ? '#dc2626' : '#16a34a'};
        }

        /* ── Payment confirmation box ───────────────────────────────── */
        .or-payment-confirm {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border: 2px solid #bbf7d0;
            border-radius: 8px;
            background: #f0fdf4;
            margin-bottom: 20px;
        }

        .or-check-icon {
            font-size: 26px;
            color: #16a34a;
            flex-shrink: 0;
        }

        .or-payment-method-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
        }

        .or-payment-method-value {
            font-size: 14px;
            font-weight: 800;
            color: #15803d;
        }

        .or-payment-ref {
            font-size: 11px;
            color: #64748b;
            font-family: 'Courier New', monospace;
        }

        /* ── Footer ─────────────────────────────────────────────────── */
        .or-footer {
            padding-top: 14px;
            border-top: 1px dashed #cbd5e1;
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            line-height: 1.7;
        }

        .or-footer strong { color: #64748b; }

        .or-printed-at { margin-top: 8px; font-size: 9px; }

        @media print {
            @page { size: A4; margin: 16mm 14mm; }
            body { background: #fff; }
            .or-page { padding: 0; max-width: 100%; }
        }

        :root {
            --or-primary: #0284c7;
            --or-primary-dark: #075985;
            --or-primary-light: #f0f9ff;
            --or-primary-border: #bae6fd;
            --or-text: #0f172a;
            --or-muted: #475569;
            --or-subtle: #64748b;
            --or-border: #e2e8f0;
            --or-surface: #f8fafc;
        }

        body {
            min-height: 100vh;
            padding: 24px 16px;
            background: #f1f5f9;
            color: var(--or-text);
            font-family: 'Inter', 'Roboto', Arial, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .or-page {
            width: 100%;
            max-width: 760px;
            padding: 36px 40px;
            border-top: 4px solid var(--or-primary);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
        }

        .or-header {
            align-items: center;
            gap: 18px;
            padding-bottom: 22px;
            margin-bottom: 22px;
            border-bottom: 1px solid var(--or-border);
        }

        .or-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #e0f2fe;
            color: var(--or-primary-dark);
            font-size: 15px;
            font-weight: 800;
        }

        .or-clinic-name {
            color: var(--or-primary-dark);
            font-size: 20px;
            font-weight: 800;
            line-height: 1.2;
        }

        .or-clinic-tagline {
            margin-top: 4px;
            color: var(--or-muted);
            font-size: 11px;
        }

        .or-clinic-contact {
            margin-top: 7px;
            color: var(--or-subtle);
            font-size: 10px;
            line-height: 1.6;
        }

        .or-title-block { min-width: 150px; }

        .or-doc-label {
            color: var(--or-subtle);
            font-size: 9px;
            letter-spacing: 0;
        }

        .or-doc-title {
            margin-top: 2px;
            color: var(--or-text);
            font-size: 23px;
            line-height: 1.1;
        }

        .or-number {
            display: inline-block;
            margin-top: 7px;
            padding: 5px 8px;
            border: 1px solid var(--or-primary-border);
            border-radius: 6px;
            background: var(--or-primary-light);
            color: var(--or-primary-dark);
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', monospace;
            font-size: 11px;
        }

        .or-meta {
            gap: 0 24px;
            padding: 8px 18px;
            margin-bottom: 24px;
            border-color: var(--or-border);
            border-radius: 10px;
            background: var(--or-surface);
        }

        .or-meta-field {
            min-width: 0;
            padding: 11px 0;
            border-bottom: 1px solid var(--or-border);
        }

        .or-meta-field:nth-last-child(-n+2) { border-bottom: 0; }

        .or-meta-label {
            margin-bottom: 4px;
            color: var(--or-subtle);
            font-size: 9px;
            letter-spacing: 0;
        }

        .or-meta-value {
            color: var(--or-text);
            font-size: 12px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .or-meta-value.primary {
            color: var(--or-primary-dark);
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', monospace;
        }

        .or-items-section { margin-bottom: 22px; }

        .or-section-title {
            margin-bottom: 10px;
            color: var(--or-primary-dark);
            font-size: 10px;
            letter-spacing: 0;
        }

        .or-items-table {
            border: 1px solid var(--or-border);
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 8px;
            overflow: hidden;
            font-size: 11px;
        }

        .or-items-table thead tr { background: var(--or-primary-dark); }

        .or-items-table thead th {
            padding: 9px 10px;
            font-size: 9px;
            letter-spacing: 0;
        }

        .or-items-table tbody tr:nth-child(even) { background: var(--or-surface); }

        .or-items-table tbody td {
            padding: 10px;
            border-bottom-color: var(--or-border);
        }

        .or-item-name { color: var(--or-text); }
        .or-item-cat { margin-top: 2px; color: var(--or-subtle); }

        .or-totals {
            width: 100%;
            max-width: 340px;
            gap: 7px;
            margin: 0 0 22px auto;
        }

        .or-total-row {
            width: 100%;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            font-size: 12px;
        }

        .or-total-label {
            min-width: 0;
            color: var(--or-muted);
            text-align: left;
        }

        .or-total-value {
            min-width: 100px;
            color: var(--or-text);
            text-align: right;
            white-space: nowrap;
        }

        .or-total-row.or-total-paid-now {
            padding: 10px 12px;
            margin-top: 4px;
            border: 1px solid var(--or-primary-border);
            border-left: 3px solid var(--or-primary);
            border-radius: 7px;
            background: var(--or-primary-light);
        }

        .or-total-row.or-total-paid-now .or-total-label,
        .or-total-row.or-total-paid-now .or-total-value {
            color: var(--or-primary-dark);
            font-size: 14px;
            font-weight: 800;
        }

        .or-payment-confirm {
            gap: 12px;
            padding: 14px 16px;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            background: #f0fdf4;
        }

        .or-check-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #fff;
            color: #16a34a;
            font-size: 19px;
        }

        .or-payment-method-label {
            color: var(--or-subtle);
            font-size: 9px;
            letter-spacing: 0;
        }

        .or-payment-method-value {
            margin-top: 2px;
            color: #15803d;
            font-size: 13px;
        }

        .or-payment-ref {
            margin-top: 3px;
            color: var(--or-muted);
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', monospace;
            font-size: 10px;
            overflow-wrap: anywhere;
        }

        .or-footer {
            padding-top: 14px;
            border-top: 1px dashed #cbd5e1;
            color: var(--or-subtle);
            font-size: 10px;
            line-height: 1.65;
            text-align: left;
        }

        .or-footer strong { color: var(--or-text); }

        .or-printed-at {
            margin-top: 8px;
            color: var(--or-subtle);
            font-size: 9px;
        }

        @media (max-width: 560px) {
            body { padding: 10px; }

            .or-page {
                padding: 24px 18px;
                border-radius: 8px;
            }

            .or-header {
                display: grid;
                grid-template-columns: 48px minmax(0, 1fr);
                gap: 12px;
            }

            .or-clinic-name { font-size: 17px; }

            .or-title-block {
                grid-column: 1 / -1;
                display: flex;
                align-items: baseline;
                flex-wrap: wrap;
                gap: 6px 10px;
                text-align: left;
            }

            .or-doc-title { font-size: 20px; }
            .or-number { margin-top: 0; }
            .or-meta { grid-template-columns: 1fr; padding: 4px 14px; }
            .or-meta-field:nth-last-child(2) { border-bottom: 1px solid var(--or-border); }
            .or-meta-field:last-child { border-bottom: 0; }

            .or-items-table { font-size: 9px; }
            .or-items-table thead th,
            .or-items-table tbody td { padding: 8px 5px; }

            .or-total-row { gap: 8px; }
            .or-total-label { min-width: 0; }
            .or-total-value { min-width: 86px; }
        }

        @media print {
            @page { size: A4; margin: 14mm; }

            body {
                min-height: 0;
                padding: 0;
                background: #fff;
            }

            .or-page {
                width: 100%;
                max-width: none;
                padding: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .or-meta,
            .or-number,
            .or-total-row.or-total-paid-now,
            .or-payment-confirm,
            .or-items-table thead tr {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .or-meta,
            .or-items-section,
            .or-totals,
            .or-payment-confirm,
            .or-footer { break-inside: avoid; }
        }

        body { background: #fff; }

        .or-page {
            border-top: 0;
            background: #fff;
        }

        .or-logo,
        .or-number,
        .or-meta,
        .or-items-table thead tr,
        .or-items-table tbody tr:nth-child(even),
        .or-total-row.or-total-paid-now,
        .or-payment-confirm,
        .or-check-icon {
            background: #fff;
        }

        .or-logo { border: 1px solid var(--or-primary-border); }

        .or-clinic-location {
            margin-top: 7px;
            color: var(--or-muted);
            font-size: 11px;
        }

        .or-items-table thead tr {
            border-bottom: 2px solid var(--or-primary);
            color: var(--or-primary-dark);
        }

        .or-items-table thead th { color: var(--or-primary-dark); }

        .or-totals {
            display: table;
            width: 100%;
            max-width: 340px;
            margin: 0 0 22px auto;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .or-total-row { display: table-row; }

        .or-total-row > .or-total-label,
        .or-total-row > .or-total-value {
            display: table-cell;
            padding: 8px 10px;
            border-bottom: 1px solid var(--or-border);
            vertical-align: middle;
        }

        .or-total-row.or-total-paid-now {
            padding: 0;
            margin: 0;
            border: 0;
            border-radius: 0;
        }

        .or-total-row.or-total-paid-now > * { border-top: 2px solid var(--or-primary); }

        .or-total-row.or-total-paid-now .or-total-label,
        .or-total-row.or-total-paid-now .or-total-value {
            color: var(--or-primary-dark);
            font-size: 13px;
            font-weight: 800;
        }

        .or-payment-confirm { border-color: var(--or-primary-border); }
        .or-check-icon { color: var(--or-primary); }
        .or-payment-method-value { color: var(--or-primary-dark); }

        .or-payment-row .or-total-label,
        .or-payment-row .or-total-value {
            color: var(--or-primary-dark);
            font-weight: 700;
        }

        .or-payment-check {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            margin-right: 7px;
            border: 1px solid var(--or-primary-border);
            border-radius: 50%;
            color: var(--or-primary);
            font-size: 11px;
            vertical-align: middle;
        }

        .or-payment-method-label { color: var(--or-muted); }

        .or-payment-ref {
            display: block;
            margin-top: 3px;
            color: var(--or-subtle);
            font-size: 9px;
            font-weight: 400;
        }
    </style>
</head>
<body>
<div class="or-page">

    <!-- Clinic header -->
    <div class="or-header">
        <div class="or-logo" aria-hidden="true">PC</div>
        <div class="or-clinic-info">
            <div class="or-clinic-name">${esc(CLINIC_NAME())}</div>
            <div class="or-clinic-location">${esc(CLINIC_ADDRESS())}</div>
            <div class="or-clinic-contact">Tel: ${esc(CLINIC_TEL())} | ${esc(CLINIC_EMAIL())}</div>
        </div>
        <div class="or-title-block">
            <div class="or-doc-label">Official Document</div>
            <div class="or-doc-title">RECEIPT</div>
            <div class="or-number">${esc(orNumber)}</div>
        </div>
    </div>

    <!-- Meta -->
    <div class="or-meta">
        <div class="or-meta-field">
            <span class="or-meta-label">Patient Name</span>
            <span class="or-meta-value">${esc(patientName)}</span>
        </div>
        <div class="or-meta-field">
            <span class="or-meta-label">Patient ID</span>
            <span class="or-meta-value primary">${esc(patientId)}</span>
        </div>
        <div class="or-meta-field">
            <span class="or-meta-label">Invoice Number</span>
            <span class="or-meta-value primary">${esc(invoiceNo)}</span>
        </div>
        <div class="or-meta-field">
            <span class="or-meta-label">Appointment No.</span>
            <span class="or-meta-value primary">APT-${esc(appointmentNo)}</span>
        </div>
        <div class="or-meta-field">
            <span class="or-meta-label">Service</span>
            <span class="or-meta-value">${esc(service)}</span>
        </div>
        <div class="or-meta-field">
            <span class="or-meta-label">Attending Physician</span>
            <span class="or-meta-value">${esc(doctorName)}</span>
        </div>
        <div class="or-meta-field">
            <span class="or-meta-label">Appointment Date</span>
            <span class="or-meta-value">${esc(apptDate)}</span>
        </div>
        <div class="or-meta-field">
            <span class="or-meta-label">Payment Date</span>
            <span class="or-meta-value">${esc(paymentDate)}</span>
        </div>
    </div>

    <!-- Itemized charges -->
    <div class="or-items-section">
        <div class="or-section-title">Itemized Charges</div>
        <table class="or-items-table">
            <thead>
                <tr>
                    <th class="or-item-desc">Description</th>
                    <th class="or-item-qty">Qty</th>
                    <th class="or-item-price">Unit Price</th>
                    <th class="or-item-total">Amount</th>
                </tr>
            </thead>
            <tbody>${itemsHTML}</tbody>
        </table>
    </div>

    <!-- Totals -->
    <table class="or-totals">
        <tbody>
            <tr class="or-total-row">
                <th class="or-total-label" scope="row">Invoice Total</th>
                <td class="or-total-value">${esc(fmt(totalAmount))}</td>
            </tr>
            ${prevPaid > 0 ? `
            <tr class="or-total-row">
                <th class="or-total-label" scope="row">Previously Paid</th>
                <td class="or-total-value">${esc(fmt(prevPaid))}</td>
            </tr>` : ''}
            <tr class="or-total-row or-total-paid-now">
                <th class="or-total-label" scope="row">Amount Paid</th>
                <td class="or-total-value">${esc(fmt(amount))}</td>
            </tr>
            <tr class="or-total-row or-balance">
                <th class="or-total-label" scope="row">Remaining Balance</th>
                <td class="or-total-value">${esc(fmt(newBalance))}</td>
            </tr>
            <tr class="or-total-row or-payment-row">
                <th class="or-total-label" scope="row"><span class="or-payment-check" aria-hidden="true">✓</span><span class="or-payment-method-label">Payment Method</span></th>
                <td class="or-total-value or-payment-method-value">${esc(paymentMethod)}${refNo ? `<span class="or-payment-ref">Reference: ${esc(refNo)}</span>` : ''}</td>
            </tr>
        </tbody>
    </table>

    <!-- Footer -->
    <div class="or-footer">
        <strong>Thank you for trusting ${esc(CLINIC_NAME())}.</strong><br>
        This is a computer-generated official receipt and does not require a signature unless otherwise stated.<br>
        <div class="or-printed-at">Printed: ${esc(printedAt)}</div>
    </div>

</div>
</body>
</html>`;
    }

    function printReceipt({ payment, invoice, appointment }) {
        if (!payment || !invoice || !appointment) {
            console.error('[receipt.js] Missing data for OR print');
            return;
        }

        const html = buildReceiptHTML(payment, invoice, appointment);

        const win = window.open('', '_blank', 'width=750,height=900,scrollbars=yes');
        if (!win) {
            fallbackPrint(html);
            return;
        }

        win.document.open();
        win.document.write(html);
        win.document.close();

        win.addEventListener('load', () => {
            win.focus();
            win.print();
            win.addEventListener('afterprint', () => win.close());
        });
    }

    function fallbackPrint(html) {
        const target = document.getElementById('orReceiptPrintTarget');
        if (!target) return;

        const iframe = document.createElement('iframe');
        iframe.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;border:none;z-index:99999;';
        iframe.srcdoc = html;
        document.body.appendChild(iframe);

        iframe.addEventListener('load', () => {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
            iframe.contentWindow.addEventListener('afterprint', () => {
                document.body.removeChild(iframe);
            });
        });
    }

    window.BillingReceipt = { print: printReceipt };

})();
