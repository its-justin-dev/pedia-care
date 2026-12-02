<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Models\PatientInvoicesModel;
use PediaCare\Models\PatientPrescriptionsModel;
use PediaCare\Models\PatientVitalSignsModel;
use PediaCare\Models\PaymentsModel;
use PediaCare\Models\PediatriciansModel;
use PediaCare\Models\WellChildImmunizationsModel;
use PediaCare\Services\PatientsService;
use PediaCare\Services\QueueService;
use PediaCare\Middleware\RoleMiddleware;

RoleMiddleware::check(['Patient']);

$patientId = (int) Session::get('patient_id', 0);
$username = (string) Session::get('username', 'Patient');
$userRole = (string) Session::get('user_role', 'Patient');

if ($patientId <= 0) {
    header('Location: ' . \PediaCare\Core\Router::url('/signin?logout=1'));
    exit;
}

$patientsService = new PatientsService();
$dashboardLoadError = '';
try {
    (new QueueService())->markExpiredScheduledAppointmentsMissed();
} catch (\Throwable $e) {
    error_log('Failed to reconcile expired appointments on patient dashboard: ' . $e->getMessage());
    $dashboardLoadError = 'Appointment statuses could not be refreshed. Please try again later.';
}

$historyData = $patientsService->getFullHistory($patientId);
if (!empty($historyData['error'])) {
    error_log('Patient dashboard history load failed for patient ID ' . $patientId . ': ' . $historyData['error']);
    $dashboardLoadError = 'Your care history could not be loaded. Please refresh the page or try again later.';
}
$patient = $historyData['patient'] ?? null;
$appointments = $historyData['appointments'] ?? [];
$checkups = $historyData['checkups'] ?? [];
$transactions = $historyData['transactions'] ?? [];
$payments = $historyData['payments'] ?? [];

$todayDateRaw = date('Y-m-d');
$todayDate    = date('l, F j, Y');
$todayTickets = array_values(array_filter(
    $appointments,
    static fn (array $appointment): bool =>
        (string) ($appointment['appointment_date'] ?? '') === $todayDateRaw
        && (int) ($appointment['queue_number'] ?? 0) > 0
        && in_array((string) ($appointment['queue_status'] ?? ''), ['Waiting', 'In Progress'], true)
));
usort($todayTickets, static function (array $left, array $right): int {
    $statusOrder = ['In Progress' => 0, 'Waiting' => 1];
    $priority = ($statusOrder[(string) ($left['queue_status'] ?? '')] ?? 2)
        <=> ($statusOrder[(string) ($right['queue_status'] ?? '')] ?? 2);
    if ($priority !== 0) {
        return $priority;
    }
    $updated = strcmp(
        (string) ($right['queue_updated_at'] ?? ''),
        (string) ($left['queue_updated_at'] ?? '')
    );
    return $updated !== 0
        ? $updated
        : ((int) $left['queue_number'] <=> (int) $right['queue_number']);
});
$todayTicket = $todayTickets[0] ?? null;

$todayTicketNumber = $todayTicket['queue_number'] ?? null;

$scheduledCount = 0;
$nowDateTime = date('Y-m-d H:i:s');
foreach ($appointments as $apt) {
    $appointmentDateTime = (string) ($apt['appointment_date'] ?? '') . ' '
        . (string) ($apt['appointment_time'] ?? '');
    if (
        ($apt['status'] ?? '') === 'Scheduled'
        && $appointmentDateTime >= $nowDateTime
        && ($apt['queue_status'] ?? '') !== 'In Progress'
    ) {
        $scheduledCount++;
    }
}

$completedCheckupsCount = count($checkups);

$patientFullName = trim((string)($patient['first_name'] ?? 'Patient') . ' ' . (string)($patient['last_name'] ?? ''));

$ageYears = 0;
$ageMonths = 0;
if (!empty($patient['birth_date'])) {
    try {
        $birthDateObj = new DateTime($patient['birth_date']);
        $diff = $birthDateObj->diff(new DateTime());
        $ageYears = $diff->y;
        $ageMonths = $diff->m;
    } catch (\Throwable $e) {}
}

$checkupsReversed = array_reverse($checkups);
$checkupLabels = [];
$checkupFees = [];
foreach ($checkupsReversed as $c) {
    $checkupLabels[] = date('M d, Y', strtotime((string)$c['checkup_date']));
    $checkupFees[] = (float)($c['checkup_fee'] ?? $c['total_amount'] ?? 0.0);
}
$hasCheckupTimeline = $checkupLabels !== [];

$billingKpi = ['billedAmount' => 0.0, 'paidAmount' => 0.0, 'outstandingBalance' => 0.0, 'issuedInvoiceCount' => 0, 'openInvoiceCount' => 0];
$billingLoadError = '';
try {
    $billingKpi = (new PatientInvoicesModel())->getPatientBillingKpiSummary($patientId);
} catch (\Throwable $e) {
    $billingLoadError = 'Billing summary could not be loaded.';
    error_log('Patient dashboard billing KPI load failed for patient ID ' . $patientId . ': ' . $e->getMessage());
}
$issuedTransactions = array_values(array_filter(
    $transactions,
    static fn (array $tx): bool => (string) ($tx['transaction_status'] ?? '') === 'Issued'
));
$paidInvoiceCount = count(array_filter(
    $issuedTransactions,
    static fn (array $tx): bool => (float) ($tx['balance'] ?? 0.0) <= 0.001
));
$outstandingBalance = (float) ($billingKpi['outstandingBalance'] ?? 0.0);

$familySpend = ['labels' => [], 'series' => []];
try {
    $familySpend = (new PaymentsModel())->getMonthlyCollectedForPatient($patientId, 6);
} catch (\Throwable $e) {
    error_log('Patient dashboard family spend load failed for patient ID ' . $patientId . ': ' . $e->getMessage());
}
$hasFamilySpendData = array_sum($familySpend['series'] ?? []) > 0;

$upcomingAppointments = [];
foreach ($appointments as $apt) {
    if (
        in_array((string) ($apt['status'] ?? ''), ['Scheduled', 'Arrived'], true)
        && (string) ($apt['appointment_date'] ?? '') >= $todayDateRaw
    ) {
        $upcomingAppointments[] = $apt;
    }
}
usort($upcomingAppointments, static function (array $left, array $right): int {
    return [(string) ($left['appointment_date'] ?? ''), (string) ($left['appointment_time'] ?? '')]
        <=> [(string) ($right['appointment_date'] ?? ''), (string) ($right['appointment_time'] ?? '')];
});
$nextAppointment = $upcomingAppointments[0] ?? null;
$totalAppointments = count($appointments);
$completedVisits = count(array_filter(
    $appointments,
    static fn (array $apt): bool => (string) ($apt['status'] ?? '') === 'Completed'
));

$carePediatricianId = 0;
foreach (array_filter([$todayTicket, $nextAppointment], static fn (?array $a): bool => $a !== null) as $referenceAppointment) {
    if ((int) ($referenceAppointment['appointment_doctor_id'] ?? 0) > 0) {
        $carePediatricianId = (int) $referenceAppointment['appointment_doctor_id'];
        break;
    }
}
if ($carePediatricianId <= 0) {
    foreach ($appointments as $apt) {
        if ((int) ($apt['appointment_doctor_id'] ?? 0) > 0) {
            $carePediatricianId = (int) $apt['appointment_doctor_id'];
            break;
        }
    }
}

$pediatricianCard = null;
if ($carePediatricianId > 0) {
    try {
        $pediatricianCard = (new PediatriciansModel())->findById($carePediatricianId);
    } catch (\Throwable $e) {
        error_log('Patient dashboard pediatrician load failed for ID ' . $carePediatricianId . ': ' . $e->getMessage());
    }
}

$queuePanel = [
    'state' => 'standby',
    'ticket' => null,
    'ahead' => 0,
    'waiting' => 0,
    'nowServing' => null,
    'called' => null,
];
try {
    $liveBoard = (new QueueService())->getLiveQueueBoard($todayDateRaw);
    $mine = array_values(array_filter(
        $liveBoard,
        static fn (array $row): bool => (int) ($row['patient_id'] ?? 0) === $patientId
    ));
    if ($mine !== []) {
        usort($mine, static function (array $left, array $right): int {
            $priority = ['In Progress' => 0, 'Waiting' => 1];
            $difference = ($priority[(string) ($left['queue_status'] ?? '')] ?? 2)
                <=> ($priority[(string) ($right['queue_status'] ?? '')] ?? 2);
            return $difference !== 0
                ? $difference
                : [(int) ($left['doctor_id'] ?? 0), (int) ($left['queue_number'] ?? 0)]
                    <=> [(int) ($right['doctor_id'] ?? 0), (int) ($right['queue_number'] ?? 0)];
        });
        $myTicket = $mine[0];
        $myDoctorId = (int) ($myTicket['doctor_id'] ?? 0);
        $myStatus = (string) ($myTicket['queue_status'] ?? 'Waiting');
        $myNumber = (int) ($myTicket['queue_number'] ?? 0);

        $sameDoctor = array_values(array_filter(
            $liveBoard,
            static fn (array $row): bool => (int) ($row['doctor_id'] ?? 0) === $myDoctorId
        ));
        $waiting = array_values(array_filter(
            $sameDoctor,
            static fn (array $row): bool => (string) ($row['queue_status'] ?? '') === 'Waiting'
        ));
        $inProgress = array_values(array_filter(
            $sameDoctor,
            static fn (array $row): bool => (string) ($row['queue_status'] ?? '') === 'In Progress'
        ));

        $queuePanel = [
            'state' => match ($myStatus) {
                'In Progress' => 'with-doctor',
                'Done' => 'done',
                'Skipped' => 'skipped',
                default => 'waiting',
            },
            'ticket' => $myTicket,
            'ahead' => $myStatus === 'Waiting' ? count(array_filter(
                $waiting,
                static fn (array $row): bool => (int) ($row['queue_number'] ?? 0) < $myNumber
            )) : 0,
            'waiting' => count($waiting),
            'nowServing' => $inProgress[0]['queue_number'] ?? null,
            'called' => $myTicket['called_time'] ?? null,
        ];
    }
} catch (\Throwable $e) {
    error_log('Patient dashboard live queue load failed for patient ID ' . $patientId . ': ' . $e->getMessage());
}

$vitalsHistory = [];
try {
    $vitalsHistory = array_reverse((new PatientVitalSignsModel())->getByPatientId($patientId));
} catch (\Throwable $e) {
    error_log('Patient dashboard vitals load failed for patient ID ' . $patientId . ': ' . $e->getMessage());
}
$latestVitals = $vitalsHistory[0] ?? null;

$growthLabels = [];
$weights = [];
$heights = [];
foreach ($vitalsHistory as $vital) {
    $measuredAt = (string) ($vital['measured_at'] ?? '');
    $growthLabels[] = $measuredAt === '' ? '—' : date('M j, Y', strtotime($measuredAt));
    $weights[] = (float) ($vital['weight_kg'] ?? 0) > 0 ? round((float) $vital['weight_kg'], 2) : null;
    $heights[] = (float) ($vital['height_cm'] ?? 0) > 0 ? round((float) $vital['height_cm'], 1) : null;
}
$hasGrowthData = array_filter($weights) !== [] || array_filter($heights) !== [];

$immunizations = [];
try {
    $immunizations = (new WellChildImmunizationsModel())->getByPatientId($patientId);
} catch (\Throwable $e) {
    error_log('Patient dashboard immunization load failed for patient ID ' . $patientId . ': ' . $e->getMessage());
}
$immunizationLabels = [];
foreach ($immunizations as $dose) {
    $name = trim((string) ($dose['vaccine_name'] ?? ''));
    if ($name === '') {
        continue;
    }
    $doseNumber = trim((string) ($dose['dose_number'] ?? ''));
    $immunizationLabels[] = $name . ($doseNumber !== '' ? ' ' . $doseNumber : '');
}
$immunizationCount = count($immunizationLabels);

$prescriptions = [];
try {
    $prescriptions = (new PatientPrescriptionsModel())->getByPatientId($patientId);
} catch (\Throwable $e) {
    error_log('Patient dashboard prescriptions load failed for patient ID ' . $patientId . ': ' . $e->getMessage());
}
$activePrescriptions = array_values(array_filter(
    $prescriptions,
    static fn (array $rx): bool => (string) ($rx['status'] ?? '') === 'Active'
));

$guardianName = trim((string) ($patient['guardian_first_name'] ?? '') . ' ' . (string) ($patient['guardian_middle_name'] ?? '') . ' ' . (string) ($patient['guardian_last_name'] ?? ''));
$patientCode = 'PAT-' . str_pad((string) $patientId, 6, '0', STR_PAD_LEFT);

$visitTypeCounts = [
    'General Check-up' => 0,
    'Immunization / Vaccine' => 0,
    'Follow-up Visit' => 0,
    'Consultation / Sick' => 0,
];
foreach ($appointments as $apt) {
    $type = (string)($apt['service_name'] ?? 'General Check-up');
    if (stripos($type, 'vacc') !== false || stripos($type, 'immun') !== false) {
        $visitTypeCounts['Immunization / Vaccine']++;
    } elseif (stripos($type, 'follow') !== false) {
        $visitTypeCounts['Follow-up Visit']++;
    } elseif (stripos($type, 'sick') !== false || stripos($type, 'consult') !== false) {
        $visitTypeCounts['Consultation / Sick']++;
    } else {
        $visitTypeCounts['General Check-up']++;
    }
}

$visitLabels = array_keys($visitTypeCounts);
$visitSeries = array_values($visitTypeCounts);
$hasVisitTypeData = $appointments !== [];

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';

$justRegistered = isset($_GET['registered']) && $_GET['registered'] === '1';

$flashLogin = (bool) Session::get('flash_login', false);
Session::remove('flash_login');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Patient Dashboard • <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/dashboard/dashboard.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/dashboard/patient_care.css?v=20261020-uiux18') ?>">
</head>
<body class="patient-dashboard-page">
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="sq-dashboard">
                <?php
                    $role = 'patient';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/header.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/banner.php';
                ?>
                <?php if ($dashboardLoadError !== ''): ?>
                    <?php
                    $backendToastErrors = [$dashboardLoadError];
                    require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                    ?>
                <?php endif; ?>
                <?php
                    require_once dirname(__DIR__, 2) . '/features/dashboard/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/patient_care.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/analytics.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/patient_health.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/financial.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/patient_visits.php';
                ?>
            </div>
        </main>
    </div>

    <script>
    window.PC_DASHBOARD_DATA = {
        timelineLabels: <?= json_encode($checkupLabels,  JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        timelineFees:   <?= json_encode($checkupFees,    JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        catLabels:      <?= json_encode($visitLabels,    JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        catSeries:      <?= json_encode($visitSeries,    JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        growthLabels:   <?= json_encode($growthLabels,   JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        weights:        <?= json_encode($weights,        JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        heights:        <?= json_encode($heights,        JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        spendLabels:    <?= json_encode($familySpend['labels'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
        spendSeries:    <?= json_encode($familySpend['series'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>
    };
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <?php if ($justRegistered): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            if (window.PageStateManager) {
                window.PageStateManager.clearNamespace('register');
            }

            if (window.Alert) {
                window.Alert.toastSuccess('Welcome to ' + <?= json_encode((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME')) ?> + '!', {
                    timer: 3500,
                    position: 'top-end',
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Welcome to ' + <?= json_encode((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME')) ?> + '!',
                    text: 'Registration successful! Your patient portal is ready.',
                    showConfirmButton: false,
                    timer: 3500,
                    timerProgressBar: true
                });
            }

            if (window.history && window.history.replaceState) {
                const url = new URL(window.location);
                url.searchParams.delete('registered');
                window.history.replaceState({}, document.title, url.pathname + url.search);
            }
        });
    </script>
    <?php endif; ?>
    <?php if ($flashLogin): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.Alert) {
                window.Alert.toastSuccess('Welcome back, <?= htmlspecialchars($patientFullName, ENT_QUOTES) ?>!', {
                    timer: 3000,
                    position: 'top-end',
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Welcome back, <?= htmlspecialchars($patientFullName, ENT_QUOTES) ?>!',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        });
    </script>
    <?php endif; ?>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/dashboard/dashboard.js?v=20261011-pedia-care-old-match') ?>" type="module"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/dashboard/patient_charts.js?v=20261016-patientcare1') ?>"></script>
</body>
</html>