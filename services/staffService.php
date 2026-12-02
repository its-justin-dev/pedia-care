<?php
declare(strict_types=1);

namespace PediaCare\Services;

use DateTimeImmutable;
use PediaCare\Database\DatabaseConnection;
use PediaCare\Models\StaffModel;
use PediaCare\Models\UsersModel;

$staffModel = StaffModel::class;
$usersModel = UsersModel::class;

class StaffService
{
    private StaffModel $staffModel;
    private UsersModel $usersModel;

    public function __construct(?StaffModel $staffModel = null, ?UsersModel $usersModel = null)
    {
        $staffModelClass = StaffModel::class;
        $usersModelClass = UsersModel::class;
        $this->staffModel = $staffModel ?? new $staffModelClass();
        $this->usersModel = $usersModel ?? new $usersModelClass();
    }

    public function listStaff(?string $search = null, ?string $status = null, ?string $department = null): array
    {
        $validStatuses = ['', 'Active', 'Inactive', 'On Leave'];
        if ($status !== null && !in_array($status, $validStatuses, true)) {
            throw new \InvalidArgumentException('Invalid staff status filter.');
        }

        return $this->staffModel->getAll($search, $status, $department);
    }

    public function getStaff(int $staffId): ?array
    {
        return $staffId > 0 ? $this->staffModel->findById($staffId) : null;
    }

    public function getStaffByUserId(int $userId): ?array
    {
        return $userId > 0 ? $this->staffModel->findByUserId($userId) : null;
    }

    public function updateStaffProfilePhoto(int $userId, ?array $file): array
    {
        $staff = $this->getStaffByUserId($userId);
        if (!$staff) {
            return ['success' => false, 'error' => 'Staff profile not found.'];
        }

        $newPhotoPath = null;
        try {
            $newPhotoPath = $this->storeStaffPhoto($file, (int) $staff['staff_id']);
            if ($newPhotoPath === null) {
                return ['success' => false, 'error' => 'Choose a photo before saving.'];
            }

            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();
            try {
                if (!$this->staffModel->update((int) $staff['staff_id'], ['photo' => $newPhotoPath])) {
                    throw new \RuntimeException('Staff photo could not be saved.');
                }
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            $oldPhotoPath = (string) ($staff['photo'] ?? '');
            if ($oldPhotoPath !== '' && $oldPhotoPath !== $newPhotoPath) {
                $this->deleteStaffPhoto($oldPhotoPath);
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            if ($newPhotoPath !== null) {
                $this->deleteStaffPhoto($newPhotoPath);
            }
            return ['success' => false, 'error' => 'Staff photo could not be saved. Please try again.'];
        }
    }

    private function storeStaffPhoto(?array $file, int $staffId): ?string
    {
        if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Staff photo upload failed.');
        }
        if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new \RuntimeException('Staff photo must not exceed 5 MB.');
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        $mime = $temporaryPath !== '' ? (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) : false;
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!is_string($mime) || !isset($extensions[$mime])) {
            throw new \RuntimeException('Invalid staff photo format.');
        }

        $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'staff';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0777, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException('Could not create the staff photo directory.');
        }

        $fileName = 'staff_' . str_pad((string) $staffId, 10, '0', STR_PAD_LEFT)
            . '_' . bin2hex(random_bytes(6)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($temporaryPath, $uploadDirectory . DIRECTORY_SEPARATOR . $fileName)) {
            throw new \RuntimeException('Could not save staff photo on the server.');
        }

        return 'uploads/staff/' . $fileName;
    }

    private function deleteStaffPhoto(string $relativePath): void
    {
        $normalizedPath = str_replace('\\', '/', $relativePath);
        if (!str_starts_with($normalizedPath, 'uploads/staff/')) {
            return;
        }

        $fileName = basename($normalizedPath);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return;
        }
        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR
            . 'staff' . DIRECTORY_SEPARATOR . $fileName;
        if (is_file($fullPath) && !@unlink($fullPath)) {
            error_log('Could not remove replaced staff photo: ' . $fullPath);
        }
    }

    public function updateStaffProfile(
        int $userId,
        array $data,
        ?array $accountUpdate = null,
        ?array $file = null
    ): array {
        $staff = $this->getStaffByUserId($userId);
        if (!$staff) {
            return ['success' => false, 'error' => 'Staff profile not found.'];
        }

        $staffId = (int) $staff['staff_id'];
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
        $newPhotoPath = null;
        try {
            $db->beginTransaction();

            if ($data !== []) {
                $profileResult = $this->updateStaff($staffId, $data);
                if (empty($profileResult['success'])) {
                    throw new \RuntimeException((string) ($profileResult['error'] ?? 'Staff profile details could not be saved.'));
                }
            }

            $newPhotoPath = $this->storeStaffPhoto($file, $staffId);
            if ($newPhotoPath !== null && !$this->staffModel->update($staffId, ['photo' => $newPhotoPath])) {
                throw new \RuntimeException('Staff photo could not be saved.');
            }
            if ($accountData !== [] && !$this->usersModel->update($userId, $accountData)) {
                throw new \RuntimeException('Portal account details could not be saved.');
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($newPhotoPath !== null) {
                $this->deleteStaffPhoto($newPhotoPath);
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }

        $oldPhotoPath = (string) ($staff['photo'] ?? '');
        if ($newPhotoPath !== null && $oldPhotoPath !== '' && $oldPhotoPath !== $newPhotoPath) {
            $this->deleteStaffPhoto($oldPhotoPath);
        }

        return ['success' => true];
    }

    public function createStaff(array $data): array
    {
        $userId = (int) ($data['user_id'] ?? 0);
        if ($userId <= 0) {
            return ['success' => false, 'error' => 'A valid user account is required.'];
        }

        $user = $this->usersModel->findById($userId);
        if (!$user || !in_array($user['role'] ?? '', ['Staff', 'Receptionist', 'Administrator'], true)) {
            return ['success' => false, 'error' => 'The selected user must have a Staff or Administrator role.'];
        }

        if ($this->staffModel->findByUserId($userId)) {
            return ['success' => false, 'error' => 'This user account is already linked to a staff profile.'];
        }

        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $contactNumber = trim((string) ($data['contact_number'] ?? ''));
        $sex = trim((string) ($data['sex'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            return ['success' => false, 'error' => 'First and last name are required.'];
        }

        if ($contactNumber === '') {
            return ['success' => false, 'error' => 'Contact number is required.'];
        }

        if (!in_array($sex, ['Male', 'Female'], true)) {
            return ['success' => false, 'error' => 'Select a valid biological sex (Male or Female).'];
        }

        $staffCode = trim((string) ($data['staff_code'] ?? ''));
        if ($staffCode === '') {
            $staffCode = $this->generateStaffCode();
        } elseif ($this->staffModel->findByStaffCode($staffCode)) {
            return ['success' => false, 'error' => 'Staff code is already assigned to another staff member.'];
        }

        $dateOfBirth = !empty($data['date_of_birth']) ? $this->sanitizeDate((string) $data['date_of_birth']) : null;
        $hireDate = !empty($data['hire_date']) ? $this->sanitizeDate((string) $data['hire_date']) : date('Y-m-d');

        $staffPayload = [
            'user_id' => $userId,
            'staff_code' => $staffCode,
            'first_name' => $firstName,
            'middle_name' => trim((string) ($data['middle_name'] ?? '')) ?: null,
            'last_name' => $lastName,
            'suffix' => trim((string) ($data['suffix'] ?? '')) ?: null,
            'date_of_birth' => $dateOfBirth,
            'sex' => $sex,
            'job_title' => trim((string) ($data['job_title'] ?? 'Clinic Receptionist')) ?: 'Clinic Receptionist',
            'department' => trim((string) ($data['department'] ?? 'Front Desk & Queue')) ?: 'Front Desk & Queue',
            'prc_license_number' => trim((string) ($data['prc_license_number'] ?? '')) ?: null,
            'contact_number' => $contactNumber,
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'residential_address' => trim((string) ($data['residential_address'] ?? '')) ?: null,
            'emergency_contact_name' => trim((string) ($data['emergency_contact_name'] ?? '')) ?: null,
            'emergency_contact_relationship' => trim((string) ($data['emergency_contact_relationship'] ?? '')) ?: null,
            'emergency_contact_number' => trim((string) ($data['emergency_contact_number'] ?? '')) ?: null,
            'employment_type' => in_array($data['employment_type'] ?? '', ['Full-time', 'Part-time', 'Contract'], true)
                ? $data['employment_type']
                : 'Full-time',
            'hire_date' => $hireDate,
            'status' => in_array($data['status'] ?? '', ['Active', 'On Leave', 'Inactive'], true)
                ? $data['status']
                : 'Active',
        ];

        try {
            $staffId = $this->staffModel->create($staffPayload);
            return ['success' => true, 'staff_id' => $staffId, 'staff_code' => $staffCode];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to create staff profile: ' . $e->getMessage()];
        }
    }

    public function updateStaff(int $staffId, array $data): array
    {
        $existing = $this->getStaff($staffId);
        if (!$existing) {
            return ['success' => false, 'error' => 'Staff profile not found.'];
        }

        $payload = [];

        if (array_key_exists('staff_code', $data)) {
            $code = trim((string) $data['staff_code']);
            if ($code === '') {
                return ['success' => false, 'error' => 'Staff code cannot be empty.'];
            }
            $taken = $this->staffModel->findByStaffCode($code);
            if ($taken && (int) $taken['staff_id'] !== $staffId) {
                return ['success' => false, 'error' => 'Staff code is already in use by another staff member.'];
            }
            $payload['staff_code'] = $code;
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

        foreach (['middle_name', 'suffix', 'job_title', 'department', 'prc_license_number', 'email', 'residential_address', 'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_number'] as $opt) {
            if (array_key_exists($opt, $data)) {
                $payload[$opt] = trim((string) $data[$opt]) ?: null;
            }
        }

        if (array_key_exists('sex', $data)) {
            $sex = trim((string) $data['sex']);
            if (!in_array($sex, ['Male', 'Female'], true)) {
                return ['success' => false, 'error' => 'Select a valid sex (Male or Female).'];
            }
            $payload['sex'] = $sex;
        }

        if (array_key_exists('employment_type', $data)) {
            $emp = trim((string) $data['employment_type']);
            if (!in_array($emp, ['Full-time', 'Part-time', 'Contract'], true)) {
                return ['success' => false, 'error' => 'Select a valid employment type.'];
            }
            $payload['employment_type'] = $emp;
        }

        if (array_key_exists('status', $data)) {
            $status = trim((string) $data['status']);
            if (!in_array($status, ['Active', 'On Leave', 'Inactive'], true)) {
                return ['success' => false, 'error' => 'Select a valid staff status.'];
            }
            $payload['status'] = $status;
        }

        if (array_key_exists('date_of_birth', $data)) {
            $payload['date_of_birth'] = !empty($data['date_of_birth']) ? $this->sanitizeDate((string) $data['date_of_birth']) : null;
        }

        if (array_key_exists('hire_date', $data)) {
            $payload['hire_date'] = !empty($data['hire_date']) ? $this->sanitizeDate((string) $data['hire_date']) : null;
        }

        try {
            $this->staffModel->update($staffId, $payload);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to update staff profile: ' . $e->getMessage()];
        }
    }

    public function deleteStaff(int $staffId): array
    {
        $existing = $this->getStaff($staffId);
        if (!$existing) {
            return ['success' => false, 'error' => 'Staff profile not found.'];
        }

        try {
            $this->staffModel->delete($staffId);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to delete staff profile: ' . $e->getMessage()];
        }
    }

    public function generateStaffCode(): string
    {
        $next = $this->staffModel->countAll() + 1;
        return sprintf('STF-%03d', $next);
    }

    private function sanitizeDate(string $rawDate): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', trim($rawDate));
        if ($parsed === false || $parsed->format('Y-m-d') !== trim($rawDate)) {
            throw new \InvalidArgumentException("Invalid date format: {$rawDate}. Expected YYYY-MM-DD.");
        }
        return $parsed->format('Y-m-d');
    }
}
