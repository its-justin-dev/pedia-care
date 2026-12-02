<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Core\Session;
use PediaCare\Services\PediatriciansService;
use PediaCare\Services\PediatricianDashboardService;
use PediaCare\Services\QueueService;

RoleMiddleware::check(['Pediatrician', 'Administrator']);

$userId = (int) Session::get('user_id', 0);
$userRole = (string) Session::get('user_role', 'Pediatrician');
$isAdministrator = $userRole === 'Administrator';
$doctor = null;
$doctorId = $isAdministrator ? null : 0;
$pediatricianUserId = $isAdministrator ? null : $userId;
$dashboardBasePath = $isAdministrator ? '/admin' : '/pediatrician';
$schedulePageUrl = \PediaCare\Core\Router::url($dashboardBasePath . '/schedule');
$dashboardError = '';
$dashboardUnavailable = false;

$flashLogin = (bool) Session::get('flash_login', false);
Session::remove('flash_login');

try {
    if (!$isAdministrator) {
        $doctor = (new PediatriciansService())->getPediatricianByUserId($userId);
        $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
    }
    (new QueueService())->markExpiredScheduledAppointmentsMissed();
    $dashboardData = (new PediatricianDashboardService())->getDashboardData($doctorId, $pediatricianUserId);
} catch (\Throwable $e) {
    error_log('Pediatrician dashboard load failed: ' . $e->getMessage());
    $dashboardData = null;
    $dashboardError = 'Dashboard data is temporarily unavailable. Please refresh the page or contact support if the problem continues.';
    $dashboardUnavailable = true;
}

$userFullName = 'Doctor';
if ($doctor && !$isAdministrator) {
    $userFullName = trim(($doctor['first_name'] ?? '') . ' ' . ($doctor['last_name'] ?? '')) ?: 'Doctor';
}

$dashboardSummary = $dashboardData['summary'] ?? [];
$clinicalStats = $dashboardData['clinicalStats'] ?? [];
$incomeSummary = $dashboardData['incomeSummary'] ?? [];
$recentInvoices = $dashboardData['recentInvoices'] ?? [];
$dashboardSummary = array_merge($dashboardSummary, $clinicalStats, $incomeSummary);
$todayAppointments = $dashboardData['todayAppointments'] ?? [];
$todayQueue = $dashboardData['todayQueue'] ?? [];
$recentCheckups = $dashboardData['recentCheckups'] ?? [];
$monthlyActivity = $dashboardData['monthlyActivity'] ?? ['labels' => [], 'appointments' => [], 'encounters' => []];
$monthlyIncome = $dashboardData['monthlyIncome'] ?? ['labels' => [], 'income' => []];
$services = $dashboardData['services'] ?? ['labels' => [], 'series' => []];
$statusBreakdown = $dashboardData['statusBreakdown'] ?? ['labels' => [], 'series' => []];
$ageGroups = $dashboardData['ageGroups'] ?? ['labels' => [], 'series' => []];
$milestones = $dashboardData['milestones'] ?? ['labels' => [], 'series' => []];
$followUps = $dashboardData['followUps'] ?? [];
$birthdays = $dashboardData['birthdays'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Care Dashboard • <?= htmlspecialchars((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME')) ?></title>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/dashboard/dashboard.css?v=20261020-uiux18') ?>">
</head>
<body class="pediatrician-dashboard-page">
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="sq-dashboard">
                <?php
                    $role = 'pediatrician';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/header.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/banner.php';
                ?>
                <?php
                $backendToastErrors = $dashboardError !== '' ? [$dashboardError] : [];
                $backendToastWarnings = $dashboardError === '' && !$isAdministrator && $doctorId <= 0
                    ? ['Your account does not have a doctor profile linked yet, so doctor-specific dashboard data cannot be displayed.']
                    : [];
                require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                ?>
                <?php
                    require_once dirname(__DIR__, 2) . '/features/dashboard/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/workload.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/income.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/analytics.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/insights.php';
                    require_once dirname(__DIR__, 2) . '/features/dashboard/reminders.php';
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
        window.PC_PEDIATRICIAN_DASHBOARD_DATA = <?= json_encode([
            'monthlyActivity' => $monthlyActivity,
            'monthlyIncome' => $monthlyIncome,
            'services' => $services,
            'statusBreakdown' => $statusBreakdown,
            'ageGroups' => $ageGroups,
            'milestones' => $milestones,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/dashboard/dashboard.js?v=20261016-pediainsights1') ?>" type="module"></script>
    <?php if ($flashLogin): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const userName = <?= json_encode($userFullName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            if (window.Alert) {
                window.Alert.toastSuccess('Welcome back, ' + userName + '!', {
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
                    title: 'Welcome back, ' + userName + '!',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
