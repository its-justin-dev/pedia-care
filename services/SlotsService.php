<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\SlotsModel;
use PediaCare\Models\CalendarModel;

$slotsModel = SlotsModel::class;
$calendarModel = CalendarModel::class;

class SlotsService
{
    private SlotsModel $slotsModel;
    private CalendarModel $calendarModel;

    public function __construct(?SlotsModel $slotsModel = null, ?CalendarModel $calendarModel = null)
    {
        $slotsModelClass = SlotsModel::class;
        $calendarModelClass = CalendarModel::class;

        $this->slotsModel = $slotsModel ?? new $slotsModelClass();
        $this->calendarModel = $calendarModel ?? new $calendarModelClass();
    }

    public function getSlot(int $slotId): ?array
    {
        try {
            return $this->slotsModel->findById($slotId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getAvailableSlots(string $date, ?int $doctorId = null): array
    {
        try {
            return $this->slotsModel->getAvailableByDate($date, $doctorId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getSlotsByCalendarId(int $calendarId): array
    {
        try {
            return $this->slotsModel->getByCalendarId($calendarId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getSlotsRange(string $startDate, string $endDate): array
    {
        try {
            return $this->slotsModel->getByDateRange($startDate, $endDate);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getBookableRange(string $startDate, string $endDate, ?int $doctorId = null): array
    {
        try {
            return $this->slotsModel->getBookableRange($startDate, $endDate, $doctorId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getAvailableFuture(int $limit = 100): array
    {
        try {
            return $this->slotsModel->getAvailableFuture($limit);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function createSlot(
        int $calendarId,
        string $startTime,
        string $endTime,
        int $doctorId,
        string $date = '',
        string $status = 'Available'
    ): array
    {
        try {
            if ($doctorId <= 0) {
                return ['success' => false, 'error' => 'A doctor must be selected for this slot.'];
            }

            if (!in_array($status, ['Available', 'Unavailable'], true)) {
                return ['success' => false, 'error' => 'Slot status must be Available or Unavailable.'];
            }

            if ($calendarId <= 0 && $date !== '') {
                $dateValue = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$dateValue || $dateValue->format('Y-m-d') !== $date) {
                    return ['success' => false, 'error' => 'A valid calendar date is required.'];
                }

                $calendar = $this->calendarModel->findByDate($date);
                $calendarId = $calendar
                    ? (int) $calendar['calendar_id']
                    : $this->calendarModel->create(['calendar_date' => $date]);
            }

            $calendar = $this->calendarModel->findById($calendarId);
            if (!$calendar) {
                return ['success' => false, 'error' => 'Calendar date not found.'];
            }
            if ((int) ($calendar['is_open'] ?? 0) !== 1) {
                return ['success' => false, 'error' => 'Cannot add a slot to a closed clinic date.'];
            }

            if (strtotime($endTime) <= strtotime($startTime)) {
                return ['success' => false, 'error' => 'End time must be after start time.'];
            }

            $slotId = $this->slotsModel->create($calendarId, $startTime, $endTime, $status, $doctorId);
            return ['success' => true, 'slot_id' => $slotId];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generateDaySlots(
        string $date,
        string $startTime = '08:00:00',
        string $endTime = '17:00:00',
        int $intervalMinutes = 30,
        int $doctorId = 0
    ): array {
        try {
            if ($doctorId <= 0) {
                return ['success' => false, 'error' => 'A doctor must be selected to generate slots.'];
            }
            if (date('w', strtotime($date)) === '0') {
                return ['success' => false, 'error' => 'Cannot generate slots on Sundays.'];
            }

            $cal = $this->calendarModel->findByDate($date);
            $calendarId = $cal ? (int) $cal['calendar_id'] : $this->calendarModel->create(['calendar_date' => $date]);

            $existingStarts = [];
            foreach ($this->slotsModel->getByCalendarId($calendarId) as $slot) {
                if ((int) ($slot['pediatrician_id'] ?? 0) === $doctorId) {
                    $existingStarts[substr((string) $slot['start_time'], 0, 8)] = true;
                }
            }

            $breakStart = !empty($cal['break_start_time']) && !empty($cal['break_end_time'])
                ? strtotime($date . ' ' . substr((string) $cal['break_start_time'], 0, 8))
                : null;
            $breakEnd = !empty($cal['break_start_time']) && !empty($cal['break_end_time'])
                ? strtotime($date . ' ' . substr((string) $cal['break_end_time'], 0, 8))
                : null;

            $start = strtotime("{$date} {$startTime}");
            $end = strtotime("{$date} {$endTime}");
            $step = max(1, $intervalMinutes) * 60;
            $count = 0;

            for ($current = $start; $current + $step <= $end; $current += $step) {
                $slotStart = date('H:i:s', $current);
                $slotEnd = date('H:i:s', $current + $step);

                if (isset($existingStarts[$slotStart])) {
                    continue;
                }
                if ($breakStart !== null && $breakEnd !== null && $current < $breakEnd && ($current + $step) > $breakStart) {
                    continue;
                }

                $this->slotsModel->create($calendarId, $slotStart, $slotEnd, 'Available', $doctorId);
                $count++;
            }

            return ['success' => true, 'generated_slots' => $count, 'calendar_id' => $calendarId];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function countActiveSlots(): int
    {
        try {
            return $this->slotsModel->countActive();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function deleteSlot(int $slotId): array
    {
        try {
            $slot = $this->slotsModel->findById($slotId);
            if (!$slot) {
                return ['success' => false, 'error' => 'Slot not found.'];
            }

            $result = $this->slotsModel->delete($slotId);
            if ($result) {
                return ['success' => true];
            } else {
                return ['success' => false, 'error' => 'Failed to delete slot.'];
            }
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
