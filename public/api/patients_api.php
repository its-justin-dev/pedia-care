<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Controllers\PatientsController;
use PediaCare\Core\Csrf;
use PediaCare\Core\Session;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    $controller = new PatientsController();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = trim((string) ($_GET['action'] ?? 'get_patients'));

        switch ($action) {
            case 'get_patients':
                $search = trim($_GET['search'] ?? '');
                $page = (int) ($_GET['page'] ?? 1);
                $perPage = (int) ($_GET['per_page'] ?? 50);
                $response = $controller->index($search ?: null, $page, $perPage);
                break;

            case 'get_all':
                $search = trim($_GET['search'] ?? '');
                $pediatricianId = isset($_GET['pediatrician_id']) ? (int) $_GET['pediatrician_id'] : null;
                $response = [
                    'success' => true,
                    'patients' => $controller->all($search ?: null, $pediatricianId),
                ];
                break;

            case 'get_kpi':
                $pediatricianId = isset($_GET['pediatrician_id']) ? (int) $_GET['pediatrician_id'] : null;
                $response = $controller->getKpi($pediatricianId);
                break;

            case 'search':
                $query = trim($_GET['query'] ?? '');
                if (strlen($query) < 2) {
                    $response = ['success' => true, 'patients' => []];
                } else {
                    $response = $controller->search($query);
                }
                break;

            case 'get_details':
            case 'get_patient':
                $patientId = (int) ($_GET['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid patient ID.', 'code' => 400];
                } else {
                    $response = $controller->getPatientDetails($patientId);
                }
                break;

            case 'history':
                $patientId = (int) ($_GET['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid patient ID.', 'code' => 400];
                } else {
                    $response = $controller->history($patientId);
                }
                break;

            default:
                $response = ['success' => false, 'error' => 'Invalid action.', 'code' => 400];
                break;
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = trim((string) ($_POST['action'] ?? 'create'));

        switch ($action) {
            case 'create':
                $input = [
                    'first_name' => trim($_POST['first_name'] ?? ''),
                    'middle_name' => trim($_POST['middle_name'] ?? ''),
                    'last_name' => trim($_POST['last_name'] ?? ''),
                    'date_of_birth' => trim($_POST['date_of_birth'] ?? ''),
                    'sex' => trim($_POST['sex'] ?? ''),
                    'contact' => trim($_POST['contact'] ?? ''),
                    'address' => trim($_POST['address'] ?? ''),
                    'guardian_first' => trim($_POST['guardian_first'] ?? ''),
                    'guardian_middle' => trim($_POST['guardian_middle'] ?? ''),
                    'guardian_last' => trim($_POST['guardian_last'] ?? ''),
                    'guardian_contact' => trim($_POST['guardian_contact'] ?? ''),
                    'blood_type' => trim($_POST['blood_type'] ?? ''),
                    'emergency_contact' => trim($_POST['emergency_contact'] ?? ''),
                    'emergency_contact_relation' => trim($_POST['emergency_contact_relation'] ?? ''),
                ];
                $file = $_FILES['photo'] ?? null;
                $response = $controller->store($input, $file);
                break;

            case 'register_self':
                $input = [
                    'first_name' => trim($_POST['first_name'] ?? ''),
                    'middle_name' => trim($_POST['middle_name'] ?? ''),
                    'last_name' => trim($_POST['last_name'] ?? ''),
                    'date_of_birth' => trim($_POST['date_of_birth'] ?? ''),
                    'sex' => trim($_POST['sex'] ?? ''),
                    'contact' => trim($_POST['contact'] ?? ''),
                    'address' => trim($_POST['address'] ?? ''),
                    'guardian_first' => trim($_POST['guardian_first'] ?? ''),
                    'guardian_middle' => trim($_POST['guardian_middle'] ?? ''),
                    'guardian_last' => trim($_POST['guardian_last'] ?? ''),
                    'guardian_contact' => trim($_POST['guardian_contact'] ?? ''),
                    'blood_type' => trim($_POST['blood_type'] ?? ''),
                    'emergency_contact' => trim($_POST['emergency_contact'] ?? ''),
                    'emergency_contact_relation' => trim($_POST['emergency_contact_relation'] ?? ''),
                    'username' => trim($_POST['username'] ?? ''),
                    'password' => trim($_POST['password'] ?? ''),
                ];
                $file = $_FILES['photo'] ?? null;
                $response = $controller->registerSelf($input, $file);
                break;

            case 'update':
                Session::start();
                $userRole = (string) Session::get('user_role', '');
                if (!in_array($userRole, ['Staff', 'Receptionist', 'Administrator'], true)) {
                    $response = ['success' => false, 'error' => 'You are not authorized to update patient records.', 'code' => 403];
                    break;
                }
                if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
                    $response = ['success' => false, 'error' => 'Security validation failed. Refresh the page and try again.', 'code' => 419];
                    break;
                }

                $patientId = (int) ($_POST['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid patient ID.', 'code' => 400];
                    break;
                }

                $input = [];
                foreach ([
                    'first_name', 'middle_name', 'last_name', 'birth_date', 'birth_time', 'sex',
                    'blood_type', 'contact_number', 'address', 'philhealth_no',
                    'guardian_first_name', 'guardian_middle_name', 'guardian_last_name',
                    'guardian_relationship', 'guardian_contact_number', 'guardian_address',
                    'guardian_email',
                ] as $field) {
                    $input[$field] = trim((string) ($_POST[$field] ?? ''));
                }
                $response = $controller->update($patientId, $input, $_FILES['photo'] ?? null);
                break;

            default:
                $response = ['success' => false, 'error' => 'Invalid action.', 'code' => 400];
                break;
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = trim((string) ($_POST['action'] ?? 'update'));

        switch ($action) {
            case 'update':
                $patientId = (int) ($_POST['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid patient ID.', 'code' => 400];
                } else {
                    $input = [
                        'first_name' => trim($_POST['first_name'] ?? ''),
                        'middle_name' => trim($_POST['middle_name'] ?? ''),
                        'last_name' => trim($_POST['last_name'] ?? ''),
                        'date_of_birth' => trim($_POST['date_of_birth'] ?? ''),
                        'sex' => trim($_POST['sex'] ?? ''),
                        'contact' => trim($_POST['contact'] ?? ''),
                        'address' => trim($_POST['address'] ?? ''),
                        'guardian_first' => trim($_POST['guardian_first'] ?? ''),
                        'guardian_middle' => trim($_POST['guardian_middle'] ?? ''),
                        'guardian_last' => trim($_POST['guardian_last'] ?? ''),
                        'guardian_contact' => trim($_POST['guardian_contact'] ?? ''),
                        'blood_type' => trim($_POST['blood_type'] ?? ''),
                        'emergency_contact' => trim($_POST['emergency_contact'] ?? ''),
                        'emergency_contact_relation' => trim($_POST['emergency_contact_relation'] ?? ''),
                    ];
                    $file = $_FILES['photo'] ?? null;
                    $accountUpdate = isset($_POST['username']) || isset($_POST['password']) ? [
                        'username' => trim($_POST['username'] ?? ''),
                        'password' => trim($_POST['password'] ?? ''),
                    ] : null;
                    $response = $controller->update($patientId, $input, $file, $accountUpdate);
                }
                break;

            case 'update_self':
                $patientId = (int) ($_POST['patient_id'] ?? 0);
                $userId = (int) ($_POST['user_id'] ?? 0);
                if ($patientId <= 0 || $userId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid patient or user ID.', 'code' => 400];
                } else {
                    $input = [
                        'first_name' => trim($_POST['first_name'] ?? ''),
                        'middle_name' => trim($_POST['middle_name'] ?? ''),
                        'last_name' => trim($_POST['last_name'] ?? ''),
                        'date_of_birth' => trim($_POST['date_of_birth'] ?? ''),
                        'sex' => trim($_POST['sex'] ?? ''),
                        'contact' => trim($_POST['contact'] ?? ''),
                        'address' => trim($_POST['address'] ?? ''),
                        'guardian_first' => trim($_POST['guardian_first'] ?? ''),
                        'guardian_middle' => trim($_POST['guardian_middle'] ?? ''),
                        'guardian_last' => trim($_POST['guardian_last'] ?? ''),
                        'guardian_contact' => trim($_POST['guardian_contact'] ?? ''),
                        'blood_type' => trim($_POST['blood_type'] ?? ''),
                        'emergency_contact' => trim($_POST['emergency_contact'] ?? ''),
                        'emergency_contact_relation' => trim($_POST['emergency_contact_relation'] ?? ''),
                    ];
                    $file = $_FILES['photo'] ?? null;
                    $accountUpdate = isset($_POST['username']) || isset($_POST['password']) ? [
                        'username' => trim($_POST['username'] ?? ''),
                        'password' => trim($_POST['password'] ?? ''),
                    ] : null;
                    $response = $controller->updateSelfService($patientId, $userId, $input, $file, $accountUpdate);
                }
                break;

            default:
                $response = ['success' => false, 'error' => 'Invalid action.', 'code' => 400];
                break;
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $action = trim((string) ($_GET['action'] ?? 'delete'));

        switch ($action) {
            case 'delete':
                $patientId = (int) ($_GET['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    $response = ['success' => false, 'error' => 'Invalid patient ID.', 'code' => 400];
                } else {
                    $response = $controller->destroy($patientId);
                }
                break;

            default:
                $response = ['success' => false, 'error' => 'Invalid action.', 'code' => 400];
                break;
        }
    } else {
        $response = ['success' => false, 'error' => 'Method not allowed.', 'code' => 405];
    }
} catch (\Throwable $e) {
    $response = [
        'success' => false,
        'error' => $e->getMessage(),
        'code' => 500,
    ];
}

http_response_code($response['code'] ?? 200);
echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
