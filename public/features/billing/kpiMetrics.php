<?php
declare(strict_types=1);

use PediaCare\Core\Session;
use PediaCare\Services\BillingService;

$kpiRole = strtolower((string) ($kpiRole ?? 'staff'));
$kpiPediatricianId = (int) ($kpiPediatricianId ?? 0);

$summary = null;
try {
    $billingService = new BillingService();
    if ($kpiRole === 'patient') {
        $summary = $billingService->getPatientDashboardSummary((int) Session::get('patient_id', 0));
    } elseif ($kpiRole === 'pediatrician' && $kpiPediatricianId > 0) {
        $summary = $billingService->getPediatricianBillingKpiSummary($kpiPediatricianId);
    } else {
        $summary = $billingService->getDashboardSummary();
    }
} catch (\Throwable $e) {
    error_log('Failed to load billing KPI summary: ' . $e->getMessage());
    $summary = null;
}

$formatAmount = static fn (float $amount): string => \PediaCare\Configs\EnvHelper::currency() . number_format($amount, 2);
$unavailable = $summary === null;

if ($kpiRole === 'patient') {
    return [
        [
            'id' => 'billingKpiOutstanding',
            'label' => 'Outstanding Balance',
            'value' => $unavailable ? '—' : $formatAmount($summary['outstandingBalance']),
            'sub' => $unavailable ? 'Your billing summary is unavailable' : number_format($summary['openInvoiceCount']) . ' issued invoices with a balance',
            'icon' => 'bi-exclamation-circle',
        ],
        [
            'id' => 'billingKpiBilled',
            'label' => 'Total Billed',
            'value' => $unavailable ? '—' : $formatAmount($summary['billedAmount']),
            'sub' => 'Your issued invoices',
            'icon' => 'bi-receipt',
        ],
        [
            'id' => 'billingKpiPaid',
            'label' => 'Paid to Date',
            'value' => $unavailable ? '—' : $formatAmount($summary['paidAmount']),
            'sub' => 'Payments completed on your issued invoices',
            'icon' => 'bi-wallet2',
        ],
        [
            'id' => 'billingKpiIssuedInvoices',
            'label' => 'Issued Invoices',
            'value' => $unavailable ? '—' : number_format($summary['issuedInvoiceCount']),
            'sub' => 'Invoices available in your billing history',
            'icon' => 'bi-receipt-cutoff',
        ],
    ];
}

if ($kpiRole === 'pediatrician') {
    return [
        [
            'id' => 'billingKpiBilled',
            'label' => 'Total Billed',
            'value' => $unavailable ? '—' : $formatAmount($summary['billedAmount']),
            'sub' => $unavailable ? 'Billing summary unavailable' : number_format($summary['issuedInvoiceCount']) . ' issued invoices for your patients',
            'icon' => 'bi-receipt',
        ],
        [
            'id' => 'billingKpiPaid',
            'label' => 'Total Paid',
            'value' => $unavailable ? '—' : $formatAmount($summary['paidAmount']),
            'sub' => 'Payments completed by your patients',
            'icon' => 'bi-wallet2',
        ],
        [
            'id' => 'billingKpiOutstanding',
            'label' => 'Outstanding Balance',
            'value' => $unavailable ? '—' : $formatAmount($summary['outstandingBalance']),
            'sub' => $unavailable ? 'Billing summary unavailable' : number_format($summary['openInvoiceCount']) . ' issued invoices with a balance',
            'icon' => 'bi-exclamation-circle',
        ],
        [
            'id' => 'billingKpiDraft',
            'label' => 'Draft Invoices',
            'value' => $unavailable ? '—' : number_format($summary['draftInvoiceCount']),
            'sub' => 'Awaiting issue',
            'icon' => 'bi-file-earmark-text',
        ],
    ];
}

return [
    [
        'id' => 'billingKpiCollectedToday',
        'label' => 'Collected Today',
        'value' => $unavailable ? '—' : $formatAmount($summary['collectedToday']),
        'sub' => $unavailable
            ? 'Billing summary unavailable'
            : 'Cash ' . $formatAmount($summary['cashCollectedToday']) . ' · Non-cash ' . $formatAmount($summary['nonCashCollectedToday']),
        'icon' => 'bi-cash-stack',
    ],
    [
        'id' => 'billingKpiOutstanding',
        'label' => 'Outstanding Balance',
        'value' => $unavailable ? '—' : $formatAmount($summary['outstandingBalance']),
        'sub' => $unavailable ? 'Billing summary unavailable' : number_format($summary['openInvoiceCount']) . ' issued invoices with a balance',
        'icon' => 'bi-exclamation-circle',
    ],
    [
        'id' => 'billingKpiBilled',
        'label' => 'Total Billed',
        'value' => $unavailable ? '—' : $formatAmount($summary['billedAmount']),
        'sub' => $unavailable ? 'Billing summary unavailable' : number_format($summary['issuedInvoiceCount']) . ' issued invoices; excludes drafts and voids',
        'icon' => 'bi-receipt',
    ],
    [
        'id' => 'billingKpiCollectedAllTime',
        'label' => 'Collected All Time',
        'value' => $unavailable ? '—' : $formatAmount($summary['collectedAllTime']),
        'sub' => 'Completed payments',
        'icon' => 'bi-wallet2',
    ],
    [
        'id' => 'billingKpiDraft',
        'label' => 'Draft Invoices',
        'value' => $unavailable ? '—' : number_format($summary['draftInvoiceCount']),
        'sub' => 'Awaiting issue',
        'icon' => 'bi-file-earmark-text',
    ],
    [
        'id' => 'billingKpiPendingPayments',
        'label' => 'Pending Payments',
        'value' => $unavailable ? '—' : number_format($summary['pendingPaymentCount']),
        'sub' => 'Awaiting confirmation',
        'icon' => 'bi-hourglass-split',
    ],
    [
        'id' => 'billingKpiVoid',
        'label' => 'Void Invoices',
        'value' => $unavailable ? '—' : number_format($summary['voidInvoiceCount']),
        'sub' => 'Excluded from billed totals',
        'icon' => 'bi-receipt-cutoff',
    ],
];
