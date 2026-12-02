<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\PatientsService;
use PediaCare\Core\Router;

$patientsService = PatientsService::class;

class PatientsController
{
    private PatientsService $patientsService;

    public function __construct(?PatientsService $patientsService = null)
    {
        $patientsServiceClass = PatientsService::class;
        $this->patientsService = $patientsService ?? new $patientsServiceClass();
    }

    public function index(?string $search = null, int $page = 1, int $perPage = 50): array
    {
        try {
            return $this->patientsService->listPatients($search, $page, $perPage);
        } catch (\Throwable $e) {
            return [
                'data'         => [],
                'total'        => 0,
                'current_page' => 1,
                'per_page'     => $perPage,
                'last_page'    => 1,
                'error'        => $e->getMessage(),
            ];
        }
    }

    public function all(?string $search = null, ?int $pediatricianId = null): array
    {
        try {
            return $this->patientsService->getAllPatients($search, $pediatricianId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function show(int $patientId): ?array
    {
        try {
            return $this->patientsService->getPatientProfile($patientId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function healthProfile(int $patientId): ?array
    {
        try {
            return $this->patientsService->getPatientHealthProfile($patientId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function store(array $input, ?array $file = null): array
    {
        try {
            return $this->patientsService->registerPatient($input, $file);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function update(int $patientId, array $input, ?array $file = null, ?array $accountUpdate = null): array
    {
        try {
            return $this->patientsService->updatePatient($patientId, $input, $file, $accountUpdate);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updateSelfService(
        int $patientId,
        int $userId,
        array $input,
        ?array $file = null,
        ?array $accountUpdate = null
    ): array {
        try {
            return $this->patientsService->updatePatientSelfService($patientId, $userId, $input, $file, $accountUpdate);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Your profile could not be saved. Please try again.'];
        }
    }

    public function destroy(int $patientId): array
    {
        try {
            return $this->patientsService->removePatient($patientId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function search(string $query): array
    {
        try {
            $patients = $this->addPhotoUrls($this->patientsService->searchPatients($query));
            return [
                'success' => true,
                'patients' => $patients,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Failed to search patients',
                'patients' => [],
            ];
        }
    }

    public function searchWithFilters(string $query, array $filters): array
    {
        try {
            $patients = $this->addPhotoUrls($this->patientsService->searchPatientsWithFilters($query, $filters));
            return [
                'success' => true,
                'patients' => $patients,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Failed to search patients',
                'patients' => [],
            ];
        }
    }

    public function getPatientDetails(int $patientId): array
    {
        try {
            $details = $this->patientsService->getPatientComprehensiveDetails($patientId);
            if (!$details) {
                return [
                    'success' => false,
                    'message' => 'Patient not found',
                ];
            }
            $details['photo_url'] = Router::uploadedFileUrl((string) ($details['photo'] ?? ''));
            return [
                'success' => true,
                'patient' => $details,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Failed to retrieve patient details',
            ];
        }
    }

    public function history(int $patientId): array
    {
        try {
            return $this->patientsService->getHistory($patientId);
        } catch (\Throwable $e) {
            return [
                'patient'      => null,
                'appointments' => [],
                'queue'        => [],
                'checkups'     => [],
                'transactions' => [],
                'payments'     => [],
                'error'        => $e->getMessage(),
            ];
        }
    }

    public function registerSelf(array $input, ?array $file = null): array
    {
        try {
            return $this->patientsService->registerSelfPatient($input, $file);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getKpi(?int $pediatricianId = null): array
    {
        try {
            $sexCounts = $this->patientsService->getSexCounts($pediatricianId);
            return [
                'success' => true,
                'data' => [
                    'total' => ($sexCounts['male'] ?? 0) + ($sexCounts['female'] ?? 0),
                    'male' => $sexCounts['male'] ?? 0,
                    'female' => $sexCounts['female'] ?? 0,
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function addPhotoUrls(array $patients): array
    {
        foreach ($patients as &$patient) {
            $patient['photo_url'] = Router::uploadedFileUrl((string) ($patient['photo'] ?? ''));
        }
        unset($patient);

        return $patients;
    }
}
