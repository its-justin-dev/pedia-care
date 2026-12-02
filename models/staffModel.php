<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class StaffModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $staffId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*, u.username, u.status AS user_status
                FROM staff s
                INNER JOIN users u ON u.user_id = s.user_id
                WHERE s.staff_id = ?
            ");
            $stmt->execute([$staffId]);
            $staff = $stmt->fetch();
            return $staff ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find staff by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByUserId(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*, u.username, u.status AS user_status
                FROM staff s
                INNER JOIN users u ON u.user_id = s.user_id
                WHERE s.user_id = ?
            ");
            $stmt->execute([$userId]);
            $staff = $stmt->fetch();
            return $staff ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find staff by user ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByStaffCode(string $staffCode): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT s.*, u.username, u.status AS user_status
                FROM staff s
                INNER JOIN users u ON u.user_id = s.user_id
                WHERE s.staff_code = ?
            ");
            $stmt->execute([$staffCode]);
            $staff = $stmt->fetch();
            return $staff ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find staff by staff code: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(?string $search = null, ?string $status = null, ?string $department = null): array
    {
        try {
            $sql = "
                SELECT s.*, u.username, u.status AS user_status
                FROM staff s
                INNER JOIN users u ON u.user_id = s.user_id
                WHERE 1 = 1
            ";
            $params = [];

            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $sql .= " AND (
                    s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ?
                    OR s.staff_code LIKE ? OR s.job_title LIKE ? OR s.department LIKE ?
                    OR s.contact_number LIKE ? OR u.username LIKE ?
                )";
                array_push($params, $term, $term, $term, $term, $term, $term, $term, $term);
            }

            if ($status !== null && $status !== '') {
                $sql .= " AND s.status = ?";
                $params[] = $status;
            }

            if ($department !== null && $department !== '') {
                $sql .= " AND s.department = ?";
                $params[] = $department;
            }

            $sql .= " ORDER BY s.last_name ASC, s.first_name ASC, s.staff_id ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve staff list: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $fields = [
                'user_id', 'staff_code', 'first_name', 'middle_name', 'last_name', 'suffix',
                'date_of_birth', 'sex', 'job_title', 'department', 'prc_license_number',
                'contact_number', 'email', 'photo', 'residential_address',
                'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_number',
                'employment_type', 'hire_date', 'status',
            ];
            $values = array_map(static fn (string $field) => $data[$field] ?? null, $fields);
            $columns = implode(', ', $fields);
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));

            $stmt = $this->db->prepare("INSERT INTO staff ({$columns}) VALUES ({$placeholders})");
            $stmt->execute($values);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create staff record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $staffId, array $data): bool
    {
        $allowedFields = [
            'staff_code', 'first_name', 'middle_name', 'last_name', 'suffix',
            'date_of_birth', 'sex', 'job_title', 'department', 'prc_license_number',
            'contact_number', 'email', 'photo', 'residential_address',
            'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_number',
            'employment_type', 'hire_date', 'status',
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
            $values[] = $staffId;
            $stmt = $this->db->prepare('UPDATE staff SET ' . implode(', ', $fields) . ' WHERE staff_id = ?');
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update staff record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $staffId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM staff WHERE staff_id = ?");
            return $stmt->execute([$staffId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete staff record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countAll(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM staff")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count staff: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countActive(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM staff WHERE status = 'Active'")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count active staff: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
