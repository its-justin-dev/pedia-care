<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class ServicesModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function findById(int $serviceId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM service
                WHERE service_id = ?
            ");
            $stmt->execute([$serviceId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find service by ID: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByName(string $serviceName): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM service
                WHERE service_name = ?
            ");
            $stmt->execute([$serviceName]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find service by name: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByCode(string $serviceCode): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM service
                WHERE service_code = ?
            ");
            $stmt->execute([$serviceCode]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find service by code: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT * FROM service
                ORDER BY service_id ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve all services: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getActive(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT service.*,
                       d.first_name AS doctor_first_name,
                       d.middle_name AS doctor_middle_name,
                       d.last_name AS doctor_last_name,
                       d.suffix AS doctor_suffix,
                       d.first_name AS pediatrician_first_name,
                       d.middle_name AS pediatrician_middle_name,
                       d.last_name AS pediatrician_last_name,
                       d.suffix AS pediatrician_suffix
                FROM service
                LEFT JOIN pediatricians d ON d.pediatrician_id = service.pediatrician_id
                ORDER BY service.service_id ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve services: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $pediatricianId = $data['pediatrician_id'] ?? $data['doctor_id'] ?? null;
            $stmt = $this->db->prepare("
                INSERT INTO service (
                    service_name, service_code, description, icon, pediatrician_id
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $data['service_name'],
                $data['service_code'] ?? null,
                $data['description'] ?? null,
                $data['icon'] ?? null,
                $pediatricianId
            ]);

            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create service: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $serviceId, array $data): bool
    {
        try {
            if (array_key_exists('doctor_id', $data) && !array_key_exists('pediatrician_id', $data)) {
                $data['pediatrician_id'] = $data['doctor_id'];
            }

            $fields = [];
            $values = [];

            $allowedFields = [
                'service_name', 'service_code', 'description', 'icon', 'pediatrician_id'
            ];

            foreach ($allowedFields as $field) {
                if (array_key_exists($field, $data)) {
                    $fields[] = "{$field} = ?";
                    $values[] = $data[$field];
                }
            }

            if (empty($fields)) {
                return false;
            }

            $values[] = $serviceId;
            $sql = "UPDATE service SET " . implode(', ', $fields) . " WHERE service_id = ?";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update service: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $serviceId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM service WHERE service_id = ?");
            return $stmt->execute([$serviceId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete service: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function countAll(): int
    {
        try {
            return (int) $this->db->query("
                SELECT COUNT(*) FROM service
            ")->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to count services: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
