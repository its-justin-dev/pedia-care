<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\CalendarService;

$calendarService = CalendarService::class;

class CalendarController
{
    private CalendarService $calendarService;

    public function __construct(?CalendarService $calendarService = null)
    {
        $calendarServiceClass = CalendarService::class;
        $this->calendarService = $calendarService ?? new $calendarServiceClass();
    }

    public function show(int $calendarId): ?array
    {
        try {
            return $this->calendarService->getCalendarDate($calendarId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function byDate(string $date): ?array
    {
        try {
            return $this->calendarService->getByDate($date);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function range(string $startDate, string $endDate): array
    {
        try {
            return $this->calendarService->getCalendarRange($startDate, $endDate);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function store(array $input): array
    {
        try {
            return $this->calendarService->createDate($input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function update(int $calendarId, array $input): array
    {
        try {
            return $this->calendarService->updateDate($calendarId, $input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function destroy(int $calendarId): array
    {
        try {
            return $this->calendarService->deleteDate($calendarId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
