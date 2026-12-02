<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class AdministratorsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $administratorId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, u.username, u.status AS user_status
                FROM administrators a
                INNER JOIN users u ON u.user_id = a.user_id
                WHERE a.administrator_id = ?
            ");
            $stmt->execute([$administratorId]);
            $admin = $stmt->fetch();
            return $admin ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find administrator by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByUserId(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, u.username, u.status AS user_status
                FROM administrators a
                INNER JOIN users u ON u.user_id = a.user_id
                WHERE a.user_id = ?
            ");
            $stmt->execute([$userId]);
            $admin = $stmt->fetch();
            return $admin ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find administrator by user ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByAdminCode(string $adminCode): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.*, u.username, u.status AS user_status
                FROM administrators a
                INNER JOIN users u ON u.user_id = a.user_id
                WHERE a.admin_code = ?
            ");
            $stmt->execute([$adminCode]);
            $admin = $stmt->fetch();
            return $admin ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find administrator by code: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(?string $search = null, ?string $status = null): array
    {
        try {
            $sql = "
                SELECT a.*, u.username, u.status AS user_status
                FROM administrators a
                INNER JOIN users u ON u.user_id = a.user_id
                WHERE 1 = 1
            ";
            $params = [];

            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $sql .= " AND (
                    a.first_name LIKE ? OR a.middle_name LIKE ? OR a.last_name LIKE ?
                    OR a.admin_code LIKE ? OR a.contact_number LIKE ? OR a.email LIKE ?
                    OR u.username LIKE ?
                )";
                array_push($params, $term, $term, $term, $term, $term, $term, $term);
            }

            if ($status !== null && $status !== '') {
                $sql .= " AND a.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY a.last_name ASC, a.first_name ASC, a.administrator_id ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve administrators: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $fields = [
                'user_id', 'admin_code', 'first_name', 'middle_name', 'last_name', 'suffix',
                'contact_number', 'email', 'status',
            ];
            $values = array_map(static fn (string $field) => $data[$field] ?? null, $fields);
            $columns = implode(', ', $fields);
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));

            $stmt = $this->db->prepare("INSERT INTO administrators ({$columns}) VALUES ({$placeholders})");
            $stmt->execute($values);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create administrator record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $administratorId, array $data): bool
    {
        $allowedFields = [
            'admin_code', 'first_name', 'middle_name', 'last_name', 'suffix',
            'contact_number', 'email', 'status',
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
            $values[] = $administratorId;
            $stmt = $this->db->prepare('UPDATE administrators SET ' . implode(', ', $fields) . ' WHERE administrator_id = ?');
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update administrator record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $administratorId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM administrators WHERE administrator_id = ?");
            return $stmt->execute([$administratorId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete administrator record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countAll(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM administrators")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count administrators: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
