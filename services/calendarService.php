<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\CalendarModel;
use PediaCare\Models\SlotsModel;

$calendarModel = CalendarModel::class;
$slotsModel = SlotsModel::class;

class CalendarService
{
    private CalendarModel $calendarModel;
    private SlotsModel $slotsModel;

    public function __construct(?CalendarModel $calendarModel = null, ?SlotsModel $slotsModel = null)
    {
        $calendarModelClass = CalendarModel::class;
        $slotsModelClass = SlotsModel::class;

        $this->calendarModel = $calendarModel ?? new $calendarModelClass();
        $this->slotsModel = $slotsModel ?? new $slotsModelClass();
    }

    public function getCalendarDate(int $calendarId): ?array
    {
        try {
            return $this->calendarModel->findById($calendarId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getByDate(string $date): ?array
    {
        try {
            return $this->calendarModel->findByDate($date);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getCalendarRange(string $startDate, string $endDate): array
    {
        try {
            return $this->calendarModel->getRange($startDate, $endDate);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function createDate(array $data): array
    {
        try {
            $date = $data['calendar_date'] ?? '';
            if ($date === '') {
                return ['success' => false, 'error' => 'Calendar date is required.'];
            }

            if (date('w', strtotime($date)) === '0') {
                return ['success' => false, 'error' => 'Clinic cannot operate on Sundays.'];
            }

            $id = $this->calendarModel->create($data);
            return ['success' => true, 'calendar_id' => $id];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updateDate(int $calendarId, array $data): array
    {
        try {
            $ok = $this->calendarModel->update($calendarId, $data);
            return ['success' => $ok];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function deleteDate(int $calendarId): array
    {
        try {
            $ok = $this->calendarModel->delete($calendarId);
            return ['success' => $ok];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
