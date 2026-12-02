<?php
declare(strict_types=1);

namespace PediaCare\Services;

use InvalidArgumentException;
use PediaCare\Models\InvoiceItemCategoriesModel;

class InvoiceItemCategoriesService
{
    private InvoiceItemCategoriesModel $model;

    public function __construct(?InvoiceItemCategoriesModel $model = null)
    {
        $this->model = $model ?? new InvoiceItemCategoriesModel();
    }

    public function list(bool $activeOnly = false): array
    {
        return $this->model->getAll($activeOnly);
    }

    public function get(int $categoryId): ?array
    {
        return $categoryId > 0 ? $this->model->findById($categoryId) : null;
    }

    public function create(array $data): int
    {
        $name = trim((string) ($data['category_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 50) {
            throw new InvalidArgumentException('Category name is required and must not exceed 50 characters.');
        }
        $data['category_name'] = $name;
        $data['description'] = self::nullableText($data, 'description', 255);
        $data['is_active'] = self::booleanValue($data['is_active'] ?? 1, 'is_active');
        return $this->model->create($data);
    }

    public function update(int $categoryId, array $data): bool
    {
        self::requireId($categoryId, 'Category');
        if (array_key_exists('category_name', $data)) {
            $name = trim((string) $data['category_name']);
            if ($name === '' || mb_strlen($name) > 50) {
                throw new InvalidArgumentException('Category name is required and must not exceed 50 characters.');
            }
            $data['category_name'] = $name;
        }
        if (array_key_exists('description', $data)) {
            $data['description'] = self::nullableText($data, 'description', 255);
        }
        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = self::booleanValue($data['is_active'], 'is_active');
        }
        return $this->model->update($categoryId, $data);
    }

    public function delete(int $categoryId): bool
    {
        self::requireId($categoryId, 'Category');
        return $this->model->delete($categoryId);
    }

    private static function nullableText(array $data, string $field, int $maxLength): ?string
    {
        $value = trim((string) ($data[$field] ?? ''));
        if (mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException(ucfirst($field) . " must not exceed {$maxLength} characters.");
        }
        return $value === '' ? null : $value;
    }

    private static function booleanValue(mixed $value, string $field): int
    {
        if (!in_array($value, [0, 1, '0', '1', false, true], true)) {
            throw new InvalidArgumentException("{$field} must be either 0 or 1.");
        }
        return (int) $value;
    }

    private static function requireId(int $id, string $label): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("{$label} ID must be greater than zero.");
        }
    }
}
