<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Core\Csrf;
use PediaCare\Core\Session;
use PediaCare\Services\PediatriciansService;
use PediaCare\Services\WellChildEncounterService;
use PediaCare\Services\BillingService;
use PediaCare\Models\AppointmentsModel;

Session::start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'Only POST requests are allowed.']);
    exit;
}

$userRole = (string) Session::get('user_role', '');
if (!in_array($userRole, ['Pediatrician', 'Staff', 'Receptionist', 'Administrator'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'You do not have permission to access this wellness record.']);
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
$action = trim((string) ($payload['action'] ?? ''));
if ($appointmentId === false || $appointmentId === null || $appointmentId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'A valid appointment is required.']);
    exit;
}
if (!in_array($action, ['load', 'save'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Choose a valid action (load or save).']);
    exit;
}

try {
    $appointmentsModel = new AppointmentsModel();
    $appointment = $appointmentsModel->findById((int) $appointmentId);
    if (!$appointment) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Appointment not found.']);
        exit;
    }

    if ($userRole === 'Pediatrician') {
        $doctor = (new PediatriciansService())->getPediatricianByUserId((int) Session::get('user_id', 0));
        $doctorId = (int) ($doctor['pediatrician_id'] ?? $doctor['doctor_id'] ?? 0);
        if ($doctorId <= 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Your pediatrician profile could not be verified.']);
            exit;
        }

        $slotDoctorId = (int) ($appointment['pediatrician_id'] ?? $appointment['doctor_id'] ?? 0);
        if ($slotDoctorId > 0 && $slotDoctorId !== $doctorId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'You are not assigned to this appointment.']);
            exit;
        }
    }

    $wellnessService = new WellChildEncounterService();

    if ($action === 'load') {
        $encounter = $wellnessService->getEncounterByAppointment((int) $appointmentId);
        echo json_encode([
            'success' => true,
            'encounter' => $encounter,
        ]);
        exit;
    }

    $existingEncounter = $wellnessService->getEncounterByAppointment((int) $appointmentId);

    $isStaffRole = in_array($userRole, ['Staff', 'Receptionist'], true);

    $nextVisitDate = null;
    if (!$isStaffRole && !empty($payload['next_visit_target_date'])) {
        $nextVisitDate = trim((string) $payload['next_visit_target_date']);
        if ($nextVisitDate !== '') {
            $dateTest = \DateTime::createFromFormat('Y-m-d', $nextVisitDate);
            if (!$dateTest || $dateTest->format('Y-m-d') !== $nextVisitDate) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid next visit target date format. Use YYYY-MM-DD.']);
                exit;
            }
        }
    }

    $saveData = [
        'appointment_id' => (int) $appointmentId,
        'patient_id' => (int) ($appointment['patient_id'] ?? 0),
        'milestone_stage' => $isStaffRole ? ($existingEncounter['milestone_stage'] ?? null) : (!empty($payload['milestone_stage']) ? trim((string) $payload['milestone_stage']) : null),
        'feeding_modality' => $isStaffRole ? ($existingEncounter['feeding_modality'] ?? null) : (!empty($payload['feeding_modality']) ? trim((string) $payload['feeding_modality']) : null),
        'feeding_details' => $isStaffRole ? ($existingEncounter['feeding_details'] ?? null) : (!empty($payload['feeding_details']) ? trim((string) $payload['feeding_details']) : null),
        'sleep_pattern' => $isStaffRole ? ($existingEncounter['sleep_pattern'] ?? null) : (!empty($payload['sleep_pattern']) ? trim((string) $payload['sleep_pattern']) : null),
        'elimination_pattern' => $isStaffRole ? ($existingEncounter['elimination_pattern'] ?? null) : (!empty($payload['elimination_pattern']) ? trim((string) $payload['elimination_pattern']) : null),
        'anticipatory_guidance' => $isStaffRole ? ($existingEncounter['anticipatory_guidance'] ?? null) : (!empty($payload['anticipatory_guidance']) ? trim((string) $payload['anticipatory_guidance']) : null),
        'clinical_assessment' => $isStaffRole ? ($existingEncounter['clinical_assessment'] ?? null) : (!empty($payload['clinical_assessment']) ? trim((string) $payload['clinical_assessment']) : null),
        'treatment_plan' => $isStaffRole ? ($existingEncounter['treatment_plan'] ?? null) : (!empty($payload['treatment_plan']) ? trim((string) $payload['treatment_plan']) : null),
        'next_visit_target_date' => $isStaffRole ? ($existingEncounter['next_visit_target_date'] ?? null) : ($nextVisitDate !== '' ? $nextVisitDate : null),
        'status' => in_array($payload['status'] ?? '', ['Draft', 'Completed'], true) ? $payload['status'] : ($existingEncounter['status'] ?? 'Completed'),
    ];

    if (isset($payload['physical_exam']) && is_array($payload['physical_exam'])) {
        $saveData['physical_exam'] = $payload['physical_exam'];
    }

    if (isset($payload['screenings']) && is_array($payload['screenings'])) {
        $saveData['screenings'] = $payload['screenings'];
    }

    if (isset($payload['immunizations']) && is_array($payload['immunizations'])) {
        $saveData['immunizations'] = $payload['immunizations'];
    } elseif (isset($payload['immunization']) && is_array($payload['immunization'])) {
        $imm = $payload['immunization'];
        if (!empty($imm['vaccine_name']) || !empty($imm['dose_number']) || !empty($imm['lot_number']) || !empty($imm['administered_date']) || !empty($imm['reaction_notes'])) {
            $saveData['immunization'] = $imm;
        }
    }

    if (isset($payload['vital_signs']) && is_array($payload['vital_signs'])) {
        $saveData['vital_signs'] = $payload['vital_signs'];
    }

    if (isset($payload['prescriptions']) && is_array($payload['prescriptions'])) {
        $saveData['prescriptions'] = $payload['prescriptions'];
    }

    $encounterId = $wellnessService->saveVisit($saveData);
    $savedEncounter = $wellnessService->getEncounter($encounterId);

    $invoiceData = null;
    $billingError = null;
    if (($saveData['status'] ?? '') === 'Completed') {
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
                $billingError = $billingResult['error'] ?? 'Unknown billing error';
                error_log('Auto-billing failed for appointment ' . $appointmentId . ': ' . $billingError);
            }
        } catch (\Throwable $billingError) {
            $billingError = $billingError->getMessage();
            error_log('Auto-billing failed for appointment ' . $appointmentId . ': ' . $billingError);
        }
    }

    echo json_encode([
        'success' => true,
        'encounter_id' => $encounterId,
        'encounter' => $savedEncounter,
        'invoice' => $invoiceData,
        'billing_error' => $billingError,
        'message' => 'Wellness consultation data saved successfully.',
    ]);
} catch (\InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (\Throwable $e) {
    error_log('Pediatrician wellness encounter error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to process wellness consultation data. Please try again.']);
}
