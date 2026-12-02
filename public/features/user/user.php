<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$userId = (int)($_GET['user_id'] ?? 0);
$role = (string)($_GET['role'] ?? '');

if ($userId <= 0) {
    echo json_encode(['success' => false, 'error' => 'User ID required']);
    return;
}

$db = \PediaCare\Database\DatabaseConnection::getConnection();

$stmt = $db->prepare("
    SELECT u.*, p.patient_id, p.first_name AS patient_first_name, p.last_name AS patient_last_name,
           g.guardian_id, g.first_name AS guardian_first_name, g.last_name AS guardian_last_name,
           s.staff_id, s.first_name AS staff_first_name, s.last_name AS staff_last_name, s.job_title AS staff_job_title,
           a.administrator_id, a.first_name AS admin_first_name, a.last_name AS admin_last_name
    FROM users u
    LEFT JOIN patients p ON p.user_id = u.user_id
    LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
    LEFT JOIN staff s ON s.user_id = u.user_id
    LEFT JOIN administrators a ON a.user_id = u.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

echo json_encode([
    'success' => $user !== false,
    'user' => $user ?? null
]);