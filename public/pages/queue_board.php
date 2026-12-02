<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Models\ServicesModel;
use PediaCare\Models\PediatriciansModel;
use PediaCare\Services\QueueService;

$appConfig = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
$queueWebSocketPort = (int) \PediaCare\Configs\EnvHelper::get('QUEUE_WS_PORT');
$queueDoctors = [];
$servicesByDoctor = [];
$queuesByDoctor = [];
$queueBoardError = '';

try {
    $queueDoctors = array_map(static function (array $d): array {
        $d['doctor_id'] = (int) ($d['pediatrician_id'] ?? 0);
        return $d;
    }, (new PediatriciansModel())->getAll());
    foreach ((new ServicesModel())->getAll() as $service) {
        $doctorId = (int) ($service['doctor_id'] ?? 0);
        $typeName = trim((string) ($service['service_name'] ?? ''));
        if ($doctorId > 0 && $typeName !== '') {
            $servicesByDoctor[$doctorId][] = $typeName;
        }
    }

    foreach ($queueDoctors as $doctor) {
        $doctorId = (int) ($doctor['doctor_id'] ?? 0);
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
        $doctorId = (int) ($queueEntry['doctor_id'] ?? 0);
        $status = (string) ($queueEntry['queue_status'] ?? '');
        if (isset($queuesByDoctor[$doctorId][$status])) {
            $queuesByDoctor[$doctorId][$status][] = $queueEntry;
        }
    }
} catch (Throwable $e) {
    $queueBoardError = 'The queue board could not be loaded. Please try again later.';
    error_log('Failed to load public clinic queue board: ' . $e->getMessage());
}

define('PEDIA_QUEUE_FRAGMENT_RENDER', true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Today's Queue &bull; <?= htmlspecialchars($shortName, ENT_QUOTES) ?></title>
    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/queue_board/queue_board.css?v=20261018-nocomment1') ?>">
    <meta name="queue-board-snapshot-url" content="<?= htmlspecialchars(\PediaCare\Core\Router::url('/api/queue-board-snapshot'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="queue-board-websocket-port" content="<?= $queueWebSocketPort ?>">
</head>
<body>
<?php require dirname(__DIR__) . '/features/queue_board/screen.php'; ?>
<script src="<?= \PediaCare\Core\Router::url('/public/scripts/global.js?v=20261020-uiux29') ?>"></script>
<script type="module" src="<?= \PediaCare\Core\Router::url('/public/scripts/features/queue_board/queue_board.js?v=20261011-modular-v1') ?>"></script>
</body>
</html>
