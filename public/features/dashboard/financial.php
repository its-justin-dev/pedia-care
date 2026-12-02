<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$transactions = $transactions ?? [];
$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$clinicHoursWeekdays = $appConfig['clinic']['operating_hours']['weekdays'] ?? '';
$clinicHoursSaturday = $appConfig['clinic']['operating_hours']['saturday'] ?? '';
$clinicHoursSunday = $appConfig['clinic']['operating_hours']['sunday'] ?? '';
$clinicPhone = $appConfig['clinic']['phone'] ?? '';
$clinicMobile = $appConfig['clinic']['mobile'] ?? '';

$billingKpi = $billingKpi ?? [];
$familySpend = $familySpend ?? ['labels' => [], 'series' => []];
$hasFamilySpendData = $hasFamilySpendData ?? false;
$paidInvoiceCount = $paidInvoiceCount ?? 0;
$totalAppointments = $totalAppointments ?? 0;
$payments = $payments ?? [];

$methodTotals = [];
foreach ($payments as $payment) {
    if ((string) ($payment['payment_status'] ?? '') !== 'Completed') {
        continue;
    }
    $method = trim((string) ($payment['payment_method'] ?? 'Cash')) ?: 'Cash';
    $methodTotals[$method] = ($methodTotals[$method] ?? 0) + (float) ($payment['amount_paid'] ?? 0);
}
arsort($methodTotals);

$serviceChargeTotals = [];
foreach ($transactions as $statement) {
    $serviceChargeTotals[] = [
        'number' => (string) ($statement['invoice_number'] ?? ('INV-' . (int) $statement['transaction_id'])),
        'total' => (float) ($statement['total_amount'] ?? 0),
        'paid' => (float) ($statement['total_paid'] ?? 0),
        'balance' => (float) ($statement['balance'] ?? 0),
    ];
}
?>
<section class="sq-middle-row pat-finance-row" aria-label="Family account summary">

    <div class="sq-card pat-care-card">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-cash-stack" aria-hidden="true"></i> Family Account Summary</h3>
                <p class="sq-card-subtitle">Your own charges and payments only, across all visits</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-receipt" aria-hidden="true"></i> <?= count($serviceChargeTotals) ?> statement(s)</span>
        </div>
        <div class="sq-card-body">
            <div class="pat-finance-tiles">
                <div>
                    <span>Total Billed</span>
                    <strong>&#8369;<?= number_format((float) ($billingKpi['billedAmount'] ?? 0), 2) ?></strong>
                    <small>Issued consultation &amp; medicine charges</small>
                </div>
                <div>
                    <span>Total Paid</span>
                    <strong class="is-good">&#8369;<?= number_format((float) ($billingKpi['paidAmount'] ?? 0), 2) ?></strong>
                    <small>Completed payments on record</small>
                </div>
                <div>
                    <span>Outstanding</span>
                    <strong class="<?= (float) ($billingKpi['outstandingBalance'] ?? 0) > 0 ? 'is-danger' : 'is-good' ?>">
                        &#8369;<?= number_format((float) ($billingKpi['outstandingBalance'] ?? 0), 2) ?>
                    </strong>
                    <small>Settle at the clinic front desk</small>
                </div>
                <div>
                    <span>Statements Settled</span>
                    <strong><?= (int) $paidInvoiceCount ?> / <?= (int) ($billingKpi['issuedInvoiceCount'] ?? 0) ?></strong>
                    <small><?= (int) ($billingKpi['openInvoiceCount'] ?? 0) ?> still open</small>
                </div>
            </div>

            <?php if ($methodTotals !== []): ?>
                <div class="pat-care-tags" style="margin-top:14px;">
                    <?php foreach ($methodTotals as $method => $total): ?>
                        <span class="pat-tag pat-tag-emerald"><i class="bi bi-cash-coin" aria-hidden="true"></i>
                            <?= htmlspecialchars((string) $method, ENT_QUOTES, 'UTF-8') ?> &#8369;<?= number_format($total, 2) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($totalAppointments > 0 && (float) ($billingKpi['billedAmount'] ?? 0) > 0): ?>
                <p class="pat-care-note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    Average charge per visit: &#8369;<?= number_format((float) $billingKpi['billedAmount'] / max(1, (int) $billingKpi['issuedInvoiceCount']), 2) ?>
                    across <?= (int) $totalAppointments ?> appointment(s) on your record.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="sq-card pat-care-card">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-bar-chart-line" aria-hidden="true"></i> Payments by Month</h3>
                <p class="sq-card-subtitle">Your family’s completed payments, last six months</p>
            </div>
            <a class="sq-see-all" href="<?= \PediaCare\Core\Router::url('/patient/billing') ?>">Billing portal</a>
        </div>
        <div class="sq-card-body">
            <?php if (!empty($hasFamilySpendData)): ?>
                <div id="patientFamilySpendChart" style="min-height: 240px;"></div>
            <?php else: ?>
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span>
                    <strong>No payments in the last six months</strong>
                    <span>Settled receipts will be charted here month by month.</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="sq-middle-row">

    <div class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Recent Billing Statements</h3>
                <p class="sq-card-subtitle">Consultation fees, medicine charges, and cash receipts</p>
            </div>
        </div>
        <div style="padding:16px 20px;">
            <?php if (!empty($transactions) && count($transactions) > 0): ?>
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <?php
                        $recentTxList = array_slice($transactions, 0, 4);
                        foreach ($recentTxList as $tx):
                            $txId = (int)$tx['transaction_id'];
                            $bal = (float)($tx['balance'] ?? 0.0);
                    ?>
                        <div class="pat-tx-item">
                            <div style="display:flex; align-items:center; gap:12px; min-width:0;">
                                <div style="width:38px; height:38px; border-radius:8px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size: var(--fs-body); flex-shrink:0;">
                                    <i class="bi bi-receipt"></i>
                                </div>
                                <div style="min-width:0;">
                                    <div style="font-weight:700; color:#0f172a; font-size: var(--fs-small); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= !empty($tx['invoice_number']) ? htmlspecialchars((string)$tx['invoice_number']) : ('Invoice #INV-' . $txId) ?>
                                    </div>
                                    <div style="font-size: calc(12px * var(--fs-scale)); color:#64748b;">
                                        <?= date('M d, Y', strtotime((string)$tx['transaction_date'])) ?>
                                        &bull; Status: <?= htmlspecialchars((string)($tx['transaction_status'] ?? 'Issued')) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="pat-tx-amount-col" style="text-align:right;">
                                <div style="font-weight: 700; color:#0f172a; font-size: var(--fs-small);">
                                    <?= htmlspecialchars(\PediaCare\Configs\EnvHelper::currency()) ?><?= number_format((float)($tx['total_amount'] ?? 0), 2) ?>
                                </div>
                                <span class="sq-status-badge <?= $bal <= 0 ? 'sq-status-completed' : 'sq-status-scheduled' ?>" style="font-size: calc(12px * var(--fs-scale)); padding:2px 8px;">
                                    <?= $bal <= 0 ? 'Paid' : 'Pending' ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align:center; padding:32px 16px; color:#64748b;">
                    <i class="bi bi-receipt" style="font-size: var(--fs-h2); color:#cbd5e1; display:block; margin-bottom:8px;"></i>
                    <p style="margin:0; font-size: var(--fs-small);">No invoice history recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Clinic Schedule &amp; Support</h3>
                <p class="sq-card-subtitle">Consultation intervals, walk-in cutoffs, and telephone hotlines</p>
            </div>
        </div>
        <div style="padding:16px 20px;">
            <div style="display:flex; flex-direction:column; gap:12px;">
                <div style="display:flex; align-items:flex-start; gap:12px;">
                    <div style="width:38px; height:38px; border-radius:8px; background:#f0fdf4; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size: var(--fs-body); flex-shrink:0;">
                        <i class="bi bi-clock"></i>
                    </div>
                    <div>
                        <div style="font-weight:700; color:#0f172a; font-size: var(--fs-small);">Regular Consultation Hours</div>
                        <div style="font-size: calc(12px * var(--fs-scale)); color:#64748b; margin-top:2px;">
                            <div><?= htmlspecialchars($clinicHoursWeekdays) ?></div>
                            <div><?= htmlspecialchars($clinicHoursSaturday) ?></div>
                            <div style="color:#ef4444; font-weight:600;"><?= htmlspecialchars($clinicHoursSunday) ?></div>
                        </div>
                    </div>
                </div>

                <div style="display:flex; align-items:flex-start; gap:12px; border-top:1px solid #f1f5f9; padding-top:12px;">
                    <div style="width:38px; height:38px; border-radius:8px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size: var(--fs-body); flex-shrink:0;">
                        <i class="bi bi-telephone"></i>
                    </div>
                    <div>
                        <div style="font-weight:700; color:#0f172a; font-size: var(--fs-small);">Clinic Front Desk Hotline</div>
                        <div style="font-size: calc(12px * var(--fs-scale)); color:#64748b; margin-top:2px;">
                            <div>Landline: <strong><?= htmlspecialchars($clinicPhone) ?></strong></div>
                            <div>Mobile: <strong><?= htmlspecialchars($clinicMobile) ?></strong></div>
                        </div>
                    </div>
                </div>

                <div style="display:flex; align-items:flex-start; gap:12px; border-top:1px solid #f1f5f9; padding-top:12px;">
                    <div style="width:38px; height:38px; border-radius:8px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size: var(--fs-body); flex-shrink:0;">
                        <i class="bi bi-info-circle"></i>
                    </div>
                    <div>
                        <div style="font-weight:700; color:#0f172a; font-size: var(--fs-small);">Walk-in Patient Notice</div>
                        <div style="font-size: calc(12px * var(--fs-scale)); color:#64748b; margin-top:2px;">
                            Walk-ins are accommodated strictly based on daily queue allocations. Book scheduled visits in advance to reserve your preferred consultation time.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
