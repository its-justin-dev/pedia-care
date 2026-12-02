<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\PaymentsService;

class PaymentsController
{
    private PaymentsService $service;

    public function __construct(?PaymentsService $service = null)
    {
        $this->service = $service ?? new PaymentsService();
    }

    public function index(?string $status = null): array
    {
        return $this->service->list($status);
    }

    public function show(int $paymentId): ?array
    {
        return $this->service->get($paymentId);
    }

    public function byInvoice(int $invoiceId): array
    {
        return $this->service->listForInvoice($invoiceId);
    }

    public function store(array $data): int
    {
        return $this->service->create($data);
    }

    public function update(int $paymentId, array $data): bool
    {
        return $this->service->update($paymentId, $data);
    }

    public function destroy(int $paymentId): bool
    {
        return $this->service->delete($paymentId);
    }
}
