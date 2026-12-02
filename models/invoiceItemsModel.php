<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class InvoiceItemsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findById(int $invoiceItemId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT ii.*, c.category_name, ii.quantity * ii.unit_price AS line_total
                FROM invoice_items ii
                JOIN invoice_item_categories c
                  ON c.invoice_item_category_id = ii.invoice_item_category_id
                WHERE ii.invoice_item_id = ?
            ");
            $stmt->execute([$invoiceItemId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find invoice item: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByInvoiceId(int $invoiceId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT ii.*, c.category_name, ii.quantity * ii.unit_price AS line_total
                FROM invoice_items ii
                JOIN invoice_item_categories c
                  ON c.invoice_item_category_id = ii.invoice_item_category_id
                WHERE ii.invoice_id = ?
                ORDER BY ii.invoice_item_id ASC
            ");
            $stmt->execute([$invoiceId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve invoice items: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO invoice_items (
                    invoice_id, invoice_item_category_id, description, quantity, unit_price
                )
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['invoice_id'],
                $data['invoice_item_category_id'],
                $data['description'],
                $data['quantity'],
                $data['unit_price'],
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create invoice item: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $invoiceItemId, array $data): bool
    {
        $fields = [];
        $values = [];
        foreach (['invoice_item_category_id', 'description', 'quantity', 'unit_price'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if ($fields === []) {
            return false;
        }

        try {
            $values[] = $invoiceItemId;
            $stmt = $this->db->prepare(
                'UPDATE invoice_items SET ' . implode(', ', $fields) . ' WHERE invoice_item_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update invoice item: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $invoiceItemId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM invoice_items WHERE invoice_item_id = ?');
            return $stmt->execute([$invoiceItemId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete invoice item: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function deleteByInvoiceId(int $invoiceId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM invoice_items WHERE invoice_id = ?');
            return $stmt->execute([$invoiceId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete invoice items: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
