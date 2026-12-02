<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class PediatriciansModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $pediatricianId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT d.*, u.username, u.status AS user_status
                FROM pediatricians d
                INNER JOIN users u ON u.user_id = d.user_id
                WHERE d.pediatrician_id = ?
            ");
            $stmt->execute([$pediatricianId]);
            $pediatrician = $stmt->fetch();
            return $pediatrician ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find pediatrician by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByUserId(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT d.*, u.username, u.status AS user_status
                FROM pediatricians d
                INNER JOIN users u ON u.user_id = d.user_id
                WHERE d.user_id = ?
            ");
            $stmt->execute([$userId]);
            $pediatrician = $stmt->fetch();
            return $pediatrician ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find pediatrician by user ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByDoctorCode(string $doctorCode): ?array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT pediatrician_id, doctor_code FROM pediatricians WHERE doctor_code = ?'
            );
            $stmt->execute([$doctorCode]);
            $pediatrician = $stmt->fetch();
            return $pediatrician ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find pediatrician by doctor code: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(?string $search = null, ?string $status = null): array
    {
        try {
            $sql = "
                SELECT d.*, u.username, u.status AS user_status
                FROM pediatricians d
                INNER JOIN users u ON u.user_id = d.user_id
                WHERE 1 = 1
            ";
            $params = [];

            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $sql .= " AND (
                    d.first_name LIKE ? OR d.middle_name LIKE ? OR d.last_name LIKE ?
                    OR d.doctor_code LIKE ? OR d.specialty LIKE ? OR d.subspecialty LIKE ?
                    OR d.prc_license_number LIKE ? OR u.username LIKE ?
                )";
                array_push($params, $term, $term, $term, $term, $term, $term, $term, $term);
            }

            if ($status !== null && $status !== '') {
                $sql .= " AND d.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY d.last_name ASC, d.first_name ASC, d.pediatrician_id ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve pediatricians: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $fields = [
                'user_id', 'doctor_code', 'first_name', 'middle_name', 'last_name', 'suffix',
                'sex', 'date_of_birth', 'specialty', 'subspecialty', 'prc_license_number',
                'prc_license_expiry', 'ptr_number', 'philhealth_accreditation_no',
                'contact_number', 'email', 'clinic_address', 'hospital_affiliation',
                'education', 'board_certifications', 'years_experience', 'consultation_fee',
                'biography', 'status',
            ];
            $values = array_map(static fn (string $field) => $data[$field] ?? null, $fields);
            $columns = implode(', ', $fields);
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));

            $stmt = $this->db->prepare("INSERT INTO pediatricians ({$columns}) VALUES ({$placeholders})");
            $stmt->execute($values);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create pediatrician: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $pediatricianId, array $data): bool
    {
        $allowedFields = [
            'doctor_code', 'first_name', 'middle_name', 'last_name', 'suffix', 'sex',
            'date_of_birth', 'specialty', 'subspecialty', 'prc_license_number',
            'prc_license_expiry', 'ptr_number', 'philhealth_accreditation_no',
            'contact_number', 'email', 'clinic_address', 'hospital_affiliation',
            'education', 'board_certifications', 'years_experience', 'consultation_fee',
            'biography', 'photo', 'status',
        ];
        $fields = [];
        $values = [];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }

        if ($fields === []) {
            return false;
        }

        try {
            $values[] = $pediatricianId;
            $stmt = $this->db->prepare(
                'UPDATE pediatricians SET ' . implode(', ', $fields) . ' WHERE pediatrician_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update pediatrician: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countServices(int $pediatricianId): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM service WHERE pediatrician_id = ?");
            $stmt->execute([$pediatricianId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check pediatrician services: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $pediatricianId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM pediatricians WHERE pediatrician_id = ?");
            return $stmt->execute([$pediatricianId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete pediatrician: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countAll(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM pediatricians")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count pediatricians: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
