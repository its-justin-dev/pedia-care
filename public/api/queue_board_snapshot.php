<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Models\ServicesModel;
use PediaCare\Models\PediatriciansModel;
use PediaCare\Services\QueueService;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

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

    foreach ((new QueueService())->getPublicQueueBoard(date('Y-m-d')) as $queueEntry) {
        $doctorId = (int) ($queueEntry['pediatrician_id'] ?? $queueEntry['doctor_id'] ?? 0);
        $status = (string) ($queueEntry['queue_status'] ?? '');
        if (isset($queuesByDoctor[$doctorId][$status])) {
            $queuesByDoctor[$doctorId][$status][] = $queueEntry;
        }
    }

    $queueBoardError = '';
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
    error_log('Public queue board snapshot failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'The queue board could not be refreshed.']);
}
