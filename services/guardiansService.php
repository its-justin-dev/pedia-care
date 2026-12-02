<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\GuardiansModel;

$guardiansModel = GuardiansModel::class;

class GuardiansService
{
    private GuardiansModel $guardiansModel;

    public function __construct(?GuardiansModel $guardiansModel = null)
    {
        $guardiansModelClass = GuardiansModel::class;
        $this->guardiansModel = $guardiansModel ?? new $guardiansModelClass();
    }

    public function listGuardians(?string $search = null): array
    {
        try {
            return $this->guardiansModel->getAll($search);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getGuardian(int $guardianId): ?array
    {
        try {
            return $this->guardiansModel->findById($guardianId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getGuardianWithChildren(int $guardianId): array
    {
        try {
            $guardian = $this->guardiansModel->findById($guardianId);
            if (!$guardian) {
                return ['success' => false, 'error' => 'Guardian not found.'];
            }

            $patients = $this->guardiansModel->getPatients($guardianId);
            return [
                'success'  => true,
                'guardian' => $guardian,
                'patients' => $patients,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Lookup error: ' . $e->getMessage()];
        }
    }

    public function registerGuardian(array $data): array
    {
        try {
            $firstName = trim($data['first_name'] ?? '');
            $lastName = trim($data['last_name'] ?? '');
            $relationship = trim($data['relationship'] ?? '');
            $contactNumber = trim($data['contact_number'] ?? '');

            if ($firstName === '' || $lastName === '' || $relationship === '' || $contactNumber === '') {
                return ['success' => false, 'error' => 'First name, last name, relationship, and contact number are required.'];
            }

            $guardianId = $this->guardiansModel->create([
                'first_name'     => $firstName,
                'middle_name'    => !empty($data['middle_name']) ? trim($data['middle_name']) : null,
                'last_name'      => $lastName,
                'relationship'   => $relationship,
                'contact_number' => $contactNumber,
                'address'        => !empty($data['address']) ? trim($data['address']) : null,
            ]);

            return ['success' => true, 'guardian_id' => $guardianId];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Guardian registration error: ' . $e->getMessage()];
        }
    }

    public function updateGuardian(int $guardianId, array $data): array
    {
        try {
            $guardian = $this->guardiansModel->findById($guardianId);
            if (!$guardian) {
                return ['success' => false, 'error' => 'Guardian not found.'];
            }

            $this->guardiansModel->update($guardianId, $data);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Update guardian error: ' . $e->getMessage()];
        }
    }

    public function removeGuardian(int $guardianId): array
    {
        try {
            $patients = $this->guardiansModel->getPatients($guardianId);
            if (!empty($patients)) {
                return ['success' => false, 'error' => 'Cannot remove guardian with registered children/patients.'];
            }

            $success = $this->guardiansModel->delete($guardianId);
            return ['success' => $success];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Remove guardian error: ' . $e->getMessage()];
        }
    }

    public function countTotalGuardians(): int
    {
        try {
            return $this->guardiansModel->countTotal();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
