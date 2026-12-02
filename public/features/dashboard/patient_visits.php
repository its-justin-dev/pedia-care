<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$esc = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$appointments = $appointments ?? [];
$checkups = $checkups ?? [];
$payments = $payments ?? [];
$upcomingAppointments = $upcomingAppointments ?? [];
$transactions = $transactions ?? [];

$activity = [];
foreach ($appointments as $apt) {
    $when = (string) ($apt['created_at'] ?? $apt['appointment_date'] ?? '');
    if ($when === '') {
        continue;
    }
    $status = (string) ($apt['status'] ?? 'Scheduled');
    $activity[] = [
        'when' => $when,
        'icon' => $status === 'Completed' ? 'bi-check2-circle' : ($status === 'Cancelled' ? 'bi-calendar-x' : 'bi-calendar2-check'),
        'title' => ucfirst($status) . ' visit — ' . ($apt['service_name'] ?? 'Consultation'),
        'detail' => (string) ($apt['doctor_name'] ?? '') !== ''
            ? 'with ' . $apt['doctor_name'] . ' · ' . date('M j, Y', strtotime((string) ($apt['appointment_date'] ?? $when)))
            : date('M j, Y', strtotime((string) ($apt['appointment_date'] ?? $when))),
    ];
}
foreach ($checkups as $checkup) {
    $when = (string) ($checkup['checkup_date'] ?? '');
    if ($when === '') {
        continue;
    }
    $activity[] = [
        'when' => $when . ' 00:00:00',
        'icon' => 'bi-clipboard2-pulse',
        'title' => 'Clinical encounter recorded',
        'detail' => ($checkup['service_name'] ?? 'Well-child visit')
            . (trim((string) ($checkup['pediatrician_name'] ?? '')) !== '' ? ' · Dr. ' . $checkup['pediatrician_name'] : ''),
    ];
}
foreach ($payments as $payment) {
    $when = (string) ($payment['payment_date'] ?? '');
    if ($when === '') {
        continue;
    }
    $activity[] = [
        'when' => $when,
        'icon' => 'bi-cash-stack',
        'title' => 'Payment ' . strtolower((string) ($payment['payment_status'] ?? 'posted')),
        'detail' => \PediaCare\Configs\EnvHelper::currency() . number_format((float) ($payment['amount_paid'] ?? 0), 2)
            . (!empty($payment['receipt_number']) ? ' · Receipt ' . $payment['receipt_number'] : ''),
    ];
}
foreach ($transactions as $invoice) {
    $when = (string) ($invoice['transaction_date'] ?? '');
    if ($when === '') {
        continue;
    }
    $activity[] = [
        'when' => $when . ' 00:00:01',
        'icon' => 'bi-receipt',
        'title' => 'Statement ' . strtolower((string) ($invoice['transaction_status'] ?? 'issued')),
        'detail' => ($invoice['invoice_number'] ?? 'Invoice') . ' · ' . \PediaCare\Configs\EnvHelper::currency() . number_format((float) ($invoice['total_amount'] ?? 0), 2),
    ];
}
usort($activity, static fn (array $left, array $right): int => strcmp($right['when'], $left['when']));
$recentActivity = array_slice($activity, 0, 7);

$shortcuts = [
    ['/patient/appointment#book', 'bi-calendar-plus-fill', 'Book a Visit', 'Reserve a slot with your pediatrician'],
    ['/patient/queue', 'bi-list-ol', 'Live Queue', 'Track today’s ticket order'],
    ['/patient/medical_record', 'bi-file-earmark-medical', 'Health Records', 'Encounters, vitals, prescriptions'],
    ['/patient/billing', 'bi-receipt-cutoff', 'Billing & Receipts', 'Statements and official receipts'],
    ['/patient/profile', 'bi-person-gear', 'Child Profile', 'Guardian and account details'],
    ['/logout', 'bi-box-arrow-right', 'Sign Out', 'End this portal session'],
];
?>
<section class="pat-visits-row" aria-label="Visits and account activity">

    <article class="sq-card pat-care-card">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-calendar2-week" aria-hidden="true"></i> Upcoming Appointments</h3>
                <p class="sq-card-subtitle">Confirmed visits from today onward</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/patient/appointments'), ENT_QUOTES, 'UTF-8') ?>">All appointments</a>
        </div>
        <?php if ($upcomingAppointments !== []): ?>
            <div class="pat-care-list">
                <?php foreach (array_slice($upcomingAppointments, 0, 4) as $apt): ?>
                    <?php
                    $aptDate = strtotime((string) ($apt['appointment_date'] ?? ''));
                    $aptTime = strtotime((string) ($apt['appointment_time'] ?? ''));
                    $daysAway = $aptDate !== false
                        ? (int) floor(($aptDate - strtotime(date('Y-m-d'))) / 86400)
                        : 0;
                    ?>
                    <div class="pat-care-item">
                        <div class="pat-visit-date" aria-hidden="true">
                            <strong><?= $aptDate !== false ? $esc(date('d', $aptDate)) : '—' ?></strong>
                            <span><?= $aptDate !== false ? $esc(strtoupper(date('M', $aptDate))) : '' ?></span>
                        </div>
                        <div class="pat-care-item-copy">
                            <strong><?= $esc($apt['service_name'] ?? 'Consultation') ?></strong>
                            <span>
                                <?= $aptTime !== false ? $esc(date('g:i A', $aptTime)) : '—' ?>
                                · Dr. <?= $esc($apt['doctor_name'] ?? 'Assign at check-in') ?>
                            </span>
                            <small><?= $esc($apt['booking_type'] ?? 'Online') ?> booking
                                <?= $daysAway === 0 ? ' · Today' : ($daysAway < 0 ? '' : ' · in ' . $daysAway . ' day(s)') ?></small>
                        </div>
                        <div class="pat-care-item-side">
                            <?php $aptQueueStatus = trim((string) ($apt['queue_status'] ?? '')); ?>
                            <span class="staff-dashboard-status is-<?= $esc(strtolower(str_replace(' ', '-', $aptQueueStatus !== '' ? $aptQueueStatus : (string) ($apt['status'] ?? 'Scheduled')))) ?>">
                                <?= $esc($aptQueueStatus !== '' ? $aptQueueStatus : (string) ($apt['status'] ?? 'Scheduled')) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($upcomingAppointments) > 4): ?>
                <p class="pat-care-foot">Showing 4 of <?= count($upcomingAppointments) ?> upcoming visits.</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="sq-card-body">
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-calendar-x" aria-hidden="true"></i></span>
                    <strong>No upcoming appointments</strong>
                    <span>Book a well-child check-up, vaccination, or consultation to keep growth tracking on schedule.</span>
                    <a class="usr-btn-primary pat-queue-empty-btn" href="<?= htmlspecialchars(Router::url('/patient/appointment#book'), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-calendar-plus-fill" aria-hidden="true"></i><span>Book Appointment</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card pat-care-card">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-activity" aria-hidden="true"></i> Recent Record Activity</h3>
                <p class="sq-card-subtitle">Latest bookings, encounters, statements and payments</p>
            </div>
        </div>
        <?php if ($recentActivity !== []): ?>
            <div class="pediatrician-dashboard-recent-list">
                <?php foreach ($recentActivity as $entry): ?>
                    <div class="pediatrician-dashboard-recent-item">
                        <span class="pediatrician-dashboard-recent-icon" aria-hidden="true"><i class="bi <?= $esc($entry['icon']) ?>"></i></span>
                        <div class="pediatrician-dashboard-recent-copy">
                            <strong><?= $esc($entry['title']) ?></strong>
                            <span><?= $esc($entry['detail']) ?></span>
                        </div>
                        <time><?= $esc(date('M j, Y', strtotime($entry['when']))) ?></time>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sq-card-body">
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
                    <strong>No activity yet</strong>
                    <span>Bookings, encounters and payments on this child’s record will be listed here.</span>
                </div>
            </div>
        <?php endif; ?>
    </article>
</section>

<nav class="staff-dashboard-shortcuts pat-care-shortcuts" aria-label="Portal shortcuts">
    <?php foreach ($shortcuts as [$path, $icon, $label, $description]): ?>
        <a href="<?= htmlspecialchars(Router::url($path), ENT_QUOTES, 'UTF-8') ?>">
            <i class="bi <?= $esc($icon) ?>" aria-hidden="true"></i>
            <span><strong><?= $esc($label) ?></strong><small><?= $esc($description) ?></small></span>
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
        </a>
    <?php endforeach; ?>
</nav>
