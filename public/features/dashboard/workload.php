<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$todayAppointments = $todayAppointments ?? [];
$todayQueue = $todayQueue ?? [];
$appointmentsUrl = Router::url(($dashboardBasePath ?? '/pediatrician') . '/appointment');
$scheduleUrl = Router::url(($dashboardBasePath ?? '/pediatrician') . '/schedule');
?>
<section class="pediatrician-dashboard-workload" aria-label="Today's clinic workload">
    <article class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Today's Appointments</h3>
                <p class="sq-card-subtitle">Scheduled visits ordered by appointment time</p>
            </div>
            <a href="<?= htmlspecialchars($appointmentsUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">All appointments</a>
        </div>
        <?php if ($todayAppointments !== []): ?>
            <div class="sq-appointment-list">
                <?php foreach ($todayAppointments as $appointment): ?>
                    <?php
                    $patientName = trim((string) ($appointment['patient_name'] ?? 'Patient'));
                    $photo = trim((string) ($appointment['photo'] ?? ''));
                    $photoPath = $photo !== '' ? dirname(__DIR__, 3) . '/' . ltrim($photo, '/') : '';
                    ?>
                    <div class="sq-appointment-item">
                        <?php if ($photo !== '' && is_file($photoPath)): ?>
                            <img class="sq-appointment-avatar-img" src="<?= htmlspecialchars(Router::url('/' . ltrim($photo, '/')), ENT_QUOTES, 'UTF-8') ?>" alt="">
                        <?php else: ?>
                            <div class="sq-appointment-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($patientName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <div class="sq-appointment-info">
                            <div class="sq-appointment-name"><?= htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="sq-appointment-type">
                                <?= htmlspecialchars((string) ($appointment['service_name'] ?? 'Consultation'), ENT_QUOTES, 'UTF-8') ?>
                                <?php if (isset($appointment['patient_age']) && $appointment['patient_age'] !== null): ?>
                                    <span aria-hidden="true"> · </span><?= (int) $appointment['patient_age'] ?> yrs
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="sq-appointment-time">
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            <?= htmlspecialchars(date('g:i A', strtotime((string) $appointment['start_time'])), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pediatrician-dashboard-empty">
                <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                <strong>No appointments scheduled for today</strong>
                <span>Your schedule is clear for the rest of the day.</span>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Live Patient Queue</h3>
                <p class="sq-card-subtitle">Patients waiting or currently being seen</p>
            </div>
            <a href="<?= htmlspecialchars($scheduleUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">Schedule &amp; queue</a>
        </div>
        <?php if ($todayQueue !== []): ?>
            <div class="pediatrician-dashboard-queue">
                <?php foreach ($todayQueue as $queueItem): ?>
                    <?php
                    $patientName = trim((string) ($queueItem['patient_name'] ?? 'Patient'));
                    $queueStatus = (string) ($queueItem['queue_status'] ?? 'Waiting');
                    $statusClass = $queueStatus === 'In Progress' ? 'is-in-progress' : 'is-waiting';
                    ?>
                    <div class="pediatrician-dashboard-queue-item">
                        <span class="pediatrician-dashboard-queue-number">#<?= sprintf('%02d', (int) ($queueItem['queue_number'] ?? 0)) ?></span>
                        <div class="pediatrician-dashboard-queue-copy">
                            <strong><?= htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars((string) ($queueItem['service_name'] ?? 'Consultation'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <span class="pediatrician-dashboard-queue-status <?= $statusClass ?>">
                            <?= htmlspecialchars($queueStatus, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pediatrician-dashboard-empty">
                <i class="bi bi-people" aria-hidden="true"></i>
                <strong>No active patients in the queue</strong>
                <span>Waiting and in-consultation entries will appear here.</span>
            </div>
        <?php endif; ?>
    </article>
</section>
