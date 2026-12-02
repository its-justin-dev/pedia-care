<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'pediatrician'):
    $recentCheckups = $recentCheckups ?? [];
    $checkupsUrl = Router::url('/pediatrician/medical_record');
?>
<section class="pediatrician-dashboard-activity" aria-label="Recent clinical activity">
    <article class="sq-card">
        <div class="sq-card-header">
            <div>
                <h3>Recent Clinical Encounters</h3>
                <p class="sq-card-subtitle">Latest check-ups recorded by <?= ($userRole ?? '') === 'Administrator' ? 'the clinic' : 'you' ?></p>
            </div>
            <a href="<?= htmlspecialchars($checkupsUrl, ENT_QUOTES, 'UTF-8') ?>" class="sq-see-all">All check-ups</a>
        </div>
        <?php if ($recentCheckups !== []): ?>
            <div class="pediatrician-dashboard-recent-list">
                <?php foreach ($recentCheckups as $checkup): ?>
                    <div class="pediatrician-dashboard-recent-item">
                        <span class="pediatrician-dashboard-recent-icon" aria-hidden="true"><i class="bi bi-clipboard2-pulse"></i></span>
                        <div class="pediatrician-dashboard-recent-copy">
                            <strong><?= htmlspecialchars((string) ($checkup['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars((string) ($checkup['service_name'] ?? 'Clinical check-up'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <time datetime="<?= htmlspecialchars((string) ($checkup['checkup_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(date('M j, Y', strtotime((string) $checkup['checkup_date'])), ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pediatrician-dashboard-empty">
                <i class="bi bi-journal-medical" aria-hidden="true"></i>
                <strong>No clinical encounters recorded yet</strong>
                <span>Completed check-ups will appear here for quick follow-up.</span>
            </div>
        <?php endif; ?>
    </article>
</section>

<?php
elseif ($role === 'staff'):
    $todayAppointments = $todayAppointments ?? [];
    $activeQueue = $activeQueue ?? [];
    $recentReceipts = $recentReceipts ?? [];
    $outstandingInvoices = $outstandingInvoices ?? [];
    $upcomingAppointments = $upcomingAppointments ?? [];
    $recentEncounters = $recentEncounters ?? [];
    $money = static fn ($value): string => \PediaCare\Configs\EnvHelper::currency() . number_format((float) $value, 2);

    $formatVisitTime = static function (?string $time): string {
        $timestamp = strtotime((string) $time);
        return $timestamp !== false ? date('g:i A', $timestamp) : '—';
    };
    $formatVisitDate = static function (?string $date): string {
        $timestamp = strtotime((string) $date);
        if ($timestamp === false) {
            return '—';
        }
        return $timestamp === strtotime('today') ? 'Today' : date('D, M j', $timestamp);
    };
?>
<section class="staff-dashboard-panels" aria-label="Today's clinic worklists">
    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Today’s appointments</h3>
                <p class="sq-card-subtitle">Arrival status and scheduled visit details</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/staff/appointment'), ENT_QUOTES, 'UTF-8') ?>">Appointment desk</a>
        </div>
        <?php if ($todayAppointments === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-calendar2" aria-hidden="true"></i><strong>No appointments today</strong><span>New bookings will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Time</th><th>Patient</th><th>Visit</th><th>Queue</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($todayAppointments, 0, 8) as $appointment): ?>
                        <?php
                        $appointmentStatus = (string) ($appointment['status'] ?? 'Scheduled');
                        $queueStatus = trim((string) ($appointment['queue_status'] ?? ''));
                        $displayStatus = $queueStatus !== '' ? $queueStatus : $appointmentStatus;
                        $statusClass = strtolower(str_replace(' ', '-', $displayStatus));
                        $appointmentTime = strtotime((string) ($appointment['start_time'] ?? ''));
                        ?>
                        <tr>
                            <td class="staff-dashboard-time"><?= $appointmentTime !== false ? htmlspecialchars(date('g:i A', $appointmentTime), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                            <td><strong><?= htmlspecialchars((string) ($appointment['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($appointment['booking_type'] ?? 'Online'), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><?= htmlspecialchars((string) ($appointment['service_name'] ?? 'Pediatric visit'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) ($appointment['queue_number'] ?? 0) > 0 ? 'No. ' . (int) $appointment['queue_number'] : 'Not checked in' ?></td>
                            <td><span class="staff-dashboard-status is-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($todayAppointments) > 8): ?><p class="staff-dashboard-list-foot">Showing 8 of <?= count($todayAppointments) ?> appointments.</p><?php endif; ?>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel">
        <div class="sq-card-header">
            <div>
                <h3>Active patient queue</h3>
                <p class="sq-card-subtitle">Waiting and in-consultation tickets</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/staff/appointment'), ENT_QUOTES, 'UTF-8') ?>">Schedule &amp; queue</a>
        </div>
        <?php if ($activeQueue === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-people" aria-hidden="true"></i><strong>Queue is clear</strong><span>Checked-in patients will appear here.</span></div>
        <?php else: ?>
            <ol class="staff-dashboard-queue">
                <?php foreach (array_slice($activeQueue, 0, 8) as $entry): ?>
                    <?php $queueStatus = (string) ($entry['queue_status'] ?? 'Waiting'); ?>
                    <li>
                        <span class="staff-dashboard-queue-number">No. <?= (int) ($entry['queue_number'] ?? 0) ?></span>
                        <span class="staff-dashboard-queue-patient"><strong><?= htmlspecialchars((string) ($entry['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($entry['service_name'] ?? 'Pediatric visit'), ENT_QUOTES, 'UTF-8') ?><?php if (!empty($entry['doctor_name'])): ?> · Dr. <?= htmlspecialchars((string) $entry['doctor_name'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></small></span>
                        <span class="staff-dashboard-status is-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $queueStatus)), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($queueStatus, ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Next scheduled visits</h3>
                <p class="sq-card-subtitle">Upcoming bookings the desk must prepare</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/staff/schedule'), ENT_QUOTES, 'UTF-8') ?>">Schedule board</a>
        </div>
        <?php if ($upcomingAppointments === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-calendar2-week" aria-hidden="true"></i><strong>Nothing booked ahead</strong><span>Future appointments will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>When</th><th>Patient</th><th>Visit</th><th>Doctor</th></tr></thead>
                    <tbody>
                    <?php foreach ($upcomingAppointments as $visit): ?>
                        <tr>
                            <td class="staff-dashboard-time"><strong><?= htmlspecialchars($formatVisitDate($visit['appointment_date'] ?? null), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($formatVisitTime($visit['start_time'] ?? null), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($visit['booking_type'] ?? 'Online'), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><strong><?= htmlspecialchars((string) ($visit['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars((string) ($visit['service_name'] ?? 'Pediatric visit'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= !empty($visit['doctor_name']) ? 'Dr. ' . htmlspecialchars((string) $visit['doctor_name'], ENT_QUOTES, 'UTF-8') : 'Unassigned' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Cash receipts issued</h3>
                <p class="sq-card-subtitle">Latest completed payments at the desk</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/staff/billing'), ENT_QUOTES, 'UTF-8') ?>">Billing &amp; payments</a>
        </div>
        <?php if ($recentReceipts === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-receipt" aria-hidden="true"></i><strong>No receipts yet</strong><span>Settled payments will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Receipt</th><th>Patient</th><th>Paid</th><th>Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentReceipts as $receipt): ?>
                        <?php $paidAt = strtotime((string) ($receipt['paid_at'] ?? '')); ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($receipt['receipt_number'] ?? 'OR'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($receipt['invoice_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><?= htmlspecialchars((string) ($receipt['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="staff-dashboard-time"><?= $paidAt !== false ? htmlspecialchars(date('M j, g:i A', $paidAt), ENT_QUOTES, 'UTF-8') : '—' ?><small><?= htmlspecialchars((string) ($receipt['payment_method'] ?? 'Cash'), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td class="staff-dashboard-amount"><?= $money((float) ($receipt['amount'] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Invoices to collect</h3>
                <p class="sq-card-subtitle">Issued statements with an outstanding balance</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/staff/billing'), ENT_QUOTES, 'UTF-8') ?>">Billing desk</a>
        </div>
        <?php if ($outstandingInvoices === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i><strong>Everything is settled</strong><span>Invoices with a balance will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Invoice</th><th>Patient</th><th>Billed</th><th>Balance</th></tr></thead>
                    <tbody>
                    <?php foreach ($outstandingInvoices as $invoice): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($invoice['invoice_number'] ?? 'Invoice'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars(date('M j, Y', strtotime((string) ($invoice['created_at'] ?? 'now'))), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><?= htmlspecialchars((string) ($invoice['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $money((float) ($invoice['billed_amount'] ?? 0)) ?></td>
                            <td class="staff-dashboard-amount is-due"><?= $money((float) ($invoice['balance'] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Latest clinical encounters</h3>
                <p class="sq-card-subtitle">Well-child records filed by the doctors</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/staff/medical_record'), ENT_QUOTES, 'UTF-8') ?>">Clinical records</a>
        </div>
        <?php if ($recentEncounters === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-journal-medical" aria-hidden="true"></i><strong>No encounters filed yet</strong><span>Doctor consultations will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Patient</th><th>Visit</th><th>Stage</th><th>Filed</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentEncounters as $encounter): ?>
                        <?php
                        $encounterStatus = (string) ($encounter['status'] ?? 'Draft');
                        $filedAt = strtotime((string) ($encounter['created_at'] ?? ''));
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($encounter['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($encounter['service_name'] ?? 'Well-Child Visit'), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><?= htmlspecialchars((string) ($encounter['milestone_stage'] ?? 'Check-up'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $filedAt !== false ? htmlspecialchars(date('M j', $filedAt), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                            <td><span class="staff-dashboard-status is-<?= htmlspecialchars(strtolower($encounterStatus), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($encounterStatus, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
</section>

<?php
    $clinicSummary = $dashboardSummary ?? [];
    require __DIR__ . '/metrics/clinicWorklists.php';
?>

<nav class="staff-dashboard-shortcuts" aria-label="Clinic workspaces">
    <a href="<?= htmlspecialchars(Router::url('/staff/appointment'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-calendar-check" aria-hidden="true"></i><span><strong>Appointments</strong><small>Check in patients and manage bookings</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a href="<?= htmlspecialchars(Router::url('/staff/patients'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-people" aria-hidden="true"></i><span><strong>Patient Registry</strong><small>Register and review patient charts</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a href="<?= htmlspecialchars(Router::url('/staff/medical_record'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-person-vcard" aria-hidden="true"></i><span><strong>Medical Records</strong><small>Find and update patient records</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a href="<?= htmlspecialchars(Router::url('/staff/billing'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-receipt" aria-hidden="true"></i><span><strong>Billing &amp; Payments</strong><small>Issue invoices and collect payments</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a href="<?= htmlspecialchars(Router::url('/staff/schedule'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-calendar3-week" aria-hidden="true"></i><span><strong>Clinic Schedule</strong><small>Review provider schedules and daily queue</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
</nav>

<?php
elseif ($role === 'administrator'):
    $todayAppointments = $todayAppointments ?? [];
    $activeQueue = $activeQueue ?? [];
    $recentPatients = $recentPatients ?? [];
    $rosterCounts = $rosterCounts ?? [];
    $doctorLoad = $doctorLoad ?? [];
    $recentPayments = $recentPayments ?? [];
    $upcomingVisits = $upcomingVisits ?? [];
    $billingKpi = $billingKpi ?? [];
    $clinicalCounts = $clinicalCounts ?? [];
    $onLeaveDoctors = $onLeaveDoctors ?? 0;
?>
<section class="staff-dashboard-panels" aria-label="Today's clinic worklists">
    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Today’s appointments</h3>
                <p class="sq-card-subtitle">Arrival status and scheduled visit details</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/appointment'), ENT_QUOTES, 'UTF-8') ?>">Appointment desk</a>
        </div>
        <?php if ($todayAppointments === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-calendar2" aria-hidden="true"></i><strong>No appointments today</strong><span>New bookings will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Time</th><th>Patient</th><th>Visit</th><th>Queue</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($todayAppointments, 0, 8) as $appointment): ?>
                        <?php
                        $appointmentStatus = (string) ($appointment['status'] ?? 'Scheduled');
                        $queueStatus = trim((string) ($appointment['queue_status'] ?? ''));
                        $displayStatus = $queueStatus !== '' ? $queueStatus : $appointmentStatus;
                        $statusClass = strtolower(str_replace(' ', '-', $displayStatus));
                        $appointmentTime = strtotime((string) ($appointment['start_time'] ?? ''));
                        ?>
                        <tr>
                            <td class="staff-dashboard-time"><?= $appointmentTime !== false ? htmlspecialchars(date('g:i A', $appointmentTime), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                            <td><strong><?= htmlspecialchars((string) ($appointment['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($appointment['booking_type'] ?? 'Online'), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><?= htmlspecialchars((string) ($appointment['service_name'] ?? 'Pediatric visit'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) ($appointment['queue_number'] ?? 0) > 0 ? 'No. ' . (int) $appointment['queue_number'] : 'Not checked in' ?></td>
                            <td><span class="staff-dashboard-status is-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($todayAppointments) > 8): ?><p class="staff-dashboard-list-foot">Showing 8 of <?= count($todayAppointments) ?> appointments.</p><?php endif; ?>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel">
        <div class="sq-card-header">
            <div>
                <h3>Active patient queue</h3>
                <p class="sq-card-subtitle">Waiting and in-consultation tickets</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/appointment'), ENT_QUOTES, 'UTF-8') ?>">Schedule &amp; queue</a>
        </div>
        <?php if ($activeQueue === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-people" aria-hidden="true"></i><strong>Queue is clear</strong><span>Checked-in patients will appear here.</span></div>
        <?php else: ?>
            <ol class="staff-dashboard-queue">
                <?php foreach (array_slice($activeQueue, 0, 8) as $entry): ?>
                    <?php $queueStatus = (string) ($entry['queue_status'] ?? 'Waiting'); ?>
                    <li>
                        <span class="staff-dashboard-queue-number">No. <?= (int) ($entry['queue_number'] ?? 0) ?></span>
                        <span class="staff-dashboard-queue-patient"><strong><?= htmlspecialchars((string) ($entry['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($entry['service_name'] ?? 'Pediatric visit'), ENT_QUOTES, 'UTF-8') ?><?php if (!empty($entry['doctor_name'])): ?> · Dr. <?= htmlspecialchars((string) $entry['doctor_name'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></small></span>
                        <span class="staff-dashboard-status is-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $queueStatus)), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($queueStatus, ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </article>
</section>

<nav class="staff-dashboard-shortcuts" aria-label="Clinic administration workspaces">
    <a href="<?= htmlspecialchars(Router::url('/admin/appointment'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-calendar-check" aria-hidden="true"></i><span><strong>Appointments</strong><small>Check in patients and manage bookings</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a href="<?= htmlspecialchars(Router::url('/admin/medical_record'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-person-vcard" aria-hidden="true"></i><span><strong>Medical Records</strong><small>Find and update patient records</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a href="<?= htmlspecialchars(Router::url('/admin/billing'), ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-receipt" aria-hidden="true"></i><span><strong>Billing &amp; Invoices</strong><small>Manage invoices and payment settlements</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
</nav>

<section class="staff-dashboard-panels" aria-label="Clinic registry insights">
    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Newest patient registrations</h3>
                <p class="sq-card-subtitle">Latest children added to the patient registry</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/patients'), ENT_QUOTES, 'UTF-8') ?>">Patient registry</a>
        </div>
        <?php if ($recentPatients === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-person-plus" aria-hidden="true"></i><strong>No registrations yet</strong><span>New patients will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Patient</th><th>Age</th><th>Sex</th><th>Registered</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($recentPatients, 0, 5) as $patient): ?>
                        <?php $registeredAt = strtotime((string) ($patient['created_at'] ?? '')); ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($patient['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= isset($patient['age']) && $patient['age'] !== null ? number_format((float) $patient['age']) . ' yrs' : '—' ?></td>
                            <td><?= htmlspecialchars(ucfirst(strtolower((string) ($patient['sex'] ?? '—'))), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="staff-dashboard-time"><?= $registeredAt !== false ? htmlspecialchars(date('M j, Y', $registeredAt), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>System users</h3>
                <p class="sq-card-subtitle">Active accounts by role</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/users'), ENT_QUOTES, 'UTF-8') ?>">Manage users</a>
        </div>
        <div class="staff-dashboard-list-wrap">
            <table class="staff-dashboard-table">
                <thead><tr><th>Role</th><th>Active accounts</th></tr></thead>
                <tbody>
                <?php foreach ([
                    ['Patients', 'bi-person-standing', $rosterCounts['Patient'] ?? 0],
                    ['Guardians', 'bi-people', $rosterCounts['Guardian'] ?? 0],
                    ['Pediatricians', 'bi-bandaid', $rosterCounts['Pediatrician'] ?? 0],
                    ['Staff', 'bi-journal-text', $rosterCounts['Staff'] ?? 0],
                    ['Administrators', 'bi-shield-lock', $rosterCounts['Administrator'] ?? 0],
                ] as [$roleLabel, $roleIcon, $roleCount]): ?>
                    <tr>
                        <td><strong><i class="bi <?= htmlspecialchars($roleIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i> <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td class="staff-dashboard-time"><?= number_format((int) $roleCount) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<section class="staff-dashboard-panels" aria-label="Clinic team and payments">
    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Pediatrician roster today</h3>
                <p class="sq-card-subtitle">Assignments and queue load per doctor</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/users'), ENT_QUOTES, 'UTF-8') ?>">Manage doctors</a>
        </div>
        <?php if ($doctorLoad === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-person-badge" aria-hidden="true"></i><strong>No pediatricians yet</strong><span>Add doctor profiles to see workload.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Doctor</th><th>Today</th><th>Waiting</th><th>In consult</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($doctorLoad as $doctor): ?>
                        <?php $doctorStatus = (string) ($doctor['status'] ?? 'Active'); ?>
                        <tr>
                            <td><strong>Dr. <?= htmlspecialchars((string) ($doctor['doctor_name'] ?? 'Doctor'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($doctor['specialty'] ?? 'General pediatrics'), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td class="staff-dashboard-time"><?= number_format((int) ($doctor['appointment_count'] ?? 0)) ?></td>
                            <td><?= number_format((int) ($doctor['waiting_count'] ?? 0)) ?></td>
                            <td><?= number_format((int) ($doctor['in_progress_count'] ?? 0)) ?></td>
                            <td><span class="staff-dashboard-status is-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $doctorStatus)), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($doctorStatus, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Recent payments</h3>
                <p class="sq-card-subtitle">Latest settled transactions at the clinic</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/billing'), ENT_QUOTES, 'UTF-8') ?>">All payments</a>
        </div>
        <?php if ($recentPayments === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-cash-coin" aria-hidden="true"></i><strong>No payments yet</strong><span>Completed payments will appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Patient</th><th>Method</th><th>Amount</th><th>Settled</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentPayments as $payment): ?>
                        <?php $settledAt = strtotime((string) ($payment['settled_at'] ?? '')); ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($payment['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) ($payment['receipt_number'] ?? $payment['invoice_number'] ?? 'No receipt'), ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td><?= htmlspecialchars((string) ($payment['payment_method'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="staff-dashboard-time">&#8369;<?= number_format((float) ($payment['amount'] ?? 0), 2) ?></td>
                            <td><?= $settledAt !== false ? htmlspecialchars(date('M j, g:i A', $settledAt), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
</section>

<section class="staff-dashboard-panels" aria-label="Follow-ups and attention items">
    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Upcoming next visits</h3>
                <p class="sq-card-subtitle">Follow-up targets set in charts, next 30 days</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/medical_record'), ENT_QUOTES, 'UTF-8') ?>">Clinical records</a>
        </div>
        <?php if ($upcomingVisits === []): ?>
            <div class="staff-dashboard-empty"><i class="bi bi-calendar-check" aria-hidden="true"></i><strong>No follow-ups due</strong><span>Next-visit targets within 30 days appear here.</span></div>
        <?php else: ?>
            <div class="staff-dashboard-list-wrap">
                <table class="staff-dashboard-table">
                    <thead><tr><th>Patient</th><th>Milestone stage</th><th>Target date</th></tr></thead>
                    <tbody>
                    <?php foreach ($upcomingVisits as $visit): ?>
                        <?php $targetDate = strtotime((string) ($visit['next_visit_target_date'] ?? '')); ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) ($visit['patient_name'] ?? 'Patient'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars((string) ($visit['milestone_stage'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="staff-dashboard-time"><?= $targetDate !== false ? htmlspecialchars(date('M j, Y', $targetDate), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="sq-card staff-dashboard-panel table-ui">
        <div class="sq-card-header">
            <div>
                <h3>Needs attention</h3>
                <p class="sq-card-subtitle">Items that may require follow-up</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/admin/billing'), ENT_QUOTES, 'UTF-8') ?>">Billing desk</a>
        </div>
        <div class="staff-dashboard-list-wrap">
            <table class="staff-dashboard-table">
                <thead><tr><th>Item</th><th>Count</th></tr></thead>
                <tbody>
                <?php foreach ([
                    ['Pending payments', 'bi-hourglass-bottom', (int) ($billingKpi['pendingPaymentCount'] ?? 0), 'Review at the billing desk'],
                    ['Open invoices', 'bi-receipt', (int) ($billingKpi['openInvoiceCount'] ?? 0), 'Unpaid balance: ' . \PediaCare\Configs\EnvHelper::currency() . number_format((float) ($billingKpi['outstandingBalance'] ?? 0), 2)],
                    ['Draft invoices', 'bi-pencil-square', (int) ($billingKpi['draftInvoiceCount'] ?? 0), 'Issue or discard drafts'],
                    ['Voided invoices', 'bi-x-octagon', (int) ($billingKpi['voidInvoiceCount'] ?? 0), 'Audit voided billing entries'],
                    ['Follow-up visits due', 'bi-calendar-event', (int) ($clinicalCounts['upcomingNextVisits'] ?? 0), 'Within the next 30 days'],
                    ['Pediatricians on leave', 'bi-person-dash', (int) $onLeaveDoctors, 'Adjust schedules if needed'],
                ] as [$itemLabel, $itemIcon, $itemCount, $itemHint]): ?>
                    <tr>
                        <td><strong><i class="bi <?= htmlspecialchars($itemIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i> <?= htmlspecialchars($itemLabel, ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($itemHint, ENT_QUOTES, 'UTF-8') ?></small></td>
                        <td class="staff-dashboard-time"><?= number_format($itemCount) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<?php
    $clinicSummary = $dashboardSummary ?? [];
    require __DIR__ . '/metrics/clinicWorklists.php';
?>
<?php endif; ?>
