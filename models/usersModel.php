<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class UsersModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*,
                       p.patient_id, p.first_name AS patient_first_name, p.last_name AS patient_last_name,
                       g.guardian_id, g.first_name AS guardian_first_name, g.last_name AS guardian_last_name,
                       d.pediatrician_id, d.first_name AS pediatrician_first_name, d.middle_name AS pediatrician_middle_name, d.last_name AS pediatrician_last_name,
                       s.staff_id, s.first_name AS staff_first_name, s.last_name AS staff_last_name, s.job_title AS staff_job_title,
                       a.administrator_id, a.first_name AS admin_first_name, a.last_name AS admin_last_name
                FROM users u
                LEFT JOIN patients p ON p.user_id = u.user_id
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                LEFT JOIN pediatricians d ON d.user_id = u.user_id
                LEFT JOIN staff s ON s.user_id = u.user_id
                LEFT JOIN administrators a ON a.user_id = u.user_id
                WHERE u.user_id = ?
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find user by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findProfileSummary(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT username, role, status, created_at
                FROM users
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve account summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByUsername(string $username): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*,
                       p.patient_id,
                       g.guardian_id,
                       s.staff_id,
                       a.administrator_id
                FROM users u
                LEFT JOIN patients p ON p.user_id = u.user_id
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                LEFT JOIN staff s ON s.user_id = u.user_id
                LEFT JOIN administrators a ON a.user_id = u.user_id
                WHERE u.username = ?
            ");
            $stmt->execute([$username]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find user by username: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByGuardianId(int $guardianId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*
                FROM users u
                JOIN patients p ON p.user_id = u.user_id
                WHERE p.guardian_id = ?
                ORDER BY p.patient_id ASC
                LIMIT 1
            ");
            $stmt->execute([$guardianId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find user by guardian ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByPatientId(int $patientId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*
                FROM users u
                JOIN patients p ON p.user_id = u.user_id
                WHERE p.patient_id = ?
            ");
            $stmt->execute([$patientId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find user by patient ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function hasPediatricianProfile(int $userId): bool
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM pediatricians WHERE user_id = ?");
            $stmt->execute([$userId]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check pediatrician profile for user: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function hasStaffProfile(int $userId): bool
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM staff WHERE user_id = ?");
            $stmt->execute([$userId]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check staff profile for user: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function hasAdministratorProfile(int $userId): bool
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM administrators WHERE user_id = ?");
            $stmt->execute([$userId]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check administrator profile for user: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function hasDoctorProfile(int $userId): bool
    {
        return $this->hasPediatricianProfile($userId);
    }

    public function getPediatricianProfile(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT pediatrician_id, doctor_code, first_name, middle_name, last_name, suffix,
                       sex, date_of_birth, specialty, subspecialty, prc_license_number, prc_license_expiry,
                       ptr_number, philhealth_accreditation_no, contact_number, email, clinic_address,
                       hospital_affiliation, education, board_certifications, years_experience,
                       consultation_fee, biography, photo, status, created_at
                FROM pediatricians
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('getPediatricianProfile error: ' . $e->getMessage());
            return null;
        } catch (\Throwable $e) {
            error_log('getPediatricianProfile unexpected error: ' . $e->getMessage());
            return null;
        }
    }

    public function getStaffProfile(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT staff_id, staff_code, first_name, middle_name, last_name, suffix, contact_number, email, job_title, status, created_at
                FROM staff
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('getStaffProfile error: ' . $e->getMessage());
            return null;
        } catch (\Throwable $e) {
            error_log('getStaffProfile unexpected error: ' . $e->getMessage());
            return null;
        }
    }

    public function getAdministratorProfile(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT administrator_id, admin_code, first_name, middle_name, last_name, suffix, contact_number, email, status, created_at
                FROM administrators
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('getAdministratorProfile error: ' . $e->getMessage());
            return null;
        } catch (\Throwable $e) {
            error_log('getAdministratorProfile unexpected error: ' . $e->getMessage());
            return null;
        }
    }

    public function getAll(?string $role = null, ?string $status = null): array
    {
        try {
            $sql = "SELECT u.user_id, u.username, u.role, u.status, u.created_at,
                           p.patient_id, p.first_name, p.last_name,
                           s.staff_id, s.first_name AS staff_first_name, s.last_name AS staff_last_name, s.job_title AS staff_job_title,
                           a.administrator_id, a.first_name AS admin_first_name, a.last_name AS admin_last_name
                    FROM users u
                    LEFT JOIN patients p ON p.user_id = u.user_id
                    LEFT JOIN staff s ON s.user_id = u.user_id
                    LEFT JOIN administrators a ON a.user_id = u.user_id
                    WHERE 1=1";
            $params = [];

            if ($role !== null && $role !== '') {
                $sql .= " AND u.role = ?";
                $params[] = $role;
            }

            if ($status !== null && $status !== '') {
                $sql .= " AND u.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY u.user_id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve users list: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $data['username'],
                $data['password'],
                $data['role'],
                $data['status'] ?? 'Active',
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create user record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $userId, array $data): bool
    {
        try {
            $fields = [];
            $params = [];

            foreach ($data as $col => $val) {
                $fields[] = "{$col} = ?";
                $params[] = $val;
            }

            $params[] = $userId;
            $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE user_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update user record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updatePassword(int $userId, string $newPasswordHash): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            return $stmt->execute([$newPasswordHash, $userId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update user password: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function updateStatus(int $userId, string $status): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE users SET status = ? WHERE user_id = ?");
            return $stmt->execute([$status, $userId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update user status: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $userId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM users WHERE user_id = ?");
            return $stmt->execute([$userId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete user record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countByRole(string $role): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role = ? AND status = 'Active'");
            $stmt->execute([$role]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count users by role: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countActive(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE status = 'Active'")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count active users: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function activeAdminCount(?int $excludeUserId = null): int
    {
        try {
            if ($excludeUserId !== null) {
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role = 'Administrator' AND status = 'Active' AND user_id != ?");
                $stmt->execute([$excludeUserId]);
                return (int) $stmt->fetchColumn();
            }
            return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'Administrator' AND status = 'Active'")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count active administrators: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function checkReferencesCount(int $userId): int
    {
        try {
            $stmt = $this->db->prepare("
                SELECT (SELECT COUNT(*) FROM clinical_encounters WHERE pediatrician_id = ?) AS ref_count
            ");
            $stmt->execute([$userId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check user references count: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function usernameExists(string $username, ?int $excludeUserId = null): bool
    {
        try {
            if ($excludeUserId !== null) {
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND user_id != ?");
                $stmt->execute([$username, $excludeUserId]);
                return ((int) $stmt->fetchColumn()) > 0;
            }
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$username]);
            return ((int) $stmt->fetchColumn()) > 0;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to check username existence: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAllForTable(string $search = '', string $filterRole = ''): array
    {
        try {
            $sql = "
                SELECT
                    u.user_id,
                    u.username,
                    u.role,
                    u.status,
                    p.patient_id,

                    COALESCE(p.first_name,  d.first_name,  s.first_name,  a.first_name)  AS first_name,
                    COALESCE(p.middle_name, d.middle_name, s.middle_name, a.middle_name) AS middle_name,
                    COALESCE(p.last_name,   d.last_name,   s.last_name,   a.last_name)   AS last_name,
                    COALESCE(p.contact_number, d.contact_number, s.contact_number, a.contact_number) AS contact_number

                FROM users u
                LEFT JOIN patients p       ON p.user_id = u.user_id
                LEFT JOIN pediatricians d  ON d.user_id = u.user_id
                LEFT JOIN staff s          ON s.user_id = u.user_id
                LEFT JOIN administrators a ON a.user_id = u.user_id

                WHERE 1=1
            ";

            $params = [];

            if ($search !== '') {
                $s = '%' . $search . '%';
                $sql .= " AND (
                    u.username LIKE ? OR u.role LIKE ? OR u.status LIKE ?
                    OR p.first_name LIKE ? OR p.middle_name LIKE ? OR p.last_name LIKE ?
                    OR d.first_name LIKE ? OR d.middle_name LIKE ? OR d.last_name LIKE ?
                    OR s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ?
                    OR a.first_name LIKE ? OR a.middle_name LIKE ? OR a.last_name LIKE ?
                    OR p.contact_number LIKE ? OR d.contact_number LIKE ?
                    OR s.contact_number LIKE ? OR a.contact_number LIKE ?
                )";
                $params = array_fill(0, 19, $s);
            }

            if ($filterRole !== '') {
                $sql .= " AND u.role = ?";
                $params[] = $filterRole;
            }

            $sql .= " ORDER BY u.user_id ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load user records: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTotalUserCount(): int
    {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) FROM users");
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}
