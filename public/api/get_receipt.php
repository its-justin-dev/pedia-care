<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Database\DatabaseConnection;
use PediaCare\Core\Session;

Session::start();
header('Content-Type: application/json; charset=utf-8');

$paymentId = (int) ($_GET['id'] ?? 0);
if ($paymentId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payment ID.']);
    exit;
}

try {
    $db = DatabaseConnection::getConnection();
    $stmt = $db->prepare('
        SELECT r.receipt_number, r.receipt_date, r.total_paid,
               p.payment_method,
               t.checkup_amount, t.medicine_amount,
               CONCAT(pat.first_name, " ", pat.last_name) AS patient_name
        FROM receipts r
        JOIN payments p ON r.payment_id = p.payment_id
        JOIN transactions t ON p.transaction_id = t.transaction_id
        JOIN patients pat ON t.patient_id = pat.patient_id
        WHERE p.payment_id = :id
    ');
    $stmt->execute([':id' => $paymentId]);
    $receipt = $stmt->fetch();

    if (!$receipt) {
        http_response_code(404);
        echo json_encode(['error' => 'Receipt not found.']);
        exit;
    }

    echo json_encode($receipt);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
