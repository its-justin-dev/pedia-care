<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Models\ServicesModel;
use PediaCare\Models\PediatriciansModel;
use PediaCare\Services\PatientsService;
use PediaCare\Services\QueueService;

RoleMiddleware::check(['Patient']);

$patientId = (int) Session::get('patient_id', 0);
$username  = (string) Session::get('username', 'Patient');

if ($patientId <= 0) {
    header('Location: ' . \PediaCare\Core\Router::url('/signin?logout=1'));
    exit;
}

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
$queueWebSocketPort = (int) \PediaCare\Configs\EnvHelper::get('QUEUE_WS_PORT');

$queueDoctors = [];
$servicesByDoctor = [];
$queuesByDoctor = [];
$queueBoardError = '';
$patientQueueTicket = null;
$patientQueueError = '';

try {
    (new QueueService())->markExpiredScheduledAppointmentsMissed();
} catch (\Throwable $e) {
    $queueBoardError = 'Expired appointment statuses could not be updated. Please refresh the page or try again later.';
    $patientQueueError = $queueBoardError;
    error_log('Failed to reconcile expired appointments on patient queue page: ' . $e->getMessage());
}

try {
    $queueDoctors = array_map(static function (array $d): array {
        $d['doctor_id'] = (int) ($d['pediatrician_id'] ?? 0);
        return $d;
    }, (new PediatriciansModel())->getAll());
    foreach ((new ServicesModel())->getAll() as $service) {
        $doctorId = (int) ($service['pediatrician_id'] ?? $service['doctor_id'] ?? 0);
        $typeName = trim((string) ($service['service_name'] ?? ''));
        if ($doctorId > 0 && $typeName !== '') {
            $servicesByDoctor[$doctorId][] = $typeName;
        }
    }

    foreach ($queueDoctors as $doctor) {
        $doctorId = (int) ($doctor['doctor_id'] ?? 0);
        if ($doctorId <= 0) {
            continue;
        }
        $queuesByDoctor[$doctorId] = [
            'In Progress' => [],
            'Waiting' => [],
            'Done' => [],
            'Skipped' => [],
        ];
    }

    foreach ((new QueueService())->getLiveQueueBoard(date('Y-m-d')) as $queueEntry) {
        $doctorId = (int) ($queueEntry['doctor_id'] ?? 0);
        $status = (string) ($queueEntry['queue_status'] ?? '');
        if (isset($queuesByDoctor[$doctorId][$status])) {
            $queuesByDoctor[$doctorId][$status][] = $queueEntry;
        }
    }
} catch (\Throwable $e) {
    $queueBoardError = 'The queue board could not be loaded. Please refresh the page or try again later.';
    error_log('Failed to load patient queue board: ' . $e->getMessage());
}

try {
    $patientHistory = (new PatientsService())->getFullHistory($patientId);
    if (!empty($patientHistory['error'])) {
        throw new \RuntimeException((string) $patientHistory['error']);
    }
    $patientQueuePatient = $patientHistory['patient'] ?? null;
    $appointments = $patientHistory['appointments'] ?? [];
    $today = date('Y-m-d');
    $currentTickets = [];
    $upcomingTickets = [];

    foreach ($appointments as $appointment) {
        $queueStatus = (string) ($appointment['queue_status'] ?? '');
        $appointmentDate = (string) ($appointment['appointment_date'] ?? '');
        $hasQueueNumber = (int) ($appointment['queue_number'] ?? 0) > 0;

        if ($appointmentDate === $today && $hasQueueNumber && in_array($queueStatus, ['In Progress', 'Waiting', 'Done', 'Skipped'], true)) {
            $currentTickets[] = $appointment;
        } elseif (
            $appointmentDate >= $today
            && (string) ($appointment['status'] ?? '') === 'Scheduled'
        ) {
            $upcomingTickets[] = $appointment;
        }
    }

    usort($currentTickets, static function (array $left, array $right): int {
        $statusPriority = ['In Progress' => 0];
        $priorityDifference = ($statusPriority[$left['queue_status']] ?? 2)
            <=> ($statusPriority[$right['queue_status']] ?? 2);
        if ($priorityDifference !== 0) {
            return $priorityDifference;
        }
        $updatedDifference = strcmp(
            (string) ($right['queue_updated_at'] ?? ''),
            (string) ($left['queue_updated_at'] ?? '')
        );
        if ($updatedDifference !== 0) {
            return $updatedDifference;
        }
        return (int) $left['queue_number'] <=> (int) $right['queue_number'];
    });
    usort($upcomingTickets, static function (array $left, array $right): int {
        return [$left['appointment_date'], $left['appointment_time'], $left['appointment_id']]
            <=> [$right['appointment_date'], $right['appointment_time'], $right['appointment_id']];
    });

    if ($currentTickets !== []) {
        $patientQueueTicket = $currentTickets[0] + ['ticket_context' => 'Current Queue'];
    } elseif ($upcomingTickets !== []) {
        $patientQueueTicket = $upcomingTickets[0] + ['ticket_context' => 'Next Appointment Queue'];
    }
} catch (\Throwable $e) {
    $patientQueueError = 'Your queue ticket could not be loaded. Please refresh the page or try again later.';
    error_log('Failed to load patient queue ticket: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Queue &bull; <?= htmlspecialchars($shortName) ?></title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/queue/queue.css?v=20261020-uiux18') ?>">
    <meta name="patient-queue-snapshot-url" content="<?= htmlspecialchars(\PediaCare\Core\Router::url('/api/patient/queue-snapshot'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="patient-queue-websocket-port" content="<?= $queueWebSocketPort ?>">
</head>
<body>
<div class="layout">
    <?php require_once dirname(__DIR__, 2) . '/components/sidebar.php'; ?>

    <main class="content">
        <div class="usr-container">
            <?php require_once dirname(__DIR__, 2) . '/features/queue/header.php'; ?>
            <?php require dirname(__DIR__, 2) . '/features/queue/table.php'; ?>
        </div>
    </main>
</div>
<script type="module" src="<?= \PediaCare\Core\Router::url('/public/scripts/features/queue/queue.js?v=20261011-modular-v1') ?>"></script>
</body>
</html>
