<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Core\QueueRealtime;
use PediaCare\Models\QueueModel;
use PediaCare\Models\AppointmentsModel;
use PediaCare\Models\PatientsModel;
use PediaCare\Services\AppointmentsService;
use PediaCare\Database\DatabaseConnection;

$queueModel = QueueModel::class;
$appointmentsModel = AppointmentsModel::class;
$patientsModel = PatientsModel::class;
$appointmentsService = AppointmentsService::class;

class QueueService
{
    private QueueModel $queueModel;
    private AppointmentsModel $appointmentsModel;
    private PatientsModel $patientsModel;
    private AppointmentsService $appointmentsService;

    public function __construct(
        ?QueueModel $queueModel = null,
        ?AppointmentsModel $appointmentsModel = null,
        ?PatientsModel $patientsModel = null,
        ?AppointmentsService $appointmentsService = null
    ) {
        $queueModelClass = QueueModel::class;
        $appointmentsModelClass = AppointmentsModel::class;
        $patientsModelClass = PatientsModel::class;
        $appointmentsServiceClass = AppointmentsService::class;

        $this->queueModel = $queueModel ?? new $queueModelClass();
        $this->appointmentsModel = $appointmentsModel ?? new $appointmentsModelClass();
        $this->patientsModel = $patientsModel ?? new $patientsModelClass();
        $this->appointmentsService = $appointmentsService ?? new $appointmentsServiceClass();
    }

    public function getLiveQueueBoard(string $date, ?int $doctorId = null): array
    {
        return $this->queueModel->getDailyQueue($date, $doctorId);
    }

    public function getPublicQueueBoard(string $date): array
    {
        return $this->queueModel->getDailyQueueDisplay($date);
    }

    public function markExpiredScheduledAppointmentsMissed(): int
    {
        $missedCount = $this->queueModel->markExpiredScheduledAppointmentsMissed();
        if ($missedCount > 0) {
            QueueRealtime::publishQueueChanged();
        }
        return $missedCount;
    }

    public function checkInAppointment(int $appointmentId): array
    {
        try {
            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();
            try {
                $context = $this->queueModel->getAppointmentQueueContextForUpdate($appointmentId);
                if (!$context) {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Appointment not found.'];
                }
                if ($context['appointment_status'] === 'Cancelled') {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'Cannot check in a cancelled appointment.'];
                }

                $existing = $this->queueModel->findByAppointmentId($appointmentId);
                if ($existing) {
                    $db->commit();
                    return [
                        'success'      => true,
                        'queue_id'     => (int) $existing['queue_id'],
                        'queue_number' => (int) $existing['queue_number'],
                        'message'      => 'Patient already checked in.'
                    ];
                }

                $doctorId = (int) ($context['doctor_id'] ?? 0);
                $calendarId = (int) ($context['calendar_id'] ?? 0);
                $slotId = (int) ($context['slot_id'] ?? 0);
                $date = (string) ($context['calendar_date'] ?? '');
                if ($doctorId <= 0 || $calendarId <= 0 || $slotId <= 0 || $date === '') {
                    $db->rollBack();
                    return ['success' => false, 'error' => 'A doctor-specific appointment slot is required for queue check-in.'];
                }

                $allocation = $this->queueModel->reserveDoctorQueueNumberForSlot(
                    $doctorId,
                    $calendarId,
                    $slotId
                );
                $queueId = $this->queueModel->create(
                    $appointmentId,
                    $allocation['queue_number'],
                    $allocation['doctor_queue_id']
                );
                $db->commit();
                QueueRealtime::publishQueueChanged();

                return [
                    'success'      => true,
                    'queue_id'     => $queueId,
                    'queue_number' => $allocation['queue_number'],
                ];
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

    public function issueWalkInTicket(int $patientId, int $slotId, string $type = 'Walk-in Consultation'): array
    {
        try {
            $booking = $this->appointmentsService->bookAppointment(
                $patientId,
                $slotId,
                'Walk-in',
                $type . ' — Walk-in registered at reception desk'
            );

            if (!$booking['success']) {
                return $booking;
            }

            $appointmentId = (int) $booking['appointment_id'];

            return [
                'success'        => true,
                'queue_id'       => (int) ($booking['queue_id'] ?? 0),
                'queue_number'   => (int) ($booking['queue_number'] ?? 0),
                'appointment_id' => $appointmentId,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function callNextPatient(int $queueId): array
    {
        try {
            $ok = $this->queueModel->callPatient($queueId);
            if ($ok) {
                QueueRealtime::publishQueueChanged();
            }
            return ['success' => $ok];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function finishConsultation(int $queueId): array
    {
        try {
            $ok = $this->queueModel->finishPatient($queueId);
            if ($ok) {
                QueueRealtime::publishQueueChanged();
            }
            return ['success' => $ok];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function skipPatient(int $queueId): array
    {
        try {
            $ok = $this->queueModel->updateStatus($queueId, 'Skipped');
            if ($ok) {
                QueueRealtime::publishQueueChanged();
            }
            return ['success' => $ok];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updateAppointmentQueueStatus(int $appointmentId, int $doctorId, string $status): array
    {
        try {
            if (!in_array($status, ['Waiting', 'In Progress', 'Done', 'Skipped'], true)) {
                return ['success' => false, 'error' => 'Invalid queue status.'];
            }

            $updated = $this->queueModel->updateAppointmentStatusForDoctor($appointmentId, $doctorId, $status);
            if ($updated) {
                QueueRealtime::publishQueueChanged();
            }
            return $updated
                ? [
                    'success' => true,
                    'status' => $updated['queue_status'],
                    'appointment_status' => $updated['appointment_status'],
                ]
                : ['success' => false, 'error' => 'Queue ticket not found for this pediatrician.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function countTodayWalkIns(?int $doctorId = null): int
    {
        try {
            return $this->queueModel->countTodayWalkIns($doctorId);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getTodayQueue(int $limit = 10, ?int $doctorId = null): array
    {
        try {
            return $this->queueModel->getTodayQueue($limit, $doctorId);
        } catch (\Throwable $e) {
            return [];
        }
    }
}
