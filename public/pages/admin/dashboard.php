<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\AppointmentsModel;
use PediaCare\Models\PatientsModel;
use PediaCare\Models\PaymentsModel;
use PediaCare\Models\PediatricianDashboardModel;
use PediaCare\Models\PediatricianMedicalRecordModel;
use PediaCare\Models\PatientInvoicesModel;
use PediaCare\Models\QueueModel;
use PediaCare\Models\UsersModel;
use PediaCare\Services\QueueService;
use PediaCare\Services\AdministratorsService;
use PediaCare\Services\StaffDashboardService;

RoleMiddleware::check(['Administrator']);

$username = (string) Session::get('username', 'Administrator');
$userId = (int) Session::get('user_id', 0);
$administratorsService = new AdministratorsService();
$adminProfile = null;
$dashboardError = '';

$flashLogin = (bool) Session::get('flash_login', false);
Session::remove('flash_login');

$today = date('Y-m-d');
$todayAppointments = [];
$todayQueue = [];

try {
    $adminProfile = $administratorsService->getAdministratorByUserId($userId);
    if ($adminProfile === null) {
        $dashboardError = 'Your administrator profile could not be found. Please contact system support.';
    }
    (new QueueService())->markExpiredScheduledAppointmentsMissed();
    $todayAppointments = (new AppointmentsModel())->getAllAppointments(null, $today);
    $todayQueue = (new QueueService())->getLiveQueueBoard($today);
} catch (\Throwable $e) {
    error_log('Admin dashboard load failed: ' . $e->getMessage());
    $dashboardError = 'Clinic operations data is temporarily unavailable. Please refresh the page or contact support if the problem continues.';
}

usort($todayAppointments, static function (array $left, array $right): int {
    return strcmp((string) ($left['start_time'] ?? ''), (string) ($right['start_time'] ?? ''));
});

$scheduledToday = count(array_filter(
    $todayAppointments,
    static fn (array $appointment): bool => ($appointment['status'] ?? '') === 'Scheduled'
));
$completedToday = count(array_filter(
    $todayAppointments,
    static fn (array $appointment): bool => ($appointment['status'] ?? '') === 'Completed'
));
$waitingQueue = array_values(array_filter(
    $todayQueue,
    static fn (array $entry): bool => ($entry['queue_status'] ?? '') === 'Waiting'
));
$inConsultation = array_values(array_filter(
    $todayQueue,
    static fn (array $entry): bool => ($entry['queue_status'] ?? '') === 'In Progress'
));
$checkedInAppointmentIds = [];
foreach ($todayQueue as $queueEntry) {
    $checkedInAppointmentIds[(int) ($queueEntry['appointment_id'] ?? 0)] = true;
}
$awaitingCheckIn = count(array_filter(
    $todayAppointments,
    static fn (array $appointment): bool => ($appointment['status'] ?? '') === 'Scheduled'
        && !isset($checkedInAppointmentIds[(int) ($appointment['appointment_id'] ?? 0)])
));
$activeQueue = array_values(array_filter(
    $todayQueue,
    static fn (array $entry): bool => in_array(($entry['queue_status'] ?? ''), ['Waiting', 'In Progress'], true)
));
usort($activeQueue, static function (array $left, array $right): int {
    $statusOrder = ['In Progress' => 0, 'Waiting' => 1];
    $statusDifference = ($statusOrder[$left['queue_status'] ?? ''] ?? 2)
        <=> ($statusOrder[$right['queue_status'] ?? ''] ?? 2);
    return $statusDifference !== 0
        ? $statusDifference
        : ((int) ($left['queue_number'] ?? 0) <=> (int) ($right['queue_number'] ?? 0));
});

$registryKpi = ['totalPatients' => 0, 'totalEncounters' => 0, 'completedCheckups' => 0, 'activePrescriptions' => 0];
$billingKpi = [
    'issuedInvoiceCount' => 0, 'openInvoiceCount' => 0, 'billedAmount' => 0.0,
    'outstandingBalance' => 0.0, 'collectedToday' => 0.0, 'collectedAllTime' => 0.0,
    'pendingPaymentCount' => 0,
];
$appointmentStatusCounts = ['Scheduled' => 0, 'Arrived' => 0, 'Completed' => 0, 'Cancelled' => 0, 'Missed' => 0];
$monthlyIncome = ['labels' => [], 'series' => []];
$services = ['labels' => [], 'series' => []];
$sexCounts = ['male' => 0, 'female' => 0];
$ageBrackets = [];
$recentPatients = [];
$rosterCounts = ['Patient' => 0, 'Guardian' => 0, 'Pediatrician' => 0, 'Staff' => 0, 'Administrator' => 0];
$monthlyActivity = ['labels' => [], 'appointments' => [], 'encounters' => []];
$bookingTypes = ['Online' => 0, 'Walk-in' => 0];
$doctorLoad = [];
$scheduleUtilization = ['labels' => [], 'booked' => [], 'capacity' => []];
$clinicalCounts = ['vitalSigns' => 0, 'immunizations' => 0, 'screenings' => 0, 'upcomingNextVisits' => 0];
$upcomingVisits = [];
$recentPayments = [];
$walkInsToday = 0;
$analyticsUnavailable = false;

try {
    $registryKpi = (new PediatricianMedicalRecordModel())->getClinicKpiSummary();
    $billingKpi = (new PatientInvoicesModel())->getBillingKpiSummary();
    $appointmentsModel = new AppointmentsModel();
    $appointmentStatusCounts = $appointmentsModel->getAllAppointmentStatusCounts();
    $bookingTypes = $appointmentsModel->getBookingTypeCounts();
    $doctorLoad = $appointmentsModel->getDoctorDailyLoad($today);
    $scheduleUtilization = $appointmentsModel->getUpcomingScheduleUtilization(7);
    $monthlyIncome = (new PaymentsModel())->getMonthlyCollected(6);
    $recentPayments = (new PaymentsModel())->getRecentPayments(5);
    $services = (new PediatricianDashboardModel())->getServiceDistribution(null);
    $monthlyActivity = (new PediatricianDashboardModel())->getMonthlyActivity(null, 6);

    $medicalRecordModel = new PediatricianMedicalRecordModel();
    $clinicalCounts = $medicalRecordModel->getClinicClinicalCounts();
    $upcomingVisits = $medicalRecordModel->getUpcomingNextVisits(30, 5);

    $patientsModel = new PatientsModel();
    $sexCounts = $patientsModel->getSexCounts();
    $ageBrackets = $patientsModel->getAgeBrackets();
    $recentPatients = $patientsModel->getRecent(5);

    $usersModel = new UsersModel();
    foreach (array_keys($rosterCounts) as $rosterRole) {
        $rosterCounts[$rosterRole] = $usersModel->countByRole($rosterRole);
    }

    $walkInsToday = (new QueueModel())->countTodayWalkIns();
} catch (\Throwable $e) {
    error_log('Admin dashboard analytics load failed: ' . $e->getMessage());
    $analyticsUnavailable = true;
}

$totalAppointmentsAllTime = array_sum($appointmentStatusCounts);
$onLeaveDoctors = count(array_filter(
    $doctorLoad,
    static fn (array $doctor): bool => ($doctor['status'] ?? '') === 'On Leave'
));

$clinicDashboard = [];
$dashboardSummary = [];
$adminChartData = [];
$clinicWorklists = [];
$clinicDashboardUnavailable = true;

try {
    $clinicDashboard = (new StaffDashboardService())->getDashboardData();
    $dashboardSummary = (array) ($clinicDashboard['summary'] ?? []);
    $clinicDashboardUnavailable = false;
} catch (\Throwable $e) {
    error_log('Admin clinic operations insights load failed: ' . $e->getMessage());
    $clinicDashboard = [];
    $dashboardSummary = [];
    $clinicDashboardUnavailable = true;
}

$clinicTake = static fn (string $key, $fallback = []) => (array) ($clinicDashboard[$key] ?? $fallback);
$adminMonthly = $clinicTake('monthlyActivity', ['labels' => [], 'appointments' => [], 'encounters' => [], 'income' => []]);
$adminRegistry = $clinicTake('registry', ['sex' => ['labels' => [], 'series' => []], 'ages' => ['labels' => [], 'series' => []]]);
$adminDoctors = $clinicTake('doctorThroughput');

$adminChartData = [
    'activity' => $adminMonthly,
    'income' => ['labels' => $adminMonthly['labels'] ?? [], 'series' => $adminMonthly['income'] ?? []],
    'queue' => $clinicTake('queueStatus', ['labels' => [], 'series' => []]),
    'hourly' => $clinicTake('hourlyBookings', ['labels' => [], 'series' => []]),
    'attendance' => $clinicTake('attendance', ['labels' => [], 'series' => []]),
    'payments' => $clinicTake('paymentMethods', ['labels' => [], 'series' => []]),
    'services' => $clinicTake('services', ['labels' => [], 'series' => []]),
    'milestones' => $clinicTake('milestoneCoverage', ['labels' => [], 'encounters' => [], 'doses' => []]),
    'doctors' => [
        'labels' => array_values(array_map(static fn (array $row): string => (string) ($row['doctor_name'] ?? 'Doctor'), $adminDoctors)),
        'booked' => array_values(array_map(static fn (array $row): int => (int) ($row['booked_today'] ?? 0), $adminDoctors)),
        'open' => array_values(array_map(static fn (array $row): int => (int) ($row['open_today'] ?? 0), $adminDoctors)),
        'served' => array_values(array_map(static fn (array $row): int => (int) ($row['served'] ?? 0), $adminDoctors)),
    ],
    'sex' => (array) ($adminRegistry['sex'] ?? ['labels' => [], 'series' => []]),
    'ages' => (array) ($adminRegistry['ages'] ?? ['labels' => [], 'series' => []]),
    'gauges' => [
        ['label' => 'Slot utilisation', 'value' => (float) ($dashboardSummary['slotUtilizationPct'] ?? 0)],
        ['label' => 'Visit completion', 'value' => (float) ($dashboardSummary['completionRatePct'] ?? 0)],
        ['label' => 'Registry completeness', 'value' => (float) ($dashboardSummary['registryCompletenessPct'] ?? 0)],
        ['label' => 'Charts with visits', 'value' => (int) ($dashboardSummary['totalPatients'] ?? 0) > 0
            ? round(((int) ($adminRegistry['chartCoverage'] ?? 0) / (int) $dashboardSummary['totalPatients']) * 100, 1)
            : 0.0],
    ],
];

$clinicWorklists = [
    'abnormalVitals' => $clinicTake('abnormalVitals'),
    'screeningFollowUps' => $clinicTake('screeningFollowUps'),
    'immunizations' => $clinicTake('immunizations'),
    'prescriptions' => $clinicTake('prescriptions'),
    'upcomingBirthdays' => $clinicTake('upcomingBirthdays'),
    'nextVisitReminders' => $clinicTake('nextVisitReminders'),
    'recordGaps' => $clinicTake('recordGaps')['recordGaps'] ?? [],
    'clinicWeek' => $clinicTake('clinicWeek'),
    'clinicRoster' => $clinicTake('clinicRoster'),
    'serviceCatalog' => $clinicTake('serviceCatalog'),
];

$clinicLinks = [
    'patients' => \PediaCare\Core\Router::url('/admin/appointment'),
    'appointments' => \PediaCare\Core\Router::url('/admin/appointment'),
    'medical_records' => \PediaCare\Core\Router::url('/admin/medical_record'),
    'billing' => \PediaCare\Core\Router::url('/admin/billing'),
    'schedule' => \PediaCare\Core\Router::url('/admin/schedule'),
    'providers' => \PediaCare\Core\Router::url('/admin/users'),
];

$adminDisplayName = trim(implode(' ', array_filter([
    $adminProfile['first_name'] ?? '',
    $adminProfile['middle_name'] ?? '',
    $adminProfile['last_name'] ?? '',
    $adminProfile['suffix'] ?? '',
], static fn ($part): bool => trim((string) $part) !== '')));
if ($adminDisplayName === '') {
    $adminDisplayName = $username !== '' ? $username : 'Administrator';
}

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Clinic Administration • <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/dashboard/dashboard.css?v=20261020-uiux18') ?>">
</head>
<body class="staff-dashboard-page admin-dashboard-page">
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="sq-dashboard">
                <?php
                    $role = 'administrator';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/header.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/banner.php';
                ?>
                <?php if ($dashboardError !== ''): ?>
                    <?php
                    $backendToastErrors = [$dashboardError];
                    require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                    ?>
                <?php endif; ?>

                <?php
                    require_once dirname(__DIR__, 2) . '/features/dashboard/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/analytics.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/activity.php';
                ?>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <script>
        window.PC_ADMIN_DASHBOARD_DATA = <?= json_encode([
            'monthlyIncome' => $monthlyIncome,
            'statusBreakdown' => [
                'labels' => array_keys($appointmentStatusCounts),
                'series' => array_values($appointmentStatusCounts),
            ],
            'services' => $services,
            'ageBrackets' => [
                'labels' => array_keys($ageBrackets),
                'series' => array_values($ageBrackets),
            ],
            'sexCounts' => [
                'labels' => ['Male', 'Female'],
                'series' => [$sexCounts['male'], $sexCounts['female']],
            ],
            'monthlyActivity' => $monthlyActivity,
            'bookingTypes' => [
                'labels' => array_keys($bookingTypes),
                'series' => array_values($bookingTypes),
            ],
            'scheduleUtilization' => $scheduleUtilization,
            'doctorLoad' => [
                'labels' => array_map(static fn (array $doctor): string => (string) $doctor['doctor_name'], $doctorLoad),
                'series' => array_map(static fn (array $doctor): int => (int) $doctor['appointment_count'], $doctorLoad),
            ],
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script>
        window.PC_CLINIC_DASHBOARD = <?= json_encode([
            'charts' => $adminChartData,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <?php if ($flashLogin): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const welcomeName = <?= json_encode($adminDisplayName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            if (window.Alert && typeof window.Alert.toastSuccess === 'function') {
                window.Alert.toastSuccess('Welcome back, ' + welcomeName + '!', {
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
                    title: 'Welcome back, ' + welcomeName + '!',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        });
    </script>
    <?php endif; ?>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/dashboard/dashboard.js?v=20261016-admin-insights2') ?>" type="module"></script>
</body>
</html>
