<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\PatientInvoicesService;

class PatientInvoicesController
{
    private PatientInvoicesService $service;

    public function __construct(?PatientInvoicesService $service = null)
    {
        $this->service = $service ?? new PatientInvoicesService();
    }

    public function index(?string $status = null): array
    {
        return $this->service->list($status);
    }

    public function show(int $invoiceId): ?array
    {
        return $this->service->get($invoiceId);
    }

    public function byAppointment(int $appointmentId): ?array
    {
        return $this->service->getForAppointment($appointmentId);
    }

    public function store(array $data): int
    {
        return $this->service->create($data);
    }

    public function update(int $invoiceId, array $data): bool
    {
        return $this->service->update($invoiceId, $data);
    }

    public function destroy(int $invoiceId): bool
    {
        return $this->service->delete($invoiceId);
    }
}
