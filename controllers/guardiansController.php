<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\GuardiansService;

$guardiansService = GuardiansService::class;

class GuardiansController
{
    private GuardiansService $guardiansService;

    public function __construct(?GuardiansService $guardiansService = null)
    {
        $guardiansServiceClass = GuardiansService::class;
        $this->guardiansService = $guardiansService ?? new $guardiansServiceClass();
    }

    public function index(?string $search = null): array
    {
        try {
            return $this->guardiansService->listGuardians($search);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function show(int $guardianId): ?array
    {
        try {
            return $this->guardiansService->getGuardian($guardianId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function showWithChildren(int $guardianId): array
    {
        try {
            return $this->guardiansService->getGuardianWithChildren($guardianId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function store(array $input): array
    {
        try {
            return $this->guardiansService->registerGuardian($input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function update(int $guardianId, array $input): array
    {
        try {
            return $this->guardiansService->updateGuardian($guardianId, $input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function destroy(int $guardianId): array
    {
        try {
            return $this->guardiansService->removeGuardian($guardianId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
