<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class PaymentsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findById(int $paymentId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM payments WHERE payment_id = ?');
            $stmt->execute([$paymentId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find payment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByInvoiceId(int $invoiceId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM payments
                WHERE invoice_id = ?
                ORDER BY created_at DESC, payment_id DESC
            ");
            $stmt->execute([$invoiceId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve invoice payments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(?string $status = null): array
    {
        try {
            $sql = "
                SELECT p.*, i.invoice_number,
                       COALESCE(SUM(CASE WHEN p.status = 'Completed' THEN p.amount ELSE 0 END)
                           OVER (PARTITION BY p.invoice_id), 0) AS invoice_total_paid
                FROM payments p
                JOIN patient_invoices i ON i.invoice_id = p.invoice_id
            ";
            $params = [];
            if ($status !== null && $status !== '') {
                $sql .= ' WHERE p.status = ?';
                $params[] = $status;
            }
            $sql .= ' ORDER BY p.created_at DESC, p.payment_id DESC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve payments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO payments (
                    invoice_id, amount, payment_method, status, payment_reference, paid_at, receipt_number
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['invoice_id'],
                $data['amount'],
                $data['payment_method'],
                $data['status'] ?? 'Pending',
                $data['payment_reference'] ?? null,
                $data['paid_at'] ?? null,
                $data['receipt_number'] ?? null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create payment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $paymentId, array $data): bool
    {
        $fields = [];
        $values = [];
        foreach (['amount', 'payment_method', 'status', 'payment_reference', 'paid_at', 'receipt_number'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if ($fields === []) {
            return false;
        }

        try {
            $values[] = $paymentId;
            $stmt = $this->db->prepare(
                'UPDATE payments SET ' . implode(', ', $fields) . ' WHERE payment_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update payment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $paymentId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM payments WHERE payment_id = ?');
            return $stmt->execute([$paymentId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete payment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTotalPaidForInvoice(int $invoiceId): float
    {
        try {
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(amount), 0) AS total_paid
                FROM payments
                WHERE invoice_id = ? AND status = 'Completed'
            ");
            $stmt->execute([$invoiceId]);
            return (float) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to calculate total paid: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getMonthlyCollected(int $months = 6): array
    {
        try {
            $monthCount = max(1, min(12, $months));
            $stmt = $this->db->query("
                SELECT DATE_FORMAT(COALESCE(paid_at, created_at), '%Y-%m') AS month_key,
                       COALESCE(SUM(amount), 0) AS collected
                FROM payments
                WHERE status = 'Completed'
                  AND COALESCE(paid_at, created_at) >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL " . ($monthCount - 1) . " MONTH)
                GROUP BY month_key
            ");
            $collected = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $collected[(string) $row['month_key']] = (float) $row['collected'];
            }

            $labels = [];
            $keys = [];
            $startMonth = new \DateTimeImmutable('first day of this month');
            for ($offset = $monthCount - 1; $offset >= 0; $offset--) {
                $month = $startMonth->modify("-{$offset} months");
                $keys[] = $month->format('Y-m');
                $labels[] = $month->format('M Y');
            }

            return [
                'labels' => $labels,
                'series' => array_map(static fn (string $key): float => round($collected[$key] ?? 0, 2), $keys),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load monthly collected income: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getMonthlyCollectedForPatient(int $patientId, int $months = 6): array
    {
        if ($patientId <= 0) {
            throw new \InvalidArgumentException('A valid patient ID is required.');
        }

        try {
            $monthCount = max(1, min(12, $months));
            $stmt = $this->db->prepare("
                SELECT DATE_FORMAT(COALESCE(p.paid_at, p.created_at), '%Y-%m') AS month_key,
                       COALESCE(SUM(p.amount), 0) AS collected
                FROM payments p
                JOIN patient_invoices i ON i.invoice_id = p.invoice_id
                JOIN appointments a ON a.appointment_id = i.appointment_id
                WHERE p.status = 'Completed'
                  AND a.patient_id = ?
                  AND COALESCE(p.paid_at, p.created_at) >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL " . ($monthCount - 1) . " MONTH)
                GROUP BY month_key
            ");
            $stmt->execute([$patientId]);

            $collected = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $collected[(string) $row['month_key']] = (float) $row['collected'];
            }

            $labels = [];
            $keys = [];
            $startMonth = new \DateTimeImmutable('first day of this month');
            for ($offset = $monthCount - 1; $offset >= 0; $offset--) {
                $month = $startMonth->modify("-{$offset} months");
                $keys[] = $month->format('Y-m');
                $labels[] = $month->format('M Y');
            }

            return [
                'labels' => $labels,
                'series' => array_map(static fn (string $key): float => round($collected[$key] ?? 0, 2), $keys),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient payment history: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRecentPayments(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT pay.payment_id,
                       pay.amount,
                       pay.payment_method,
                       pay.receipt_number,
                       COALESCE(pay.paid_at, pay.created_at) AS settled_at,
                       i.invoice_number,
                       CONCAT(p.first_name, ' ', COALESCE(CONCAT(p.middle_name, ' '), ''), p.last_name) AS patient_name
                FROM payments pay
                JOIN patient_invoices i ON i.invoice_id = pay.invoice_id
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                WHERE pay.status = 'Completed'
                ORDER BY settled_at DESC, pay.payment_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load recent payments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
