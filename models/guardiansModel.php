<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class GuardiansModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $guardianId): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM guardians WHERE guardian_id = ?");
            $stmt->execute([$guardianId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find guardian by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(?string $search = null): array
    {
        try {
            if ($search !== null && trim($search) !== '') {
                $term = '%' . trim($search) . '%';
                $stmt = $this->db->prepare("
                    SELECT g.*, COUNT(p.patient_id) as patient_count
                    FROM guardians g
                    LEFT JOIN patients p ON p.guardian_id = g.guardian_id
                    WHERE g.first_name LIKE ? OR g.last_name LIKE ? OR g.contact_number LIKE ?
                    GROUP BY g.guardian_id
                    ORDER BY g.last_name ASC, g.first_name ASC
                ");
                $stmt->execute([$term, $term, $term]);
                return $stmt->fetchAll();
            }

            $stmt = $this->db->query("
                SELECT g.*, COUNT(p.patient_id) as patient_count
                FROM guardians g
                LEFT JOIN patients p ON p.guardian_id = g.guardian_id
                GROUP BY g.guardian_id
                ORDER BY g.last_name ASC, g.first_name ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve guardians list: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $cols = [
                'first_name'              => $data['first_name'],
                'middle_name'             => !empty($data['middle_name']) ? $data['middle_name'] : null,
                'last_name'               => $data['last_name'],
                'relationship'            => $data['relationship'],
                'contact_number'          => $data['contact_number'],
                'email'                   => !empty($data['email']) ? $data['email'] : null,
                'address'                 => !empty($data['address']) ? $data['address'] : null,
            ];

            $colNames = implode(', ', array_keys($cols));
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $stmt = $this->db->prepare("INSERT INTO guardians ({$colNames}) VALUES ({$placeholders})");
            $stmt->execute(array_values($cols));
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create guardian record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $guardianId, array $data): bool
    {
        try {
            $fields = [];
            $params = [];

            foreach ($data as $col => $val) {
                $fields[] = "{$col} = ?";
                $params[] = $val;
            }

            $params[] = $guardianId;
            $sql = "UPDATE guardians SET " . implode(', ', $fields) . " WHERE guardian_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update guardian record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $guardianId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM guardians WHERE guardian_id = ?");
            return $stmt->execute([$guardianId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete guardian record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatients(int $guardianId): array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM patients WHERE guardian_id = ? ORDER BY birth_date DESC");
            $stmt->execute([$guardianId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patients for guardian: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countTotal(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM guardians")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count total guardians: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findIdByExactMatch(string $firstName, string $lastName, string $relationship, string $contactNumber): ?int
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT guardian_id
                 FROM guardians
                 WHERE first_name = :first_name
                   AND last_name = :last_name
                   AND relationship = :relationship
                   AND contact_number = :contact_number
                 LIMIT 1'
            );
            $stmt->execute([
                ':first_name'     => $firstName,
                ':last_name'      => $lastName,
                ':relationship'   => $relationship,
                ':contact_number' => $contactNumber,
            ]);
            $id = $stmt->fetchColumn();
            return $id === false ? null : (int) $id;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find guardian exact match: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
