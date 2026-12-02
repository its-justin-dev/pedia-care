<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Core\Session;

Session::start();

try {
    $pdo = \PediaCare\Database\DatabaseConnection::getConnection();
    
    $stmt = $pdo->query("
        SELECT 
            p.pediatrician_id,
            CONCAT(p.first_name, ' ', p.last_name) as full_name,
            p.first_name,
            p.last_name
        FROM pediatricians p
        ORDER BY p.last_name, p.first_name
    ");
    
    $pediatricians = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'pediatricians' => $pediatricians
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    
} catch (\Throwable $e) {
    error_log('Pediatricians list API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load pediatricians list.'
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
