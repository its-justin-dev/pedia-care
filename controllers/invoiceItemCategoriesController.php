<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\InvoiceItemCategoriesService;

class InvoiceItemCategoriesController
{
    private InvoiceItemCategoriesService $service;

    public function __construct(?InvoiceItemCategoriesService $service = null)
    {
        $this->service = $service ?? new InvoiceItemCategoriesService();
    }

    public function index(bool $activeOnly = false): array
    {
        return $this->service->list($activeOnly);
    }

    public function show(int $categoryId): ?array
    {
        return $this->service->get($categoryId);
    }

    public function store(array $data): int
    {
        return $this->service->create($data);
    }

    public function update(int $categoryId, array $data): bool
    {
        return $this->service->update($categoryId, $data);
    }

    public function destroy(int $categoryId): bool
    {
        return $this->service->delete($categoryId);
    }
}
