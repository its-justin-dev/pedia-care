<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Core\Router;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class AppointmentsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $appointmentId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*,
                       at.service_name, at.icon AS service_icon, at.description AS service_description,
                       c.calendar_date AS appointment_date,
                       s.start_time AS appointment_time,
                       s.start_time,
                       s.end_time,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.contact_number, p.photo
                FROM appointments a
                JOIN patients p ON p.patient_id = a.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE a.appointment_id = ?
            ");
            $stmt->execute([$appointmentId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find appointment by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findForPatientEditLocked(int $appointmentId, int $patientId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, q.queue_id, q.doctor_queue_id, q.queue_number, q.queue_status,
                       c.calendar_date AS appointment_date
                FROM appointments a
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE a.appointment_id = ? AND a.patient_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$appointmentId, $patientId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to lock patient appointment for editing: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findForCancellationLocked(int $appointmentId, ?int $patientId = null): ?array
    {
        try {
            $patientScope = $patientId === null ? '' : ' AND a.patient_id = ?';
            $stmt = $this->db->prepare("
                SELECT a.*, q.queue_status
                FROM appointments a
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE a.appointment_id = ?{$patientScope}
                FOR UPDATE
            ");
            $params = [$appointmentId];
            if ($patientId !== null) {
                $params[] = $patientId;
            }
            $stmt->execute($params);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to lock appointment for cancellation: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findForStaffEditLocked(int $appointmentId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*,
                       s.calendar_id,
                       s.pediatrician_id,
                       s.status AS slot_status,
                       c.calendar_date AS appointment_date,
                       q.queue_id,
                       q.doctor_queue_id,
                       q.queue_number,
                       q.queue_status
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE a.appointment_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$appointmentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to lock appointment for staff editing: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updateBookingDetails(int $appointmentId, int $slotId, int $serviceId, ?string $remarks): bool
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE appointments
                SET slot_id = ?, service_id = ?, remarks = ?
                WHERE appointment_id = ?
            ");
            return $stmt->execute([$slotId, $serviceId, $remarks, $appointmentId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update appointment details: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByDate(string $date): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*,
                       COALESCE(at.service_name, 'Well-Child Check-up') AS service_name,
                       at.icon AS service_icon,
                       c.calendar_date AS appointment_date,
                       s.start_time AS appointment_time,
                       s.start_time,
                       s.end_time,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.contact_number, p.photo,
                       q.queue_number, q.queue_status
                FROM appointments a
                JOIN patients p ON p.patient_id = a.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE c.calendar_date = ?
                ORDER BY s.start_time ASC
            ");
            $stmt->execute([$date]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve appointments by date: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByPatientId(int $patientId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*,
                       COALESCE(at.service_name, 'Well-Child Check-up') AS service_name,
                       at.icon AS service_icon,
                       c.calendar_date AS appointment_date,
                       s.start_time AS appointment_time,
                       s.start_time,
                       s.end_time,
                       q.queue_number, q.queue_status
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE a.patient_id = ?
                ORDER BY c.calendar_date DESC, s.start_time DESC
            ");
            $stmt->execute([$patientId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getDoctorServices(int $doctorId): array
    {
        if ($doctorId <= 0) {
            return [];
        }

        try {
            $stmt = $this->db->prepare("
                SELECT DISTINCT at.service_id, at.service_name
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE s.pediatrician_id = ?
                  AND at.service_id IS NOT NULL
                ORDER BY at.service_name ASC
            ");
            $stmt->execute([$doctorId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve pediatrician services: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getDoctorAppointmentStatusCounts(int $doctorId): array
    {
        if ($doctorId <= 0) {
            return [];
        }

        try {
            $stmt = $this->db->prepare("
                SELECT a.status, COUNT(*) AS total
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE s.pediatrician_id = ?
                GROUP BY a.status
            ");
            $stmt->execute([$doctorId]);
            $counts = ['Scheduled' => 0, 'Arrived' => 0, 'Completed' => 0, 'Cancelled' => 0, 'Missed' => 0];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $status = (string) ($row['status'] ?? '');
                if (array_key_exists($status, $counts)) {
                    $counts[$status] = (int) $row['total'];
                }
            }
            return $counts;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve pediatrician appointment summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countDoctorAppointments(int $doctorId, array $filters = []): int
    {
        if ($doctorId <= 0) {
            return 0;
        }

        [$where, $params] = $this->buildDoctorAppointmentWhere($doctorId, $filters);
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                {$where}
            ");
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count pediatrician appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getDoctorAppointmentDateCounts(int $doctorId): array
    {
        if ($doctorId <= 0) {
            return [];
        }

        try {
            $stmt = $this->db->prepare("
                SELECT c.calendar_date,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       COUNT(*) AS appointment_count
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE s.pediatrician_id = ?
                GROUP BY c.calendar_date, at.service_name
                ORDER BY c.calendar_date ASC, service_name ASC
            ");
            $stmt->execute([$doctorId]);
            $calendar = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $date = (string) $row['calendar_date'];
                $count = (int) $row['appointment_count'];
                if (!isset($calendar[$date])) {
                    $calendar[$date] = ['total' => 0, 'services' => []];
                }
                $calendar[$date]['total'] += $count;
                $calendar[$date]['services'][(string) $row['service_name']] = $count;
            }
            return $calendar;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve pediatrician appointment date counts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAllAppointmentDateCounts(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT c.calendar_date,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       COUNT(*) AS appointment_count
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                GROUP BY c.calendar_date, at.service_name
                ORDER BY c.calendar_date ASC, service_name ASC
            ");
            $calendar = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $date = (string) $row['calendar_date'];
                $count = (int) $row['appointment_count'];
                if (!isset($calendar[$date])) {
                    $calendar[$date] = ['total' => 0, 'services' => []];
                }
                $calendar[$date]['total'] += $count;
                $calendar[$date]['services'][(string) $row['service_name']] = $count;
            }
            return $calendar;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve all appointment date counts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientAppointmentDateCounts(int $patientId): array
    {
        if ($patientId <= 0) {
            return [];
        }

        try {
            $stmt = $this->db->prepare("
                SELECT c.calendar_date,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       COUNT(*) AS appointment_count
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE a.patient_id = ?
                GROUP BY c.calendar_date, at.service_name
                ORDER BY c.calendar_date ASC, service_name ASC
            ");
            $stmt->execute([$patientId]);
            $calendar = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $date = (string) $row['calendar_date'];
                $count = (int) $row['appointment_count'];
                if (!isset($calendar[$date])) {
                    $calendar[$date] = ['total' => 0, 'services' => []];
                }
                $calendar[$date]['total'] += $count;
                $calendar[$date]['services'][(string) $row['service_name']] = $count;
            }
            return $calendar;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient appointment date counts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAllAppointmentStatusCounts(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT a.status, COUNT(*) AS total
                FROM appointments a
                GROUP BY a.status
            ");
            $counts = ['Scheduled' => 0, 'Arrived' => 0, 'Completed' => 0, 'Cancelled' => 0, 'Missed' => 0];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $status = (string) ($row['status'] ?? '');
                if (array_key_exists($status, $counts)) {
                    $counts[$status] = (int) $row['total'];
                }
            }
            return $counts;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve all appointment status counts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getBookingTypeCounts(): array
    {
        try {
            $counts = ['Online' => 0, 'Walk-in' => 0];
            $stmt = $this->db->query("
                SELECT booking_type, COUNT(*) AS total
                FROM appointments
                GROUP BY booking_type
            ");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $type = (string) ($row['booking_type'] ?? '');
                if (isset($counts[$type])) {
                    $counts[$type] = (int) $row['total'];
                }
            }
            return $counts;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve appointment booking type counts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getDoctorDailyLoad(string $date): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT p.pediatrician_id,
                       CONCAT(p.first_name, ' ', p.last_name) AS doctor_name,
                       p.specialty,
                       p.status,
                       COUNT(a.appointment_id) AS appointment_count,
                       COALESCE(SUM(a.status = 'Completed'), 0) AS completed_count,
                       COALESCE(SUM(q.queue_status = 'Waiting'), 0) AS waiting_count,
                       COALESCE(SUM(q.queue_status = 'In Progress'), 0) AS in_progress_count
                FROM pediatricians p
                LEFT JOIN slots s ON s.pediatrician_id = p.pediatrician_id
                LEFT JOIN calendar c ON c.calendar_id = s.calendar_id AND c.calendar_date = ?
                LEFT JOIN appointments a ON a.slot_id = s.slot_id AND c.calendar_id IS NOT NULL
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                GROUP BY p.pediatrician_id, doctor_name, p.specialty, p.status
                ORDER BY appointment_count DESC, doctor_name ASC
            ");
            $stmt->execute([$date]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve pediatrician daily load: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getUpcomingScheduleUtilization(int $days = 7): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT c.calendar_date,
                       COUNT(*) AS capacity,
                       COALESCE(SUM(s.status IN ('Booked_Online', 'Booked_WalkIn')), 0) AS booked
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE c.calendar_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                  AND s.status <> 'Unavailable'
                GROUP BY c.calendar_date
            ");
            $stmt->bindValue(1, max(1, $days) - 1, PDO::PARAM_INT);
            $stmt->execute();
            $byDate = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $byDate[(string) $row['calendar_date']] = [
                    'capacity' => (int) $row['capacity'],
                    'booked' => (int) $row['booked'],
                ];
            }

            $labels = [];
            $booked = [];
            $capacity = [];
            for ($offset = 0; $offset < max(1, $days); $offset++) {
                $day = new \DateTimeImmutable("today +{$offset} days");
                $key = $day->format('Y-m-d');
                $labels[] = $day->format('D j');
                $booked[] = $byDate[$key]['booked'] ?? 0;
                $capacity[] = $byDate[$key]['capacity'] ?? 0;
            }

            return ['labels' => $labels, 'booked' => $booked, 'capacity' => $capacity];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve upcoming schedule utilization: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countAllAppointments(array $filters = []): int
    {
        [$where, $params] = $this->buildClinicAppointmentWhere($filters);
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                {$where}
            ");
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count clinic appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicAppointments(array $filters = [], int $limit = 500, int $offset = 0): array
    {
        [$where, $params] = $this->buildClinicAppointmentWhere($filters);
        try {
            $stmt = $this->db->prepare("
                SELECT a.appointment_id,
                       a.patient_id,
                       a.slot_id,
                       a.status,
                       a.booking_type,
                       a.remarks,
                       a.created_at AS appointment_created_at,
                       a.updated_at AS appointment_updated_at,
                       c.calendar_date AS appointment_date,
                       c.opening_time AS clinic_opening_time,
                       c.closing_time AS clinic_closing_time,
                       s.calendar_id,
                       s.pediatrician_id,
                       s.pediatrician_id AS doctor_id,
                       s.status AS slot_status,
                       s.start_time,
                       s.end_time,
                       a.service_id,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       at.description AS service_description,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS doctor_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS pediatrician_name,
                       d.specialty AS doctor_specialty,
                       d.specialty AS pediatrician_specialty,
                       q.queue_id,
                       q.doctor_queue_id,
                       q.queue_number,
                       q.queue_status,
                       q.called_time AS queue_called_time,
                       q.completed_time AS queue_completed_time,
                       q.created_at AS queue_created_at,
                       p.patient_id AS patient_record_id,
                       p.first_name AS patient_first_name,
                       p.middle_name AS patient_middle_name,
                       p.last_name AS patient_last_name,
                       p.photo AS patient_photo,
                       p.birth_date,
                       p.sex,
                       p.blood_type,
                       p.address AS patient_address,
                       p.philhealth_no,
                       p.contact_number AS patient_contact,
                       pv.vital_sign_id,
                       pv.temperature_c,
                       pv.pulse_rate_bpm,
                       pv.respiratory_rate_per_min,
                       pv.systolic_bp_mmhg,
                       pv.diastolic_bp_mmhg,
                       pv.oxygen_saturation_pct,
                       pv.weight_kg,
                       pv.height_cm,
                       pv.head_circumference_cm,
                       pv.notes AS vital_notes,
                       g.first_name AS guardian_first_name,
                       g.middle_name AS guardian_middle_name,
                       g.last_name AS guardian_last_name,
                       g.relationship AS guardian_relationship,
                       g.contact_number AS guardian_contact,
                       g.email AS guardian_email,
                       g.address AS guardian_address
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                LEFT JOIN well_child_encounters wce_pv ON wce_pv.appointment_id = a.appointment_id
                LEFT JOIN patient_vital_signs pv ON pv.well_child_encounter_id = wce_pv.well_child_encounter_id
                {$where}
                ORDER BY c.calendar_date ASC,
                    s.start_time ASC,
                    CASE WHEN q.queue_number IS NULL THEN 1 ELSE 0 END ASC,
                    q.queue_number ASC,
                    a.appointment_id ASC
                LIMIT ? OFFSET ?
            ");
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->bindValue(count($params) + 1, max(1, $limit), PDO::PARAM_INT);
            $stmt->bindValue(count($params) + 2, max(0, $offset), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve clinic appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function buildClinicAppointmentWhere(array $filters): array
    {
        $where = 'WHERE 1=1';
        $params = [];

        if (!empty($filters['date'])) {
            $where .= ' AND c.calendar_date = ?';
            $params[] = (string) $filters['date'];
        }
        if (!empty($filters['status'])) {
            $where .= ' AND a.status = ?';
            $params[] = (string) $filters['status'];
        }
        if (!empty($filters['service_id'])) {
            $where .= ' AND a.service_id = ?';
            $params[] = (int) $filters['service_id'];
        }
        if (!empty($filters['doctor_id'])) {
            $where .= ' AND s.pediatrician_id = ?';
            $params[] = (int) $filters['doctor_id'];
        }
        if (!empty($filters['search'])) {
            $searchTerm = trim((string) $filters['search']);
            $searchWords = preg_split('/\s+/', $searchTerm);

            $searchConditions = [];
            foreach ($searchWords as $word) {
                if ($word === '') continue;
                $pattern = '%' . $word . '%';

                $conditions = [
                    "CONCAT('APT-', LPAD(a.appointment_id, 5, '0')) LIKE ?",
                    'a.appointment_id LIKE ?',
                    'p.first_name LIKE ?',
                    'p.middle_name LIKE ?',
                    'p.last_name LIKE ?',
                    'at.service_name LIKE ?',
                    'a.remarks LIKE ?',
                    'q.queue_number LIKE ?',
                    'q.queue_status LIKE ?',
                    'd.first_name LIKE ?',
                    'd.last_name LIKE ?',
                ];

                $searchConditions[] = '(' . implode(' OR ', $conditions) . ')';
                $params = array_merge($params, array_fill(0, count($conditions), $pattern));
            }

            if (!empty($searchConditions)) {
                $where .= ' AND (' . implode(' AND ', $searchConditions) . ')';
            }
        }

        return [$where, $params];
    }

    public function getDoctorAppointments(int $doctorId, array $filters = [], int $limit = 25, int $offset = 0): array
    {
        if ($doctorId <= 0) {
            return [];
        }

        [$where, $params] = $this->buildDoctorAppointmentWhere($doctorId, $filters);
        try {
            $stmt = $this->db->prepare("
                SELECT a.appointment_id,
                       a.patient_id,
                       a.slot_id,
                       a.status,
                       a.booking_type,
                       a.remarks,
                       a.created_at AS appointment_created_at,
                       a.updated_at AS appointment_updated_at,
                       c.calendar_date AS appointment_date,
                       c.opening_time AS clinic_opening_time,
                       c.closing_time AS clinic_closing_time,
                       s.calendar_id,
                       s.pediatrician_id,
                       s.pediatrician_id AS doctor_id,
                       s.status AS slot_status,
                       s.start_time,
                       s.end_time,
                       a.service_id,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       at.description AS service_description,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS doctor_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS pediatrician_name,
                       d.specialty AS doctor_specialty,
                       d.specialty AS pediatrician_specialty,
                       q.queue_id,
                       q.doctor_queue_id,
                       q.queue_number,
                       q.queue_status,
                       q.called_time AS queue_called_time,
                       q.completed_time AS queue_completed_time,
                       q.created_at AS queue_created_at,
                       p.patient_id AS patient_record_id,
                       p.first_name AS patient_first_name,
                       p.middle_name AS patient_middle_name,
                       p.last_name AS patient_last_name,
                       p.photo AS patient_photo,
                       p.birth_date,
                       p.sex,
                       p.blood_type,
                       p.address AS patient_address,
                       p.philhealth_no,
                       p.contact_number AS patient_contact,
                       pv.vital_sign_id,
                       pv.temperature_c,
                       pv.pulse_rate_bpm,
                       pv.respiratory_rate_per_min,
                       pv.systolic_bp_mmhg,
                       pv.diastolic_bp_mmhg,
                       pv.oxygen_saturation_pct,
                       pv.weight_kg,
                       pv.height_cm,
                       pv.head_circumference_cm,
                       pv.notes AS vital_notes,
                       g.first_name AS guardian_first_name,
                       g.middle_name AS guardian_middle_name,
                       g.last_name AS guardian_last_name,
                       g.relationship AS guardian_relationship,
                       g.contact_number AS guardian_contact,
                       g.email AS guardian_email,
                       g.address AS guardian_address
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                LEFT JOIN well_child_encounters wce_pv ON wce_pv.appointment_id = a.appointment_id
                LEFT JOIN patient_vital_signs pv ON pv.well_child_encounter_id = wce_pv.well_child_encounter_id
                {$where}
                ORDER BY c.calendar_date ASC,
                    s.start_time ASC,
                    CASE WHEN q.queue_number IS NULL THEN 1 ELSE 0 END ASC,
                    q.queue_number ASC,
                    a.appointment_id ASC
                LIMIT ? OFFSET ?
            ");
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->bindValue(count($params) + 1, max(1, $limit), PDO::PARAM_INT);
            $stmt->bindValue(count($params) + 2, max(0, $offset), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve pediatrician appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function buildDoctorAppointmentWhere(int $doctorId, array $filters): array
    {
        $where = 'WHERE s.pediatrician_id = ?';
        $params = [$doctorId];

        if (!empty($filters['date'])) {
            $where .= ' AND c.calendar_date = ?';
            $params[] = (string) $filters['date'];
        }
        if (!empty($filters['status'])) {
            $where .= ' AND a.status = ?';
            $params[] = (string) $filters['status'];
        }
        if (!empty($filters['service_id'])) {
            $where .= ' AND a.service_id = ?';
            $params[] = (int) $filters['service_id'];
        }
        if (!empty($filters['search'])) {
            $searchTerm = trim((string) $filters['search']);
            $searchWords = preg_split('/\s+/', $searchTerm);

            $searchConditions = [];
            foreach ($searchWords as $word) {
                if ($word === '') continue;
                $pattern = '%' . $word . '%';

                $conditions = [
                    'a.appointment_id LIKE ?',
                    'p.first_name LIKE ?',
                    'p.middle_name LIKE ?',
                    'p.last_name LIKE ?',
                    'at.service_name LIKE ?',
                    'a.remarks LIKE ?',
                    'q.queue_number LIKE ?',
                    'q.queue_status LIKE ?',
                    "CONCAT('APT-', LPAD(a.appointment_id, 5, '0')) LIKE ?",
                ];

                $searchConditions[] = '(' . implode(' OR ', $conditions) . ')';
                $params = array_merge($params, array_fill(0, count($conditions), $pattern));
            }

            if (!empty($searchConditions)) {
                $where .= ' AND (' . implode(' AND ', $searchConditions) . ')';
            }
        }

        return [$where, $params];
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO appointments (
                    patient_id, slot_id, service_id, booking_type, status, remarks
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['patient_id'],
                $data['slot_id'],
                $data['service_id'] ?? null,
                $data['booking_type'] ?? 'Online',
                $data['status'] ?? 'Scheduled',
                $data['remarks'] ?? null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create appointment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updateStatus(int $appointmentId, string $status): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
            return $stmt->execute([$status, $appointmentId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update appointment status: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updateRemarks(int $appointmentId, ?string $remarks): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE appointments SET remarks = ? WHERE appointment_id = ?");
            return $stmt->execute([$remarks, $appointmentId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update appointment remarks: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $appointmentId, array $data): bool
    {
        $fields = [];
        $values = [];
        $allowedFields = ['status', 'remarks', 'slot_id', 'service_id'];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        try {
            $values[] = $appointmentId;
            $stmt = $this->db->prepare(
                'UPDATE appointments SET ' . implode(', ', $fields) . ' WHERE appointment_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update appointment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countScheduledTotal(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM appointments WHERE status = 'Scheduled'")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count scheduled appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countToday(): int
    {
        try {
            return (int) $this->db->query("
                SELECT COUNT(*)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE c.calendar_date = CURDATE()
            ")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count today appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTodayScheduled(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.appointment_id,
                       p.patient_id,
                       CONCAT(p.first_name, ' ', COALESCE(CONCAT(p.middle_name, ' '), ''), p.last_name) AS patient_name,
                       p.sex,
                       p.photo,
                       TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE()) AS age,
                       s.start_time AS appointment_time,
                       s.start_time,
                       s.end_time,
                       a.booking_type,
                       COALESCE(at.service_name, 'Well-Child Check-up') AS service_name,
                       a.status
                FROM appointments a
                JOIN patients p ON p.patient_id = a.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE c.calendar_date = CURDATE()
                  AND a.status = 'Scheduled'
                ORDER BY s.start_time ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve today scheduled appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getStatusBreakdown(): array
    {
        try {
            $stmt = $this->db->query("SELECT status, COUNT(*) AS count FROM appointments GROUP BY status");
            $rows = $stmt->fetchAll();
            $statuses = [
                'Scheduled' => 0,
                'Arrived'   => 0,
                'Completed' => 0,
                'Cancelled' => 0,
                'Missed'    => 0,
            ];
            foreach ($rows as $r) {
                if (isset($statuses[$r['status']])) {
                    $statuses[$r['status']] = (int) $r['count'];
                }
            }
            return $statuses;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve appointment status breakdown: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAllAppointments(?string $status = null, ?string $date = null): array
    {
        try {
            $sql = "
                SELECT a.*,
                       at.service_name, at.icon AS service_icon,
                       c.calendar_date AS appointment_date,
                       s.start_time AS appointment_time,
                       s.start_time,
                       s.end_time,
                       CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
                       p.contact_number, p.photo,
                       q.queue_number, q.queue_status
                FROM appointments a
                JOIN patients p ON p.patient_id = a.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE 1=1
            ";
            $params = [];

            if ($status !== null && $status !== '') {
                $sql .= " AND a.status = ?";
                $params[] = $status;
            }

            if ($date !== null && $date !== '') {
                $sql .= " AND c.calendar_date = ?";
                $params[] = $date;
            }

            $sql .= " ORDER BY c.calendar_date DESC, s.start_time DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve all appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getBookableSlots(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT s.slot_id, s.pediatrician_id, s.pediatrician_id AS doctor_id, c.calendar_date, s.start_time, s.end_time, s.status,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS doctor_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS pediatrician_name
                FROM slots s
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                WHERE s.status = 'Available'
                  AND c.calendar_date >= CURDATE()
                ORDER BY c.calendar_date ASC, s.start_time ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve bookable slots: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getFilteredAppointments(?string $date = null, ?string $status = null, ?string $search = null, ?string $service = null, ?int $doctorId = 0): array
    {
        try {
            $sql = "
                SELECT a.appointment_id,
                       a.patient_id,
                       a.slot_id,
                       a.status,
                       a.booking_type,
                       a.remarks,
                       c.calendar_date AS appointment_date,
                       s.start_time,
                       s.end_time,
                       a.service_id,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS doctor_name,
                       s.pediatrician_id AS doctor_id,
                       s.pediatrician_id AS appointment_doctor_id,
                       q.queue_number,
                       q.queue_status,
                       p.first_name AS patient_first_name,
                       p.middle_name AS patient_middle_name,
                       p.last_name AS patient_last_name,
                       p.photo AS patient_photo,
                       p.birth_date,
                       p.sex,
                       p.blood_type,
                       p.address AS patient_address,
                       p.philhealth_no,
                       p.patient_id AS patient_record_id,
                       pv.vital_sign_id,
                       pv.temperature_c,
                       pv.pulse_rate_bpm,
                       pv.respiratory_rate_per_min,
                       pv.systolic_bp_mmhg,
                       pv.diastolic_bp_mmhg,
                       pv.oxygen_saturation_pct,
                       pv.weight_kg,
                       pv.height_cm,
                       pv.head_circumference_cm,
                       pv.notes AS vital_notes,
                       g.first_name AS guardian_first_name,
                       g.middle_name AS guardian_middle_name,
                       g.last_name AS guardian_last_name,
                       g.relationship AS guardian_relationship
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                LEFT JOIN well_child_encounters wce_pv ON wce_pv.appointment_id = a.appointment_id
                LEFT JOIN patient_vital_signs pv ON pv.well_child_encounter_id = wce_pv.well_child_encounter_id
                WHERE 1=1
            ";
            $params = [];

            if ($doctorId > 0) {
                $sql .= " AND s.pediatrician_id = ?";
                $params[] = $doctorId;
            }

            if ($date !== null && $date !== '') {
                $sql .= " AND c.calendar_date = ?";
                $params[] = $date;
            }

            if ($status !== null && $status !== '') {
                $sql .= " AND a.status = ?";
                $params[] = $status;
            }

            if ($service !== null && $service !== '') {

                if (is_numeric($service)) {
                    $sql .= " AND a.service_id = ?";
                    $params[] = (int) $service;
                } else {
                    $sql .= " AND at.service_name = ?";
                    $params[] = $service;
                }
            }

            if ($search !== null && $search !== '') {
                $searchTerm = trim($search);
                $searchWords = preg_split('/\s+/', $searchTerm);

                $allSearchClauses = [];
                $allSearchParams = [];

                foreach ($searchWords as $word) {
                    if ($word === '') continue;
                    $s = '%' . $word . '%';

                    $likeGroup = static function (string $alias, array $columns) use ($s): array {
                        $conditions = [];
                        $bound      = [];
                        foreach ($columns as $column) {
                            $conditions[] = $alias . '.' . $column . ' LIKE ?';
                            $bound[]      = $s;
                        }
                        return [implode(' OR ', $conditions), $bound];
                    };

                    $searchClauses = [];
                    $searchParams  = [];

                    [$cond, $bound] = $likeGroup('a', [
                        'appointment_id', 'status', 'booking_type', 'remarks', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    $searchClauses[] = "CONCAT('APT-', LPAD(a.appointment_id, 5, '0')) LIKE ?";
                    $searchParams[] = $s;

                    [$cond, $bound] = $likeGroup('p', [
                        'patient_id', 'first_name', 'middle_name', 'last_name', 'birth_date',
                        'sex', 'blood_type', 'address', 'contact_number', 'philhealth_no',
                        'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('g', [
                        'guardian_id', 'first_name', 'middle_name', 'last_name', 'relationship',
                        'contact_number', 'email', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('c', [
                        'calendar_date', 'day_of_week', 'holiday_title', 'notes', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('at', [
                        'service_name', 'service_code', 'description', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('s', [
                        'slot_id', 'start_time', 'end_time', 'status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('d', [
                        'pediatrician_id', 'doctor_code', 'first_name', 'middle_name', 'last_name',
                        'suffix', 'sex', 'specialty', 'subspecialty', 'prc_license_number',
                        'ptr_number', 'contact_number', 'email', 'hospital_affiliation',
                        'education', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('q', [
                        'queue_number', 'queue_status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pvs', [
                        'vital_sign_id', 'temperature_c', 'pulse_rate_bpm', 'respiratory_rate_per_min',
                        'systolic_bp_mmhg', 'diastolic_bp_mmhg', 'oxygen_saturation_pct', 'weight_kg',
                        'height_cm', 'head_circumference_cm', 'notes', 'measured_at', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM patient_vital_signs pvs
                            JOIN well_child_encounters pvs_e ON pvs_e.well_child_encounter_id = pvs.well_child_encounter_id
                            WHERE pvs_e.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wce', [
                        'well_child_encounter_id', 'milestone_stage', 'feeding_modality', 'feeding_details',
                        'sleep_pattern', 'elimination_pattern', 'anticipatory_guidance',
                        'clinical_assessment', 'treatment_plan', 'next_visit_target_date',
                        'status', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_encounters wce
                            WHERE wce.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pp', [
                        'prescription_id', 'medication_name', 'preparation_type', 'concentration',
                        'instructions', 'indication', 'status', 'prescribed_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM patient_prescriptions pp
                            WHERE pp.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wcpe', [
                        'physical_exam_id', 'general_appearance', 'head_fontanelles', 'eyes_red_reflex',
                        'ears_nose_throat', 'teeth_and_gums', 'cardiovascular', 'respiratory_lungs',
                        'abdomen_and_umbilicus', 'genitourinary', 'musculoskeletal_hips',
                        'spine_and_back', 'skin_and_integument', 'neurological_reflexes',
                        'exam_abnormal_notes', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_physical_exams wcpe
                            JOIN well_child_encounters wce_l ON wce_l.well_child_encounter_id = wcpe.well_child_encounter_id
                            WHERE wce_l.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wcs', [
                        'screening_id', 'gross_motor_status', 'gross_motor_notes', 'fine_motor_status',
                        'fine_motor_notes', 'language_status', 'language_notes', 'social_emotional_status',
                        'social_emotional_notes', 'asq_developmental_result', 'mchat_autism_result',
                        'vision_screening_result', 'hearing_screening_result', 'anemia_risk_level',
                        'lead_risk_level', 'screening_recommendations', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_screenings wcs
                            JOIN well_child_encounters wce_l2 ON wce_l2.well_child_encounter_id = wcs.well_child_encounter_id
                            WHERE wce_l2.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wci', [
                        'immunization_id', 'vaccine_name', 'dose_number', 'lot_number',
                        'expiration_date', 'injection_site', 'reaction_notes', 'administered_date',
                        'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_immunizations wci
                            JOIN well_child_encounters wce_l3 ON wce_l3.well_child_encounter_id = wci.well_child_encounter_id
                            WHERE wce_l3.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pi', [
                        'invoice_id', 'invoice_number', 'appointment_id', 'status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM patient_invoices pi
                            WHERE pi.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('ii', [
                        'invoice_item_id', 'description', 'quantity', 'unit_price', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM invoice_items ii
                            JOIN patient_invoices pi2 ON pi2.invoice_id = ii.invoice_id
                            WHERE pi2.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('iic', [
                        'invoice_item_category_id', 'category_name', 'description', 'is_active', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM invoice_items ii2
                            JOIN invoice_item_categories iic ON iic.invoice_item_category_id = ii2.invoice_item_category_id
                            JOIN patient_invoices pi3 ON pi3.invoice_id = ii2.invoice_id
                            WHERE pi3.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pay', [
                        'payment_id', 'amount', 'payment_method', 'status', 'payment_reference',
                        'receipt_number', 'paid_at', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM payments pay
                            JOIN patient_invoices pi4 ON pi4.invoice_id = pay.invoice_id
                            WHERE pi4.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('dq', [
                        'doctor_queue_id', 'doctor_id', 'calendar_id', 'next_number', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM doctor_queue dq
                            WHERE dq.doctor_queue_id = q.doctor_queue_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    $allSearchClauses[] = '(' . implode("\n                        OR ", $searchClauses) . ')';
                    $allSearchParams = array_merge($allSearchParams, $searchParams);
                }

                if (!empty($allSearchClauses)) {
                    $sql .= ' AND (' . implode("\n                    AND ", $allSearchClauses) . ')';
                    $params = array_merge($params, $allSearchParams);
                }
            }

            $sql .= " ORDER BY c.calendar_date DESC, s.start_time ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($appointments as &$appt) {
                $photo = (string) ($appt['patient_photo'] ?? '');
                $appt['patient_photo_url'] = Router::uploadedFileUrl($photo);
            }

            return $appointments;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve filtered appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTotalAppointmentCount(?string $date = null, ?int $doctorId = 0): int
    {
        try {
            $sql = "
                SELECT COUNT(*)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE 1=1
            ";
            $params = [];

            if ($doctorId > 0) {
                $sql .= " AND s.pediatrician_id = ?";
                $params[] = $doctorId;
            }

            if ($date !== null && $date !== '') {
                $sql .= " AND c.calendar_date = ?";
                $params[] = $date;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientFilteredAppointments(int $patientId, ?string $date = null, ?string $status = null, ?string $search = null, ?string $service = null): array
    {
        try {
            $sql = "
                SELECT a.appointment_id,
                       a.patient_id,
                       a.slot_id,
                       a.status,
                       a.booking_type,
                       a.remarks,
                       c.calendar_date AS appointment_date,
                       s.start_time,
                       s.end_time,
                       a.service_id,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.middle_name, ''), NULLIF(d.last_name, ''), NULLIF(d.suffix, '')) AS doctor_name,
                       s.pediatrician_id AS doctor_id,
                       s.pediatrician_id AS appointment_doctor_id,
                       q.queue_number,
                       q.queue_status,
                       p.first_name AS patient_first_name,
                       p.middle_name AS patient_middle_name,
                       p.last_name AS patient_last_name,
                       p.photo AS patient_photo,
                       p.birth_date,
                       p.sex,
                       p.blood_type,
                       p.address AS patient_address,
                       p.philhealth_no,
                       p.patient_id AS patient_record_id,
                       g.first_name AS guardian_first_name,
                       g.middle_name AS guardian_middle_name,
                       g.last_name AS guardian_last_name,
                       g.relationship AS guardian_relationship
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                WHERE a.patient_id = ?
            ";
            $params = [$patientId];

            if ($date !== null && $date !== '') {
                $sql .= " AND c.calendar_date = ?";
                $params[] = $date;
            }

            if ($status !== null && $status !== '') {
                $sql .= " AND a.status = ?";
                $params[] = $status;
            }

            if ($service !== null && $service !== '') {

                if (is_numeric($service)) {
                    $sql .= " AND a.service_id = ?";
                    $params[] = (int) $service;
                } else {
                    $sql .= " AND at.service_name = ?";
                    $params[] = $service;
                }
            }

            if ($search !== null && $search !== '') {
                $searchTerm = trim($search);
                $searchWords = preg_split('/\s+/', $searchTerm);

                $allSearchClauses = [];
                $allSearchParams = [];

                foreach ($searchWords as $word) {
                    if ($word === '') continue;
                    $s = '%' . $word . '%';

                    $likeGroup = static function (string $alias, array $columns) use ($s): array {
                        $conditions = [];
                        $bound      = [];
                        foreach ($columns as $column) {
                            $conditions[] = $alias . '.' . $column . ' LIKE ?';
                            $bound[]      = $s;
                        }
                        return [implode(' OR ', $conditions), $bound];
                    };

                    $searchClauses = [];
                    $searchParams  = [];

                    [$cond, $bound] = $likeGroup('a', [
                        'appointment_id', 'status', 'booking_type', 'remarks', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    $searchClauses[] = "CONCAT('APT-', LPAD(a.appointment_id, 5, '0')) LIKE ?";
                    $searchParams[] = $s;

                    [$cond, $bound] = $likeGroup('p', [
                        'patient_id', 'first_name', 'middle_name', 'last_name', 'birth_date',
                        'sex', 'blood_type', 'address', 'contact_number', 'philhealth_no',
                        'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('g', [
                        'guardian_id', 'first_name', 'middle_name', 'last_name', 'relationship',
                        'contact_number', 'email', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('c', [
                        'calendar_date', 'day_of_week', 'holiday_title', 'notes', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('at', [
                        'service_name', 'service_code', 'description', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('s', [
                        'slot_id', 'start_time', 'end_time', 'status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('d', [
                        'pediatrician_id', 'doctor_code', 'first_name', 'middle_name', 'last_name',
                        'suffix', 'sex', 'specialty', 'subspecialty', 'prc_license_number',
                        'ptr_number', 'contact_number', 'email', 'hospital_affiliation',
                        'education', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('q', [
                        'queue_number', 'queue_status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pvs', [
                        'vital_sign_id', 'temperature_c', 'pulse_rate_bpm', 'respiratory_rate_per_min',
                        'systolic_bp_mmhg', 'diastolic_bp_mmhg', 'oxygen_saturation_pct', 'weight_kg',
                        'height_cm', 'head_circumference_cm', 'notes', 'measured_at', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM patient_vital_signs pvs
                            JOIN well_child_encounters pvs_e ON pvs_e.well_child_encounter_id = pvs.well_child_encounter_id
                            WHERE pvs_e.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wce', [
                        'well_child_encounter_id', 'milestone_stage', 'feeding_modality', 'feeding_details',
                        'sleep_pattern', 'elimination_pattern', 'anticipatory_guidance',
                        'clinical_assessment', 'treatment_plan', 'next_visit_target_date',
                        'status', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_encounters wce
                            WHERE wce.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pp', [
                        'prescription_id', 'medication_name', 'preparation_type', 'concentration',
                        'instructions', 'indication', 'status', 'prescribed_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM patient_prescriptions pp
                            WHERE pp.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wcpe', [
                        'physical_exam_id', 'general_appearance', 'head_fontanelles', 'eyes_red_reflex',
                        'ears_nose_throat', 'teeth_and_gums', 'cardiovascular', 'respiratory_lungs',
                        'abdomen_and_umbilicus', 'genitourinary', 'musculoskeletal_hips',
                        'spine_and_back', 'skin_and_integument', 'neurological_reflexes',
                        'exam_abnormal_notes', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_physical_exams wcpe
                            JOIN well_child_encounters wce_l ON wce_l.well_child_encounter_id = wcpe.well_child_encounter_id
                            WHERE wce_l.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wcs', [
                        'screening_id', 'gross_motor_status', 'gross_motor_notes', 'fine_motor_status',
                        'fine_motor_notes', 'language_status', 'language_notes', 'social_emotional_status',
                        'social_emotional_notes', 'asq_developmental_result', 'mchat_autism_result',
                        'vision_screening_result', 'hearing_screening_result', 'anemia_risk_level',
                        'lead_risk_level', 'screening_recommendations', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_screenings wcs
                            JOIN well_child_encounters wce_l2 ON wce_l2.well_child_encounter_id = wcs.well_child_encounter_id
                            WHERE wce_l2.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('wci', [
                        'immunization_id', 'vaccine_name', 'dose_number', 'lot_number',
                        'expiration_date', 'injection_site', 'reaction_notes', 'administered_date',
                        'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM well_child_immunizations wci
                            JOIN well_child_encounters wce_l3 ON wce_l3.well_child_encounter_id = wci.well_child_encounter_id
                            WHERE wce_l3.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pi', [
                        'invoice_id', 'invoice_number', 'appointment_id', 'status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM patient_invoices pi
                            WHERE pi.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('ii', [
                        'invoice_item_id', 'description', 'quantity', 'unit_price', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM invoice_items ii
                            JOIN patient_invoices pi2 ON pi2.invoice_id = ii.invoice_id
                            WHERE pi2.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('iic', [
                        'invoice_item_category_id', 'category_name', 'description', 'is_active', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM invoice_items ii2
                            JOIN invoice_item_categories iic ON iic.invoice_item_category_id = ii2.invoice_item_category_id
                            JOIN patient_invoices pi3 ON pi3.invoice_id = ii2.invoice_id
                            WHERE pi3.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pay', [
                        'payment_id', 'amount', 'payment_method', 'status', 'payment_reference',
                        'receipt_number', 'paid_at', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM payments pay
                            JOIN patient_invoices pi4 ON pi4.invoice_id = pay.invoice_id
                            WHERE pi4.appointment_id = a.appointment_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('dq', [
                        'doctor_queue_id', 'doctor_id', 'calendar_id', 'next_number', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM doctor_queue dq
                            WHERE dq.doctor_queue_id = q.doctor_queue_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    $allSearchClauses[] = '(' . implode("\n                        OR ", $searchClauses) . ')';
                    $allSearchParams = array_merge($allSearchParams, $searchParams);
                }

                if (!empty($allSearchClauses)) {
                    $sql .= ' AND (' . implode("\n                    AND ", $allSearchClauses) . ')';
                    $params = array_merge($params, $allSearchParams);
                }
            }

            $sql .= " ORDER BY c.calendar_date DESC, s.start_time DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient filtered appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientTotalAppointmentCount(int $patientId): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
            $stmt->execute([$patientId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count patient appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPediatricianAppointmentKpi(int $doctorId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN a.status = 'Scheduled' THEN 1 ELSE 0 END) as scheduled,
                    SUM(CASE WHEN a.status = 'Arrived' THEN 1 ELSE 0 END) as arrived,
                    SUM(CASE WHEN a.status = 'Completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN a.status = 'Missed' THEN 1 ELSE 0 END) as missed
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE s.pediatrician_id = ?
            ");
            $stmt->execute([$doctorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return [
                'scheduled' => (int) ($row['scheduled'] ?? 0),
                'arrived' => (int) ($row['arrived'] ?? 0),
                'completed' => (int) ($row['completed'] ?? 0),
                'cancelled' => (int) ($row['cancelled'] ?? 0),
                'missed' => (int) ($row['missed'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve pediatrician KPI: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientAppointmentKpi(int $patientId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN a.status = 'Scheduled' THEN 1 ELSE 0 END) as scheduled,
                    SUM(CASE WHEN a.status = 'Arrived' THEN 1 ELSE 0 END) as arrived,
                    SUM(CASE WHEN a.status = 'Completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN a.status = 'Missed' THEN 1 ELSE 0 END) as missed
                FROM appointments a
                WHERE a.patient_id = ?
            ");
            $stmt->execute([$patientId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return [
                'total_bookings' => (int) ($row['total'] ?? 0),
                'upcoming' => (int) (($row['scheduled'] ?? 0) + ($row['arrived'] ?? 0)),
                'completed' => (int) ($row['completed'] ?? 0),
                'cancelled' => (int) ($row['cancelled'] ?? 0),
                'missed' => (int) ($row['missed'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient KPI: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicAppointmentKpi(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN a.status = 'Scheduled' THEN 1 ELSE 0 END) as scheduled,
                    SUM(CASE WHEN a.status = 'Arrived' THEN 1 ELSE 0 END) as arrived,
                    SUM(CASE WHEN a.status = 'Completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN a.status = 'Missed' THEN 1 ELSE 0 END) as missed
                FROM appointments a
            ");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return [
                'scheduled' => (int) ($row['scheduled'] ?? 0),
                'arrived' => (int) ($row['arrived'] ?? 0),
                'completed' => (int) ($row['completed'] ?? 0),
                'cancelled' => (int) ($row['cancelled'] ?? 0),
                'missed' => (int) ($row['missed'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve clinic KPI: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

}
