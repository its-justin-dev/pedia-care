<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class SlotsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $slotId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*, c.calendar_date, c.day_of_week
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE s.slot_id = ?
            ");
            $stmt->execute([$slotId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find slot by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAvailableByDate(string $date, ?int $pediatricianId = null): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*, c.calendar_date
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE c.calendar_date = ?
                  AND s.status = 'Available'
                  AND (? IS NULL OR s.pediatrician_id = ?)
                ORDER BY s.start_time ASC
            ");
            $stmt->execute([$date, $pediatricianId, $pediatricianId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve available slots: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByCalendarId(int $calendarId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*,
                       a.appointment_id, a.patient_id, a.status AS appointment_status, a.booking_type,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS doctor_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS pediatrician_name
                FROM slots s
                LEFT JOIN appointments a ON a.slot_id = s.slot_id
                LEFT JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                WHERE s.calendar_id = ?
                ORDER BY s.start_time ASC
            ");
            $stmt->execute([$calendarId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve slots by calendar ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByDateRange(string $startDate, string $endDate): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*, c.calendar_date, c.day_of_week,
                       a.appointment_id, a.patient_id, a.status AS appointment_status, a.booking_type,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS doctor_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS pediatrician_name
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN appointments a ON a.slot_id = s.slot_id
                LEFT JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                WHERE c.calendar_date BETWEEN ? AND ?
                ORDER BY c.calendar_date ASC, s.start_time ASC, s.slot_id ASC
            ");
            $stmt->execute([$startDate, $endDate]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve slots by date range: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getBookableRange(string $startDate, string $endDate, ?int $pediatricianId = null): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.slot_id,
                       s.calendar_id,
                       s.pediatrician_id,
                       s.pediatrician_id AS doctor_id,
                       s.start_time,
                       s.end_time,
                       s.status,
                       c.calendar_date,
                       MAX(a.appointment_id) AS appointment_id,
                       MAX(a.status) AS appointment_status
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN appointments a ON a.slot_id = s.slot_id AND a.status <> 'Cancelled'
                WHERE c.calendar_date BETWEEN ? AND ?
                  AND (? IS NULL OR s.pediatrician_id = ?)
                GROUP BY s.slot_id, s.calendar_id, s.pediatrician_id, s.start_time, s.end_time,
                         s.status, c.calendar_date
                ORDER BY c.calendar_date ASC, s.start_time ASC, s.slot_id ASC
            ");
            $stmt->execute([$startDate, $endDate, $pediatricianId, $pediatricianId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve bookable slots: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findForBookingLocked(int $slotId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*, c.calendar_date, c.is_open,
                       (SELECT COUNT(*) FROM appointments a
                         WHERE a.slot_id = s.slot_id AND a.status <> 'Cancelled') AS active_appointments
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE s.slot_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$slotId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to lock slot: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPositionInDay(int $slotId): int
    {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM slots s2
                JOIN slots s ON s.calendar_id = s2.calendar_id
                WHERE s.slot_id = ?
                  AND s2.pediatrician_id <=> s.pediatrician_id
                  AND (s2.start_time < s.start_time OR (s2.start_time = s.start_time AND s2.slot_id <= s.slot_id))
            ");
            $stmt->execute([$slotId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to compute slot position: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAvailableFuture(int $limit = 100): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*,
                       s.slot_id AS schedule_id,
                       c.calendar_date,
                       c.calendar_date AS schedule_date,
                       c.day_of_week
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE c.calendar_date >= CURDATE()
                  AND s.status = 'Available'
                ORDER BY c.calendar_date ASC, s.start_time ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve future available slots: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(
        int $calendarId,
        string $startTime,
        string $endTime,
        string $status = 'Available',
        ?int $pediatricianId = null
    ): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO slots (calendar_id, pediatrician_id, start_time, end_time, status)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$calendarId, $pediatricianId, $startTime, $endTime, $status]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create slot: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updateStatus(int $slotId, string $status): bool
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE slots
                SET status = ?
                WHERE slot_id = ?
            ");
            return $stmt->execute([$status, $slotId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update slot status: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $slotId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM slots WHERE slot_id = ?");
            return $stmt->execute([$slotId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete slot: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countActive(): int
    {
        try {
            return (int) $this->db->query("
                SELECT COUNT(*)
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE c.calendar_date >= CURDATE() AND s.status = 'Available'
            ")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count active slots: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
