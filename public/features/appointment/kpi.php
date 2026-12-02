<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient'):
?>
<div class="kpi-ui">
    <div class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Total Bookings</span>
            <div class="kpi-element-icon">
                <i class="bi bi-calendar2-range"></i>
            </div>
        </div>
        <div class="kpi-element-number" id="appointmentKpiTotal">—</div>
        <div class="kpi-element-sub">All consultation records</div>
    </div>

    <div class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Upcoming / Scheduled</span>
            <div class="kpi-element-icon">
                <i class="bi bi-calendar-check"></i>
            </div>
        </div>
        <div class="kpi-element-number" id="appointmentKpiUpcoming">—</div>
        <div class="kpi-element-sub">Active visits reserved</div>
    </div>

    <div class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Completed Consultations</span>
            <div class="kpi-element-icon">
                <i class="bi bi-check2-circle"></i>
            </div>
        </div>
        <div class="kpi-element-number" id="appointmentKpiCompleted">—</div>
        <div class="kpi-element-sub">Examined by pediatrician</div>
    </div>

    <div class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Cancelled / Missed</span>
            <div class="kpi-element-icon">
                <i class="bi bi-x-circle"></i>
            </div>
        </div>
        <div class="kpi-element-number" id="appointmentKpiCancelledMissed">—</div>
        <div class="kpi-element-sub" id="appointmentKpiCancelledMissedSub">— Cancelled &bull; — Missed</div>
    </div>
</div>
<?php elseif ($role === 'pediatrician'): ?>
<section class="kpi-ui" aria-label="Appointment totals">
    <?php foreach ([
        ['label' => 'Scheduled', 'status' => 'Scheduled', 'icon' => 'bi-calendar-check', 'sub' => 'Booked and upcoming'],
        ['label' => 'Completed', 'status' => 'Completed', 'icon' => 'bi-check2-circle', 'sub' => 'Consultation finished'],
        ['label' => 'Cancelled', 'status' => 'Cancelled', 'icon' => 'bi-x-circle', 'sub' => 'Called off before visit'],
        ['label' => 'Missed', 'status' => 'Missed', 'icon' => 'bi-calendar-x', 'sub' => 'Did not show up'],
    ] as $metric): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= $metric['label'] ?></span>
                <span class="kpi-element-icon"><i class="bi <?= $metric['icon'] ?>" aria-hidden="true"></i></span>
            </div>
            <div class="kpi-element-number" id="appointmentKpi<?= htmlspecialchars($metric['status'], ENT_QUOTES, 'UTF-8') ?>">—</div>
            <div class="kpi-element-sub"><?= htmlspecialchars($metric['sub'], ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>
<?php else:  ?>
<section class="kpi-ui" aria-label="Appointment totals">
    <?php foreach ([
        ['label' => 'Scheduled', 'status' => 'Scheduled', 'icon' => 'bi-calendar-check', 'sub' => 'Booked and upcoming'],
        ['label' => 'Arrived', 'status' => 'Arrived', 'icon' => 'bi-person-check', 'sub' => 'Checked in at the clinic'],
        ['label' => 'Completed', 'status' => 'Completed', 'icon' => 'bi-check2-circle', 'sub' => 'Consultation finished'],
        ['label' => 'Cancelled', 'status' => 'Cancelled', 'icon' => 'bi-x-circle', 'sub' => 'Called off before visit'],
        ['label' => 'Missed', 'status' => 'Missed', 'icon' => 'bi-calendar-x', 'sub' => 'Did not show up'],
    ] as $metric): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= $metric['label'] ?></span>
                <span class="kpi-element-icon"><i class="bi <?= $metric['icon'] ?>" aria-hidden="true"></i></span>
            </div>
            <div class="kpi-element-number" id="appointmentKpi<?= htmlspecialchars($metric['status'], ENT_QUOTES, 'UTF-8') ?>">—</div>
            <div class="kpi-element-sub"><?= htmlspecialchars($metric['sub'], ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>
