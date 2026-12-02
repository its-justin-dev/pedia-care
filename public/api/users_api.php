<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Controllers\UsersController;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. Only GET and POST requests are supported.']);
    exit;
}

try {
    $controller = new UsersController();
    $action     = trim((string) ($_GET['action'] ?? 'get_records'));

    switch ($action) {
        case 'get_records':
            $response = $controller->getAuthenticatedUsers($_GET);
            break;
        case 'get_details':
            $userId = filter_var($_GET['user_id'] ?? 0, FILTER_VALIDATE_INT);
            if ($userId <= 0) {
                $response = ['success' => false, 'error' => 'Invalid user ID.', 'code' => 400];
            } else {
                $response = $controller->getDetails($userId);
            }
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
    error_log('users_api.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An internal server error occurred.']);
}
