<?php

$clinicWorklists = $clinicWorklists ?? [];
$clinicLinks = $clinicLinks ?? [];
$clinicSummary = $clinicSummary ?? [];

$esc = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$clinicMoney = static function ($amount): string {
    return '&#8369;' . number_format((float) $amount, 2);
};

$clinicClock = static function ($value): string {
    $stamp = is_string($value) ? strtotime($value) : false;
    return $stamp !== false ? date('M j, g:i A', $stamp) : '—';
};

$clinicDay = static function ($value): string {
    $stamp = is_string($value) ? strtotime($value) : false;
    return $stamp !== false ? date('M j, Y', $stamp) : '—';
};

$clinicHours = static function ($value): string {
    if (!is_string($value) || $value === '') {
        return '—';
    }
    return date('g:i A', strtotime($value));
};

$clinicNameCell = static function (array $row, string $nameKey, string $subKey, $esc): string {
    $name = (string) ($row[$nameKey] ?? 'Unnamed');
    $sub = trim((string) ($row[$subKey] ?? ''));
    return '<td><strong>' . $esc($name) . '</strong>' . ($sub !== '' ? '<small>' . $esc($sub) . '</small>' : '') . '</td>';
};

$clinicPanels = [
    [
        'key' => 'abnormalVitals',
        'title' => 'Abnormal vitals review',
        'subtitle' => 'Fever, low oxygen or out-of-range pulse readings',
        'href' => $clinicLinks['medical_records'] ?? '#',
        'linkLabel' => 'Clinical records',
        'rows' => $clinicWorklists['abnormalVitals'] ?? [],
        'emptyIcon' => 'bi-heart-pulse',
        'emptyText' => 'Every recorded set of vitals is currently in range.',
        'emptyTitle' => 'No vital sign red flags',
        'headers' => ['Patient', 'Reading', 'Recorded'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicClock): string {
            $cells = $clinicNameCell($row, 'patient_name', 'doctor_name', $esc);
            $cells .= '<td><strong>' . $esc(number_format((float) ($row['temperature_c'] ?? 0), 1)) . ' °C</strong>'
                . '<small>Pulse ' . $esc($row['pulse_rate_bpm'] ?? '—') . ' • SpO₂ ' . $esc($row['oxygen_saturation_pct'] ?? '—') . '%</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . $clinicClock($row['measured_at'] ?? '') . '<small>RR ' . $esc($row['respiratory_rate_per_min'] ?? '—') . '</small></td>';
            return $cells;
        },
    ],
    [
        'key' => 'screeningFollowUps',
        'title' => 'Developmental screening follow-ups',
        'subtitle' => 'ASQ, M-CHAT and risk results needing a call back',
        'href' => $clinicLinks['medical_records'] ?? '#',
        'linkLabel' => 'Screening records',
        'rows' => $clinicWorklists['screeningFollowUps'] ?? [],
        'emptyIcon' => 'bi-puzzle',
        'emptyTitle' => 'All screenings cleared',
        'emptyText' => 'Delayed or at-risk screening results will appear here.',
        'headers' => ['Patient', 'Milestone', 'Result flags'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicClock): string {
            $flags = array_filter([
                $row['asq_developmental_result'] ?? null => 'Overall: ' . ($row['asq_developmental_result'] ?? ''),
                $row['mchat_autism_result'] ?? null => 'M-CHAT: ' . ($row['mchat_autism_result'] ?? ''),
                $row['anemia_risk_level'] ?? null => 'Anemia: ' . ($row['anemia_risk_level'] ?? ''),
                $row['lead_risk_level'] ?? null => 'Lead: ' . ($row['lead_risk_level'] ?? ''),
                $row['vision_screening_result'] ?? null => 'Vision: ' . ($row['vision_screening_result'] ?? ''),
                $row['hearing_screening_result'] ?? null => 'Hearing: ' . ($row['hearing_screening_result'] ?? ''),
            ], static fn (string $text): bool => (
                stripos($text, 'Concern') !== false
                || stripos($text, 'Priority') !== false
                || stripos($text, 'Borderline') !== false
                || stripos($text, 'Behind') !== false
                || stripos($text, 'Needs Practice') !== false
                || stripos($text, 'Possible Exposure') !== false
                || stripos($text, 'Elevated') !== false
                || stripos($text, 'Mild Diet Risk') !== false
                || stripos($text, 'Moderate') !== false
                || stripos($text, 'High') !== false
                || stripos($text, 'Urgent') !== false
                || stripos($text, 'Delay') !== false
            ));

            $cells = $clinicNameCell($row, 'patient_name', 'milestone_stage', $esc);
            $cells .= '<td><strong>' . $esc($row['milestone_stage'] ?? 'Unspecified') . '</strong><small>' . $esc($row['gross_motor_status'] ?? 'Motor not recorded') . '</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . ($flags === [] ? 'Review recommendations<small>' . $clinicClock($row['updated_at'] ?? '') . '</small>' : '<strong>' . count($flags) . ' flag(s)</strong><small>' . $esc(implode(' • ', array_values($flags))) . '</small>') . '</td>';
            return $cells;
        },
    ],
    [
        'key' => 'immunizations',
        'title' => 'Immunization lots &amp; doses',
        'subtitle' => 'Vaccine stock rotation and administration trail',
        'href' => $clinicLinks['medical_records'] ?? '#',
        'linkLabel' => 'Immunization records',
        'rows' => $clinicWorklists['immunizations'] ?? [],
        'emptyIcon' => 'bi-syringe',
        'emptyTitle' => 'No vaccine doses yet',
        'emptyText' => 'Administered doses and lot numbers will appear here.',
        'headers' => ['Vaccine', 'Patient', 'Lot &amp; expiry'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicDay): string {
            $days = $row['days_to_expiry'] === null ? null : (int) $row['days_to_expiry'];
            $cells = '<td><strong>' . $esc($row['vaccine_name'] ?? 'Vaccine') . '</strong><small>' . $esc($row['dose_number'] ?? 'Dose unrecorded') . ' • ' . $esc($row['injection_site'] ?? 'Site not recorded') . '</small></td>';
            $cells .= $clinicNameCell($row, 'patient_name', 'milestone_stage', $esc);
            $cells .= '<td class="staff-dashboard-time">' . ($days === null ? 'Expiry missing' : ($days < 0 ? 'Expired' : $days . ' days left'))
                . '<small>' . $esc($row['lot_number'] ?? 'Lot not recorded') . ' • ' . $clinicDay($row['expiration_date'] ?? '') . '</small></td>';
            return $cells;
        },
    ],
    [
        'key' => 'prescriptions',
        'title' => 'Active prescriptions',
        'subtitle' => 'Scripts issued by the pediatricians',
        'href' => $clinicLinks['medical_records'] ?? '#',
        'linkLabel' => 'Prescriptions',
        'rows' => $clinicWorklists['prescriptions'] ?? [],
        'emptyIcon' => 'bi-prescription2',
        'emptyTitle' => 'No prescriptions on file',
        'emptyText' => 'Released prescriptions will appear here for pickup tracking.',
        'headers' => ['Medication', 'Patient', 'Directions'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicClock): string {
            $cells = '<td><strong>' . $esc($row['medication_name'] ?? 'Medication') . '</strong><small>' . $esc($row['preparation_type'] ?? 'Unspecified') . ' • ' . $esc($row['status'] ?? 'Active') . (!empty($row['indication']) ? ' • ' . $esc($row['indication']) : '') . '</small></td>';
            $cells .= $clinicNameCell($row, 'patient_name', 'prescribed_at', $esc);
            $cells .= '<td class="staff-dashboard-time">' . $esc($row['calculated_dose_ml'] ?? '—') . ' mL</td>';
            return $cells;
        },
    ],
    [
        'key' => 'upcomingBirthdays',
        'title' => 'Upcoming birthdays',
        'subtitle' => 'Good reason to reach the family this month',
        'href' => $clinicLinks['patients'] ?? '#',
        'linkLabel' => 'Patient registry',
        'rows' => $clinicWorklists['upcomingBirthdays'] ?? [],
        'emptyIcon' => 'bi-cake2',
        'emptyTitle' => 'No birthdays in 30 days',
        'emptyText' => 'Patients with a birthday ahead will appear here.',
        'headers' => ['Patient', 'Turning', 'Celebration date'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicDay): string {
            $days = (int) ($row['days_until'] ?? 0);
            $cells = $clinicNameCell($row, 'patient_name', 'birth_date', $esc);
            $cells .= '<td><strong>' . $esc(((int) ($row['age_years'] ?? 0)) + 1) . ' years</strong><small>' . ($days === 0 ? 'Today' : 'In ' . $days . ' day(s)') . '</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . $clinicDay($row['next_birthday'] ?? '') . '<small>Born ' . $clinicDay($row['birth_date'] ?? '') . '</small></td>';
            return $cells;
        },
    ],
    [
        'key' => 'nextVisitReminders',
        'title' => 'Next-visit reminders',
        'subtitle' => 'Doctor-ordered follow-ups due within 45 days',
        'href' => $clinicLinks['appointments'] ?? '#',
        'linkLabel' => 'Book a follow-up',
        'rows' => $clinicWorklists['nextVisitReminders'] ?? [],
        'emptyIcon' => 'bi-calendar2-range',
        'emptyTitle' => 'No follow-ups scheduled',
        'emptyText' => 'Encounters with a target date will appear here.',
        'headers' => ['Patient', 'Guardian contact', 'Target date'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicDay): string {
            $overdue = (int) ($row['is_overdue'] ?? 0) === 1;
            $cells = $clinicNameCell($row, 'patient_name', 'milestone_stage', $esc);
            $cells .= '<td><strong>' . $esc($row['guardian_name'] ?? 'Guardian not linked') . '</strong><small>' . $esc($row['contact_number'] ?? 'No contact number') . '</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . ($overdue ? 'Overdue' : 'In ' . $esc($row['days_remaining'] ?? 0) . ' day(s)')
                . '<small>' . $clinicDay($row['next_visit_target_date'] ?? '') . '</small></td>';
            return $cells;
        },
    ],
    [
        'key' => 'recordGaps',
        'title' => 'Charts to complete',
        'subtitle' => 'Missing demographics, insurance or portal access',
        'href' => $clinicLinks['patients'] ?? '#',
        'linkLabel' => 'Update registry',
        'rows' => $clinicWorklists['recordGaps'] ?? [],
        'emptyIcon' => 'bi-clipboard-check',
        'emptyTitle' => 'Every chart is complete',
        'emptyText' => 'Patients with missing core fields will appear here.',
        'headers' => ['Patient', 'Missing fields', 'PhilHealth'],
        'render' => static function (array $row) use ($esc, $clinicNameCell): string {
            $cells = $clinicNameCell($row, 'patient_name', 'birth_date', $esc);
            $cells .= '<td><strong>' . $esc($row['record_gaps'] ?? 'Review chart') . '</strong><small>Blood type: ' . $esc($row['blood_type'] ?: 'not recorded') . '</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . $esc($row['philhealth_no'] ?: 'Not on file') . '<small>Contact: ' . $esc($row['contact_number'] ?: 'missing') . '</small></td>';
            return $cells;
        },
    ],
    [
        'key' => 'clinicWeek',
        'title' => 'Seven-day clinic calendar',
        'subtitle' => 'Openings, capacity and booking burn-down',
        'href' => $clinicLinks['schedule'] ?? '#',
        'linkLabel' => 'Clinic schedule',
        'rows' => $clinicWorklists['clinicWeek'] ?? [],
        'emptyIcon' => 'bi-calendar3-week',
        'emptyTitle' => 'Calendar not configured',
        'emptyText' => 'Generate clinic days to see capacity here.',
        'headers' => ['Date', 'Hours', 'Booked / generated'],
        'render' => static function (array $row) use ($esc, $clinicDay, $clinicHours): string {
            $generated = (int) ($row['slots_generated'] ?? 0);
            $booked = (int) ($row['slots_booked'] ?? 0);
            $cells = '<td><strong>' . $esc($row['day_of_week'] ?? '—') . '</strong><small>' . $clinicDay($row['calendar_date'] ?? '') . '</small></td>';
            $cells .= '<td><strong>' . ($row['is_open'] ? 'Open' : 'Closed') . '</strong><small>'
                . ($row['is_open'] ? $clinicHours($row['opening_time'] ?? '') . ' – ' . $clinicHours($row['closing_time'] ?? '') : ($row['holiday_title'] ?: 'No consultations')) . '</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . $booked . ' / ' . $generated . '<small>Cap ' . $esc($row['max_appointments'] ?? 0) . ' • ' . $esc($row['availability_status'] ?? '—') . '</small></td>';
            return $cells;
        },
    ],
    [
        'key' => 'clinicRoster',
        'title' => 'Provider credentials',
        'subtitle' => 'License validity and employment status',
        'href' => $clinicLinks['providers'] ?? '#',
        'linkLabel' => 'Staff &amp; providers',
        'rows' => $clinicWorklists['clinicRoster'] ?? [],
        'emptyIcon' => 'bi-person-badge',
        'emptyTitle' => 'No providers on record',
        'emptyText' => 'Pediatrician and staff credentials will appear here.',
        'headers' => ['Name', 'Role', 'Validity'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicMoney): string {
            $cells = $clinicNameCell($row, 'full_name', 'roster_type', $esc);
            $cells .= '<td><strong>' . $esc($row['role_detail'] ?? 'Clinic role') . '</strong><small>' . $esc($row['status'] ?? 'Unknown status') . '</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . $esc($row['valid_until'] ?: 'No expiry on file')
                . '<small>' . ($row['consultation_fee'] !== null ? 'Fee ' . $clinicMoney($row['consultation_fee']) : 'Salaried position') . '</small></td>';
            return $cells;
        },
    ],
    [
        'key' => 'serviceCatalog',
        'title' => 'Service catalogue usage',
        'subtitle' => 'Consultation categories against actual bookings',
        'href' => $clinicLinks['billing'] ?? '#',
        'linkLabel' => 'Pricing &amp; billing',
        'rows' => $clinicWorklists['serviceCatalog'] ?? [],
        'emptyIcon' => 'bi-list-columns',
        'emptyTitle' => 'No services configured',
        'emptyText' => 'Service categories and their bookings will appear here.',
        'headers' => ['Service', 'Code', 'Bookings'],
        'render' => static function (array $row) use ($esc, $clinicNameCell, $clinicMoney): string {
            $cells = $clinicNameCell($row, 'service_name', 'service_code', $esc);
            $cells .= '<td><strong>' . $esc($row['providers'] ?? 0) . ' provider(s)</strong><small>' . $esc($row['service_code'] ?? '—') . '</small></td>';
            $cells .= '<td class="staff-dashboard-time">' . $esc($row['bookings'] ?? 0) . ' booking(s)<small>Fee ' . $clinicMoney($row['consultation_fee'] ?? 0) . '</small></td>';
            return $cells;
        },
    ],
];

$clinicHiddenWorklists = $clinicHiddenWorklists ?? ['prescriptions', 'upcomingBirthdays', 'clinicRoster', 'serviceCatalog'];
$clinicPanels = array_values(array_filter(
    $clinicPanels,
    static fn (array $panel): bool => !in_array((string) ($panel['key'] ?? ''), $clinicHiddenWorklists, true)
));

$clinicShowAlerts = $clinicShowAlerts ?? false;

$clinicAlertSummary = [
    'abnormalVitalsToday' => 'abnormal vitals today',
    'screeningFollowUps' => 'screening follow-ups',
    'nextVisitsOverdue' => 'overdue follow-up visits',
    'immunizationLotsExpiring' => 'vaccine lots expiring soon',
    'licensesExpiringSoon' => 'licenses expiring soon',
    'missingPhilhealthNo' => 'charts missing PhilHealth',
];
$clinicLiveAlerts = [];
foreach ($clinicAlertSummary as $clinicAlertKey => $clinicAlertLabel) {
    if ((int) ($clinicSummary[$clinicAlertKey] ?? 0) > 0) {
        $clinicLiveAlerts[] = number_format((int) $clinicSummary[$clinicAlertKey]) . ' ' . $clinicAlertLabel;
    }
}
?>
<?php if ($clinicShowAlerts && $clinicLiveAlerts !== []): ?>
    <section class="staff-dashboard-alerts" aria-label="Clinic attention needed">
        <h2 class="staff-dashboard-group-title"><i class="bi bi-shield-exclamation" aria-hidden="true"></i> Needs attention now</h2>
        <ul class="staff-dashboard-alert-list">
            <?php foreach ($clinicLiveAlerts as $clinicAlert): ?>
                <li><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> <?= $esc($clinicAlert) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="staff-dashboard-panels" aria-label="Clinic operations worklists">
    <?php foreach ($clinicPanels as $clinicPanel): ?>
        <article class="sq-card staff-dashboard-panel table-ui">
            <div class="sq-card-header">
                <div>
                    <h3><?= $clinicPanel['title'] ?></h3>
                    <p class="sq-card-subtitle"><?= htmlspecialchars($clinicPanel['subtitle'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <a class="sq-see-all" href="<?= htmlspecialchars($clinicPanel['href'], ENT_QUOTES, 'UTF-8') ?>"><?= $clinicPanel['linkLabel'] ?></a>
            </div>
            <?php if (($clinicPanel['rows'] ?? []) === []): ?>
                <div class="staff-dashboard-empty">
                    <i class="bi <?= htmlspecialchars($clinicPanel['emptyIcon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    <strong><?= htmlspecialchars($clinicPanel['emptyTitle'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars($clinicPanel['emptyText'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php else: ?>
                <div class="staff-dashboard-list-wrap">
                    <table class="staff-dashboard-table">
                        <thead><tr><?php foreach ($clinicPanel['headers'] as $clinicHeader): ?><th><?= $clinicHeader ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                            <?php foreach ($clinicPanel['rows'] as $clinicRow): ?>
                                <tr><?= $clinicPanel['render']((array) $clinicRow) ?></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
