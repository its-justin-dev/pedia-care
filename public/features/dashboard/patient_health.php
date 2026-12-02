<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$esc = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$latestVitals = is_array($latestVitals ?? null) ? $latestVitals : null;
$vitalsHistory = $vitalsHistory ?? [];
$immunizations = $immunizations ?? [];
$activePrescriptions = $activePrescriptions ?? [];
$prescriptions = $prescriptions ?? [];
$growthLabels = $growthLabels ?? [];
$hasGrowthData = $hasGrowthData ?? false;

$vitalTiles = [
    ['Weight', $latestVitals['weight_kg'] ?? null, 'kg', 'bi-boxes', 2],
    ['Height', $latestVitals['height_cm'] ?? null, 'cm', 'bi-ruler', 1],
    ['Head Circumference', $latestVitals['head_circumference_cm'] ?? null, 'cm', 'bi-person', 1],
    ['Temperature', $latestVitals['temperature_c'] ?? null, '°C', 'bi-thermometer-half', 1],
    ['Pulse Rate', $latestVitals['pulse_rate_bpm'] ?? null, 'bpm', 'bi-heartbeat', 0],
    ['Respiratory Rate', $latestVitals['respiratory_rate_per_min'] ?? null, '/min', 'bi-wind', 0],
    ['Blood Pressure', (isset($latestVitals['systolic_bp_mmhg']) && $latestVitals['systolic_bp_mmhg'] !== null)
        ? ($latestVitals['systolic_bp_mmhg'] . '/' . (int) ($latestVitals['diastolic_bp_mmhg'] ?? 0)) : null, 'mmHg', 'bi-activity', null],
    ['Oxygen Saturation', $latestVitals['oxygen_saturation_pct'] ?? null, '%', 'bi-droplet', 1],
];

$nextCheckupTarget = null;
foreach ($immunizations as $dose) {
    if (!empty($dose['administered_date'])) {
        $nextCheckupTarget = $dose['administered_date'];
    }
}
?>
<section class="pat-health-grid" aria-label="Health record summary">

    <article class="sq-card pat-care-card pat-health-vitals">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i> Latest Vitals &amp; Growth</h3>
                <p class="sq-card-subtitle">
                    <?= $latestVitals !== null
                        ? 'Recorded ' . $esc(!empty($latestVitals['measured_at']) ? date('M j, Y \a\t g:i A', strtotime((string) $latestVitals['measured_at'])) : 'recently')
                        : 'No measurements recorded yet' ?>
                </p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-journal-medical" aria-hidden="true"></i> <?= count($vitalsHistory) ?> set(s)</span>
        </div>
        <div class="sq-card-body">
            <?php if ($latestVitals !== null): ?>
                <div class="pat-vital-tiles">
                    <?php foreach ($vitalTiles as [$label, $value, $unit, $icon, $decimals]): ?>
                        <div class="pat-vital-tile">
                            <span class="pat-vital-tile-label"><i class="bi <?= $esc($icon) ?>" aria-hidden="true"></i> <?= $esc($label) ?></span>
                            <strong class="pat-vital-tile-value">
                                <?php if ($value === null || $value === ''): ?>
                                    —
                                <?php elseif ($decimals === null): ?>
                                    <?= $esc($value) ?>
                                <?php else: ?>
                                    <?= number_format((float) $value, (int) $decimals) ?>
                                <?php endif; ?>
                            </strong>
                            <small><?= $value === null || $value === '' ? 'Not recorded' : $esc($unit) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($latestVitals['notes'])): ?>
                    <p class="pat-care-note"><i class="bi bi-chat-left-text" aria-hidden="true"></i> <?= $esc($latestVitals['notes']) ?></p>
                <?php endif; ?>
            <?php else: ?>
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-rulers" aria-hidden="true"></i></span>
                    <strong>No vitals recorded yet</strong>
                    <span>Weight, height and other measurements appear here after a consultation.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card pat-care-card pat-health-growth">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Growth Trend</h3>
                <p class="sq-card-subtitle">Weight and height recorded at each visit</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-rulers" aria-hidden="true"></i> <?= count($growthLabels) ?> measurement(s)</span>
        </div>
        <div class="sq-card-body">
            <?php if (!empty($hasGrowthData)): ?>
                <div id="patientGrowthChart" style="min-height: 260px;"></div>
            <?php else: ?>
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-graph-up" aria-hidden="true"></i></span>
                    <strong>Not enough measurements to plot</strong>
                    <span>Growth tracking needs at least one recorded weight or height from a consultation.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card pat-care-card">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-shield-plus" aria-hidden="true"></i> Immunization Record</h3>
                <p class="sq-card-subtitle">Vaccine doses administered at this clinic</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-check2-circle" aria-hidden="true"></i> <?= count($immunizations) ?> dose(s)</span>
        </div>
        <?php if ($immunizations !== []): ?>
            <div class="pat-immunization-scroll">
                <table class="pat-care-table table-ui">
                    <thead>
                        <tr><th>Vaccine</th><th>Dose</th><th>Given</th><th>Site</th><th>Lot / Expiry</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($immunizations, 0, 8) as $dose): ?>
                            <tr>
                                <td><strong><?= $esc($dose['vaccine_name'] ?? 'Vaccine') ?></strong>
                                    <?php if (!empty($dose['reaction_notes'])): ?>
                                        <small class="pat-care-warn"><?= $esc($dose['reaction_notes']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $esc($dose['dose_number'] ?? '—') ?></td>
                                <td><?= !empty($dose['administered_date']) ? $esc(date('M j, Y', strtotime((string) $dose['administered_date']))) : '—' ?></td>
                                <td><?= $esc($dose['injection_site'] ?? '—') ?></td>
                                <td><?= $esc($dose['lot_number'] ?? '—') ?>
                                    <?= !empty($dose['expiration_date']) ? '<br><small>Exp ' . $esc(date('M Y', strtotime((string) $dose['expiration_date']))) . '</small>' : '' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($immunizations) > 8): ?>
                <p class="pat-care-foot">Showing 8 of <?= count($immunizations) ?> recorded doses.</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="sq-card-body">
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-shield-plus" aria-hidden="true"></i></span>
                    <strong>No vaccinations recorded yet</strong>
                    <span>Ask your pediatrician which vaccines are due at the next well-child visit.</span>
                </div>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card pat-care-card">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-file-medical" aria-hidden="true"></i> Prescriptions</h3>
                <p class="sq-card-subtitle"><?= count($activePrescriptions) ?> active of <?= count($prescriptions) ?> issued</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/patient/medical_record'), ENT_QUOTES, 'UTF-8') ?>">Full record</a>
        </div>
        <?php if ($prescriptions !== []): ?>
            <div class="pat-care-list">
                <?php foreach (array_slice($prescriptions, 0, 5) as $rx): ?>
                    <?php $rxStatus = (string) ($rx['status'] ?? 'Active'); ?>
                    <div class="pat-care-item">
                        <span class="pat-care-item-icon <?= $rxStatus === 'Active' ? 'is-active' : '' ?>" aria-hidden="true">
                            <i class="bi bi-capsule"></i>
                        </span>
                        <div class="pat-care-item-copy">
                            <strong><?= $esc($rx['medication_name'] ?? 'Medication') ?>
                                <?= !empty($rx['preparation_type']) ? $esc(' — ' . $rx['preparation_type']) : '' ?></strong>
                            <span>
                                <?= !empty($rx['calculated_dose_ml']) ? $esc(rtrim(rtrim(number_format((float) $rx['calculated_dose_ml'], 2), '0'), '.')) . ' ml' : '' ?>
                                <?= !empty($rx['calculated_dose_mg']) ? ($rx['calculated_dose_ml'] ? ' · ' : '') . $esc(rtrim(rtrim(number_format((float) $rx['calculated_dose_mg'], 1), '0'), '.')) . ' mg' : '' ?>
                            </span>
                            <?php if (!empty($rx['indication'])): ?>
                                <small>For: <?= $esc($rx['indication']) ?></small>
                            <?php endif; ?>
                            <?php if (!empty($rx['instructions'])): ?>
                                <small><?= $esc($rx['instructions']) ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="pat-care-item-side">
                            <span class="staff-dashboard-status is-<?= $esc(strtolower(str_replace(' ', '-', $rxStatus))) ?>"><?= $esc($rxStatus) ?></span>
                            <time><?= !empty($rx['prescribed_at']) ? $esc(date('M j, Y', strtotime((string) $rx['prescribed_at']))) : '' ?></time>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($prescriptions) > 5): ?>
                <p class="pat-care-foot">Showing 5 of <?= count($prescriptions) ?> prescriptions.</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="sq-card-body">
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-capsule" aria-hidden="true"></i></span>
                    <strong>No prescriptions issued</strong>
                    <span>Doctor-prescribed medicines and dosage details will appear here.</span>
                </div>
            </div>
        <?php endif; ?>
    </article>
</section>
