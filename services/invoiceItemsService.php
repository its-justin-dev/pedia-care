<?php
declare(strict_types=1);

namespace PediaCare\Services;

use InvalidArgumentException;
use PediaCare\Models\InvoiceItemsModel;

class InvoiceItemsService
{
    private InvoiceItemsModel $model;

    public function __construct(?InvoiceItemsModel $model = null)
    {
        $this->model = $model ?? new InvoiceItemsModel();
    }

    public function get(int $invoiceItemId): ?array
    {
        self::requireId($invoiceItemId, 'Invoice item');
        return $this->model->findById($invoiceItemId);
    }

    public function listForInvoice(int $invoiceId): array
    {
        self::requireId($invoiceId, 'Invoice');
        return $this->model->getByInvoiceId($invoiceId);
    }

    public function create(array $data): int
    {
        self::validate($data, true);
        return $this->model->create($data);
    }

    public function update(int $invoiceItemId, array $data): bool
    {
        self::requireId($invoiceItemId, 'Invoice item');
        self::validate($data, false);
        return $this->model->update($invoiceItemId, $data);
    }

    public function delete(int $invoiceItemId): bool
    {
        self::requireId($invoiceItemId, 'Invoice item');
        return $this->model->delete($invoiceItemId);
    }

    private static function validate(array &$data, bool $creating): void
    {
        foreach (['invoice_id', 'invoice_item_category_id'] as $field) {
            if ($creating || array_key_exists($field, $data)) {
                self::requireId((int) ($data[$field] ?? 0), ucfirst(str_replace('_', ' ', $field)));
            }
        }
        if ($creating || array_key_exists('description', $data)) {
            $description = trim((string) ($data['description'] ?? ''));
            if ($description === '' || mb_strlen($description) > 255) {
                throw new InvalidArgumentException('Item description is required and must not exceed 255 characters.');
            }
            $data['description'] = $description;
        }
        foreach (['quantity', 'unit_price'] as $field) {
            if (!$creating && !array_key_exists($field, $data)) {
                continue;
            }
            if (!isset($data[$field]) || !is_numeric($data[$field])) {
                throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $field)) . ' must be numeric.');
            }
            $value = (float) $data[$field];
            if (($field === 'quantity' && $value <= 0) || ($field === 'unit_price' && $value < 0)) {
                $requirement = $field === 'quantity' ? 'greater than zero' : 'zero or greater';
                throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $field)) . " must be {$requirement}.");
            }
            $data[$field] = $value;
        }
    }

    private static function requireId(int $id, string $label): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("{$label} ID must be greater than zero.");
        }
    }
}
