<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\SlotsService;

$slotsService = SlotsService::class;

class SlotsController
{
    private SlotsService $slotsService;

    public function __construct(?SlotsService $slotsService = null)
    {
        $slotsServiceClass = SlotsService::class;
        $this->slotsService = $slotsService ?? new $slotsServiceClass();
    }

    public function show(int $slotId): ?array
    {
        try {
            return $this->slotsService->getSlot($slotId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function available(string $date, ?int $doctorId = null): array
    {
        try {
            return $this->slotsService->getAvailableSlots($date, $doctorId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function range(string $startDate, string $endDate): array
    {
        try {
            return $this->slotsService->getSlotsRange($startDate, $endDate);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function bookableRange(string $startDate, string $endDate, ?int $doctorId = null): array
    {
        try {
            return $this->slotsService->getBookableRange($startDate, $endDate, $doctorId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function availableFuture(int $limit = 100): array
    {
        try {
            return $this->slotsService->getAvailableFuture($limit);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function byCalendar(int $calendarId): array
    {
        try {
            return $this->slotsService->getSlotsByCalendarId($calendarId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function store(array $input): array
    {
        try {
            $calendarId = (int) ($input['calendar_id'] ?? 0);
            $doctorId = (int) ($input['pediatrician_id'] ?? $input['doctor_id'] ?? 0);
            $startTime = (string) ($input['start_time'] ?? '');
            $endTime = (string) ($input['end_time'] ?? '');
            $date = (string) ($input['schedule_date'] ?? '');
            return $this->slotsService->createSlot($calendarId, $startTime, $endTime, $doctorId, $date);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generate(
        string $date,
        string $startTime = '08:00:00',
        string $endTime = '17:00:00',
        int $intervalMinutes = 30,
        int $doctorId = 0
    ): array
    {
        try {
            return $this->slotsService->generateDaySlots($date, $startTime, $endTime, $intervalMinutes, $doctorId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
