<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Core\Session;
use PediaCare\Core\Router;
use PediaCare\Core\Csrf;
use PediaCare\Services\PediatriciansService;
use PediaCare\Services\QueueService;
use PediaCare\Services\AppointmentsService;
use PediaCare\Controllers\CalendarController;
use PediaCare\Controllers\SlotsController;
use PediaCare\Models\AppointmentsModel;
use PediaCare\Models\ServicesModel;

RoleMiddleware::check(['Pediatrician']);

$userId = (int) Session::get('user_id', 0);

function formatTime12Hour(string $time24): string {
    $time = substr($time24, 0, 5);
    $parts = explode(':', $time);
    if (count($parts) !== 2) return $time;
    $hour = (int) $parts[0];
    $minute = $parts[1];
    $period = $hour >= 12 ? 'PM' : 'AM';
    $hour12 = $hour % 12;
    if ($hour12 === 0) $hour12 = 12;
    return $hour12 . ':' . $minute . ' ' . $period;
}
$doctorId = 0;
$search = trim((string) ($_GET['search'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$date = array_key_exists('date', $_GET) ? trim((string) $_GET['date']) : date('Y-m-d');
$serviceId = filter_var($_GET['service_id'] ?? 0, FILTER_VALIDATE_INT);
$serviceId = $serviceId === false ? 0 : max(0, $serviceId);
$allowedStatuses = ['Scheduled', 'Arrived', 'Completed', 'Cancelled', 'Missed'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}
$dateValue = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
if ($date !== '' && (!$dateValue || $dateValue->format('Y-m-d') !== $date)) {
    $date = date('Y-m-d');
}
$services = [];
$appointmentDateCounts = [];
$statusCounts = ['Scheduled' => 0, 'Arrived' => 0, 'Completed' => 0, 'Cancelled' => 0, 'Missed' => 0];
$appointments = [];
$totalAppointments = 0;
$loadError = '';
$appointmentEditFlash = null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $appointmentEditFlash = Session::get('pediatrician_appointment_edit_flash');
    Session::remove('pediatrician_appointment_edit_flash');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'update_staff_appointment') {
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $returnDate = trim((string) ($_POST['return_date'] ?? ''));
    if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
        Session::set('pediatrician_appointment_edit_flash', [
            'type' => 'error',
            'message' => 'Your security token expired. Refresh the page and try again.',
        ]);
    } else {
        $editResult = (new AppointmentsService())->updateStaffAppointment(
            $appointmentId,
            (int) ($_POST['slot_id'] ?? 0),
            (int) ($_POST['service_id'] ?? 0),
            trim((string) ($_POST['status'] ?? '')),
            trim((string) ($_POST['remarks'] ?? '')),
            [
                'temperature_c' => trim((string) ($_POST['temperature_c'] ?? '')),
                'pulse_rate_bpm' => trim((string) ($_POST['pulse_rate_bpm'] ?? '')),
                'respiratory_rate_per_min' => trim((string) ($_POST['respiratory_rate_per_min'] ?? '')),
                'systolic_bp_mmhg' => trim((string) ($_POST['systolic_bp_mmhg'] ?? '')),
                'diastolic_bp_mmhg' => trim((string) ($_POST['diastolic_bp_mmhg'] ?? '')),
                'oxygen_saturation_pct' => trim((string) ($_POST['oxygen_saturation_pct'] ?? '')),
                'weight_kg' => trim((string) ($_POST['weight_kg'] ?? '')),
                'height_cm' => trim((string) ($_POST['height_cm'] ?? '')),
                'head_circumference_cm' => trim((string) ($_POST['head_circumference_cm'] ?? '')),
                'notes' => trim((string) ($_POST['vital_notes'] ?? '')),
            ]
        );
        if (!empty($editResult['success'])) {
            Session::set('pediatrician_appointment_edit_flash', [
                'type' => 'success',
                'message' => 'Appointment No. ' . sprintf('%05d', $appointmentId) . ' was updated successfully.',
            ]);
            $returnDate = (string) ($editResult['appointment_date'] ?? $returnDate);
        } else {
            Session::set('pediatrician_appointment_edit_flash', [
                'type' => 'error',
                'message' => (string) ($editResult['error'] ?? 'The appointment could not be updated.'),
            ]);
        }
    }
    header('Location: ' . Router::url('/pediatrician/appointment') . '?date=' . rawurlencode($returnDate));
    exit;
}

try {
    $doctor = (new PediatriciansService())->getPediatricianByUserId($userId);
    $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
    if ($doctorId > 0) {
        try {
            (new QueueService())->markExpiredScheduledAppointmentsMissed();
        } catch (\Throwable $e) {
            error_log('Failed to reconcile expired appointments on pediatrician appointment page: ' . $e->getMessage());
            $loadError = 'Appointment statuses could not be refreshed. Queue and appointment records may be temporarily out of sync.';
        }

        $appointmentsModel = new AppointmentsModel();
        $services = (new ServicesModel())->getActive();
        $appointmentDateCounts = $appointmentsModel->getDoctorAppointmentDateCounts($doctorId);
        $serviceIds = array_map(static fn (array $type): int => (int) $type['service_id'], $services);
        if ($serviceId > 0 && !in_array($serviceId, $serviceIds, true)) {
            $serviceId = 0;
        }
        $statusCounts = $appointmentsModel->getDoctorAppointmentStatusCounts($doctorId);

        $filters = [];
        if ($date !== '') {
            $filters['date'] = $date;
        }
        if ($status !== '') {
            $filters['status'] = $status;
        }
        if ($serviceId > 0) {
            $filters['service_id'] = $serviceId;
        }
        if ($search !== '') {
            $filters['search'] = $search;
        }

        $totalAppointments = $appointmentsModel->countDoctorAppointments($doctorId, $filters);
        $appointments = $appointmentsModel->getDoctorAppointments($doctorId, $filters, max(1, $totalAppointments));
    }
} catch (\Throwable $e) {
    error_log('Pediatrician appointment worklist load failed: ' . $e->getMessage());
    $loadError = 'Appointments could not be loaded right now. Please refresh the page or contact support.';
}

$bookingFrom = date('Y-m-d');
$bookingTo = date('Y-m-d', strtotime('+180 days'));
$bookingCalendar = [];
$bookingSlots = [];
try {
    foreach ((new CalendarController())->range($bookingFrom, $bookingTo) as $calendarDay) {
        $calendarDate = (string) ($calendarDay['calendar_date'] ?? '');
        if ($calendarDate === '') {
            continue;
        }
        $bookingCalendar[$calendarDate] = [
            'open' => (int) ($calendarDay['is_open'] ?? 0) === 1,
            'status' => (string) ($calendarDay['availability_status'] ?? ''),
            'opening' => !empty($calendarDay['opening_time']) ? substr((string) $calendarDay['opening_time'], 0, 5) : '',
            'closing' => !empty($calendarDay['closing_time']) ? substr((string) $calendarDay['closing_time'], 0, 5) : '',
            'notes' => (string) ($calendarDay['notes'] ?? ''),
        ];
    }

    $nowTimestamp = time();
    foreach ((new SlotsController())->bookableRange($bookingFrom, $bookingTo) as $slot) {
        $calendarDate = (string) ($slot['calendar_date'] ?? '');
        $slotStatus = (string) ($slot['status'] ?? '');
        $hasAppointment = ($slot['appointment_id'] ?? null) !== null;
        $slotState = $slotStatus === 'Available'
            ? ($hasAppointment ? 'filled' : 'available')
            : (in_array($slotStatus, ['Booked_Online', 'Booked_WalkIn'], true) ? 'filled' : 'blocked');
        if ($slotState === 'available' && strtotime($calendarDate . ' ' . (string) ($slot['start_time'] ?? '00:00:00')) < $nowTimestamp) {
            $slotState = 'blocked';
        }
        $bookingSlots[$calendarDate][] = [
            'id' => (int) ($slot['slot_id'] ?? 0),
            'calendarId' => (int) ($slot['calendar_id'] ?? 0),
            'doctorId' => (int) ($slot['doctor_id'] ?? $slot['pediatrician_id'] ?? 0),
            'start' => formatTime12Hour((string) ($slot['start_time'] ?? '')),
            'startOrder' => (string) ($slot['start_time'] ?? ''),
            'end' => formatTime12Hour((string) ($slot['end_time'] ?? '')),
            'state' => $slotState,
        ];
    }

    foreach ($bookingCalendar as $calendarDate => &$day) {
        $daySlots = $bookingSlots[$calendarDate] ?? [];
        $day['total'] = count($daySlots);
        $day['available'] = count(array_filter($daySlots, static fn (array $item): bool => $item['state'] === 'available'));
        $day['booked'] = count(array_filter($daySlots, static fn (array $item): bool => $item['state'] === 'filled'));
    }
    unset($day);
} catch (\Throwable $e) {
    error_log('Pediatrician appointment availability load failed: ' . $e->getMessage());
}
$walkInBookingPayload = [
    'today' => $bookingFrom,
    'initialDate' => $date !== '' && isset($bookingCalendar[$date]) ? $date : $bookingFrom,
    'first' => $bookingFrom,
    'last' => $bookingTo,
    'calendar' => $bookingCalendar,
    'slots' => $bookingSlots,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= htmlspecialchars(\PediaCare\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="pediatrician-queue-status-url" content="<?= htmlspecialchars(\PediaCare\Core\Router::url('/api/pediatrician/appointment/queue-status'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="pediatrician-clinical-encounter-url" content="<?= htmlspecialchars(\PediaCare\Core\Router::url('/api/pediatrician/appointment/clinical-encounter'), ENT_QUOTES, 'UTF-8') ?>">
    <title>Appointment • <?= htmlspecialchars((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME')) ?></title>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/node_modules/tabulator-tables/dist/css/tabulator.min.css?v=20261018-nohistory1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/vendor/tabulator-pedia.css?v=20261020-vitals3') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/appointment.css?v=20261020-modalup1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/components/modal.css?v=20261020-modalup1') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/register/register.css?v=20261020-uiux18') ?>">
</head>
<body>
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="usr-container pediatrician-appointment-page">
                <?php
                    $role = 'pediatrician';
                    // Pediatricians do not handle billing — invoice drawer intentionally not loaded (restore: set flag true and re-add the script/BILLING_PAGE_URL lines).
                    $pediatricianShowInvoiceDrawer = false;
                    require_once dirname(__DIR__, 2) . '/features/appointment/header.php';
                    require_once dirname(__DIR__, 2) . '/features/appointment/alerts.php';
                    require_once dirname(__DIR__, 2) . '/features/appointment/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/appointment/table.php';
                    require_once dirname(__DIR__, 2) . '/features/appointment/consultation.php';
                    require_once dirname(__DIR__, 2) . '/features/appointment/edit_drawer.php';
                    if ($pediatricianShowInvoiceDrawer) {
                        require_once dirname(__DIR__, 2) . '/features/appointment/invoice.php';
                    }
                ?>
            </div>
        </main>
    </div>
    <script src="<?= \PediaCare\Core\Router::url('/node_modules/fullcalendar/index.global.min.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/header.js?v=20261011-feature1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/alerts.js?v=20261011-feature1') ?>"></script>
    <script>
        window.APPOINTMENT_API_URL = '<?= \PediaCare\Core\Router::url('/api/appointments') ?>';
        window.APPOINTMENT_ROLE = 'pediatrician';
        window.PC_SERVICES = <?= json_encode($services ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_APPOINTMENT_DATE_COUNTS = <?= json_encode($appointmentDateCounts ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_WALKIN_BOOKING_PAYLOAD = <?= json_encode($walkInBookingPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_PEDIATRICIAN_APPOINTMENT_EDIT_FLASH = <?= json_encode($appointmentEditFlash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        <?php if ($pediatricianShowInvoiceDrawer): ?>
        window.BILLING_PAGE_URL = '<?= \PediaCare\Core\Router::url('/pediatrician/billing') ?>';
        <?php endif; ?>
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/kpi.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/table.js?v=20261019-state1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/pediatrician_calendar.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/chart.umd.js?v=4.5.1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/who_growth_reference_5_12.js?v=20261012-age12lms1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/consultation.js?v=20261020-draft1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/node_modules/tabulator-tables/dist/js/tabulator.min.js?v=20261018-nohistory1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/rxControl.js?v=20261018-reflink1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/rxTable.js?v=20261019-reqbadge1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/immunizationTable.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/rxTableReadOnly.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/immunizationTableReadOnly.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/developmentalDomainTable.js?v=20261019-v2') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/clinicalScreeningTable.js?v=20261019-v1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/vitalSignsTable.js?v=20261019-vitals1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/encounterHistoryTable.js?v=20261019-encounter1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/vendor/physicalExamTable.js?v=20261019-physexam2') ?>"></script>
    <?php if ($pediatricianShowInvoiceDrawer): ?>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/invoice.js?v=20261019-pinfo1') ?>"></script>
    <?php endif; ?>
    <script>
        (function() {
            const namespace = 'pediatrician_appointment';
            const filterIds = ['pediatricianApptSearchInput'];

            if (window.PageStateManager) {
                filterIds.forEach(id => {
                    window.PageStateManager.bindInput(namespace, id);
                });
            }
        })();
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/edit_drawer.js?v=20261020-vitals4') ?>"></script>
</body>
</html>
