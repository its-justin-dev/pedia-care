<?php
declare(strict_types=1);

namespace PediaCare\Services;

use InvalidArgumentException;
use PediaCare\Models\PaymentsModel;

class PaymentsService
{
    private const STATUSES = ['Pending', 'Completed', 'Failed', 'Cancelled', 'Refunded'];
    private PaymentsModel $model;

    public function __construct(?PaymentsModel $model = null)
    {
        $this->model = $model ?? new PaymentsModel();
    }

    public function list(?string $status = null): array
    {
        self::validateStatus($status);
        return $this->model->getAll($status);
    }

    public function get(int $paymentId): ?array
    {
        self::requireId($paymentId, 'Payment');
        return $this->model->findById($paymentId);
    }

    public function listForInvoice(int $invoiceId): array
    {
        self::requireId($invoiceId, 'Invoice');
        return $this->model->getByInvoiceId($invoiceId);
    }

    public function create(array $data): int
    {
        self::requireId((int) ($data['invoice_id'] ?? 0), 'Invoice');
        self::validateAmount($data['amount'] ?? null);
        self::validateMethod($data['payment_method'] ?? null);
        $status = (string) ($data['status'] ?? 'Pending');
        self::validateStatus($status);
        self::validateOptionalText($data, 'payment_reference', 100);
        self::validateOptionalText($data, 'receipt_number', 30);
        self::validateDateTime($data['paid_at'] ?? null);
        $data['payment_method'] = trim((string) $data['payment_method']);
        $data['status'] = $status;
        return $this->model->create($data);
    }

    public function update(int $paymentId, array $data): bool
    {
        self::requireId($paymentId, 'Payment');
        if (array_key_exists('amount', $data)) {
            self::validateAmount($data['amount']);
        }
        if (array_key_exists('payment_method', $data)) {
            self::validateMethod($data['payment_method']);
            $data['payment_method'] = trim((string) $data['payment_method']);
        }
        if (array_key_exists('status', $data)) {
            self::validateStatus((string) $data['status']);
        }
        self::validateOptionalText($data, 'payment_reference', 100);
        self::validateOptionalText($data, 'receipt_number', 30);
        if (array_key_exists('paid_at', $data)) {
            self::validateDateTime($data['paid_at']);
        }
        return $this->model->update($paymentId, $data);
    }

    public function delete(int $paymentId): bool
    {
        self::requireId($paymentId, 'Payment');
        return $this->model->delete($paymentId);
    }

    private static function validateAmount(mixed $amount): void
    {
        if (!is_numeric($amount) || (float) $amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }
    }

    private static function validateMethod(mixed $method): void
    {
        $method = trim((string) $method);
        if ($method === '' || mb_strlen($method) > 30) {
            throw new InvalidArgumentException('Payment method is required and must not exceed 30 characters.');
        }
    }

    private static function validateStatus(?string $status): void
    {
        if ($status !== null && $status !== '' && !in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Payment status must be Pending, Completed, Failed, Cancelled, or Refunded.');
        }
    }

    private static function validateOptionalText(array &$data, string $field, int $maxLength): void
    {
        if (!array_key_exists($field, $data)) {
            return;
        }
        $value = trim((string) ($data[$field] ?? ''));
        if (mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $field)) . " must not exceed {$maxLength} characters.");
        }
        $data[$field] = $value === '' ? null : $value;
    }

    private static function validateDateTime(mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        if (!is_string($value) || strtotime($value) === false) {
            throw new InvalidArgumentException('Paid at must be a valid date and time.');
        }
    }

    private static function requireId(int $id, string $label): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("{$label} ID must be greater than zero.");
        }
    }
}
