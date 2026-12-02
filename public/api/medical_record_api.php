<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Controllers\MedicalRecordController;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. Only GET requests are supported.']);
    exit;
}

try {
    $controller = new MedicalRecordController();
    $action     = trim((string) ($_GET['action'] ?? 'get_records'));

    switch ($action) {
        case 'get_records':
            $response = $controller->getAuthenticatedPediatricianRecords($_GET);
            break;
        case 'get_kpi':
            $response = $controller->getAuthenticatedPediatricianKpi($_GET);
            break;
        case 'get_patient_record':
            $response = $controller->getPatientMedicalRecord($_GET);
            break;
        default:
            $response = ['success' => false, 'error' => 'Invalid action specified.', 'code' => 400];
    }

    if (isset($response['code'])) {
        http_response_code($response['code']);
        unset($response['code']);
    }

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (\Throwable $e) {
    error_log('medical_record_api.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An internal server error occurred.']);
}
