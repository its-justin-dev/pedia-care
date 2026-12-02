<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Core\Csrf;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\AppointmentsModel;
use PediaCare\Services\QueueService;
use PediaCare\Services\StaffService;
use PediaCare\Services\StaffDashboardService;

RoleMiddleware::check(['Staff', 'Receptionist', 'Administrator']);

$username = (string) Session::get('username', 'Staff');
$userRole = (string) Session::get('user_role', 'Staff');
$userId = (int) Session::get('user_id', 0);
$staffService = new StaffService();
$staffProfile = null;
$dashboardError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'update_staff_photo') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
        $dashboardError = 'Your security token has expired. Refresh the page and try again.';
    } else {
        $photoResult = $staffService->updateStaffProfilePhoto($userId, $_FILES['photo'] ?? null);
        if (!empty($photoResult['success'])) {
            Session::set('staff_dashboard_photo_flash', 'Profile photo updated successfully.');
            header('Location: ' . \PediaCare\Core\Router::url('/staff/dashboard'));
            exit;
        }
        $dashboardError = (string) ($photoResult['error'] ?? 'Your profile photo could not be saved. Please try again.');
    }
}

$photoFlash = (string) Session::get('staff_dashboard_photo_flash', '');
Session::remove('staff_dashboard_photo_flash');

$flashLogin = (bool) Session::get('flash_login', false);
Session::remove('flash_login');

$today = date('Y-m-d');
$todayAppointments = [];
$todayQueue = [];

try {
    $staffProfile = $staffService->getStaffByUserId($userId);
    (new QueueService())->markExpiredScheduledAppointmentsMissed();
    $todayAppointments = (new AppointmentsModel())->getAllAppointments(null, $today);
    $todayQueue = (new QueueService())->getLiveQueueBoard($today);
} catch (\Throwable $e) {
    error_log('Staff dashboard load failed: ' . $e->getMessage());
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

$todayLabel = date('l, F j, Y');

$dashboardSummary = [];
$staffDashboard = [];
$recentReceipts = [];
$outstandingInvoices = [];
$upcomingAppointments = [];
$recentEncounters = [];
$dashboardUnavailable = false;

try {
    $staffDashboard = (new StaffDashboardService())->getDashboardData();
    $dashboardSummary = $staffDashboard['summary'];
    $recentReceipts = $staffDashboard['recentReceipts'];
    $outstandingInvoices = $staffDashboard['outstandingInvoices'];
    $upcomingAppointments = $staffDashboard['upcomingAppointments'];
    $recentEncounters = $staffDashboard['recentEncounters'];
} catch (\Throwable $e) {
    error_log('Staff dashboard insights load failed: ' . $e->getMessage());
    $dashboardUnavailable = true;
}

$staffTake = static function (string $key, $fallback = []) use ($staffDashboard) {
    return $staffDashboard[$key] ?? $fallback;
};

$staffRegistry = (array) $staffTake('registry', ['sex' => ['labels' => [], 'series' => []], 'ages' => ['labels' => [], 'series' => []]]);
$staffMonthly = (array) $staffTake('monthlyActivity', ['labels' => [], 'appointments' => [], 'encounters' => [], 'income' => []]);
$staffDoctors = (array) $staffTake('doctorThroughput', []);

$staffChartData = [
    'activity' => $staffMonthly,
    'income' => ['labels' => $staffMonthly['labels'] ?? [], 'series' => $staffMonthly['income'] ?? []],
    'queue' => (array) $staffTake('queueStatus', ['labels' => [], 'series' => []]),
    'hourly' => (array) $staffTake('hourlyBookings', ['labels' => [], 'series' => []]),
    'attendance' => (array) $staffTake('attendance', ['labels' => [], 'series' => []]),
    'payments' => (array) $staffTake('paymentMethods', ['labels' => [], 'series' => []]),
    'services' => (array) $staffTake('services', ['labels' => [], 'series' => []]),
    'milestones' => (array) $staffTake('milestoneCoverage', ['labels' => [], 'encounters' => [], 'doses' => []]),
    'doctors' => [
        'labels' => array_values(array_map(static fn (array $row): string => (string) ($row['doctor_name'] ?? 'Doctor'), $staffDoctors)),
        'booked' => array_values(array_map(static fn (array $row): int => (int) ($row['booked_today'] ?? 0), $staffDoctors)),
        'open' => array_values(array_map(static fn (array $row): int => (int) ($row['open_today'] ?? 0), $staffDoctors)),
        'served' => array_values(array_map(static fn (array $row): int => (int) ($row['served'] ?? 0), $staffDoctors)),
    ],
    'sex' => (array) ($staffRegistry['sex'] ?? ['labels' => [], 'series' => []]),
    'ages' => (array) ($staffRegistry['ages'] ?? ['labels' => [], 'series' => []]),
    'gauges' => [
        ['label' => 'Slot utilisation', 'value' => (float) ($dashboardSummary['slotUtilizationPct'] ?? 0)],
        ['label' => 'Visit completion', 'value' => (float) ($dashboardSummary['completionRatePct'] ?? 0)],
        ['label' => 'Registry completeness', 'value' => (float) ($dashboardSummary['registryCompletenessPct'] ?? 0)],
        ['label' => 'Charts with visits', 'value' => (int) ($dashboardSummary['totalPatients'] ?? 0) > 0
            ? round(((int) ($staffRegistry['chartCoverage'] ?? 0) / (int) $dashboardSummary['totalPatients']) * 100, 1)
            : 0.0],
    ],
];

$clinicWorklists = [
    'abnormalVitals' => (array) $staffTake('abnormalVitals'),
    'screeningFollowUps' => (array) $staffTake('screeningFollowUps'),
    'immunizations' => (array) $staffTake('immunizations'),
    'prescriptions' => (array) $staffTake('prescriptions'),
    'upcomingBirthdays' => (array) $staffTake('upcomingBirthdays'),
    'nextVisitReminders' => (array) $staffTake('nextVisitReminders'),
    'recordGaps' => (array) ($staffTake('recordGaps')['recordGaps'] ?? []),
    'clinicWeek' => (array) $staffTake('clinicWeek'),
    'clinicRoster' => (array) $staffTake('clinicRoster'),
    'serviceCatalog' => (array) $staffTake('serviceCatalog'),
];

$clinicLinks = [
    'patients' => \PediaCare\Core\Router::url('/staff/appointment'),
    'appointments' => \PediaCare\Core\Router::url('/staff/appointment'),
    'medical_records' => \PediaCare\Core\Router::url('/staff/medical_record'),
    'billing' => \PediaCare\Core\Router::url('/staff/billing'),
    'schedule' => \PediaCare\Core\Router::url('/staff/schedule'),
    'providers' => \PediaCare\Core\Router::url('/staff/schedule'),
];

$staffDisplayName = trim(implode(' ', array_filter([
    $staffProfile['first_name'] ?? '',
    $staffProfile['middle_name'] ?? '',
    $staffProfile['last_name'] ?? '',
    $staffProfile['suffix'] ?? '',
], static fn ($part): bool => trim((string) $part) !== '')));
if ($staffDisplayName === '') {
    $staffDisplayName = $username !== '' ? $username : 'Staff';
}

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Clinic Operations • <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/dashboard/dashboard.css?v=20261020-uiux18') ?>">
</head>
<body class="staff-dashboard-page">
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="sq-dashboard">
                <?php
                    $role = 'staff';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/header.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/banner.php';
                ?>
                <?php if ($dashboardError !== ''): ?>
                    <?php
                    $backendToastErrors = [$dashboardError];
                    require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                    ?>
                <?php endif; ?>

                <?php if ($photoFlash !== ''): ?>
                    <p class="staff-dashboard-photo-success" role="status"><?= htmlspecialchars($photoFlash, ENT_QUOTES, 'UTF-8') ?></p>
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
    <?php if ($flashLogin): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const welcomeName = <?= json_encode($staffDisplayName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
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
    <script>
        window.PC_CLINIC_DASHBOARD = <?= json_encode([
            'charts' => $staffChartData,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/dashboard/dashboard.js?v=20261016-clinic-bundles1') ?>" type="module"></script>
</body>
</html>
