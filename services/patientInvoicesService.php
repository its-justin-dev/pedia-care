<?php
declare(strict_types=1);

namespace PediaCare\Services;

use InvalidArgumentException;
use PediaCare\Models\PatientInvoicesModel;

class PatientInvoicesService
{
    private const STATUSES = ['Draft', 'Issued', 'Void'];
    private PatientInvoicesModel $model;

    public function __construct(?PatientInvoicesModel $model = null)
    {
        $this->model = $model ?? new PatientInvoicesModel();
    }

    public function list(?string $status = null): array
    {
        self::validateStatus($status);
        return $this->model->getAll($status);
    }

    public function get(int $invoiceId): ?array
    {
        self::requireId($invoiceId, 'Invoice');
        return $this->model->findById($invoiceId);
    }

    public function getForAppointment(int $appointmentId): ?array
    {
        self::requireId($appointmentId, 'Appointment');
        return $this->model->findByAppointmentId($appointmentId);
    }

    public function getInvoiceByAppointmentId(int $appointmentId): ?array
    {
        self::requireId($appointmentId, 'Appointment');
        return $this->model->findByAppointmentId($appointmentId);
    }

    public function create(array $data): int
    {
        $number = trim((string) ($data['invoice_number'] ?? ''));
        $appointmentId = (int) ($data['appointment_id'] ?? 0);
        if ($number === '' || mb_strlen($number) > 30) {
            throw new InvalidArgumentException('Invoice number is required and must not exceed 30 characters.');
        }
        self::requireId($appointmentId, 'Appointment');
        $status = (string) ($data['status'] ?? 'Draft');
        self::validateStatus($status);
        $data['invoice_number'] = $number;
        $data['appointment_id'] = $appointmentId;
        $data['status'] = $status;
        return $this->model->create($data);
    }

    public function update(int $invoiceId, array $data): bool
    {
        self::requireId($invoiceId, 'Invoice');
        if (array_key_exists('invoice_number', $data)) {
            $number = trim((string) $data['invoice_number']);
            if ($number === '' || mb_strlen($number) > 30) {
                throw new InvalidArgumentException('Invoice number is required and must not exceed 30 characters.');
            }
            $data['invoice_number'] = $number;
        }
        if (array_key_exists('status', $data)) {
            self::validateStatus((string) $data['status']);
        }
        return $this->model->update($invoiceId, $data);
    }

    public function delete(int $invoiceId): bool
    {
        self::requireId($invoiceId, 'Invoice');
        return $this->model->delete($invoiceId);
    }

    private static function validateStatus(?string $status): void
    {
        if ($status !== null && $status !== '' && !in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Invoice status must be Draft, Issued, or Void.');
        }
    }

    private static function requireId(int $id, string $label): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("{$label} ID must be greater than zero.");
        }
    }
}
