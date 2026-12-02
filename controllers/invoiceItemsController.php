<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\InvoiceItemsService;

class InvoiceItemsController
{
    private InvoiceItemsService $service;

    public function __construct(?InvoiceItemsService $service = null)
    {
        $this->service = $service ?? new InvoiceItemsService();
    }

    public function show(int $invoiceItemId): ?array
    {
        return $this->service->get($invoiceItemId);
    }

    public function byInvoice(int $invoiceId): array
    {
        return $this->service->listForInvoice($invoiceId);
    }

    public function store(array $data): int
    {
        return $this->service->create($data);
    }

    public function update(int $invoiceItemId, array $data): bool
    {
        return $this->service->update($invoiceItemId, $data);
    }

    public function destroy(int $invoiceItemId): bool
    {
        return $this->service->delete($invoiceItemId);
    }
}
