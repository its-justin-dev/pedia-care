<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\QueueService;

$queueService = QueueService::class;

class QueueController
{
    private QueueService $queueService;

    public function __construct(?QueueService $queueService = null)
    {
        $queueServiceClass = QueueService::class;
        $this->queueService = $queueService ?? new $queueServiceClass();
    }

    public function board(string $date, ?int $doctorId = null): array
    {
        return $this->queueService->getLiveQueueBoard($date, $doctorId);
    }

    public function enqueueScheduled(int $appointmentId): array
    {
        try {
            return $this->queueService->checkInAppointment($appointmentId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function enqueueWalkIn(int $patientId, int $slotId, string $type = 'Walk-in Consultation'): array
    {
        try {
            return $this->queueService->issueWalkInTicket($patientId, $slotId, $type);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function callNext(int $queueId): array
    {
        try {
            return $this->queueService->callNextPatient($queueId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function finish(int $queueId): array
    {
        try {
            return $this->queueService->finishConsultation($queueId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function skip(int $queueId): array
    {
        try {
            return $this->queueService->skipPatient($queueId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
