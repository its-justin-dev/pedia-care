<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class QueueModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $queueId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT q.*,
                       a.patient_id, a.booking_type,
                       COALESCE(at.service_name, 'Well-Child Check-up') AS service_name,
                       c.calendar_date,
                       s.start_time AS slot_start_time, s.end_time AS slot_end_time,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS doctor_id,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS pediatrician_id,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS doctor_name,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS pediatrician_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.birth_date, p.sex
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = COALESCE(dq.doctor_id, s.pediatrician_id)
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE q.queue_id = ?
            ");
            $stmt->execute([$queueId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find queue record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByAppointmentId(int $appointmentId): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM queue WHERE appointment_id = ?");
            $stmt->execute([$appointmentId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find queue by appointment ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByAppointmentAndDoctor(int $appointmentId, int $doctorId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT q.*
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE q.appointment_id = ?
                  AND (s.pediatrician_id = ? OR EXISTS (
                      SELECT 1 FROM doctor_queue dq
                      WHERE dq.doctor_queue_id = q.doctor_queue_id
                        AND dq.doctor_id = ?
                  ))
            ");
            $stmt->execute([$appointmentId, $doctorId, $doctorId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find queue by appointment and doctor: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAppointmentQueueContextForUpdate(int $appointmentId): ?array
    {
        if (!$this->db->inTransaction()) {
            throw new RuntimeException('Appointment queue context must be read inside a transaction.');
        }

        try {
            $stmt = $this->db->prepare("
                SELECT a.status AS appointment_status,
                       s.slot_id,
                       s.pediatrician_id AS doctor_id,
                       s.pediatrician_id,
                       s.calendar_id,
                       c.calendar_date
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE a.appointment_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$appointmentId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load appointment queue context: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getDailyQueue(string $date, ?int $doctorId = null): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT q.*,
                       a.patient_id, a.booking_type AS queue_type,
                       COALESCE(at.service_name, 'Well-Child Check-up') AS service_name,
                       c.calendar_date,
                       TIME(q.created_at) AS queue_time,
                       s.start_time AS slot_start_time, s.end_time AS slot_end_time,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS doctor_id,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS pediatrician_id,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS doctor_name,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS pediatrician_name,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.birth_date, p.sex, p.photo
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = COALESCE(dq.doctor_id, s.pediatrician_id)
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE c.calendar_date = ?
                  AND (? IS NULL OR COALESCE(dq.doctor_id, s.pediatrician_id) = ?)
                ORDER BY COALESCE(dq.doctor_id, s.pediatrician_id), q.queue_number ASC
            ");
            $stmt->execute([$date, $doctorId, $doctorId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve daily queue board: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getDailyQueueDisplay(string $date): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT q.queue_number,
                       q.queue_status,
                       COALESCE(at.service_name, 'Well-Child Check-up') AS service_name,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS doctor_id,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS pediatrician_id,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS doctor_name,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS pediatrician_name
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = COALESCE(dq.doctor_id, s.pediatrician_id)
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE c.calendar_date = ?
                ORDER BY COALESCE(dq.doctor_id, s.pediatrician_id), q.queue_number ASC
            ");
            $stmt->execute([$date]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve public daily queue board: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function reserveDoctorQueueNumberForSlot(int $doctorId, int $calendarId, int $slotId): array
    {
        if (!$this->db->inTransaction()) {
            throw new RuntimeException('Doctor queue numbers must be assigned inside a transaction.');
        }
        if ($doctorId <= 0 || $calendarId <= 0 || $slotId <= 0) {
            throw new RuntimeException('A doctor, calendar date, and time slot are required to assign a queue number.');
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO doctor_queue (doctor_id, calendar_id, next_number)
                VALUES (?, ?, 1)
                ON DUPLICATE KEY UPDATE doctor_queue_id = LAST_INSERT_ID(doctor_queue_id)
            ");
            $stmt->execute([$doctorId, $calendarId]);

            $stmt = $this->db->prepare("
                SELECT doctor_queue_id, next_number
                FROM doctor_queue
                WHERE doctor_id = ? AND calendar_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$doctorId, $calendarId]);
            $doctorQueue = $stmt->fetch();
            if (!$doctorQueue) {
                throw new RuntimeException('Failed to initialize the doctor queue.');
            }

            $doctorQueueId = (int) $doctorQueue['doctor_queue_id'];
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM slots current_slot
                JOIN slots preceding_slot
                  ON preceding_slot.calendar_id = current_slot.calendar_id
                 AND preceding_slot.pediatrician_id = current_slot.pediatrician_id
                 AND (
                     preceding_slot.start_time < current_slot.start_time
                     OR (
                         preceding_slot.start_time = current_slot.start_time
                         AND preceding_slot.slot_id <= current_slot.slot_id
                     )
                 )
                WHERE current_slot.slot_id = ?
                  AND current_slot.calendar_id = ?
                  AND current_slot.pediatrician_id = ?
            ");
            $stmt->execute([$slotId, $calendarId, $doctorId]);
            $queueNumber = (int) $stmt->fetchColumn();
            if ($queueNumber <= 0) {
                throw new RuntimeException('The selected time slot does not belong to this doctor and date.');
            }

            $stmt = $this->db->prepare("
                UPDATE doctor_queue
                SET next_number = GREATEST(next_number, ?)
                WHERE doctor_queue_id = ?
            ");
            $stmt->execute([$queueNumber + 1, $doctorQueueId]);

            return [
                'doctor_queue_id' => $doctorQueueId,
                'queue_number' => $queueNumber,
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to assign doctor queue number: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updateQueueNumber(int $queueId, int $queueNumber, int $doctorQueueId): bool
    {
        if (!$this->db->inTransaction()) {
            throw new RuntimeException('Doctor queue assignments must be updated inside a transaction.');
        }
        if ($queueId <= 0 || $queueNumber <= 0 || $doctorQueueId <= 0) {
            throw new RuntimeException('A queue ticket, doctor queue, and positive queue number are required.');
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE queue
                SET queue_number = ?, doctor_queue_id = ?
                WHERE queue_id = ?
            ");
            return $stmt->execute([$queueNumber, $doctorQueueId, $queueId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update queue number: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(
        int $appointmentId,
        int $queueNumber,
        int $doctorQueueId
    ): int
    {
        if ($appointmentId <= 0 || $queueNumber <= 0 || $doctorQueueId <= 0) {
            throw new RuntimeException('A doctor queue and allocated positive queue number are required to create a queue ticket.');
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO queue (appointment_id, doctor_queue_id, queue_number, queue_status)
                VALUES (?, ?, ?, 'Waiting')
            ");
            $stmt->execute([$appointmentId, $doctorQueueId, $queueNumber]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create queue ticket: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function deleteByAppointmentId(int $appointmentId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM queue WHERE appointment_id = ?");
            return $stmt->execute([$appointmentId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete queue ticket: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updateStatus(int $queueId, string $status): bool
    {
        if ($queueId <= 0 || !in_array($status, ['Waiting', 'In Progress', 'Done', 'Skipped'], true)) {
            throw new \InvalidArgumentException('A valid queue ticket and status are required.');
        }

        $ownsTransaction = !$this->db->inTransaction();
        try {
            if ($ownsTransaction) {
                $this->db->beginTransaction();
            }
            $find = $this->db->prepare("
                SELECT q.appointment_id, q.queue_status, a.status AS appointment_status
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                WHERE q.queue_id = ?
                FOR UPDATE
            ");
            $find->execute([$queueId]);
            $record = $find->fetch(PDO::FETCH_ASSOC);
            if (!$record || in_array($record['appointment_status'], ['Cancelled', 'Missed'], true)) {
                if ($ownsTransaction) {
                    $this->db->rollBack();
                }
                return false;
            }

            $stmt = $this->db->prepare("
                UPDATE queue
                SET queue_status = ?,
                    called_time = CASE
                        WHEN ? = 'In Progress' THEN COALESCE(called_time, CURTIME())
                        WHEN ? = 'Done' THEN called_time
                        ELSE NULL
                    END,
                    completed_time = CASE
                        WHEN ? = 'Done' THEN COALESCE(completed_time, CURTIME())
                        ELSE NULL
                    END
                WHERE queue_id = ?
            ");
            $stmt->execute([$status, $status, $status, $status, $queueId]);

            $appointmentStatus = (string) $record['appointment_status'];
            if ($status === 'Done') {
                $appointmentStatus = 'Completed';
            } elseif ($record['queue_status'] === 'Done' && $appointmentStatus === 'Completed') {
                $appointmentStatus = 'Scheduled';
            }
            if ($appointmentStatus !== $record['appointment_status']) {
                $updateAppointment = $this->db->prepare("
                    UPDATE appointments
                    SET status = ?
                    WHERE appointment_id = ?
                ");
                $updateAppointment->execute([$appointmentStatus, (int) $record['appointment_id']]);
            }

            if ($ownsTransaction) {
                $this->db->commit();
            }
            return true;
        } catch (PDOException $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Failed to update queue status: ' . $e->getMessage(), (int) $e->getCode(), $e);
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateAppointmentStatusForDoctor(int $appointmentId, int $doctorId, string $status): ?array
    {
        if ($appointmentId <= 0 || $doctorId <= 0 || !in_array($status, ['Waiting', 'In Progress', 'Done', 'Skipped'], true)) {
            throw new \InvalidArgumentException('A valid appointment, pediatrician, and queue status are required.');
        }

        $ownsTransaction = !$this->db->inTransaction();
        try {
            if ($ownsTransaction) {
                $this->db->beginTransaction();
            }
            $find = $this->db->prepare("
                SELECT q.queue_id, q.queue_status, a.status AS appointment_status
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                WHERE a.appointment_id = ?
                  AND COALESCE(dq.doctor_id, s.pediatrician_id) = ?
                FOR UPDATE
            ");
            $find->execute([$appointmentId, $doctorId]);
            $record = $find->fetch(PDO::FETCH_ASSOC);
            if (!$record) {
                if ($ownsTransaction) {
                    $this->db->rollBack();
                }
                return null;
            }
            if ($record['appointment_status'] === 'Cancelled'
                || ($record['appointment_status'] === 'Completed' && $record['queue_status'] !== 'Done')
                || ($record['appointment_status'] === 'Missed' && $record['queue_status'] !== 'Skipped')) {
                if ($ownsTransaction) {
                    $this->db->rollBack();
                }
                return null;
            }

            $update = $this->db->prepare("
                UPDATE queue
                SET queue_status = ?,
                    called_time = CASE
                        WHEN ? = 'In Progress' THEN COALESCE(called_time, CURTIME())
                        WHEN ? = 'Done' THEN called_time
                        ELSE NULL
                    END,
                    completed_time = CASE
                        WHEN ? = 'Done' THEN COALESCE(completed_time, CURTIME())
                        ELSE NULL
                    END
                WHERE queue_id = ?
            ");
            $update->execute([$status, $status, $status, $status, (int) $record['queue_id']]);

            $appointmentStatus = match ($status) {
                'Done' => 'Completed',
                'In Progress', 'Waiting' => 'Arrived',
                'Skipped' => 'Missed',
                default => (string) $record['appointment_status'],
            };

            if ($appointmentStatus !== $record['appointment_status']) {
                $updateAppointment = $this->db->prepare("
                    UPDATE appointments
                    SET status = ?
                    WHERE appointment_id = ?
                ");
                $updateAppointment->execute([$appointmentStatus, $appointmentId]);
            }

            if ($ownsTransaction) {
                $this->db->commit();
            }
            return [
                'queue_status' => $status,
                'appointment_status' => $appointmentStatus,
            ];
        } catch (PDOException $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Failed to update pediatrician appointment queue status: ' . $e->getMessage(), (int) $e->getCode(), $e);
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function markExpiredScheduledAppointmentsMissed(): int
    {
        if ($this->db->inTransaction()) {
            throw new RuntimeException('Expired appointments must be reconciled outside another transaction.');
        }

        try {
            $candidates = $this->db->query("
                SELECT a.appointment_id
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE a.status = 'Scheduled'
                  AND TIMESTAMP(c.calendar_date, s.end_time) <= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                  AND (q.queue_id IS NULL OR q.queue_status IN ('Waiting', 'Skipped'))
                ORDER BY a.appointment_id
            ")->fetchAll(PDO::FETCH_COLUMN);

            $missedCount = 0;
            foreach ($candidates as $candidateId) {
                $appointmentId = (int) $candidateId;
                $this->db->beginTransaction();

                try {
                    $queueLookup = $this->db->prepare("
                        SELECT queue_id, queue_status
                        FROM queue
                        WHERE appointment_id = ?
                        FOR UPDATE
                    ");
                    $queueLookup->execute([$appointmentId]);
                    $queue = $queueLookup->fetch(PDO::FETCH_ASSOC) ?: null;

                    $appointmentLookup = $this->db->prepare("
                        SELECT a.status,
                               TIMESTAMP(c.calendar_date, s.end_time) <= DATE_SUB(NOW(), INTERVAL 15 MINUTE) AS cutoff_passed
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar c ON c.calendar_id = s.calendar_id
                        WHERE a.appointment_id = ?
                        FOR UPDATE
                    ");
                    $appointmentLookup->execute([$appointmentId]);
                    $appointment = $appointmentLookup->fetch(PDO::FETCH_ASSOC) ?: null;

                    if (
                        !$appointment
                        || $appointment['status'] !== 'Scheduled'
                        || (int) $appointment['cutoff_passed'] !== 1
                        || ($queue && !in_array($queue['queue_status'], ['Waiting', 'Skipped'], true))
                    ) {
                        $this->db->commit();
                        continue;
                    }

                    $updateAppointment = $this->db->prepare("
                        UPDATE appointments
                        SET status = 'Missed'
                        WHERE appointment_id = ? AND status = 'Scheduled'
                    ");
                    $updateAppointment->execute([$appointmentId]);
                    if ($updateAppointment->rowCount() !== 1) {
                        $this->db->commit();
                        continue;
                    }

                    if ($queue && $queue['queue_status'] === 'Waiting') {
                        $updateQueue = $this->db->prepare("
                            UPDATE queue
                            SET queue_status = 'Skipped',
                                called_time = NULL,
                                completed_time = NULL
                            WHERE queue_id = ? AND queue_status = 'Waiting'
                        ");
                        $updateQueue->execute([(int) $queue['queue_id']]);
                    }

                    $this->db->commit();
                    $missedCount++;
                } catch (\Throwable $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    throw $e;
                }
            }

            return $missedCount;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to reconcile expired appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function callPatient(int $queueId): bool
    {
        return $this->updateStatus($queueId, 'In Progress');
    }

    public function finishPatient(int $queueId): bool
    {
        return $this->updateStatus($queueId, 'Done');
    }

    public function delete(int $queueId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM queue WHERE queue_id = ?");
            return $stmt->execute([$queueId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete queue record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countTodayWalkIns(?int $doctorId = null): int
    {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                WHERE c.calendar_date = CURDATE()
                  AND a.booking_type = 'Walk-in'
                  AND (? IS NULL OR COALESCE(dq.doctor_id, s.pediatrician_id) = ?)
            ");
            $stmt->execute([$doctorId, $doctorId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count today walk-ins: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTodayQueue(int $limit = 10, ?int $doctorId = null): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT q.queue_id,
                       q.doctor_queue_id,
                       q.queue_number,
                       a.booking_type AS queue_type,
                       q.queue_status,
                       TIME(q.created_at) AS queue_time,
                       q.called_time,
                       q.completed_time,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS doctor_id,
                       COALESCE(dq.doctor_id, s.pediatrician_id) AS pediatrician_id,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS doctor_name,
                       CONCAT_WS(
                           ' ',
                           NULLIF(d.first_name, ''),
                           NULLIF(d.middle_name, ''),
                           NULLIF(d.last_name, ''),
                           NULLIF(d.suffix, '')
                       ) AS pediatrician_name,
                       p.patient_id,
                       p.photo,
                       CONCAT(p.first_name, ' ', COALESCE(CONCAT(p.middle_name, ' '), ''), p.last_name) AS patient_name
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = COALESCE(dq.doctor_id, s.pediatrician_id)
                WHERE c.calendar_date = CURDATE()
                  AND (? IS NULL OR COALESCE(dq.doctor_id, s.pediatrician_id) = ?)
                ORDER BY COALESCE(dq.doctor_id, s.pediatrician_id), q.queue_number ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, $doctorId, $doctorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(2, $doctorId, $doctorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(3, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve today live queue: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
