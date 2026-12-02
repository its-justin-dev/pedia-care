<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'pediatrician';
if ($role !== 'pediatrician') {
    return;
}

$statusBreakdown = $statusBreakdown ?? ['labels' => [], 'series' => []];
$ageGroups = $ageGroups ?? ['labels' => [], 'series' => []];
$milestones = $milestones ?? ['labels' => [], 'series' => []];

$hasStatus = array_sum($statusBreakdown['series'] ?? []) > 0;
$hasAges = array_sum($ageGroups['series'] ?? []) > 0;
$hasMilestones = array_sum($milestones['series'] ?? []) > 0;
?>
<section class="pediatrician-dashboard-insights" aria-label="Practice insights">
    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Appointment Outcomes</h3>
                <p class="sq-card-subtitle">Bookings by status over the past twelve months</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-pie-chart" aria-hidden="true"></i> Outcomes</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasStatus): ?>
                <div id="pediatricianStatusChart" aria-label="Appointment status chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-calendar-x" aria-hidden="true"></i>
                    <span>No appointment outcomes recorded in this period.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Patient Age Mix</h3>
                <p class="sq-card-subtitle">Patients in your care grouped by pediatric age band</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-bar-chart" aria-hidden="true"></i> Ages</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasAges): ?>
                <div id="pediatricianAgeChart" aria-label="Patient age distribution chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                    <span>No patients are grouped under your care yet.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Milestone Stages</h3>
                <p class="sq-card-subtitle">Well-child encounters by developmental stage</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-signpost-split" aria-hidden="true"></i> Stages</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasMilestones): ?>
                <div id="pediatricianMilestoneChart" aria-label="Milestone stage distribution chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-stairs" aria-hidden="true"></i>
                    <span>No milestone-stage encounters recorded yet.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>
</section>
