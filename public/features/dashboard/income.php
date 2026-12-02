<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'pediatrician';
if ($role !== 'pediatrician') {
    return;
}

$incomeSummary = $incomeSummary ?? [];
$clinicalStats = $clinicalStats ?? [];
$dashboardUnavailable = $dashboardUnavailable ?? false;
$billingUrl = Router::url(($dashboardBasePath ?? '/pediatrician') . '/billing');
$recordsUrl = Router::url(($dashboardBasePath ?? '/pediatrician') . '/medical_record');
// Billing content intentionally hidden for pediatricians (restore: set true)
$pediatricianShowBilling = false;

$money = static fn ($value): string => '&#8369;' . number_format((float) $value, 2);

$incomeTiles = [
    ['Collected today', $incomeSummary['collectedToday'] ?? 0, 'bi-sunrise'],
    ['Collected this month', $incomeSummary['collectedThisMonth'] ?? 0, 'bi-calendar-month'],
    ['Total billed', $incomeSummary['billedAmount'] ?? 0, 'bi-receipt'],
    ['Outstanding balance', $incomeSummary['outstandingBalance'] ?? 0, 'bi-exclamation-circle'],
];

$clinicalTiles = [
    ['Patient charts', $clinicalStats['patientCharts'] ?? 0, 'bi-folder2-open', ''],
    ['Encounters completed', $dashboardSummary['completedEncounters'] ?? 0, 'bi-clipboard2-check', ''],
    ['Prescriptions written', $clinicalStats['prescriptions'] ?? 0, 'bi-capsule', ''],
    ['Immunizations given', $clinicalStats['immunizations'] ?? 0, 'bi-shield-plus', ''],
];
?>
<section class="pediatrician-dashboard-income" aria-label="Clinic income and records">
    <?php if ($pediatricianShowBilling): ?>
    <article class="sq-card pediatrician-dashboard-income-card">
        <div class="sq-card-header">
            <div>
                <h3>Clinic Income</h3>
                <p class="sq-card-subtitle">Billing and collections across your practice</p>
            </div>
            <?php if ($pediatricianShowBilling): ?>
            <a href="<?= htmlspecialchars($billingUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">Billing</a>
            <?php endif; ?>
        </div>
        <div class="pediatrician-dashboard-income-body">
            <div class="pediatrician-dashboard-income-hero">
                <span class="pediatrician-dashboard-income-hero-label">Total collected</span>
                <span class="pediatrician-dashboard-income-hero-value"><?= $dashboardUnavailable ? '—' : $money($incomeSummary['collectedAllTime'] ?? 0) ?></span>
                <span class="pediatrician-dashboard-income-hero-note">
                    <?= number_format((int) ($incomeSummary['issuedInvoiceCount'] ?? 0)) ?> issued invoices
                    · <?= number_format((int) ($incomeSummary['openInvoiceCount'] ?? 0)) ?> still open
                </span>
            </div>
            <div class="pediatrician-dashboard-income-tiles">
                <?php foreach ($incomeTiles as [$label, $value, $icon]): ?>
                    <div class="pediatrician-dashboard-income-tile">
                        <i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                        <span class="pediatrician-dashboard-income-tile-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="pediatrician-dashboard-income-tile-value"><?= $dashboardUnavailable ? '—' : $money($value) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="pediatrician-dashboard-income-chart">
                <div class="pediatrician-dashboard-income-chart-head">
                    <span>Income collected · last 6 months</span>
                </div>
                <div id="pediatricianIncomeChart"></div>
            </div>
        </div>
    <?php endif; ?>
    </article>

    <article class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Clinical Records</h3>
                <p class="sq-card-subtitle">Chart and care milestones on record</p>
            </div>
            <a href="<?= htmlspecialchars($recordsUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">Records</a>
        </div>
        <div class="pediatrician-dashboard-clinical-tiles">
            <?php foreach ($clinicalTiles as [$label, $value, $icon]): ?>
                <div class="pediatrician-dashboard-clinical-tile">
                    <span class="pediatrician-dashboard-clinical-tile-icon" aria-hidden="true">
                        <i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i>
                    </span>
                    <span class="pediatrician-dashboard-clinical-tile-value"><?= $dashboardUnavailable ? '—' : number_format((int) $value) ?></span>
                    <span class="pediatrician-dashboard-clinical-tile-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($pediatricianShowBilling): ?>
        <div class="pediatrician-dashboard-recent-invoices">
            <div class="pediatrician-dashboard-recent-invoices-head">Recent invoices</div>
            <?php if (!empty($recentInvoices)): ?>
                <div class="pediatrician-dashboard-invoice-list">
                    <?php foreach ($recentInvoices as $invoice): ?>
                        <?php
                        $balance = (float) ($invoice['balance'] ?? 0);
                        $statusClass = $balance <= 0 ? 'is-paid' : 'is-open';
                        $statusLabel = $balance <= 0 ? 'Paid' : 'Balance ' . number_format($balance, 2);
                        ?>
                        <div class="pediatrician-dashboard-invoice-item">
                            <div class="pediatrician-dashboard-invoice-main">
                                <span class="pediatrician-dashboard-invoice-number"><?= htmlspecialchars((string) ($invoice['invoice_number'] ?? 'Invoice'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="pediatrician-dashboard-invoice-patient"><?= htmlspecialchars((string) ($invoice['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="pediatrician-dashboard-invoice-right">
                                <span class="pediatrician-dashboard-invoice-amount"><?= $money($invoice['total_amount'] ?? 0) ?></span>
                                <span class="pediatrician-dashboard-invoice-status <?= $statusClass ?>">
                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="pediatrician-dashboard-invoice-empty">
                    <i class="bi bi-receipt-cutoff" aria-hidden="true"></i>
                    <span>No issued invoices yet.</span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    </article>
</section>
