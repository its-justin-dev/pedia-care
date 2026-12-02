<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Core\Session;
use PediaCare\Core\Router;
use PediaCare\Services\PediatriciansService;
use PediaCare\Controllers\CalendarController;
use PediaCare\Controllers\SlotsController;

RoleMiddleware::check(['Pediatrician', 'Administrator']);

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

$userRole = (string) Session::get('user_role', 'Pediatrician');
$isAdministrator = $userRole === 'Administrator';

$doctorId = 0;
$doctorName = '';
$doctorLoadError = '';

$bookingFrom = date('Y-m-d');
$bookingTo = date('Y-m-d', strtotime('+180 days'));
$bookingCalendar = [];
$bookingSlots = [];
$walkInBookingPayload = [
    'today' => $bookingFrom,
    'initialDate' => $bookingFrom,
    'first' => $bookingFrom,
    'last' => $bookingTo,
    'calendar' => [],
    'slots' => [],
];

if (!$isAdministrator) {
    try {
        $doctor = (new PediatriciansService())->getPediatricianByUserId($userId);
        $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
        $doctorName = trim((string) (($doctor['first_name'] ?? '') . ' ' . ($doctor['last_name'] ?? '')));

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
                    'breakStart' => !empty($calendarDay['break_start_time']) ? substr((string) $calendarDay['break_start_time'], 0, 5) : '',
                    'breakEnd' => !empty($calendarDay['break_end_time']) ? substr((string) $calendarDay['break_end_time'], 0, 5) : '',
                    'slotDuration' => (int) ($calendarDay['slot_duration_mins'] ?? 30),
                    'maxAppointments' => (int) ($calendarDay['max_appointments'] ?? 20),
                    'holidayTitle' => (string) ($calendarDay['holiday_title'] ?? ''),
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
                    'status' => $slotStatus,
                    'appointmentId' => $slot['appointment_id'] ?? null,
                    'appointmentStatus' => $slot['appointment_status'] ?? null,
                ];
            }

            foreach ($bookingCalendar as $calendarDate => &$day) {
                $daySlots = $bookingSlots[$calendarDate] ?? [];
                $day['total'] = count($daySlots);
                $day['available'] = count(array_filter($daySlots, static fn (array $item): bool => $item['state'] === 'available'));
                $day['booked'] = count(array_filter($daySlots, static fn (array $item): bool => $item['state'] === 'filled'));
            }
            unset($day);

            $walkInBookingPayload = [
                'today' => $bookingFrom,
                'initialDate' => $bookingFrom,
                'first' => $bookingFrom,
                'last' => $bookingTo,
                'calendar' => $bookingCalendar,
                'slots' => $bookingSlots,
            ];
        } catch (\Throwable $e) {
            error_log('Pediatrician schedule availability load failed: ' . $e->getMessage());
            $doctorLoadError = 'Schedule availability could not be loaded right now. Please refresh the page or contact support.';
        }
    } catch (\Throwable $e) {
        error_log('Pediatrician schedule profile load failed: ' . $e->getMessage());
        $doctorLoadError = 'Your doctor profile could not be loaded right now. Please refresh the page or contact support.';
    }
}

$role = $isAdministrator ? 'administrator' : 'pediatrician';

$csrfToken = $_SESSION['csrf_token'] ?? '';
if (empty($csrfToken)) {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrfToken;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>My Schedule • <?= htmlspecialchars((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME')) ?></title>
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/features/appointment/add_appointment.css?v=20261020-modalup1') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/components/drawer.css?v=20261020-uiux18') ?>">
    <link rel="stylesheet" href="<?= Router::url('/public/styles/features/schedule/schedule.css?v=20261020-uiux18') ?>">
</head>
<body class="pediatrician-schedule-page">
    <div class="layout">
        <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

        <main class="content">
            <div class="sq-dashboard">
                <?php
                    $role = $isAdministrator ? 'administrator' : 'pediatrician';
                    require_once dirname(__DIR__, 2) . '/features/schedule/header.php';
                ?>

                <?php if ($doctorLoadError !== ''): ?>
                    <?php $backendToastErrors = [$doctorLoadError]; require dirname(__DIR__, 2) . '/components/backend_feedback.php'; ?>
                <?php endif; ?>

                <?php require_once dirname(__DIR__, 2) . '/features/schedule/calendar.php'; ?>

                <?php
                    $showAddSlotBtn = true;
                    $showPediatricianSelector = false;
                    $initialTitle = 'Selected date';
                    $initialSubtitle = 'Choose a date to see available time slots.';
                    require_once dirname(__DIR__, 2) . '/features/schedule/slot_details.php';
                ?>

                <?php if (!$isAdministrator && $doctorId <= 0): ?>
                    <p class="schedule-page-content">No doctor profile is linked to this account, so schedule availability cannot be displayed.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php
        $doctorId = $doctorId;
        $showPediatricianSelect = false;
        require_once dirname(__DIR__, 2) . '/features/schedule/add_slot_drawer.php';
    ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="<?= Router::url('/public/scripts/sweetalert2.all.min.js?v=11') ?>"><\/script>');
        }
    </script>
    <script src="<?= Router::url('/public/scripts/alert.js?v=20261013-v3') ?>"></script>
    <script src="<?= Router::url('/node_modules/fullcalendar/index.global.min.js') ?>"></script>
    <script>
        window.PC_CSRF_TOKEN = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_SCHEDULE_DOCTOR_ID = <?= json_encode($doctorId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_SCHEDULE_BOOKING_PAYLOAD = <?= json_encode($walkInBookingPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PC_SCHEDULE_ROLE = '<?= $role ?>';
        window.PC_SLOTS_API_URL = '<?= Router::url('/public/api/slots_api.php') ?>';
        window.PC_CALENDAR_API_URL = '<?= Router::url('/public/api/calendar_api.php') ?>';
    </script>
    <script src="<?= Router::url('/public/scripts/features/schedule/calendar.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= Router::url('/public/scripts/features/schedule/slot_details.js?v=20261018-nocomment1') ?>"></script>
    <script src="<?= Router::url('/public/scripts/features/schedule/add_slot.js?v=20261018-nocomment1') ?>"></script>
</body>
</html>
