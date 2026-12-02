<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Core\Csrf;
use PediaCare\Controllers\PatientsController;
use PediaCare\Controllers\SlotsController;
use PediaCare\Controllers\AppointmentsController;
use PediaCare\Controllers\CalendarController;
use PediaCare\Services\PatientsService;
use PediaCare\Services\QueueService;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\ServicesModel;
use PediaCare\Models\PediatriciansModel;
use PediaCare\Models\AppointmentsModel;

RoleMiddleware::check(['Patient']);

$patientId = (int) Session::get('patient_id', 0);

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
$userId = (int) Session::get('user_id', 0);
$username = (string) Session::get('username', 'Patient');
$userRole = (string) Session::get('user_role', 'Patient');

if ($patientId <= 0) {
    header('Location: ' . \PediaCare\Core\Router::url('/signin?logout=1'));
    exit;
}

$patientsController = new PatientsController();
$slotsController = new SlotsController();
$appointmentsController = new AppointmentsController();
$calendarController = new CalendarController();
$patientsService = new PatientsService();

$error = '';
$success = '';
$toastType = '';
$toastMessage = '';
$bookingCompleted = false;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $flash = Session::get('appointment_toast');
    Session::remove('appointment_toast');
    if (is_array($flash) && in_array($flash['type'] ?? '', ['success', 'error'], true)) {
        $toastType = (string) $flash['type'];
        $toastMessage = (string) ($flash['message'] ?? '');
        $success = $toastType === 'success' && ($flash['show_inline'] ?? true) ? $toastMessage : '';
        $error = $toastType === 'error' ? $toastMessage : '';
        $bookingCompleted = $toastType === 'success';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!Csrf::isValid($token)) {
        $error = 'Security validation failed (CSRF token expired). Please refresh and try again.';
    } else {
        $action = trim((string) ($_POST['action'] ?? ''));

        if ($action === 'cancel_appointment') {
            $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
            $reason = trim((string) ($_POST['reason'] ?? 'Cancelled by parent/guardian via patient portal'));

            if ($appointmentId <= 0) {
                $error = 'Invalid appointment specified.';
            } else {
                $cancelRes = $appointmentsController->cancel($appointmentId, $userId, $reason, $patientId);
                if (!empty($cancelRes['success'])) {
                    Session::set('appointment_toast', [
                        'type' => 'success',
                        'message' => 'Appointment No. ' . sprintf('%04d', $appointmentId) . ' has been cancelled successfully. The time slot is reopened.',
                    ]);
                    header('Location: ' . \PediaCare\Core\Router::url('/patient/appointments'));
                    exit;
                } else {
                    $error = (string) ($cancelRes['error'] ?? 'Could not cancel the appointment.');
                }
            }
        }
    }
}

$missedAppointmentUpdateError = '';
try {
    (new QueueService())->markExpiredScheduledAppointmentsMissed();
} catch (\Throwable $e) {
    error_log('Failed to reconcile expired appointments on patient appointments page: ' . $e->getMessage());
    $missedAppointmentUpdateError = 'Appointment statuses could not be refreshed. Please try again later.';
}

$patient = $patientsController->show($patientId);
$patientData = $patient;

$hasAppointments = false;
try {
    $appointmentsController = new AppointmentsController();
    $patientAppointments = $appointmentsController->byPatient($patientId);
    $hasAppointments = !empty($patientAppointments);
} catch (\Throwable $e) {
    error_log('Failed to check patient appointments: ' . $e->getMessage());
}
$patientData['hasAppointments'] = $hasAppointments;

$appointmentDateCounts = [];
try {
    $appointmentDateCounts = (new AppointmentsModel())->getPatientAppointmentDateCounts($patientId);
} catch (\Throwable $e) {
    error_log('Patient appointment date counts load failed: ' . $e->getMessage());
}

$servicesModel = new ServicesModel();
$comingSoonServiceCodes = ['PEDI_IMMUNIZATION', 'ACUTE_SICK_CARE'];
$services = array_values(array_filter(array_map(
    static fn (array $type): array => [
        'service_name' => trim((string) ($type['service_name'] ?? '')),
        'service_code' => trim((string) ($type['service_code'] ?? '')),
    ],
    $servicesModel->getAll()
), static fn (array $type): bool => $type['service_name'] !== ''));
usort($services, static fn (array $left, array $right): int => strnatcasecmp($left['service_name'], $right['service_name']));

$pediatriciansModel = new PediatriciansModel();
$doctors = array_map(static function (array $doc): array {
    $doc['doctor_id'] = (int) ($doc['pediatrician_id'] ?? 0);
    return $doc;
}, $pediatriciansModel->getAll());

$bookingFrom = date('Y-m-d');
$bookingTo = date('Y-m-d', strtotime('+180 days'));

$bookingCalendar = [];
foreach ($calendarController->range($bookingFrom, $bookingTo) as $c) {
    $bookingCalendar[(string) $c['calendar_date']] = [
        'open'      => (int) $c['is_open'] === 1,
        'status'    => (string) $c['availability_status'],
        'opening'   => $c['opening_time'] !== null && $c['opening_time'] !== '' ? substr((string) $c['opening_time'], 0, 5) : '',
        'closing'   => $c['closing_time'] !== null && $c['closing_time'] !== '' ? substr((string) $c['closing_time'], 0, 5) : '',
        'total'     => (int) ($c['total_slots'] ?? 0),
        'available' => (int) ($c['available_slots'] ?? 0),
        'booked'    => (int) ($c['booked_slots'] ?? 0),
        'holiday'   => (string) ($c['holiday_title'] ?? ''),
        'notes'     => (string) ($c['notes'] ?? ''),
    ];
}

$bookingSlots = [];
$slotPositionByDoctorDate = [];
$nowTs = time();
foreach ($slotsController->bookableRange($bookingFrom, $bookingTo) as $s) {
    $date = (string) $s['calendar_date'];
    $doctorId = (int) ($s['doctor_id'] ?? 0);
    $slotPositionKey = $date . ':' . $doctorId;
    $slotPositionByDoctorDate[$slotPositionKey] = ($slotPositionByDoctorDate[$slotPositionKey] ?? 0) + 1;
    $slotStatus = (string) $s['status'];
    $hasActiveAppointment = $s['appointment_id'] !== null;

    $state = match ($slotStatus) {
        'Available'     => $hasActiveAppointment ? 'filled' : 'available',
        'Booked_Online' => 'filled',
        'Booked_WalkIn' => 'filled',
        default         => 'blocked',
    };

    if ($state === 'available' && strtotime($s['calendar_date'] . ' ' . $s['start_time']) < $nowTs) {
        $state = 'blocked';
    }

    $bookingSlots[$date][] = [
        'id'       => (int) $s['slot_id'],
        'doctorId' => $doctorId,
        'start'    => formatTime12Hour((string) $s['start_time']),
        'startOrder' => (string) $s['start_time'],
        'end'      => formatTime12Hour((string) $s['end_time']),
        'state'    => $state,
        'position' => $slotPositionByDoctorDate[$slotPositionKey],
    ];
}

foreach ($bookingCalendar as $date => &$day) {
    $daySlots = $bookingSlots[$date] ?? [];
    $day['total'] = count($daySlots);
    $day['available'] = count(array_filter($daySlots, fn($x) => $x['state'] === 'available'));
    $day['booked'] = count(array_filter($daySlots, fn($x) => $x['state'] === 'filled'));
}
unset($day);

$bookingDates = array_keys($bookingCalendar);
sort($bookingDates);

$bookingPayload = [
    'today'    => $bookingFrom,
    'first'    => $bookingDates[0] ?? $bookingFrom,
    'last'     => $bookingDates === [] ? $bookingFrom : $bookingDates[count($bookingDates) - 1],
    'calendar' => $bookingCalendar,
    'slots'    => $bookingSlots,
];

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= htmlspecialchars(\PediaCare\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Appointments &amp; Booking Hub • <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/sweetalert2.min.css?v=11') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/appointment/appointment.css?v=20261020-modalup1') ?>">
</head>
<body>
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="usr-container">
                <?php
                    $role = 'patient';
                    require_once dirname(__DIR__, 2) . '/features/appointment/header.php';
                    require_once dirname(__DIR__, 2) . '/features/appointment/kpi.php';
                    require_once dirname(__DIR__, 2) . '/features/appointment/table.php';
                ?>
            </div>
        </main>
    </div>

    <?php require_once dirname(__DIR__, 2) . '/features/appointment/add_appointment.php'; ?>
    <script>
        window.PC_BOOKING_PAYLOAD = <?= json_encode($bookingPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <?php require_once dirname(__DIR__, 2) . '/features/appointment/cancel_modal.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= \PediaCare\Core\Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <?php if ($toastMessage !== ''): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const message = <?= json_encode($toastMessage, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const type = <?= json_encode($toastType, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const options = {
                position: 'top-end',
                timer: 4000,
                showConfirmButton: false,
                timerProgressBar: true
            };
            if (window.Alert) {
                type === 'success'
                    ? window.Alert.toastSuccess(message, options)
                    : window.Alert.toastError(message, options);
            }
        });
    </script>
    <?php endif; ?>
    <script>window.PC_BOOKING_COMPLETED = <?= $bookingCompleted ? 'true' : 'false' ?>;</script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/header.js?v=20261011-feature1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/alerts.js?v=20261011-feature1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/kpi.js?v=20261018-nocomment1') ?>"></script>
    <script>
        window.PC_PATIENT_SERVICES = <?= json_encode($services, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_PATIENT_DOCTORS = <?= json_encode($doctors, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_APPOINTMENT_DATE_COUNTS = <?= json_encode($appointmentDateCounts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.APPOINTMENT_API_URL = '<?= \PediaCare\Core\Router::url('/api/appointments') ?>';
    </script>
    <script>
        (function() {
            const namespace = 'patient_appointment';
            const filterIds = ['patientApptSearchInput'];

            if (window.PageStateManager) {
                filterIds.forEach(id => {
                    window.PageStateManager.bindInput(namespace, id);
                });
            }
        })();
    </script>
    <script src="<?= \PediaCare\Core\Router::url('/node_modules/fullcalendar/index.global.min.js') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/table.js?v=20261019-state1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/pediatrician_calendar.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/add_appointment.js?v=20261020-vitals4') ?>"></script>
    <script src="<?= \PediaCare\Core\Router::url('/public/scripts/features/appointment/cancel_modal.js?v=20261020-uiux1') ?>"></script>
</body>
</html>
