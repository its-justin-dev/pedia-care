<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Core\Session;
use PediaCare\Models\ServicesModel;
use PediaCare\Models\PediatriciansModel;
use PediaCare\Services\PatientsService;
use PediaCare\Services\QueueService;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (Session::get('user_role', '') !== 'Patient') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Patient access is required.']);
    exit;
}

$patientId = (int) Session::get('patient_id', 0);
if ($patientId <= 0) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Patient profile could not be verified.']);
    exit;
}

try {
    $queueDoctors = (new PediatriciansModel())->getAll();
    $servicesByDoctor = [];
    foreach ((new ServicesModel())->getAll() as $service) {
        $doctorId = (int) ($service['pediatrician_id'] ?? $service['doctor_id'] ?? 0);
        $typeName = trim((string) ($service['service_name'] ?? ''));
        if ($doctorId > 0 && $typeName !== '') {
            $servicesByDoctor[$doctorId][] = $typeName;
        }
    }

    $queuesByDoctor = [];
    foreach ($queueDoctors as $doctor) {
        $doctorId = (int) ($doctor['pediatrician_id'] ?? $doctor['doctor_id'] ?? 0);
        if ($doctorId > 0) {
            $queuesByDoctor[$doctorId] = [
                'In Progress' => [],
                'Waiting' => [],
                'Done' => [],
                'Skipped' => [],
            ];
        }
    }

    foreach ((new QueueService())->getLiveQueueBoard(date('Y-m-d')) as $queueEntry) {
        $doctorId = (int) ($queueEntry['pediatrician_id'] ?? $queueEntry['doctor_id'] ?? 0);
        $status = (string) ($queueEntry['queue_status'] ?? '');
        if (isset($queuesByDoctor[$doctorId][$status])) {
            $queuesByDoctor[$doctorId][$status][] = $queueEntry;
        }
    }

    $patientHistory = (new PatientsService())->getFullHistory($patientId);
    if (!empty($patientHistory['error'])) {
        throw new RuntimeException((string) $patientHistory['error']);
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

    $patientQueueTicket = null;
    if ($currentTickets !== []) {
        $patientQueueTicket = $currentTickets[0] + ['ticket_context' => 'Current Queue'];
    } elseif ($upcomingTickets !== []) {
        $patientQueueTicket = $upcomingTickets[0] + ['ticket_context' => 'Next Appointment Queue'];
    }

    $queueBoardError = '';
    $patientQueueError = '';
    define('PEDIA_QUEUE_FRAGMENT_RENDER', true);

    ob_start();
    require dirname(__DIR__) . '/features/queue/table.php';
    $queueBoardHtml = ob_get_clean();

    echo json_encode([
        'success' => true,
        'queue_board' => $queueBoardHtml,
        'updated_at' => date(DATE_ATOM),
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('Patient queue snapshot failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Queue status could not be refreshed.']);
}