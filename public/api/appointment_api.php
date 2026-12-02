<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Controllers\AppointmentsController;
use PediaCare\Core\Csrf;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    $controller = new AppointmentsController();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = trim((string) ($_GET['action'] ?? 'get_appointments'));

        switch ($action) {
            case 'get_appointments':
                $response = $controller->getAuthenticatedAppointments($_GET);
                break;
            case 'get_kpi':
                $response = $controller->getAppointmentKpi();
                break;
            case 'get_invoice':
                $appointmentId = (int) ($_GET['appointment_id'] ?? 0);
                if ($appointmentId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid appointment ID.', 'code' => 400];
                } else {
                    $response = $controller->getInvoiceByAppointment(['appointment_id' => $appointmentId]);
                }
                break;
            case 'search_patients':
                $query = trim($_GET['query'] ?? '');
                if (strlen($query) < 2) {
                    $response = ['success' => true, 'patients' => []];
                } else {
                    $filters = [
                        'first_name' => trim($_GET['first_name'] ?? ''),
                        'middle_name' => trim($_GET['middle_name'] ?? ''),
                        'last_name' => trim($_GET['last_name'] ?? ''),
                        'contact' => trim($_GET['contact'] ?? ''),
                        'address' => trim($_GET['address'] ?? ''),
                        'guardian_first' => trim($_GET['guardian_first'] ?? ''),
                        'guardian_middle' => trim($_GET['guardian_middle'] ?? ''),
                        'guardian_last' => trim($_GET['guardian_last'] ?? ''),
                    ];
                    
                    $patientsController = new \PediaCare\Controllers\PatientsController();
                    $response = $patientsController->searchWithFilters($query, $filters);
                }
                break;
            case 'get_patient_details':
                $patientId = (int) ($_GET['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    $response = ['success' => false, 'message' => 'Invalid patient ID'];
                } else {
                    $patientsController = new \PediaCare\Controllers\PatientsController();
                    $response = $patientsController->getPatientDetails($patientId);
                }
                break;
            case 'get_appointment':
                $appointmentId = (int) ($_GET['appointment_id'] ?? 0);
                if ($appointmentId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid appointment ID.', 'code' => 400];
                } else {
                    $response = $controller->getAppointmentById($appointmentId);
                }
                break;
            default:
                $response = ['success' => false, 'error' => 'Invalid action specified.', 'code' => 400];
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        $rawInput = file_get_contents('php://input');

        if (str_contains($contentType, 'application/json') && is_string($rawInput) && trim($rawInput) !== '') {
            $decodedInput = json_decode($rawInput, true);
            $input = is_array($decodedInput) ? $decodedInput : [];
        } else {
            $input = $_POST;
        }

        if ($input === [] && is_string($rawInput) && trim($rawInput) !== '') {
            parse_str($rawInput, $input);
        }

        $action = trim((string) ($input['action'] ?? ''));

        switch ($action) {
            case 'book_appointment':
                if (!Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
                    $response = ['success' => false, 'error' => 'Security validation failed. Refresh the page and try again.', 'code' => 403];
                } else {
                    $response = $controller->book($input);
                }
                break;
            case 'update_waiting_appointment':
                if (!Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
                    $response = ['success' => false, 'error' => 'Security validation failed. Refresh the page and try again.', 'code' => 403];
                } else {
                    $response = $controller->updateWaitingAppointment($input);
                }
                break;
            case 'create_walk_in_appointment':
                if (!Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
                    $response = ['success' => false, 'error' => 'Security validation failed. Refresh the page and try again.', 'code' => 403];
                } else {
                    $photo = $_FILES['photo'] ?? null;
                    $response = $controller->createWalkInAppointment($input, $photo);
                }
                break;
            case 'get_invoice':
                $response = $controller->getInvoiceByAppointment($input);
                break;
            case 'update_staff_appointment':
                if (!Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
                    $response = ['success' => false, 'error' => 'Security validation failed. Refresh the page and try again.', 'code' => 403];
                } else {
                    $response = $controller->updateStaffAppointment($input);
                }
                break;
            default:
                $response = ['success' => false, 'error' => 'Invalid action specified.', 'code' => 400];
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed. Only GET and POST requests are supported.']);
        exit;
    }

    if (isset($response['code'])) {
        http_response_code($response['code']);
        unset($response['code']);
    }

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (\Throwable $e) {
    error_log('appointment_api.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An internal server error occurred.']);
}
