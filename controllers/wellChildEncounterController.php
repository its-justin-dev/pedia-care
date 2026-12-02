<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\WellChildEncounterService;

class WellChildEncounterController
{
    private WellChildEncounterService $service;

    public function __construct(?WellChildEncounterService $service = null)
    {
        $this->service = $service ?? new WellChildEncounterService();
    }

    public function show(int $encounterId): ?array
    {
        return $this->service->getEncounter($encounterId);
    }

    public function byAppointment(int $appointmentId): ?array
    {
        return $this->service->getEncounterByAppointment($appointmentId);
    }

    public function patientHistory(int $patientId): array
    {
        return $this->service->getPatientHistory($patientId);
    }

    public function patientImmunizations(int $patientId): array
    {
        return $this->service->getPatientImmunizations($patientId);
    }

    public function save(array $payload): int
    {
        return $this->service->saveVisit($payload);
    }
}
