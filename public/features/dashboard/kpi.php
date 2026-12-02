<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient'):
    $scheduledCount = $scheduledCount ?? 0;
    $completedCheckupsCount = $completedCheckupsCount ?? 0;
    $todayTicketNumber = $todayTicketNumber ?? null;
    $outstandingBalance = $outstandingBalance ?? 0.0;
    $totalAppointments = $totalAppointments ?? 0;
    $completedVisits = $completedVisits ?? 0;
    $immunizationCount = $immunizationCount ?? 0;
    $activePrescriptions = $activePrescriptions ?? [];
    $billingKpi = $billingKpi ?? [];
    $queuePanelState = $queuePanel['state'] ?? 'standby';
    $queueAhead = (int) ($queuePanel['ahead'] ?? 0);

    $queueTicketValue = $todayTicketNumber !== null ? '#' . sprintf('%02d', (int) $todayTicketNumber) : 'Standby';
    $queueTicketSub = match ($queuePanelState) {
        'waiting' => $queueAhead === 0 ? 'You are next in line' : $queueAhead . ' patient(s) ahead of you',
        'with-doctor' => 'Now in consultation',
        'done' => 'Consultation completed today',
        'skipped' => 'Ticket skipped, see the front desk',
        default => 'No ticket checked-in today',
    };
    $metrics = [
        ['Today’s Queue Ticket', $queueTicketValue, 'bi-clock-history', $queueTicketSub, ($todayTicketNumber !== null ? '#0284c7' : '#64748b'), null],
        ['Upcoming Appointments', number_format((int) $scheduledCount), 'bi-calendar2-check', 'Scheduled clinic consultations', null, null],
        ['Total Appointments', number_format((int) $totalAppointments), 'bi-journal-text', 'All visits on your record', null, null],
        ['Completed Visits', number_format((int) $completedVisits), 'bi-check2-circle', 'Visits finished at the clinic', null, null],
        ['Clinical Encounters', number_format((int) $completedCheckupsCount), 'bi-clipboard2-pulse', 'Doctor examinations documented', null, null],
        ['Immunizations Given', number_format((int) $immunizationCount), 'bi-shield-plus', 'Vaccine doses recorded', null, null],
        ['Active Prescriptions', number_format(count($activePrescriptions)), 'bi-capsule', 'Ongoing medication orders', null, null],
        ['Total Paid to Date', '&#8369;' . number_format((float) ($billingKpi['paidAmount'] ?? 0), 2), 'bi-cash-stack', 'Your family’s settled payments', null, null],
        ['Outstanding Balance', '&#8369;' . number_format((float) $outstandingBalance, 2), 'bi-wallet2', 'Payable at clinic front desk', ((float) $outstandingBalance > 0 ? '#dc2626' : '#0f172a'), ((float) $outstandingBalance > 0 ? '#fef2f2' : '#e0f2fe')],
    ];
?>
<section class="kpi-ui" aria-label="Patient overview">
    <?php foreach ($metrics as [$label, $value, $icon, $description, $numberColor, $iconColor]): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                <div class="kpi-element-icon"<?= $iconColor !== null ? ' style="background:' . htmlspecialchars($iconColor, ENT_QUOTES, 'UTF-8') . ';color:#0284c7;"' : '' ?>>
                    <i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i>
                </div>
            </div>
            <div class="kpi-element-number"<?= $numberColor !== null ? ' style="color:' . htmlspecialchars($numberColor, ENT_QUOTES, 'UTF-8') . ';"' : '' ?>><?= $value ?></div>
            <div class="kpi-element-sub"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>

<?php
elseif ($role === 'pediatrician'):
    $dashboardSummary = $dashboardSummary ?? [];
    $dashboardUnavailable = $dashboardUnavailable ?? false;
    $metrics = [
        ['Today\'s appointments', 'todayAppointments', 'bi-calendar2-check', 'Scheduled for today', 'count'],
        ['Today\'s queue tickets', 'todayTickets', 'bi-ticket-perforated', 'Checked-in patients today', 'count'],
        ['Active queue', 'activeQueue', 'bi-people', 'Waiting or in consultation', 'count'],
        ['Awaiting today', 'walkInsToday', 'bi-person-plus', 'Walk-in visits booked today', 'count'],
        ['Completed today', 'completedToday', 'bi-check2-circle', 'Consultations finished today', 'count'],
        ['Upcoming appointments', 'upcomingAppointments', 'bi-calendar-week', 'Confirmed from today onward', 'count'],
        ['Available slots', 'availableSlots', 'bi-clock-history', 'Open future appointment times', 'count'],
        ['Patients in care', 'patientsInCare', 'bi-person-heart', 'Patients with appointment or encounter history', 'count'],
        ['Patient charts', 'patientCharts', 'bi-journal-medical', 'Well-child records created', 'count'],
        ['Clinical encounters', 'completedEncounters', 'bi-clipboard2-pulse', 'Completed check-ups recorded', 'count'],
        ['Income collected', 'collectedAmount', 'bi-cash-stack', 'Total clinic payments collected', 'peso'],
        ['Outstanding balance', 'outstandingBalance', 'bi-hourglass-split', 'Issued invoices not fully paid', 'peso'],
    ];
    // Billing KPIs intentionally hidden for pediatricians (restore: set true)
    $pediatricianShowBilling = false;
    if (!$pediatricianShowBilling) {
        $metrics = array_values(array_filter(
            $metrics,
            static fn (array $m): bool => !in_array($m[1], ['collectedAmount', 'outstandingBalance'], true)
        ));
    }
?>
<section class="kpi-ui" aria-label="Clinical overview">
    <?php foreach ($metrics as [$label, $key, $icon, $description, $format]): ?>
        <?php
        $rawValue = (float) ($dashboardSummary[$key] ?? 0);
        $isMoney = $format === 'peso';
        if ($isMoney) {
            $displayValue = '&#8369;' . number_format($rawValue, 2);
        } else {
            $displayValue = number_format((int) $rawValue);
        }
        $numberStyle = '';
        if ($key === 'collectedAmount' && $rawValue > 0) {
            $numberStyle = 'color:#16a34a;';
        } elseif ($key === 'outstandingBalance' && $rawValue > 0) {
            $numberStyle = 'color:#dc2626;';
        }
        $iconStyle = '';
        if ($key === 'collectedAmount') {
            $iconStyle = 'background:#f0fdf4; color:#16a34a;';
        } elseif ($key === 'outstandingBalance') {
            $iconStyle = 'background:#fef2f2; color:#dc2626;';
        }
        ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="kpi-element-icon" aria-hidden="true" style="<?= $iconStyle ?>">
                    <i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i>
                </span>
            </div>
            <div class="kpi-element-number" style="<?= $numberStyle ?>">
                <?= $dashboardUnavailable ? '—' : $displayValue ?>
            </div>
            <div class="kpi-element-sub"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>

<?php
elseif ($role === 'staff'):
    $clinicKpiSummary = $dashboardSummary ?? [];
    $clinicKpiUnavailable = $dashboardUnavailable ?? false;
    require __DIR__ . '/metrics/clinicKpiRenderer.php';
    ?>
<?php
elseif ($role === 'administrator'):
    $todayAppointments = $todayAppointments ?? [];
    $awaitingCheckIn = $awaitingCheckIn ?? 0;
    $waitingQueue = $waitingQueue ?? [];
    $inConsultation = $inConsultation ?? [];
    $completedToday = $completedToday ?? 0;
    $registryKpi = $registryKpi ?? [];
    $billingKpi = $billingKpi ?? [];
    $totalAppointmentsAllTime = $totalAppointmentsAllTime ?? 0;
    $clinicalCounts = $clinicalCounts ?? [];
    $bookingTypes = $bookingTypes ?? [];
    $walkInsToday = $walkInsToday ?? 0;
?>
<section class="kpi-ui" aria-label="Today's clinic metrics">
    <?php foreach ([
        ['Today\'s appointments', count($todayAppointments), 'bi-calendar2-check', 'All appointment statuses'],
        ['Awaiting check-in', $awaitingCheckIn, 'bi-person-plus', 'Scheduled, not yet in queue'],
        ['Waiting queue', count($waitingQueue), 'bi-hourglass-split', 'Patients checked in'],
        ['In consultation', count($inConsultation), 'bi-person-video3', 'Currently with a pediatrician'],
        ['Completed today', $completedToday, 'bi-check2-circle', 'Visits completed by the clinic'],
    ] as [$label, $value, $icon, $description]): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="kpi-element-icon" aria-hidden="true"><i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i></span>
            </div>
            <div class="kpi-element-number"><?= number_format((int) $value) ?></div>
            <div class="kpi-element-sub"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>

<?php if ($role === 'administrator'): ?>
<section class="kpi-ui" aria-label="Clinic registry and finances">
    <?php foreach ([
        ['Total patients', number_format((int) ($registryKpi['totalPatients'] ?? 0)), 'bi-people', 'Registered in the patient registry', null],
        ['Patient charts', number_format((int) ($registryKpi['totalEncounters'] ?? 0)), 'bi-clipboard2-pulse', 'Medical records on file', null],
        ['Total appointments', number_format((int) $totalAppointmentsAllTime), 'bi-journal-text', 'Appointments on record', null],
        ['Active prescriptions', number_format((int) ($registryKpi['activePrescriptions'] ?? 0)), 'bi-capsule', 'Prescriptions recorded by the clinic', null],
        ['Clinic income', '&#8369;' . number_format((float) ($billingKpi['collectedAllTime'] ?? 0), 2), 'bi-cash-stack', 'All-time collected payments', null],
        ['Collected today', '&#8369;' . number_format((float) ($billingKpi['collectedToday'] ?? 0), 2), 'bi-wallet2', 'Payments settled today', null],
        ['Outstanding balance', '&#8369;' . number_format((float) ($billingKpi['outstandingBalance'] ?? 0), 2), 'bi-exclamation-circle', 'Unpaid issued invoices', ((float) ($billingKpi['outstandingBalance'] ?? 0) > 0 ? '#dc2626' : null)],
        ['Open invoices', number_format((int) ($billingKpi['openInvoiceCount'] ?? 0)), 'bi-receipt', 'Awaiting full payment', null],
    ] as [$label, $value, $icon, $description, $colorOverride]): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="kpi-element-icon" aria-hidden="true"><i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i></span>
            </div>
            <div class="kpi-element-number"<?= $colorOverride ? ' style="color:' . htmlspecialchars($colorOverride, ENT_QUOTES, 'UTF-8') . ';"' : '' ?>><?= $value ?></div>
            <div class="kpi-element-sub"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>

<section class="kpi-ui" aria-label="Clinical records and activity">
    <?php foreach ([
        ['Vital signs recorded', number_format((int) ($clinicalCounts['vitalSigns'] ?? 0)), 'bi-activity', 'Measurements captured at visits', null],
        ['Immunizations given', number_format((int) ($clinicalCounts['immunizations'] ?? 0)), 'bi-syringe', 'Vaccine doses administered', null],
        ['Developmental screenings', number_format((int) ($clinicalCounts['screenings'] ?? 0)), 'bi-clipboard2-check', 'Screening assessments filed', null],
        ['Next visits due', number_format((int) ($clinicalCounts['upcomingNextVisits'] ?? 0)), 'bi-calendar-event', 'Follow-up targets within 30 days', ((int) ($clinicalCounts['upcomingNextVisits'] ?? 0) > 0 ? '#f59e0b' : null)],
        ['Walk-ins today', number_format((int) $walkInsToday), 'bi-door-open', 'Online bookings all-time: ' . number_format((int) ($bookingTypes['Online'] ?? 0)), null],
    ] as [$label, $value, $icon, $description, $colorOverride]): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="kpi-element-icon" aria-hidden="true"><i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i></span>
            </div>
            <div class="kpi-element-number"<?= $colorOverride ? ' style="color:' . htmlspecialchars($colorOverride, ENT_QUOTES, 'UTF-8') . ';"' : '' ?>><?= $value ?></div>
            <div class="kpi-element-sub"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>

<?php
    $clinicKpiSummary = $dashboardSummary ?? [];
    $clinicKpiUnavailable = $clinicDashboardUnavailable ?? true;
    require __DIR__ . '/metrics/clinicKpiRenderer.php';
?>
<?php endif; ?>
<?php endif; ?>
