<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Controllers\TransactionsController;
use PediaCare\Core\Session;

Session::start();
header('Content-Type: application/json; charset=utf-8');

$transactionId = (int) ($_GET['id'] ?? 0);
if ($transactionId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid transaction ID.']);
    exit;
}

try {
    $transactionsController = new TransactionsController();
    $transaction = $transactionsController->show($transactionId);

    if (!$transaction) {
        http_response_code(404);
        echo json_encode(['error' => 'Transaction not found.']);
        exit;
    }

    echo json_encode($transaction);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
