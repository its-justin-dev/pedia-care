<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\PediatriciansService;
use PediaCare\Core\Session;

$pediatriciansService = PediatriciansService::class;

class PediatriciansController
{
    private PediatriciansService $pediatriciansService;

    public function __construct(?PediatriciansService $pediatriciansService = null)
    {
        $pediatriciansServiceClass = PediatriciansService::class;
        $this->pediatriciansService = $pediatriciansService ?? new $pediatriciansServiceClass();
    }

    public function index(?string $search = null, ?string $status = null): array
    {
        return $this->pediatriciansService->listPediatricians($search, $status);
    }

    public function show(int $pediatricianId): ?array
    {
        return $this->pediatriciansService->getPediatrician($pediatricianId);
    }

    public function showByUserId(int $userId): ?array
    {
        return $this->pediatriciansService->getPediatricianByUserId($userId);
    }

    public function store(array $input): array
    {
        try {
            return $this->pediatriciansService->createPediatrician($input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function update(int $pediatricianId, array $input, ?array $file = null): array
    {
        if (Session::get('user_role', '') !== 'Administrator') {
            return ['success' => false, 'error' => 'Only an administrator can update pediatrician profile information.'];
        }

        try {
            return $this->pediatriciansService->updatePediatrician($pediatricianId, $input, null, $file);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function destroy(int $pediatricianId): array
    {
        try {
            return $this->pediatriciansService->deletePediatrician($pediatricianId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function count(): int
    {
        return $this->pediatriciansService->countPediatricians();
    }
}
