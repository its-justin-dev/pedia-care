<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\AdministratorsService;

$administratorsService = AdministratorsService::class;

class AdministratorsController
{
    private AdministratorsService $administratorsService;

    public function __construct(?AdministratorsService $administratorsService = null)
    {
        $administratorsServiceClass = AdministratorsService::class;
        $this->administratorsService = $administratorsService ?? new $administratorsServiceClass();
    }

    public function index(?string $search = null, ?string $status = null): array
    {
        try {
            return $this->administratorsService->listAdministrators($search, $status);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function show(int $administratorId): ?array
    {
        return $this->administratorsService->getAdministrator($administratorId);
    }

    public function showByUserId(int $userId): ?array
    {
        return $this->administratorsService->getAdministratorByUserId($userId);
    }

    public function store(array $input): array
    {
        try {
            return $this->administratorsService->createAdministrator($input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function update(int $administratorId, array $input): array
    {
        try {
            return $this->administratorsService->updateAdministrator($administratorId, $input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function destroy(int $administratorId): array
    {
        try {
            return $this->administratorsService->deleteAdministrator($administratorId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
