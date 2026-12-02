<?php

$clinicKpiGroups = $clinicKpiGroups ?? require __DIR__ . '/clinicOperationsKpi.php';
$clinicKpiSummary = $clinicKpiSummary ?? [];
$clinicKpiUnavailable = $clinicKpiUnavailable ?? false;

$clinicHiddenKpiGroups = $clinicHiddenKpiGroups ?? [
    'Patient Charts &amp; Clinical Records',
    'Clinical Safety Alerts',
    'Registry Upkeep &amp; Reminders',
];
$clinicKpiGroups = array_values(array_filter(
    $clinicKpiGroups,
    static fn (array $group): bool => !in_array((string) $group[0], $clinicHiddenKpiGroups, true)
));

$clinicAlertKeys = [
    'abnormalVitalsToday', 'abnormalVitalsTotal', 'growthMissing',
    'immunizationLotsExpiring', 'immunizationLotsMissingExpiry', 'screeningFollowUps',
    'noShowRatePct', 'boardPending', 'missingPhilhealthNo', 'missingPatientContact',
    'patientsWithoutAccount', 'patientsWithoutGuardian', 'nextVisitsOverdue',
    'licensesExpired', 'licensesExpiringSoon', 'outstandingBalance', 'openInvoiceCount', 'pendingPaymentCount',
];

$clinicPositiveKeys = ['registryCompletenessPct', 'completionRatePct', 'slotUtilizationPct'];

foreach ($clinicKpiGroups as [$clinicGroupTitle, $clinicGroupMetrics]):
    ?>
    <h2 class="staff-dashboard-group-title"><?= $clinicGroupTitle ?></h2>
    <section class="kpi-ui" aria-label="<?= htmlspecialchars(str_replace('&amp;', '&', $clinicGroupTitle), ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach ($clinicGroupMetrics as [$clinicLabel, $clinicKey, $clinicIcon, $clinicDescription, $clinicFormat]): ?>
            <?php
            $clinicRaw = $clinicKpiSummary[$clinicKey] ?? 0;
            $clinicNumber = (float) $clinicRaw;

            if ($clinicFormat === 'peso') {
                $clinicDisplay = '&#8369;' . number_format($clinicNumber, 2);
            } elseif ($clinicFormat === 'ticket') {
                $clinicDisplay = '#' . sprintf('%02d', (int) $clinicNumber);
            } elseif ($clinicFormat === 'percent') {
                $clinicDisplay = number_format($clinicNumber, 1) . '%';
            } elseif ($clinicFormat === 'minutes') {
                $clinicDisplay = number_format($clinicNumber, $clinicNumber >= 100 ? 0 : 1) . ' min';
            } elseif ($clinicFormat === 'hours') {
                $clinicDisplay = number_format($clinicNumber, 1) . ' hrs';
            } elseif ($clinicFormat === 'yesno') {
                $clinicDisplay = $clinicNumber > 0 ? 'Open' : 'Closed';
            } else {
                $clinicDisplay = number_format((int) $clinicNumber);
            }

            $clinicColor = '';
            if (in_array($clinicKey, $clinicAlertKeys, true) && $clinicNumber > 0) {
                $clinicColor = '#dc2626';
            } elseif (in_array($clinicKey, ['collectedToday', 'collectedThisMonth', 'collectedAllTime', 'nonCashCollected'], true) && $clinicNumber > 0) {
                $clinicColor = '#16a34a';
            } elseif (in_array($clinicKey, $clinicPositiveKeys, true) && $clinicNumber >= 75) {
                $clinicColor = '#16a34a';
            }

            $clinicStyle = $clinicColor !== '' ? 'color:' . $clinicColor . ';' : '';
            $clinicIconStyle = $clinicColor !== ''
                ? 'background:#f8fafc;color:' . $clinicColor . ';border-color:#e2e8f0;'
                : '';
            ?>
            <article class="kpi-element">
                <div class="kpi-element-top">
                    <span class="kpi-element-label"><?= htmlspecialchars($clinicLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="kpi-element-icon" aria-hidden="true" style="<?= $clinicIconStyle ?>">
                        <i class="bi <?= htmlspecialchars($clinicIcon, ENT_QUOTES, 'UTF-8') ?>"></i>
                    </span>
                </div>
                <div class="kpi-element-number" style="<?= $clinicStyle ?>">
                    <?= $clinicKpiUnavailable ? '—' : $clinicDisplay ?>
                </div>
                <div class="kpi-element-sub"><?= htmlspecialchars($clinicDescription, ENT_QUOTES, 'UTF-8') ?></div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
