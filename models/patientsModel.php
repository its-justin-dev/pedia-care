<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class PatientsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $patientId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT p.*,
                       u.username AS user_username,
                       u.role AS user_role,
                       u.status AS user_status,
                       u.created_at AS user_created_at,
                       g.first_name AS guardian_first_name,
                       g.middle_name AS guardian_middle_name,
                       g.last_name AS guardian_last_name,
                       g.relationship AS guardian_relationship,
                       g.contact_number AS guardian_contact,
                       g.email AS guardian_email,
                       g.address AS guardian_address
                FROM patients p
                JOIN guardians g ON g.guardian_id = p.guardian_id
                LEFT JOIN users u ON u.user_id = p.user_id
                WHERE p.patient_id = ?
            ");
            $stmt->execute([$patientId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find patient by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByIdWithRoleDetails(int $patientId): ?array
    {
        try {
            $patient = $this->findById($patientId);
            if (!$patient || !$patient['user_id']) {
                return $patient;
            }

            $userId = (int) $patient['user_id'];
            $role = $patient['user_role'] ?? '';

            $patient['administrator_details'] = null;
            $patient['staff_details'] = null;
            $patient['pediatrician_details'] = null;

            switch ($role) {
                case 'Administrator':
                    $stmt = $this->db->prepare("
                        SELECT admin_code, first_name, middle_name, last_name, suffix,
                               contact_number, email, status, created_at, updated_at
                        FROM administrators
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$userId]);
                    $patient['administrator_details'] = $stmt->fetch() ?: null;
                    break;

                case 'Staff':
                    $stmt = $this->db->prepare("
                        SELECT staff_code, first_name, middle_name, last_name, suffix,
                               contact_number, email, status, created_at, updated_at
                        FROM staff
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$userId]);
                    $patient['staff_details'] = $stmt->fetch() ?: null;
                    break;

                case 'Pediatrician':
                    $stmt = $this->db->prepare("
                        SELECT license_number, first_name, middle_name, last_name, suffix,
                               specialization, contact_number, email, consultation_fee,
                               status, photo, created_at, updated_at
                        FROM pediatricians
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$userId]);
                    $patient['pediatrician_details'] = $stmt->fetch() ?: null;
                    break;
            }

            return $patient;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find patient with role details: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function searchByName(string $query, int $limit = 10): array
    {
        try {
            $search = '%' . $query . '%';
            $stmt = $this->db->prepare('
                SELECT p.patient_id, p.first_name, p.middle_name, p.last_name, p.birth_date, p.photo,
                       p.contact_number, p.address,
                       g.first_name AS guardian_first_name, g.middle_name AS guardian_middle_name, 
                       g.last_name AS guardian_last_name
                FROM patients p
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                WHERE p.first_name LIKE ?
                   OR p.middle_name LIKE ?
                   OR p.last_name LIKE ?
                   OR CONCAT_WS(\' \', p.first_name, p.middle_name, p.last_name) LIKE ?
                ORDER BY p.last_name ASC, p.first_name ASC
                LIMIT ?
            ');
            $stmt->execute([$search, $search, $search, $search, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to search patients by name: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function searchByMultipleFields(string $query, array $filters, int $limit = 10): array
    {
        try {
            $search = '%' . $query . '%';
            
            $whereClauses = [
                '(p.first_name LIKE ? OR p.middle_name LIKE ? OR p.last_name LIKE ? OR CONCAT_WS(\' \', p.first_name, p.middle_name, p.last_name) LIKE ?)'
            ];
            $params = [$search, $search, $search, $search];
            
            if (!empty($filters['first_name']) && strlen($filters['first_name']) >= 2) {
                $whereClauses[] = 'p.first_name LIKE ?';
                $params[] = '%' . $filters['first_name'] . '%';
            }
            
            if (!empty($filters['middle_name']) && strlen($filters['middle_name']) >= 2) {
                $whereClauses[] = 'p.middle_name LIKE ?';
                $params[] = '%' . $filters['middle_name'] . '%';
            }
            
            if (!empty($filters['last_name']) && strlen($filters['last_name']) >= 2) {
                $whereClauses[] = 'p.last_name LIKE ?';
                $params[] = '%' . $filters['last_name'] . '%';
            }
            
            if (!empty($filters['contact']) && strlen($filters['contact']) >= 2) {
                $whereClauses[] = 'p.contact_number LIKE ?';
                $params[] = '%' . $filters['contact'] . '%';
            }
            
            if (!empty($filters['address']) && strlen($filters['address']) >= 2) {
                $whereClauses[] = 'p.address LIKE ?';
                $params[] = '%' . $filters['address'] . '%';
            }
            
            if (!empty($filters['guardian_first']) && strlen($filters['guardian_first']) >= 2) {
                $whereClauses[] = 'g.first_name LIKE ?';
                $params[] = '%' . $filters['guardian_first'] . '%';
            }
            
            if (!empty($filters['guardian_middle']) && strlen($filters['guardian_middle']) >= 2) {
                $whereClauses[] = 'g.middle_name LIKE ?';
                $params[] = '%' . $filters['guardian_middle'] . '%';
            }
            
            if (!empty($filters['guardian_last']) && strlen($filters['guardian_last']) >= 2) {
                $whereClauses[] = 'g.last_name LIKE ?';
                $params[] = '%' . $filters['guardian_last'] . '%';
            }
            
            $whereSQL = implode(' AND ', $whereClauses);
            $params[] = $limit;
            
            $sql = "
                SELECT p.patient_id, p.first_name, p.middle_name, p.last_name, p.birth_date, p.photo,
                       p.contact_number, p.address,
                       g.first_name AS guardian_first_name, g.middle_name AS guardian_middle_name,
                       g.last_name AS guardian_last_name
                FROM patients p
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                WHERE {$whereSQL}
                ORDER BY p.last_name ASC, p.first_name ASC
                LIMIT ?
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to search patients by multiple fields: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(?string $search = null, int $limit = 50, int $offset = 0, ?int $pediatricianId = null): array
    {
        try {
            $sql = "SELECT p.*,
                           g.first_name AS guardian_first,
                           g.middle_name AS guardian_middle,
                           g.last_name AS guardian_last,
                           g.relationship AS guardian_relationship,
                           g.contact_number AS guardian_contact,
                           g.address AS guardian_address,
                           (SELECT COUNT(*) FROM patients c WHERE c.guardian_id = p.guardian_id) AS guardian_child_count
                    FROM patients p
                    LEFT JOIN guardians g ON g.guardian_id = p.guardian_id";
            
            $params = [];
            $whereClauses = [];

            if ($pediatricianId !== null && $pediatricianId > 0) {
                $sql .= " INNER JOIN appointments a ON a.patient_id = p.patient_id
                          INNER JOIN slots s ON s.slot_id = a.slot_id";
                $whereClauses[] = "s.pediatrician_id = ?";
                $params[] = $pediatricianId;
            }

            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $idTerm = ctype_digit(trim($search)) ? (int) trim($search) : 0;
                $whereClauses[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR p.contact_number LIKE ? OR p.patient_id = ?)";
                $params = array_merge($params, [$term, $term, $term, $idTerm]);
            }

            if (!empty($whereClauses)) {
                $sql .= " WHERE " . implode(' AND ', $whereClauses);
            }

            if ($pediatricianId !== null && $pediatricianId > 0) {
                $sql .= " GROUP BY p.patient_id";
            }

            $sql .= " ORDER BY p.patient_id DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patients list: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countAll(?string $search = null): int
    {
        try {
            $sql = "SELECT COUNT(*) FROM patients p WHERE 1=1";
            $params = [];

            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $sql .= " AND (p.first_name LIKE ? OR p.last_name LIKE ? OR p.contact_number LIKE ?)";
                $params = [$term, $term, $term];
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count patients: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $cols = [
                'first_name'              => $data['first_name'],
                'middle_name'             => $data['middle_name'] ?? null,
                'last_name'               => $data['last_name'],
                'birth_date'              => $data['birth_date'],
                'birth_time'              => $data['birth_time'] ?? null,
                'sex'                     => $data['sex'],
                'blood_type'              => $data['blood_type'] ?? 'Unknown',
                'address'                 => $data['address'] ?? null,
                'contact_number'          => $data['contact_number'] ?? null,
                'philhealth_no'           => $data['philhealth_no'] ?? null,
                'guardian_id'             => $data['guardian_id'],
                'user_id'                 => !empty($data['user_id']) ? (int) $data['user_id'] : null,
                'photo'                   => $data['photo'] ?? null,
            ];

            $colNames = implode(', ', array_keys($cols));
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $stmt = $this->db->prepare("INSERT INTO patients ({$colNames}) VALUES ({$placeholders})");
            $stmt->execute(array_values($cols));
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create patient record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $patientId, array $data): bool
    {
        try {
            $fields = [];
            $params = [];

            foreach ($data as $col => $val) {
                $fields[] = "{$col} = ?";
                $params[] = $val;
            }

            $params[] = $patientId;
            $sql = "UPDATE patients SET " . implode(', ', $fields) . " WHERE patient_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update patient record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $patientId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM patients WHERE patient_id = ?");
            return $stmt->execute([$patientId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete patient record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countTotal(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM patients")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count total patients: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getSexCounts(?int $pediatricianId = null): array
    {
        $counts = ['male' => 0, 'female' => 0];
        try {
            if ($pediatricianId !== null && $pediatricianId > 0) {
                $sql = "SELECT p.sex, COUNT(DISTINCT p.patient_id) AS count 
                        FROM patients p
                        INNER JOIN appointments a ON a.patient_id = p.patient_id
                        INNER JOIN slots s ON s.slot_id = a.slot_id
                        WHERE s.pediatrician_id = ?
                        GROUP BY p.sex";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$pediatricianId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $rows = $this->db->query("SELECT sex, COUNT(*) AS count FROM patients GROUP BY sex")->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count patients by sex: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
        foreach ($rows as $row) {
            $sex = strtolower((string) ($row['sex'] ?? ''));
            if (isset($counts[$sex])) {
                $counts[$sex] = (int) $row['count'];
            }
        }
        return $counts;
    }

    public function getRecent(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT p.patient_id,
                       CONCAT(p.first_name, ' ', COALESCE(CONCAT(p.middle_name, ' '), ''), p.last_name) AS patient_name,
                       p.sex,
                       p.photo,
                       TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE()) AS age,
                       p.created_at
                FROM patients p
                ORDER BY p.created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve recent patients: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAgeBrackets(): array
    {
        try {
            $brackets = [
                'Infants (0-1 yr)'     => 0,
                'Toddlers (1-3 yrs)'   => 0,
                'Preschool (4-5 yrs)'  => 0,
                'School Age (6-12 yrs)'=> 0,
                'Adolescents (13+ yrs)' => 0,
            ];

            $stmt = $this->db->query("SELECT TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) AS age FROM patients");
            $ages = $stmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($ages as $age) {
                $a = (int) $age;
                if ($a <= 1) {
                    $brackets['Infants (0-1 yr)']++;
                } elseif ($a <= 3) {
                    $brackets['Toddlers (1-3 yrs)']++;
                } elseif ($a <= 5) {
                    $brackets['Preschool (4-5 yrs)']++;
                } elseif ($a <= 12) {
                    $brackets['School Age (6-12 yrs)']++;
                } else {
                    $brackets['Adolescents (13+ yrs)']++;
                }
            }

            return $brackets;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to calculate patient age brackets: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAllPatientsOption(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT patient_id, first_name, middle_name, last_name, photo
                FROM patients
                ORDER BY last_name ASC, first_name ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient options: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function ensurePhotoColumn(): void
    {
        try {
            $this->db->query('SELECT photo FROM patients LIMIT 1');
        } catch (\Throwable $e) {
            try {
                $this->db->exec('ALTER TABLE patients ADD COLUMN photo VARCHAR(255) NULL AFTER guardian_id');
            } catch (\Throwable $ignored) {
            }
        }
    }

    public function countReferences(int $patientId): int
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM appointments WHERE patient_id = :id1) +
                    (SELECT COUNT(*) FROM queue q
                       JOIN appointments a ON a.appointment_id = q.appointment_id
                       WHERE a.patient_id = :id2) +
                    (SELECT COUNT(*) FROM clinical_encounters WHERE patient_id = :id3) +
                    (SELECT COUNT(*) FROM transactions WHERE patient_id = :id4) AS references_count'
            );
            $stmt->execute([
                ':id1' => $patientId,
                ':id2' => $patientId,
                ':id3' => $patientId,
                ':id4' => $patientId,
            ]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check patient references: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function isDuplicate(string $firstName, string $lastName, string $birthDate, int $guardianId, int $ignorePatientId = 0): bool
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT patient_id
                 FROM patients
                 WHERE first_name = :first_name
                   AND last_name = :last_name
                   AND birth_date = :birth_date
                   AND guardian_id = :guardian_id
                   AND patient_id <> :ignore_patient_id
                 LIMIT 1'
            );
            $stmt->execute([
                ':first_name'        => $firstName,
                ':last_name'         => $lastName,
                ':birth_date'        => $birthDate,
                ':guardian_id'       => $guardianId,
                ':ignore_patient_id' => $ignorePatientId,
            ]);
            return (bool) $stmt->fetch();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check duplicate patient: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getFullHistory(int $patientId): array
    {
        try {
            $patient = $this->findById($patientId);
            if (!$patient) {
                return [
                    'patient'      => null,
                    'appointments' => [],
                    'queue'        => [],
                    'checkups'     => [],
                    'transactions' => [],
                    'payments'     => [],
                ];
            }

            $aptStmt = $this->db->prepare("
                SELECT a.appointment_id, a.patient_id, a.slot_id, a.service_id,
                       COALESCE(at.pediatrician_id, s.pediatrician_id) AS appointment_doctor_id,
                       COALESCE(at.pediatrician_id, s.pediatrician_id) AS appointment_pediatrician_id,
                       at.service_name AS service_name,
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
                       a.booking_type, a.status AS status, a.remarks, a.created_at,
                       c.calendar_date   AS appointment_date,
                       s.start_time      AS appointment_time,
                       s.end_time,
                       q.queue_number,
                       q.queue_status,
                       q.updated_at AS queue_updated_at
                FROM appointments a
                JOIN slots   s ON s.slot_id     = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = COALESCE(at.pediatrician_id, s.pediatrician_id)
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE a.patient_id = ?
                ORDER BY c.calendar_date DESC, s.start_time DESC
            ");
            $aptStmt->execute([$patientId]);
            $appointments = $aptStmt->fetchAll();

            $qStmt = $this->db->prepare("
                SELECT q.queue_id, q.queue_number, q.queue_status,
                       TIME(q.created_at) AS queue_time,
                       q.called_time, q.completed_time,
                       c.calendar_date AS queue_date,
                       s.start_time    AS slot_start_time,
                       s.end_time      AS slot_end_time,
                       COALESCE(at.service_name, 'Well-Child Check-up') AS service_name,
                       a.booking_type AS queue_type
                FROM queue q
                JOIN appointments a  ON a.appointment_id = q.appointment_id
                JOIN slots        s  ON s.slot_id        = a.slot_id
                JOIN calendar     c  ON c.calendar_id    = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE a.patient_id = ?
                ORDER BY c.calendar_date DESC, q.queue_number DESC
            ");
            $qStmt->execute([$patientId]);
            $queue = $qStmt->fetchAll();

            $chkStmt = $this->db->prepare("
                SELECT wce.well_child_encounter_id AS checkup_id,
                       DATE(wce.created_at) AS checkup_date,
                       wce.clinical_assessment AS notes,
                       NULL AS checkup_fee,
                       CONCAT_WS(' ', d.first_name, d.middle_name, d.last_name, d.suffix) AS pediatrician_name,
                       COALESCE(at.service_name, 'Well-Child Visit') AS service_name,
                       q.queue_number,
                       i.invoice_id AS transaction_id,
                       i.status AS transaction_status,
                       COALESCE((
                           SELECT SUM(ii.quantity * ii.unit_price)
                           FROM invoice_items ii
                           WHERE ii.invoice_id = i.invoice_id
                       ), 0) AS total_amount
                FROM well_child_encounters wce
                JOIN appointments a ON a.appointment_id = wce.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = COALESCE(dq.doctor_id, s.pediatrician_id)
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN patient_invoices i ON i.appointment_id = a.appointment_id
                WHERE a.patient_id = ?
                ORDER BY wce.created_at DESC, wce.well_child_encounter_id DESC
            ");
            $chkStmt->execute([$patientId]);
            $checkups = $chkStmt->fetchAll();

            $txStmt = $this->db->prepare("
                SELECT i.invoice_id AS transaction_id,
                       i.invoice_number,
                       DATE(i.created_at) AS transaction_date,
                       i.status AS transaction_status,
                       COALESCE((
                           SELECT SUM(ii.quantity * ii.unit_price)
                           FROM invoice_items ii
                           WHERE ii.invoice_id = i.invoice_id
                       ), 0) AS total_amount,
                       COALESCE((
                           SELECT SUM(pay.amount)
                           FROM payments pay
                           WHERE pay.invoice_id = i.invoice_id
                             AND pay.status = 'Completed'
                       ), 0) AS total_paid,
                       COALESCE((
                           SELECT SUM(ii.quantity * ii.unit_price)
                           FROM invoice_items ii
                           WHERE ii.invoice_id = i.invoice_id
                       ), 0) - COALESCE((
                           SELECT SUM(pay.amount)
                           FROM payments pay
                           WHERE pay.invoice_id = i.invoice_id
                             AND pay.status = 'Completed'
                       ), 0) AS balance
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                WHERE a.patient_id = ?
                ORDER BY i.created_at DESC, i.invoice_id DESC
            ");
            $txStmt->execute([$patientId]);
            $transactions = $txStmt->fetchAll();

            $payStmt = $this->db->prepare("
                SELECT pay.payment_id, pay.invoice_id AS transaction_id,
                       COALESCE(pay.paid_at, pay.created_at) AS payment_date,
                       pay.amount AS amount_paid,
                       pay.payment_method,
                       pay.status AS payment_status,
                       pay.receipt_number
                FROM payments pay
                JOIN patient_invoices i ON i.invoice_id = pay.invoice_id
                JOIN appointments a ON a.appointment_id = i.appointment_id
                WHERE a.patient_id = ?
                ORDER BY COALESCE(pay.paid_at, pay.created_at) DESC, pay.payment_id DESC
            ");
            $payStmt->execute([$patientId]);
            $payments = $payStmt->fetchAll();

            return [
                'patient'      => $patient,
                'appointments' => $appointments,
                'queue'        => $queue,
                'checkups'     => $checkups,
                'transactions' => $transactions,
                'payments'     => $payments,
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve full patient history: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
