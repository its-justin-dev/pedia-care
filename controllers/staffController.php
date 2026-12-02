<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\StaffService;

$staffService = StaffService::class;

class StaffController
{
    private StaffService $staffService;

    public function __construct(?StaffService $staffService = null)
    {
        $staffServiceClass = StaffService::class;
        $this->staffService = $staffService ?? new $staffServiceClass();
    }

    public function index(?string $search = null, ?string $status = null, ?string $department = null): array
    {
        try {
            return $this->staffService->listStaff($search, $status, $department);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function show(int $staffId): ?array
    {
        return $this->staffService->getStaff($staffId);
    }

    public function showByUserId(int $userId): ?array
    {
        return $this->staffService->getStaffByUserId($userId);
    }

    public function store(array $input): array
    {
        try {
            return $this->staffService->createStaff($input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function update(int $staffId, array $input): array
    {
        try {
            return $this->staffService->updateStaff($staffId, $input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function destroy(int $staffId): array
    {
        try {
            return $this->staffService->deleteStaff($staffId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
