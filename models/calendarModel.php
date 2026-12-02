<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class CalendarModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $calendarId): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM calendar WHERE calendar_id = ?");
            $stmt->execute([$calendarId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find calendar by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByDate(string $date): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM calendar WHERE calendar_date = ?");
            $stmt->execute([$date]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find calendar by date: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRange(string $startDate, string $endDate): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*,
                       COUNT(s.slot_id) AS total_slots,
                       SUM(CASE WHEN s.status = 'Available' THEN 1 ELSE 0 END) AS available_slots,
                       SUM(CASE WHEN s.status IN ('Booked_Online', 'Booked_WalkIn') THEN 1 ELSE 0 END) AS booked_slots
                FROM calendar c
                LEFT JOIN slots s ON s.calendar_id = c.calendar_id
                WHERE c.calendar_date BETWEEN ? AND ?
                GROUP BY c.calendar_id
                ORDER BY c.calendar_date ASC
            ");
            $stmt->execute([$startDate, $endDate]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to get calendar range: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $date = $data['calendar_date'];
            $dayOfWeek = $data['day_of_week'] ?? date('l', strtotime($date));
            $isOpen = isset($data['is_open']) ? (int) $data['is_open'] : 1;

            $stmt = $this->db->prepare("
                INSERT INTO calendar (
                    calendar_date, day_of_week, availability_status, is_open,
                    opening_time, closing_time, break_start_time, break_end_time,
                    total_hours, max_appointments, slot_duration_mins, holiday_title, notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $date,
                $dayOfWeek,
                $data['availability_status'] ?? 'Full Day',
                $isOpen,
                $data['opening_time'] ?? ($isOpen ? '08:00:00' : null),
                $data['closing_time'] ?? ($isOpen ? '17:00:00' : null),
                $data['break_start_time'] ?? ($isOpen ? '12:00:00' : null),
                $data['break_end_time'] ?? ($isOpen ? '13:00:00' : null),
                $data['total_hours'] ?? ($isOpen ? 8.00 : 0.00),
                $data['max_appointments'] ?? ($isOpen ? 20 : 0),
                $data['slot_duration_mins'] ?? 30,
                $data['holiday_title'] ?? null,
                $data['notes'] ?? null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create calendar date: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $calendarId, array $data): bool
    {
        try {
            $fields = [];
            $values = [];
            $allowed = [
                'availability_status', 'is_open', 'opening_time', 'closing_time',
                'break_start_time', 'break_end_time', 'total_hours', 'max_appointments',
                'slot_duration_mins', 'holiday_title', 'notes'
            ];

            foreach ($allowed as $field) {
                if (array_key_exists($field, $data)) {
                    $fields[] = "{$field} = ?";
                    $values[] = $data[$field];
                }
            }

            if (empty($fields)) {
                return false;
            }

            $values[] = $calendarId;
            $sql = "UPDATE calendar SET " . implode(', ', $fields) . " WHERE calendar_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update calendar: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $calendarId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM calendar WHERE calendar_id = ?");
            return $stmt->execute([$calendarId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete calendar: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
