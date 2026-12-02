<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$clinic = $appConfig['clinic'] ?? [];
$hours = $clinic['operating_hours_parsed'] ?? [];
$hWeekdays = $hours['weekdays'] ?? ['days' => 'Monday - Friday', 'time' => ''];
$hSaturday = $hours['saturday'] ?? ['days' => 'Saturday', 'time' => ''];
$hSunday   = $hours['sunday'] ?? ['days' => 'Sunday', 'time' => 'Closed'];
$e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<section id="schedule" class="schedule-section">
    <div class="container">
        <h2 class="section-title">Weekly Clinic Schedule &amp; Hours</h2>
        <p class="section-subtitle">
            Reliable operating hours with dedicated time windows for scheduled appointments and orderly outpatient queueing.
        </p>

        <div class="schedule-grid">
            <div class="sq-sched-card highlight">
                <div class="sq-sched-header">
                    <span class="sq-sched-day"><?= $e($hWeekdays['days']) ?></span>
                    <span class="sq-sched-badge">Regular Care</span>
                </div>
                <div class="sq-sched-body">
                    <div class="sq-time-display">
                        <i class="bi bi-clock"></i>
                        <div class="sq-time-details">
                            <span class="sq-time-label">Operating Hours</span>
                            <span class="sq-time-value"><?= $e($hWeekdays['time']) ?></span>
                        </div>
                    </div>
                    <ul class="sq-sched-features">
                        <li><i class="bi bi-check2"></i> Scheduled morning check-ups</li>
                        <li><i class="bi bi-check2"></i> Routine developmental monitoring</li>
                        <li><i class="bi bi-check2"></i> Outpatient queue ticketing</li>
                    </ul>
                    <div class="sq-sched-footer">
                        <a href="<?= \PediaCare\Core\Router::url('/signin') ?>" class="btn btn-primary">Book Consultation</a>
                    </div>
                </div>
            </div>

            <div class="sq-sched-card">
                <div class="sq-sched-header">
                    <span class="sq-sched-day"><?= $e($hSaturday['days']) ?></span>
                    <span class="sq-sched-badge">Immunization Desk</span>
                </div>
                <div class="sq-sched-body">
                    <div class="sq-time-display">
                        <i class="bi bi-clock"></i>
                        <div class="sq-time-details">
                            <span class="sq-time-label">Operating Hours</span>
                            <span class="sq-time-value"><?= $e($hSaturday['time']) ?></span>
                        </div>
                    </div>
                    <ul class="sq-sched-features">
                        <li><i class="bi bi-check2"></i> Priority vaccine evaluation series</li>
                        <li><i class="bi bi-check2"></i> Comprehensive follow-up exams</li>
                        <li><i class="bi bi-check2"></i> Front desk record updates</li>
                    </ul>
                    <div class="sq-sched-footer">
                        <a href="<?= \PediaCare\Core\Router::url('/signin') ?>" class="btn btn-outline">Schedule Vaccine</a>
                    </div>
                </div>
            </div>

            <div class="sq-sched-card closed-card">
                <div class="sq-sched-header">
                    <span class="sq-sched-day"><?= $e($hSunday['days']) ?></span>
                    <span class="sq-sched-badge red-badge">Clinic Closed</span>
                </div>
                <div class="sq-sched-body">
                    <div class="sq-time-display closed-time">
                        <i class="bi bi-dash-circle"></i>
                        <div class="sq-time-details">
                            <span class="sq-time-label">Status</span>
                            <span class="sq-time-value text-danger"><?= $e($hSunday['time']) ?></span>
                        </div>
                    </div>
                    <p class="closed-text">
                        Regular outpatient services are offline for weekly facility sterilization and inventory restocking.
                    </p>
                    <div class="emergency-alert">
                        <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;"></i>
                        <span>For critical pediatric emergencies, proceed directly to the nearest hospital ER.</span>
                    </div>
                    <div class="sq-sched-footer">
                        <a href="#contact" class="btn btn-outline">Emergency Contacts</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
