<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Database\DatabaseConnection;
use PediaCare\Models\AdministratorsModel;
use PediaCare\Models\UsersModel;

$administratorsModel = AdministratorsModel::class;
$usersModel = UsersModel::class;

class AdministratorsService
{
    private AdministratorsModel $administratorsModel;
    private UsersModel $usersModel;

    public function __construct(?AdministratorsModel $administratorsModel = null, ?UsersModel $usersModel = null)
    {
        $administratorsModelClass = AdministratorsModel::class;
        $usersModelClass = UsersModel::class;
        $this->administratorsModel = $administratorsModel ?? new $administratorsModelClass();
        $this->usersModel = $usersModel ?? new $usersModelClass();
    }

    public function listAdministrators(?string $search = null, ?string $status = null): array
    {
        $validStatuses = ['', 'Active', 'Inactive'];
        if ($status !== null && !in_array($status, $validStatuses, true)) {
            throw new \InvalidArgumentException('Invalid administrator status filter.');
        }

        return $this->administratorsModel->getAll($search, $status);
    }

    public function getAdministrator(int $administratorId): ?array
    {
        return $administratorId > 0 ? $this->administratorsModel->findById($administratorId) : null;
    }

    public function getAdministratorByUserId(int $userId): ?array
    {
        return $userId > 0 ? $this->administratorsModel->findByUserId($userId) : null;
    }

    public function createAdministrator(array $data): array
    {
        $userId = (int) ($data['user_id'] ?? 0);
        if ($userId <= 0) {
            return ['success' => false, 'error' => 'A valid user account is required.'];
        }

        $user = $this->usersModel->findById($userId);
        if (!$user || ($user['role'] ?? '') !== 'Administrator') {
            return ['success' => false, 'error' => 'The selected user must have the Administrator role.'];
        }

        if ($this->administratorsModel->findByUserId($userId)) {
            return ['success' => false, 'error' => 'This user account is already linked to an administrator profile.'];
        }

        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $contactNumber = trim((string) ($data['contact_number'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            return ['success' => false, 'error' => 'First and last name are required.'];
        }

        if ($contactNumber === '') {
            return ['success' => false, 'error' => 'Contact number is required.'];
        }

        $adminCode = trim((string) ($data['admin_code'] ?? ''));
        if ($adminCode === '') {
            $adminCode = $this->generateAdminCode();
        } elseif ($this->administratorsModel->findByAdminCode($adminCode)) {
            return ['success' => false, 'error' => 'Administrator code is already assigned to another administrator.'];
        }

        $adminPayload = [
            'user_id' => $userId,
            'admin_code' => $adminCode,
            'first_name' => $firstName,
            'middle_name' => trim((string) ($data['middle_name'] ?? '')) ?: null,
            'last_name' => $lastName,
            'suffix' => trim((string) ($data['suffix'] ?? '')) ?: null,
            'contact_number' => $contactNumber,
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'status' => in_array($data['status'] ?? '', ['Active', 'Inactive'], true) ? $data['status'] : 'Active',
        ];

        try {
            $adminId = $this->administratorsModel->create($adminPayload);
            return ['success' => true, 'administrator_id' => $adminId, 'admin_code' => $adminCode];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to create administrator profile: ' . $e->getMessage()];
        }
    }

    public function updateAdministrator(int $administratorId, array $data): array
    {
        $existing = $this->getAdministrator($administratorId);
        if (!$existing) {
            return ['success' => false, 'error' => 'Administrator profile not found.'];
        }

        $payload = [];

        if (array_key_exists('admin_code', $data)) {
            $code = trim((string) $data['admin_code']);
            if ($code === '') {
                return ['success' => false, 'error' => 'Administrator code cannot be empty.'];
            }
            $taken = $this->administratorsModel->findByAdminCode($code);
            if ($taken && (int) $taken['administrator_id'] !== $administratorId) {
                return ['success' => false, 'error' => 'Administrator code is already in use by another account.'];
            }
            $payload['admin_code'] = $code;
        }

        foreach (['first_name', 'last_name', 'contact_number'] as $req) {
            if (array_key_exists($req, $data)) {
                $val = trim((string) $data[$req]);
                if ($val === '') {
                    return ['success' => false, 'error' => ucfirst(str_replace('_', ' ', $req)) . ' cannot be empty.'];
                }
                $payload[$req] = $val;
            }
        }

        foreach (['middle_name', 'suffix', 'email'] as $opt) {
            if (array_key_exists($opt, $data)) {
                $payload[$opt] = trim((string) $data[$opt]) ?: null;
            }
        }

        if (array_key_exists('status', $data)) {
            $status = trim((string) $data['status']);
            if (!in_array($status, ['Active', 'Inactive'], true)) {
                return ['success' => false, 'error' => 'Select a valid status (Active or Inactive).'];
            }
            $payload['status'] = $status;
        }

        try {
            $this->administratorsModel->update($administratorId, $payload);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to update administrator profile: ' . $e->getMessage()];
        }
    }

    public function deleteAdministrator(int $administratorId): array
    {
        $existing = $this->getAdministrator($administratorId);
        if (!$existing) {
            return ['success' => false, 'error' => 'Administrator profile not found.'];
        }

        try {
            $this->administratorsModel->delete($administratorId);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to delete administrator profile: ' . $e->getMessage()];
        }
    }

    public function updateAdministratorProfile(
        int $userId,
        array $data,
        ?array $accountUpdate = null
    ): array {
        $administrator = $this->getAdministratorByUserId($userId);
        if (!$administrator) {
            return ['success' => false, 'error' => 'Administrator profile not found.'];
        }

        $administratorId = (int) $administrator['administrator_id'];
        $accountData = [];
        if ($accountUpdate !== null && array_key_exists('username', $accountUpdate)) {
            $username = trim((string) $accountUpdate['username']);
            if (strlen($username) < 3 || strlen($username) > 50) {
                return ['success' => false, 'error' => 'Username must be between 3 and 50 characters.'];
            }
            if ($this->usersModel->usernameExists($username, $userId)) {
                return ['success' => false, 'error' => 'Username already exists. Please choose a different username.'];
            }
            $accountData['username'] = $username;
        }

        $newPassword = (string) ($accountUpdate['new_password'] ?? '');
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                return ['success' => false, 'error' => 'Password must be at least 6 characters long.'];
            }
            $accountData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        if (array_key_exists('email', $data)) {
            $email = trim((string) $data['email']);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return ['success' => false, 'error' => 'Please provide a valid email address.'];
            }
        }

        $db = DatabaseConnection::getConnection();
        try {
            $db->beginTransaction();

            if ($data !== []) {
                $profileResult = $this->updateAdministrator($administratorId, $data);
                if (empty($profileResult['success'])) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    return ['success' => false, 'error' => (string) ($profileResult['error'] ?? 'Administrator profile details could not be saved.')];
                }
            }

            if ($accountData !== [] && !$this->usersModel->update($userId, $accountData)) {
                throw new \RuntimeException('Portal account details could not be saved.');
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => 'Your profile could not be saved. Please check the information and try again.'];
        }

        return ['success' => true];
    }

    public function generateAdminCode(): string
    {
        $next = $this->administratorsModel->countAll() + 1;
        return sprintf('ADM-%03d', $next);
    }
}
