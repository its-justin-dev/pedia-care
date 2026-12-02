<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class InvoiceItemCategoriesModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findById(int $categoryId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM invoice_item_categories WHERE invoice_item_category_id = ?');
            $stmt->execute([$categoryId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find invoice item category: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(bool $activeOnly = false): array
    {
        try {
            $sql = 'SELECT * FROM invoice_item_categories';
            if ($activeOnly) {
                $sql .= ' WHERE is_active = 1';
            }
            $sql .= ' ORDER BY category_name ASC';
            return $this->db->query($sql)->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve invoice item categories: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAllActive(): array
    {
        return $this->getAll(true);
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO invoice_item_categories (category_name, description, is_active)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $data['category_name'],
                $data['description'] ?? null,
                $data['is_active'] ?? 1,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create invoice item category: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $categoryId, array $data): bool
    {
        $fields = [];
        $values = [];
        foreach (['category_name', 'description', 'is_active'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if ($fields === []) {
            return false;
        }

        try {
            $values[] = $categoryId;
            $stmt = $this->db->prepare(
                'UPDATE invoice_item_categories SET ' . implode(', ', $fields) . ' WHERE invoice_item_category_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update invoice item category: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $categoryId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM invoice_item_categories WHERE invoice_item_category_id = ?');
            return $stmt->execute([$categoryId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete invoice item category: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByName(string $categoryName): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM invoice_item_categories WHERE category_name = ?');
            $stmt->execute([$categoryName]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find invoice item category by name: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
