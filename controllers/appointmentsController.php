<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\AppointmentsService;
use PediaCare\Services\PediatriciansService;
use PediaCare\Services\PatientInvoicesService;
use PediaCare\Core\Session;
use InvalidArgumentException;
use RuntimeException;

$appointmentsService = AppointmentsService::class;

class AppointmentsController
{
    private AppointmentsService $appointmentsService;
    private PediatriciansService $pediatriciansService;
    private PatientInvoicesService $patientInvoicesService;

    public function __construct(
        ?AppointmentsService $appointmentsService = null,
        ?PediatriciansService $pediatriciansService = null,
        ?PatientInvoicesService $patientInvoicesService = null
    )
    {
        $appointmentsServiceClass = AppointmentsService::class;
        $this->appointmentsService = $appointmentsService ?? new $appointmentsServiceClass();
        $this->pediatriciansService = $pediatriciansService ?? new PediatriciansService();
        $this->patientInvoicesService = $patientInvoicesService ?? new PatientInvoicesService();
    }

    public function show(int $appointmentId): ?array
    {
        try {
            return $this->appointmentsService->getAppointment($appointmentId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getAppointmentById(int $appointmentId): array
    {
        try {
            $appointment = $this->appointmentsService->getAppointment($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'error' => 'Appointment not found.', 'code' => 404];
            }
            return ['success' => true, 'data' => $appointment];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to load appointment.', 'code' => 500];
        }
    }

    public function byDate(string $date): array
    {
        try {
            return $this->appointmentsService->getDailyAppointments($date);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function byPatient(int $patientId): array
    {
        try {
            return $this->appointmentsService->getPatientAppointments($patientId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function book(array $input): array
    {
        try {
            $patientId         = (int) ($input['patient_id'] ?? 0);
            $slotId            = (int) ($input['slot_id'] ?? 0);
            $bookingType       = (string) ($input['booking_type'] ?? 'Online');
            $remarks           = isset($input['remarks']) ? (string) $input['remarks'] : null;
            $serviceId = (int) ($input['service_id'] ?? 0);

            return $this->appointmentsService->bookAppointment(
                $patientId, $slotId, $bookingType, $remarks, $serviceId
            );
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updateWaitingAppointment(array $input): array
    {
        try {
            return $this->appointmentsService->updateWaitingAppointment(
                (int) ($input['appointment_id'] ?? 0),
                (int) ($input['patient_id'] ?? 0),
                (int) ($input['slot_id'] ?? 0),
                (int) ($input['service_id'] ?? 0),
                isset($input['remarks']) ? (string) $input['remarks'] : null
            );
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function cancel(
        int $appointmentId,
        ?int $cancelledBy = null,
        ?string $reason = null,
        ?int $patientId = null
    ): array
    {
        try {
            return $this->appointmentsService->cancelAppointment($appointmentId, $cancelledBy, $reason, $patientId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function complete(int $appointmentId, ?int $completedBy = null): array
    {
        try {
            return $this->appointmentsService->completeAppointment($appointmentId, $completedBy);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function index(?string $status = null, ?string $date = null): array
    {
        try {
            return $this->appointmentsService->getAllAppointments($status, $date);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getAuthenticatedAppointments(array $params = []): array
    {
        try {
            $userId   = (int) Session::get('user_id', 0);
            $userRole = (string) Session::get('user_role', '');

            if ($userId <= 0) {
                return ['success' => false, 'error' => 'Authentication required.', 'code' => 401];
            }

            $date    = isset($params['date']) && $params['date'] !== '' ? trim((string) $params['date']) : '';
            $status  = trim((string) ($params['status'] ?? ''));
            $search   = trim((string) ($params['search'] ?? ''));
            $service = trim((string) ($params['service'] ?? ''));
            $serviceId = (int) ($params['service_id'] ?? 0);
            $doctorId = (int) ($params['doctor'] ?? 0);

            if ($serviceId > 0) {
                $service = (string) $serviceId;
            }

            if ($date !== '') {
                $dateValue = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$dateValue || $dateValue->format('Y-m-d') !== $date) {
                    $date = '';
                }
            }

            $allowedStatuses = ['Scheduled', 'Arrived', 'Completed', 'Cancelled', 'Missed'];
            if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
                $status = '';
            }

            if ($userRole === 'Pediatrician') {
                $doctor = $this->pediatriciansService->getPediatricianByUserId($userId);
                if (!$doctor) {
                    return ['success' => false, 'error' => 'Pediatrician profile not found.', 'code' => 404];
                }

                $pediatricianId = (int) ($doctor['pediatrician_id'] ?? 0);
                if ($pediatricianId <= 0) {
                    return ['success' => false, 'error' => 'Invalid pediatrician ID.', 'code' => 400];
                }

                $doctorId = $pediatricianId;

                $appointments = $this->appointmentsService->getFilteredAppointments($date, $status, $search, $service, $doctorId);
                $totalCount = $this->appointmentsService->getTotalAppointmentCount($date, $doctorId);
            } elseif ($userRole === 'Patient') {
                $patientId = (int) Session::get('patient_id', 0);
                if ($patientId <= 0) {
                    return ['success' => false, 'error' => 'Patient profile not found in session.', 'code' => 404];
                }

                $appointments = $this->appointmentsService->getPatientFilteredAppointments($patientId, $date, $status, $search, $service);
                $totalCount = $this->appointmentsService->getPatientTotalAppointmentCount($patientId);
            } elseif (in_array($userRole, ['Staff', 'Receptionist', 'Administrator'], true)) {
                $appointments = $this->appointmentsService->getFilteredAppointments($date, $status, $search, $service, $doctorId);
                $totalCount = $this->appointmentsService->getTotalAppointmentCount($date, $doctorId);
            } else {
                return ['success' => false, 'error' => 'Unauthorized access. Valid role required.', 'code' => 403];
            }

            $filteredCount = count($appointments);

            return [
                'success' => true,
                'data' => [
                    'appointments' => $appointments,
                    'meta' => [
                        'total_count' => $totalCount,
                        'filtered_count' => $filteredCount,
                        'filters' => ['date' => $date, 'status' => $status, 'search' => $search, 'service' => $service, 'doctor' => $doctorId],
                    ],
                ],
            ];

        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 400];
        } catch (RuntimeException $e) {
            error_log('AppointmentsController error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Unable to load appointments. Please try again.', 'code' => 500];
        } catch (\Throwable $e) {
            error_log('AppointmentsController unexpected error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'An unexpected error occurred.', 'code' => 500];
        }
    }

    public function getAppointmentKpi(): array
    {
        try {
            $userId   = (int) Session::get('user_id', 0);
            $userRole = (string) Session::get('user_role', '');

            if ($userRole === 'Pediatrician') {
                $doctor = $this->pediatriciansService->getPediatricianByUserId($userId);
                if (!$doctor) {
                    return ['success' => false, 'error' => 'Pediatrician profile not found.', 'code' => 404];
                }

                $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
                if ($doctorId <= 0) {
                    return ['success' => false, 'error' => 'Invalid pediatrician ID.', 'code' => 400];
                }

                $kpi = $this->appointmentsService->getPediatricianAppointmentKpi($doctorId);
            } elseif ($userRole === 'Patient') {
                $patientId = (int) Session::get('patient_id', 0);
                if ($patientId <= 0) {
                    return ['success' => false, 'error' => 'Patient profile not found in session.', 'code' => 404];
                }

                $kpi = $this->appointmentsService->getPatientAppointmentKpi($patientId);
            } elseif (in_array($userRole, ['Staff', 'Receptionist', 'Administrator'], true)) {
                $kpi = $this->appointmentsService->getClinicAppointmentKpi();
            } else {
                return ['success' => false, 'error' => 'Unauthorized access. Valid role required.', 'code' => 403];
            }

            return ['success' => true, 'data' => $kpi];

        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 400];
        } catch (RuntimeException $e) {
            error_log('AppointmentsController KPI error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Unable to load KPI summary. Please try again.', 'code' => 500];
        } catch (\Throwable $e) {
            error_log('AppointmentsController KPI unexpected error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'An unexpected error occurred.', 'code' => 500];
        }
    }

    public function updateStaffAppointment(array $input): array
    {
        try {
            $appointmentId = (int) ($input['appointment_id'] ?? 0);
            $slotId = (int) ($input['slot_id'] ?? 0);
            $serviceId = (int) ($input['service_id'] ?? 0);
            $status = trim((string) ($input['status'] ?? ''));
            $remarks = trim((string) ($input['remarks'] ?? ''));
            $vitalSigns = $input['vital_signs'] ?? [];

            if ($appointmentId <= 0 || $slotId <= 0 || $serviceId <= 0 || $status === '') {
                return ['success' => false, 'error' => 'Appointment, service, time slot, and status are required.', 'code' => 400];
            }

            $result = $this->appointmentsService->updateStaffAppointment(
                $appointmentId,
                $slotId,
                $serviceId,
                $status,
                $remarks !== '' ? $remarks : null,
                $vitalSigns
            );

            if (!empty($result['success'])) {
                return [
                    'success' => true,
                    'message' => 'Appointment No. ' . sprintf('%05d', $appointmentId) . ' was updated successfully.',
                    'appointment_date' => $result['appointment_date'] ?? null
                ];
            } else {
                return [
                    'success' => false,
                    'error' => (string) ($result['error'] ?? 'The appointment could not be updated.'),
                    'code' => 400
                ];
            }
        } catch (\Throwable $e) {
            error_log('AppointmentsController updateStaffAppointment error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to update appointment. Please try again.', 'code' => 500];
        }
    }

    public function getInvoiceByAppointment(array $input): array
    {
        try {
            $appointmentId = (int) ($input['appointment_id'] ?? 0);
            if ($appointmentId <= 0) {
                return ['success' => false, 'error' => 'Invalid appointment ID.', 'code' => 400];
            }

            $invoice = $this->patientInvoicesService->getInvoiceByAppointmentId($appointmentId);
            return [
                'success' => true,
                'data' => [
                    'invoice' => $invoice
                ]
            ];
        } catch (\Throwable $e) {
            error_log('AppointmentsController getInvoiceByAppointment error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to load invoice data.', 'code' => 500];
        }
    }

    public function createWalkInAppointment(array $input, ?array $photo = null): array
    {
        try {
            $walkInService = new \PediaCare\Services\WalkInAppointmentsService();
            return $walkInService->create($input, $photo);
        } catch (\Throwable $e) {
            error_log('AppointmentsController createWalkInAppointment error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 500];
        }
    }
}
