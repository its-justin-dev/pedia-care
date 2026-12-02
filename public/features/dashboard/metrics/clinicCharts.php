<?php

$clinicChartPrefix = $clinicChartPrefix ?? 'staff';
$clinicChartSkip = $clinicChartSkip ?? [];
$clinicChartData = $clinicChartData ?? [];
$clinicChartsUnavailable = $clinicChartsUnavailable ?? false;
$clinicChartCards = [
    ['income', 'Clinic Income', 'Collected payments per month, last six months', 'bi-cash-stack', 'Income trend', 'bi-cash-stack', 'No collected payments are available for this period.'],
    ['activity', 'Patient Flow', 'Appointments and completed encounters per month', 'bi-activity', 'Volume', 'bi-bar-chart-line', 'No appointment activity is available for this period.'],
    ['queue', 'Queue Status Today', 'Front desk tickets by queue outcome', 'bi-people', 'Live queue', 'bi-people', 'No patients have been checked in today.'],
    ['hourly', 'Bookings By Hour', 'Appointment load across the clinic day', 'bi-clock-history', 'Hourly', 'bi-clock-history', 'No bookings are scheduled for today.'],
    ['attendance', 'Visit Outcomes', 'Kept visits, open bookings, no-shows and cancellations', 'bi-check2-all', 'All time', 'bi-clipboard2-x', 'No appointment history is available yet.'],
    ['payments', 'Payment Methods', 'Cash and non-cash collections', 'bi-credit-card', 'Collections', 'bi-credit-card', 'No payment records are available for this period.'],
    ['services', 'Service Mix', 'Bookings by consultation category', 'bi-pie-chart', 'Visit mix', 'bi-pie-chart', 'No service data is available for this period.'],
    ['milestones', 'Milestone Coverage', 'Well-child encounters and vaccine doses per stage', 'bi-syringe', 'Immunization', 'bi-syringe', 'No well-child milestones have been recorded yet.'],
    ['doctors', 'Provider Load Today', 'Booked slots against open capacity per pediatrician', 'bi-person-video3', 'Capacity', 'bi-person-video3', 'No provider schedule is configured for today.'],
    ['sex', 'Patient Sex Split', 'Registry distribution by sex', 'bi-gender-ambiguous', 'Registry', 'bi-gender-ambiguous', 'No patient registry data is available yet.'],
    ['ages', 'Patient Ages', 'Registry distribution across pediatric age groups', 'bi-person-standing', 'Registry', 'bi-person-standing', 'No patient registry data is available yet.'],
    ['gauges', 'Utilization Scorecards', 'Slot usage, completion, chart coverage and registry completeness', 'bi-speedometer2', 'Scorecards', 'bi-speedometer2', 'Utilization metrics need appointment data first.'],
];

$clinicHasData = static function (string $key) use ($clinicChartPrefix, $clinicChartData): bool {
    if ($key === 'gauges') {
        return count(array_filter($clinicChartData['gauges'] ?? [], static fn (array $g): bool => ($g['value'] ?? 0) > 0)) > 0;
    }

    $block = $clinicChartData[$key] ?? [];
    if ($key === 'activity') {
        return array_sum($block['appointments'] ?? []) + array_sum($block['encounters'] ?? []) > 0;
    }
    if ($key === 'milestones') {
        return array_sum($block['encounters'] ?? []) + array_sum($block['doses'] ?? []) > 0;
    }
    if ($key === 'doctors') {
        return array_sum($block['booked'] ?? []) + array_sum($block['open'] ?? []) > 0;
    }
    if ($key === 'sex' || $key === 'ages') {
        return array_sum($block['series'] ?? []) > 0;
    }

    return array_sum($block['series'] ?? []) > 0;
};
?>
<section class="staff-dashboard-analytics" aria-label="Clinic operations analytics">
    <?php foreach ($clinicChartCards as [$chartKey, $chartTitle, $chartSubtitle, $chartIcon, $chartTag, $emptyIcon, $emptyMessage]): ?>
        <?php if (in_array($chartKey, $clinicChartSkip, true)) { continue; } ?>
        <?php $hasChart = !$clinicChartsUnavailable && $clinicHasData($chartKey); ?>
        <article class="sq-card sq-chart-card">
            <div class="sq-card-header">
                <div>
                    <h3><i class="bi <?= htmlspecialchars($chartIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i> <?= htmlspecialchars($chartTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="sq-card-subtitle"><?= htmlspecialchars($chartSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span class="sq-chart-tag"><?= htmlspecialchars($chartTag, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="sq-card-body pediatrician-dashboard-chart-body">
                <?php if ($hasChart): ?>
                    <div id="<?= htmlspecialchars($clinicChartPrefix . ucfirst($chartKey) . 'Chart', ENT_QUOTES, 'UTF-8') ?>"
                         data-chart="<?= htmlspecialchars($chartKey, ENT_QUOTES, 'UTF-8') ?>"
                         aria-label="<?= htmlspecialchars($chartTitle . ' chart', ENT_QUOTES, 'UTF-8') ?>"></div>
                <?php else: ?>
                    <div class="pediatrician-dashboard-empty-chart">
                        <i class="bi <?= htmlspecialchars($emptyIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                        <span><?= $clinicChartsUnavailable ? 'Analytics are temporarily unavailable.' : htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
