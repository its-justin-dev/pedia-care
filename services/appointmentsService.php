<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Core\QueueRealtime;
use PediaCare\Models\AppointmentsModel;
use PediaCare\Models\SlotsModel;
use PediaCare\Models\PatientsModel;
use PediaCare\Models\QueueModel;
use PediaCare\Models\ServicesModel;
use PediaCare\Models\PatientVitalSignsModel;
use PediaCare\Database\DatabaseConnection;

$appointmentsModel = AppointmentsModel::class;
$slotsModel = SlotsModel::class;
$patientsModel = PatientsModel::class;
$queueModel = QueueModel::class;

class AppointmentsService
{
    private AppointmentsModel $appointmentsModel;
    private SlotsModel $slotsModel;
    private PatientsModel $patientsModel;
    private QueueModel $queueModel;
    private ServicesModel $servicesModel;

    public function __construct(
        ?AppointmentsModel $appointmentsModel = null,
        ?SlotsModel $slotsModel = null,
        ?PatientsModel $patientsModel = null,
        ?QueueModel $queueModel = null,
        ?ServicesModel $servicesModel = null
    ) {
        $appointmentsModelClass = AppointmentsModel::class;
        $slotsModelClass = SlotsModel::class;
        $patientsModelClass = PatientsModel::class;
        $queueModelClass = QueueModel::class;
        $servicesModelClass = ServicesModel::class;

        $this->appointmentsModel = $appointmentsModel ?? new $appointmentsModelClass();
        $this->slotsModel = $slotsModel ?? new $slotsModelClass();
        $this->patientsModel = $patientsModel ?? new $patientsModelClass();
        $this->queueModel = $queueModel ?? new $queueModelClass();
        $this->servicesModel = $servicesModel ?? new $servicesModelClass();
    }

    public function getAppointment(int $appointmentId): ?array
    {
        try {
            return $this->appointmentsModel->findById($appointmentId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getDailyAppointments(string $date): array
    {
        try {
            return $this->appointmentsModel->getByDate($date);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getAppointmentsByDate(string $date): array
    {
        return $this->getDailyAppointments($date);
    }

    public function getPatientAppointments(int $patientId): array
    {
        try {
            return $this->appointmentsModel->getByPatientId($patientId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function bookAppointment(
        int $patientId,
        int $slotId,
        string $bookingType = 'Online',
        ?string $remarks = null,
        int $serviceId = 0
    ): array {
        try {
            $patient = $this->patientsModel->findById($patientId);
            if (!$patient) {
                return ['success' => false, 'error' => 'Patient not found.'];
            }

            $slot = $this->slotsModel->findById($slotId);
            if (!$slot) {
                return ['success' => false, 'error' => 'Slot not found.'];
            }
            if ($serviceId <= 0) {
                return ['success' => false, 'error' => 'A service is required to book an appointment.'];
            }
            $service = $this->servicesModel->findById($serviceId);
            if (!$service) {
                return ['success' => false, 'error' => 'Service not found.'];
            }
            $serviceDoctorId = (int) ($service['pediatrician_id'] ?? $service['doctor_id'] ?? 0);
            $slotDoctorId = (int) ($slot['pediatrician_id'] ?? $slot['doctor_id'] ?? 0);
            if ($serviceDoctorId <= 0) {
                return ['success' => false, 'error' => 'The selected service has no assigned pediatrician.'];
            }
            if ($slotDoctorId !== $serviceDoctorId) {
                return ['success' => false, 'error' => 'The selected time slot does not belong to the pediatrician assigned to this service.'];
            }

            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();

            try {
                $slot = $this->slotsModel->findForBookingLocked($slotId);
                $clinicDate = (string) ($slot['calendar_date'] ?? '');
                $slotDoctorId = (int) ($slot['pediatrician_id'] ?? $slot['doctor_id'] ?? 0);

                $error = null;
                if (!$slot) {
                    $error = 'Slot not found.';
                } elseif ((int) ($slot['is_open'] ?? 1) !== 1) {
                    $error = 'The clinic is closed on the selected date.';
                } elseif ($slotDoctorId !== $serviceDoctorId) {
                    $error = 'The selected time slot does not belong to the pediatrician assigned to this service.';
                } elseif ($slot['status'] !== 'Available' || (int) $slot['active_appointments'] > 0) {
                    $error = 'Selected slot is already filled. Please pick another time.';
                } elseif (strtotime($clinicDate . ' ' . $slot['start_time']) < time()) {
                    $error = 'Selected slot has already passed.';
                }
                if ($error !== null) {
                    $db->rollBack();
                    return ['success' => false, 'error' => $error];
                }

                $appointmentId = $this->appointmentsModel->create([
                    'patient_id'          => $patientId,
                    'slot_id'             => $slotId,
                    'service_id'          => $serviceId,
                    'booking_type'        => $bookingType,
                    'status'              => 'Scheduled',
                    'remarks'             => $remarks,
                ]);

                $slotStatus = ($bookingType === 'Walk-in') ? 'Booked_WalkIn' : 'Booked_Online';
                $this->slotsModel->updateStatus($slotId, $slotStatus, $bookingType);

                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            return [
                'success'        => true,
                'appointment_id' => $appointmentId,
                'slot_id'        => $slotId,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updateWaitingAppointment(
        int $appointmentId,
        int $patientId,
        int $slotId,
        int $serviceId,
        ?string $remarks
    ): array {
        try {
            if ($appointmentId <= 0 || $patientId <= 0 || $slotId <= 0 || $serviceId <= 0) {
                return ['success' => false, 'error' => 'Appointment, service, and time slot are required.'];
            }
            $service = $this->servicesModel->findById($serviceId);
            $serviceDoctorId = (int) ($service['pediatrician_id'] ?? $service['doctor_id'] ?? 0);
            if (!$service || $serviceDoctorId <= 0) {
                return ['success' => false, 'error' => 'The selected service has no assigned pediatrician.'];
            }

            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();
            try {
                $appointment = $this->appointmentsModel->findForPatientEditLocked($appointmentId, $patientId);
                if (!$appointment) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Appointment not found.'];
                }
                $queueId = (int) ($appointment['queue_id'] ?? 0);
                if ($appointment['status'] !== 'Scheduled'
                    || ($queueId > 0 && $appointment['queue_status'] !== 'Waiting')) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Only scheduled appointments that have not entered consultation can be edited.'];
                }

                $currentSlotId = (int) $appointment['slot_id'];
                $bookingType = (string) $appointment['booking_type'];
                $queueNumber = (int) ($appointment['queue_number'] ?? 0);
                $doctorQueueId = (int) ($appointment['doctor_queue_id'] ?? 0);
                if ($slotId === $currentSlotId) {
                    $newSlot = $this->slotsModel->findForBookingLocked($slotId);
                    if (!$newSlot) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'Selected slot was not found.'];
                    }
                    $slotDoctorId = (int) ($newSlot['pediatrician_id'] ?? $newSlot['doctor_id'] ?? 0);
                    if ($slotDoctorId !== $serviceDoctorId) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'The selected time slot does not belong to the pediatrician assigned to this service.'];
                    }
                    if ((int) ($newSlot['is_open'] ?? 0) !== 1) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'The clinic is closed on the selected date.'];
                    }
                } else {
                    $newSlot = $this->slotsModel->findForBookingLocked($slotId);
                    if (!$newSlot) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'Selected slot was not found.'];
                    }
                    $slotDoctorId = (int) ($newSlot['pediatrician_id'] ?? $newSlot['doctor_id'] ?? 0);
                    if ($slotDoctorId !== $serviceDoctorId) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'The selected time slot does not belong to the pediatrician assigned to this service.'];
                    }
                    if ((int) ($newSlot['is_open'] ?? 0) !== 1
                        || $newSlot['status'] !== 'Available'
                        || (int) $newSlot['active_appointments'] > 0) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'Selected slot is no longer available. Please choose another time.'];
                    }
                }

                $clinicDate = (string) ($newSlot['calendar_date'] ?? '');
                if ($clinicDate === '' || strtotime($clinicDate . ' ' . $newSlot['start_time']) < time()) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Selected slot has already passed or is unavailable.'];
                }

                if ($slotId !== $currentSlotId) {
                    if (!$this->slotsModel->updateStatus($currentSlotId, 'Available')) {
                        throw new \RuntimeException('The current appointment slot could not be reopened.');
                    }
                    $slotStatus = $bookingType === 'Walk-in' ? 'Booked_WalkIn' : 'Booked_Online';
                    if (!$this->slotsModel->updateStatus($slotId, $slotStatus)) {
                        throw new \RuntimeException('The selected appointment slot could not be reserved.');
                    }
                }

                if ($queueId > 0) {
                    $newDoctorId = (int) ($newSlot['pediatrician_id'] ?? $newSlot['doctor_id'] ?? 0);
                    $newCalendarId = (int) ($newSlot['calendar_id'] ?? 0);
                    if ($newDoctorId <= 0 || $newCalendarId <= 0) {
                        throw new \RuntimeException('A pediatrician-specific slot is required to maintain the queue ticket.');
                    }
                    $newDoctorQueue = $this->queueModel->reserveDoctorQueueNumberForSlot(
                        $newDoctorId,
                        $newCalendarId,
                        $slotId
                    );
                    $queueNumber = $newDoctorQueue['queue_number'];
                    $doctorQueueId = $newDoctorQueue['doctor_queue_id'];
                    if (!$this->queueModel->updateQueueNumber(
                        $queueId,
                        $queueNumber,
                        $doctorQueueId
                    )) {
                        throw new \RuntimeException('The appointment queue ticket could not be updated.');
                    }
                }

                if (!$this->appointmentsModel->updateBookingDetails(
                    $appointmentId,
                    $slotId,
                    $serviceId,
                    $remarks !== '' ? $remarks : null
                )) {
                    throw new \RuntimeException('The appointment details could not be updated.');
                }
                $db->commit();
                QueueRealtime::publishQueueChanged();
                return ['success' => true, 'queue_number' => $queueNumber];
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updateStaffAppointment(
        int $appointmentId,
        int $slotId,
        int $serviceId,
        string $status,
        ?string $remarks,
        array $vitalSigns = []
    ): array {
        $allowedStatuses = ['Scheduled', 'Arrived', 'Completed', 'Cancelled', 'Missed'];
        if ($appointmentId <= 0 || $slotId <= 0 || $serviceId <= 0 || !in_array($status, $allowedStatuses, true)) {
            return ['success' => false, 'error' => 'Appointment, service, time slot, and a valid status are required.'];
        }
        if ($remarks !== null && strlen($remarks) > 255) {
            return ['success' => false, 'error' => 'Visit remarks must be 255 characters or fewer.'];
        }

        try {
            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();
            try {
                $appointment = $this->appointmentsModel->findForStaffEditLocked($appointmentId);
                if (!$appointment) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Appointment not found.'];
                }

                $currentStatus = (string) $appointment['status'];
                $queueId = (int) ($appointment['queue_id'] ?? 0);
                $queueStatus = (string) ($appointment['queue_status'] ?? '');
                $currentSlotId = (int) $appointment['slot_id'];
                $currentServiceId = (int) ($appointment['service_id'] ?? 0);
                $scheduleChanged = $slotId !== $currentSlotId || $serviceId !== $currentServiceId;
                $terminalStatuses = ['Completed', 'Cancelled', 'Missed'];

                if (!in_array($currentStatus, ['Scheduled', 'Arrived'], true)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Only scheduled or arrived appointments can be edited.'];
                }
                if (in_array($status, $terminalStatuses, true) && $scheduleChanged) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Save schedule changes before setting a terminal appointment status.'];
                }

                if (in_array($status, $terminalStatuses, true)
                    && !$this->appointmentsModel->updateBookingDetails(
                        $appointmentId,
                        $currentSlotId,
                        $currentServiceId,
                        $remarks !== '' ? $remarks : null
                    )) {
                    throw new \RuntimeException('The appointment remarks could not be updated.');
                }

                if ($status === 'Cancelled') {
                    if (in_array($queueStatus, ['In Progress', 'Done'], true)) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'An appointment already in consultation cannot be cancelled.'];
                    }
                    if (!$this->appointmentsModel->updateStatus($appointmentId, 'Cancelled')
                        || !$this->slotsModel->updateStatus($currentSlotId, 'Available')) {
                        throw new \RuntimeException('The appointment could not be cancelled and its slot reopened.');
                    }
                    if ($queueId > 0) {
                        $this->queueModel->deleteByAppointmentId($appointmentId);
                    }
                } elseif ($status === 'Missed') {
                    if (in_array($queueStatus, ['In Progress', 'Done'], true)) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'An appointment already in consultation cannot be marked missed.'];
                    }
                    if ($queueId > 0 && $queueStatus !== 'Skipped'
                        && !$this->queueModel->updateStatus($queueId, 'Skipped')) {
                        throw new \RuntimeException('The appointment queue could not be marked skipped.');
                    }
                    if (!$this->appointmentsModel->updateStatus($appointmentId, 'Missed')) {
                        throw new \RuntimeException('The appointment status could not be updated.');
                    }
                } elseif ($status === 'Completed') {
                    if ($queueId > 0 && $queueStatus !== 'Done'
                        && !$this->queueModel->updateStatus($queueId, 'Done')) {
                        throw new \RuntimeException('The appointment queue could not be completed.');
                    }
                    if (!$this->appointmentsModel->updateStatus($appointmentId, 'Completed')) {
                        throw new \RuntimeException('The appointment status could not be updated.');
                    }
                } else {
                    $service = $this->servicesModel->findById($serviceId);
                    $serviceDoctorId = (int) ($service['pediatrician_id'] ?? $service['doctor_id'] ?? 0);
                    if (!$service || $serviceDoctorId <= 0) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'The selected service is no longer available.'];
                    }

                    if (in_array($queueStatus, ['In Progress', 'Done'], true)) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'An appointment already in consultation cannot be rescheduled.'];
                    }

                    $slot = $this->slotsModel->findForBookingLocked($slotId);
                    if (!$slot || (int) ($slot['is_open'] ?? 0) !== 1) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'The selected clinic date is unavailable.'];
                    }
                    $slotDoctorId = (int) ($slot['pediatrician_id'] ?? $slot['doctor_id'] ?? 0);
                    if ($slotDoctorId !== $serviceDoctorId) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'The selected time slot does not belong to this service.'];
                    }

                    $clinicDate = (string) ($slot['calendar_date'] ?? '');
                    if ($scheduleChanged && (
                        ($slot['status'] ?? '') !== 'Available'
                        || (int) ($slot['active_appointments'] ?? 0) > 0
                        || $clinicDate === ''
                        || strtotime($clinicDate . ' ' . (string) $slot['start_time']) < time()
                    )) {
                        $db->rollBack();
                        return ['success' => false, 'error' => 'The selected time slot is no longer available. Choose another slot.'];
                    }

                    if ($scheduleChanged) {
                        if (!$this->slotsModel->updateStatus($currentSlotId, 'Available')) {
                            throw new \RuntimeException('The current appointment slot could not be reopened.');
                        }
                        $slotStatus = ($appointment['booking_type'] ?? '') === 'Walk-in' ? 'Booked_WalkIn' : 'Booked_Online';
                        if (!$this->slotsModel->updateStatus($slotId, $slotStatus)) {
                            throw new \RuntimeException('The selected appointment slot could not be reserved.');
                        }
                    }

                    if (!$this->appointmentsModel->updateBookingDetails(
                        $appointmentId,
                        $slotId,
                        $serviceId,
                        $remarks !== '' ? $remarks : null
                    )) {
                        throw new \RuntimeException('The appointment details could not be updated.');
                    }

                    if ($status === 'Arrived') {
                        $calendarId = (int) ($slot['calendar_id'] ?? 0);
                        if ($queueId > 0) {
                            if ($queueStatus === 'Skipped') {
                                if (!$this->queueModel->updateStatus($queueId, 'Waiting')) {
                                    throw new \RuntimeException('The appointment queue could not be returned to waiting.');
                                }
                            }
                            if ($scheduleChanged) {
                                $allocation = $this->queueModel->reserveDoctorQueueNumberForSlot($serviceDoctorId, $calendarId, $slotId);
                                if (!$this->queueModel->updateQueueNumber($queueId, $allocation['queue_number'], $allocation['doctor_queue_id'])) {
                                    throw new \RuntimeException('The appointment queue number could not be updated.');
                                }
                            }
                        } else {
                            $allocation = $this->queueModel->reserveDoctorQueueNumberForSlot($serviceDoctorId, $calendarId, $slotId);
                            $this->queueModel->create($appointmentId, $allocation['queue_number'], $allocation['doctor_queue_id']);
                        }
                    } elseif ($queueId > 0) {
                        $this->queueModel->deleteByAppointmentId($appointmentId);
                    }

                    if (!$this->appointmentsModel->updateStatus($appointmentId, $status)) {
                        throw new \RuntimeException('The appointment status could not be updated.');
                    }
                }

                $vitalMeasurementKeys = [
                    'temperature_c',
                    'pulse_rate_bpm',
                    'respiratory_rate_per_min',
                    'systolic_bp_mmhg',
                    'diastolic_bp_mmhg',
                    'oxygen_saturation_pct',
                    'weight_kg',
                    'height_cm',
                    'head_circumference_cm',
                ];
                $hasVitalMeasurements = false;
                foreach ($vitalMeasurementKeys as $mKey) {
                    if (isset($vitalSigns[$mKey]) && trim((string) $vitalSigns[$mKey]) !== '') {
                        $hasVitalMeasurements = true;
                        break;
                    }
                }

                if ($vitalSigns !== [] && $hasVitalMeasurements) {
                    $encounterId = (new WellChildEncounterService())->ensureDraftEncounter($appointmentId);

                    $vitalSignsModel = new PatientVitalSignsModel($db);
                    $vitalSignsService = new PatientVitalSignsService($vitalSignsModel);
                    $existingVitalSigns = $vitalSignsModel->findByEncounterId($encounterId);

                    if ($existingVitalSigns !== null) {
                        $vitalSignsService->update((int) $existingVitalSigns['vital_sign_id'], $vitalSigns);
                    } else {
                        $vitalSignsService->record($encounterId, $vitalSigns);
                    }
                }

                $updatedDate = $this->appointmentsModel->findById($appointmentId)['appointment_date'] ?? null;
                $db->commit();
                try {
                    QueueRealtime::publishQueueChanged();
                } catch (\Throwable $e) {
                    error_log('Staff appointment was updated, but queue refresh notification failed: ' . $e->getMessage());
                }
                return ['success' => true, 'appointment_date' => $updatedDate];
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function cancelAppointment(
        int $appointmentId,
        ?int $cancelledBy = null,
        ?string $reason = null,
        ?int $patientId = null
    ): array
    {
        try {
            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();

            try {
                $appointment = $this->appointmentsModel->findForCancellationLocked($appointmentId, $patientId);
                if (!$appointment) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Appointment not found.'];
                }
                if ($appointment['status'] === 'Cancelled') {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Appointment is already cancelled.'];
                }
                $queueStatus = (string) ($appointment['queue_status'] ?? '');
                if (in_array(strtolower(trim($queueStatus)), ['in progress', 'done', 'skipped'], true)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Appointments that are already in progress, completed, or skipped cannot be cancelled.'];
                }
                if ($patientId !== null && $appointment['status'] !== 'Scheduled') {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Only scheduled appointments can be cancelled online.'];
                }
                if ($patientId === null && !in_array($appointment['status'], ['Scheduled', 'Arrived'], true)) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Only scheduled or arrived appointments can be cancelled.'];
                }

                $this->appointmentsModel->updateStatus($appointmentId, 'Cancelled');
                if ($reason) {
                    $newRemarks = ($appointment['remarks'] ? $appointment['remarks'] . ' | ' : '') . 'Cancelled: ' . $reason;
                    $this->appointmentsModel->updateRemarks($appointmentId, $newRemarks);
                }

                $this->slotsModel->updateStatus((int) $appointment['slot_id'], 'Available', 'None');
                $this->queueModel->deleteByAppointmentId($appointmentId);

                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            QueueRealtime::publishQueueChanged();
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function completeAppointment(int $appointmentId, ?int $completedBy = null): array
    {
        try {
            $appointment = $this->appointmentsModel->findById($appointmentId);
            if (!$appointment) {
                return ['success' => false, 'error' => 'Appointment not found.'];
            }

            $updated = $this->appointmentsModel->updateStatus($appointmentId, 'Completed');
            if ($updated) {
                QueueRealtime::publishQueueChanged();
            }
            return ['success' => $updated];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function countScheduled(): int
    {
        try {
            return $this->appointmentsModel->countScheduledTotal();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function countTodayAppointments(): int
    {
        try {
            return $this->appointmentsModel->countToday();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getTodayScheduled(int $limit = 5): array
    {
        try {
            return $this->appointmentsModel->getTodayScheduled($limit);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getStatusDistribution(): array
    {
        try {
            return $this->appointmentsModel->getStatusBreakdown();
        } catch (\Throwable $e) {
            return [
                'Scheduled' => 0,
                'Completed' => 0,
                'Cancelled' => 0,
                'Missed'    => 0,
            ];
        }
    }

    public function getAllAppointments(?string $status = null, ?string $date = null): array
    {
        try {
            return $this->appointmentsModel->getAllAppointments($status, $date);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getFilteredAppointments(?string $date = null, ?string $status = null, ?string $search = null, ?string $service = null, ?int $doctorId = 0): array
    {
        try {
            return $this->appointmentsModel->getFilteredAppointments($date, $status, $search, $service, $doctorId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getTotalAppointmentCount(?string $date = null, ?int $doctorId = 0): int
    {
        try {
            return $this->appointmentsModel->getTotalAppointmentCount($date, $doctorId);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getPatientFilteredAppointments(int $patientId, ?string $date = null, ?string $status = null, ?string $search = null, ?string $service = null): array
    {
        try {
            return $this->appointmentsModel->getPatientFilteredAppointments($patientId, $date, $status, $search, $service);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getPatientTotalAppointmentCount(int $patientId): int
    {
        try {
            return $this->appointmentsModel->getPatientTotalAppointmentCount($patientId);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getPediatricianAppointmentKpi(int $doctorId): array
    {
        try {
            return $this->appointmentsModel->getPediatricianAppointmentKpi($doctorId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getPatientAppointmentKpi(int $patientId): array
    {
        try {
            return $this->appointmentsModel->getPatientAppointmentKpi($patientId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getClinicAppointmentKpi(): array
    {
        try {
            return $this->appointmentsModel->getClinicAppointmentKpi();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getBookableSlots(): array
    {
        try {
            return $this->appointmentsModel->getBookableSlots();
        } catch (\Throwable $e) {
            return [];
        }
    }

}
