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

$followUps = $followUps ?? [];
$birthdays = $birthdays ?? [];
$clinicalStats = $clinicalStats ?? [];
$incomeSummary = $incomeSummary ?? [];
$dashboardBasePath = $dashboardBasePath ?? '/pediatrician';
$checkupsUrl = Router::url($dashboardBasePath . '/medical_record');
$billingUrl = Router::url($dashboardBasePath . '/billing');
// Billing content intentionally hidden for pediatricians (restore: set true)
$pediatricianShowBilling = false;
$patientsUrl = Router::url($dashboardBasePath . '/patients');

$attentionItems = [
    [
        'icon' => 'bi-file-earmark-x',
        'tone' => 'is-warn',
        'label' => 'Draft charts awaiting completion',
        'value' => (int) ($clinicalStats['draftCharts'] ?? 0),
        'url' => $checkupsUrl,
    ],
    [
        'icon' => 'bi-receipt-cutoff',
        'tone' => 'is-danger',
        'label' => 'Open invoices with balance',
        'value' => (int) ($incomeSummary['openInvoiceCount'] ?? 0),
        'url' => $billingUrl,
    ],
    [
        'icon' => 'bi-currency-exchange',
        'tone' => 'is-info',
        'label' => 'Payments pending confirmation',
        'value' => (int) ($incomeSummary['pendingPaymentCount'] ?? 0),
        'url' => $billingUrl,
    ],
];
// Billing content intentionally hidden for pediatricians (restore: set true)
$pediatricianShowBilling = false;
if (!$pediatricianShowBilling) {
    $attentionItems = array_values(array_filter(
        $attentionItems,
        static fn (array $item): bool => !str_contains((string) $item['url'], '/billing')
    ));
}
?>
<section class="pediatrician-dashboard-reminders" aria-label="Care reminders">
    <article class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Upcoming Follow-Up Visits</h3>
                <p class="sq-card-subtitle">Next-visit dates you set for your patients</p>
            </div>
            <a href="<?= htmlspecialchars($checkupsUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">Check-ups</a>
        </div>
        <?php if ($followUps !== []): ?>
            <div class="pediatrician-dashboard-reminder-list">
                <?php foreach ($followUps as $followUp): ?>
                    <?php
                    $daysUntil = (int) ($followUp['days_until'] ?? 0);
                    $soonClass = $daysUntil <= 7 ? 'is-soon' : '';
                    $patientName = trim((string) ($followUp['patient_name'] ?? 'Patient'));
                    ?>
                    <div class="pediatrician-dashboard-reminder-item">
                        <div class="pediatrician-dashboard-reminder-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($patientName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="pediatrician-dashboard-reminder-copy">
                            <strong><?= htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <span>
                                <?= htmlspecialchars((string) ($followUp['milestone_stage'] ?: 'Follow-up'), ENT_QUOTES, 'UTF-8') ?>
                                <?php if (isset($followUp['patient_age']) && $followUp['patient_age'] !== null): ?>
                                    · <?= (int) $followUp['patient_age'] ?> yrs
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="pediatrician-dashboard-reminder-when <?= $soonClass ?>">
                            <strong><?= $daysUntil === 0 ? 'Today' : ($daysUntil === 1 ? 'Tomorrow' : 'In ' . $daysUntil . ' days') ?></strong>
                            <span><?= htmlspecialchars(date('M j, Y', strtotime((string) $followUp['next_visit_date'])), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pediatrician-dashboard-empty">
                <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                <strong>No follow-ups scheduled</strong>
                <span>Next-visit dates from completed check-ups will appear here.</span>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Patient Birthdays</h3>
                <p class="sq-card-subtitle">Children in your care celebrating today</p>
            </div>
            <a href="<?= htmlspecialchars($patientsUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">Patients</a>
        </div>
        <?php if ($birthdays !== []): ?>
            <div class="pediatrician-dashboard-reminder-list">
                <?php foreach ($birthdays as $birthday): ?>
                    <?php $patientName = trim((string) ($birthday['patient_name'] ?? 'Patient')); ?>
                    <div class="pediatrician-dashboard-reminder-item">
                        <div class="pediatrician-dashboard-reminder-avatar is-birthday" aria-hidden="true">
                            <i class="bi bi-cake2"></i>
                        </div>
                        <div class="pediatrician-dashboard-reminder-copy">
                            <strong><?= htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <span>Turning <?= (int) ($birthday['age_years'] ?? 0) ?> today &middot; <?= htmlspecialchars((string) ($birthday['birthday_label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <span class="pediatrician-dashboard-reminder-badge">&#127881;</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pediatrician-dashboard-empty">
                <i class="bi bi-cake2" aria-hidden="true"></i>
                <strong>No birthdays today</strong>
                <span>Celebrations among your patients will be highlighted here.</span>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Needs Attention</h3>
                <p class="sq-card-subtitle">Items waiting to be closed out</p>
            </div>
            <?php if ($pediatricianShowBilling): ?>
            <a href="<?= htmlspecialchars($billingUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">Billing</a>
            <?php endif; ?>
        </div>
        <div class="pediatrician-dashboard-attention-list">
            <?php foreach ($attentionItems as $attentionItem): ?>
                <?php
                $attentionValue = (int) $attentionItem['value'];
                $attentionClass = $attentionValue > 0 ? (string) $attentionItem['tone'] : 'is-clear';
                ?>
                <a class="pediatrician-dashboard-attention-item <?= $attentionClass ?>" href="<?= htmlspecialchars((string) $attentionItem['url'], ENT_QUOTES, 'UTF-8') ?>">
                    <span class="pediatrician-dashboard-attention-icon" aria-hidden="true"><i class="bi <?= htmlspecialchars((string) $attentionItem['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
                    <span class="pediatrician-dashboard-attention-label"><?= htmlspecialchars((string) $attentionItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="pediatrician-dashboard-attention-value"><?= number_format($attentionValue) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </article>
</section>
