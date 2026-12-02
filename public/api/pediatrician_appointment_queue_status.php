<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Core\Csrf;
use PediaCare\Core\Session;
use PediaCare\Services\PediatriciansService;
use PediaCare\Services\QueueService;
use PediaCare\Services\BillingService;
use PediaCare\Database\DatabaseConnection;

Session::start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'Only POST requests are allowed.']);
    exit;
}

$userRole = (string) Session::get('user_role', '');
if (!in_array($userRole, ['Pediatrician', 'Administrator'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Only the assigned pediatrician can update this queue.']);
    exit;
}

if (!Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Security validation failed. Refresh the page and try again.']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'A valid request body is required.']);
    exit;
}
$appointmentId = filter_var($payload['appointment_id'] ?? null, FILTER_VALIDATE_INT);
$status = trim((string) ($payload['status'] ?? ''));
if ($appointmentId === false || $appointmentId === null || $appointmentId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'A valid appointment is required.']);
    exit;
}
if (!in_array($status, ['Waiting', 'In Progress', 'Done', 'Skipped'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Choose a valid queue status.']);
    exit;
}
try {
    if ($userRole === 'Pediatrician') {
        $doctor = (new PediatriciansService())->getPediatricianByUserId((int) Session::get('user_id', 0));
        $doctorId = (int) ($doctor['pediatrician_id'] ?? $doctor['doctor_id'] ?? 0);
        if ($doctorId <= 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Your pediatrician profile could not be verified.']);
            exit;
        }
    } else {
        $doctorStmt = DatabaseConnection::getConnection()->prepare("
            SELECT COALESCE(dq.doctor_id, s.pediatrician_id) AS doctor_id
            FROM appointments a
            JOIN slots s ON s.slot_id = a.slot_id
            LEFT JOIN queue q ON q.appointment_id = a.appointment_id
            LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
            WHERE a.appointment_id = ?
        ");
        $doctorStmt->execute([(int) $appointmentId]);
        $appointmentDoctor = $doctorStmt->fetch();
        if (!$appointmentDoctor) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Appointment not found.']);
            exit;
        }
        $doctorId = (int) ($appointmentDoctor['doctor_id'] ?? 0);
        if ($doctorId <= 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'This appointment has no assigned pediatrician to update a queue for.']);
            exit;
        }
    }

    $queueModel = new \PediaCare\Models\QueueModel();
    $currentQueue = $queueModel->findByAppointmentAndDoctor((int) $appointmentId, $doctorId);
    $currentStatus = $currentQueue ? ($currentQueue['queue_status'] ?? '') : '';

    if ($currentStatus === $status) {
        echo json_encode([
            'success' => true,
            'status' => $status,
            'appointment_status' => $currentQueue ? ($currentQueue['appointment_status'] ?? '') : '',
            'message' => 'Queue status already set to ' . $status . '.',
        ]);
        exit;
    }

    $billingDeleted = null;
    if ($currentStatus === 'Done' && in_array($status, ['In Progress', 'Waiting', 'Skipped'], true)) {
        try {
            $billingService = new BillingService();
            $deleteResult = $billingService->deleteBillingForAppointment((int) $appointmentId);
            if ($deleteResult['success']) {
                $billingDeleted = [
                    'invoice_number' => $deleteResult['invoice_number'] ?? null,
                    'message' => $deleteResult['message'],
                ];
            } elseif (!$deleteResult['success']) {

                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $deleteResult['error']]);
                exit;
            }
        } catch (\Throwable $billingError) {

            error_log('Billing deletion failed for appointment ' . $appointmentId . ': ' . $billingError->getMessage());
        }
    }

    $result = (new QueueService())->updateAppointmentQueueStatus((int) $appointmentId, $doctorId, $status);
    if (empty($result['success'])) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => (string) ($result['error'] ?? 'Queue status could not be updated.')]);
        exit;
    }

    $invoiceData = null;
    $billingErrorMessage = null;
    if ($status === 'Done') {
        try {
            $billingService = new BillingService();
            $billingResult = $billingService->compileConsultationBill((int) $appointmentId);
            if ($billingResult['success']) {
                $invoiceData = [
                    'invoice_id' => $billingResult['invoice_id'],
                    'invoice_number' => $billingResult['invoice_number'],
                    'total_amount' => $billingResult['total_amount'],
                ];
            } else {
                $billingErrorMessage = (string) ($billingResult['error'] ?? 'Invoice could not be generated.');
            }
        } catch (\Throwable $billingError) {
            $billingErrorMessage = $billingError->getMessage();
            error_log('Auto-billing failed for appointment ' . $appointmentId . ': ' . $billingError->getMessage());
        }
    }

    echo json_encode([
        'success' => true,
        'status' => $result['status'],
        'appointment_status' => $result['appointment_status'],
        'invoice' => $invoiceData,
        'billing_deleted' => $billingDeleted,
        'billing_error' => $billingErrorMessage,
    ]);
} catch (\Throwable $e) {
    error_log('Pediatrician queue status update failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Queue status could not be updated. Please try again.']);
}
