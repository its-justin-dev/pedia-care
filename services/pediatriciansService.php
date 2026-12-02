<?php
declare(strict_types=1);

namespace PediaCare\Services;

use DateTimeImmutable;
use PediaCare\Core\Session;
use PediaCare\Database\DatabaseConnection;
use PediaCare\Models\PediatriciansModel;
use PediaCare\Models\UsersModel;

$pediatriciansModel = PediatriciansModel::class;
$usersModel = UsersModel::class;

class PediatriciansService
{
    private PediatriciansModel $pediatriciansModel;
    private UsersModel $usersModel;

    public function __construct(?PediatriciansModel $pediatriciansModel = null, ?UsersModel $usersModel = null)
    {
        $pediatriciansModelClass = PediatriciansModel::class;
        $usersModelClass = UsersModel::class;
        $this->pediatriciansModel = $pediatriciansModel ?? new $pediatriciansModelClass();
        $this->usersModel = $usersModel ?? new $usersModelClass();
    }

    public function listPediatricians(?string $search = null, ?string $status = null): array
    {
        $validStatuses = ['', 'Active', 'Inactive', 'On Leave'];
        if ($status !== null && !in_array($status, $validStatuses, true)) {
            throw new \InvalidArgumentException('Invalid pediatrician status filter.');
        }

        return $this->pediatriciansModel->getAll($search, $status);
    }

    public function getPediatrician(int $pediatricianId): ?array
    {
        return $pediatricianId > 0 ? $this->pediatriciansModel->findById($pediatricianId) : null;
    }

    public function getPediatricianByUserId(int $userId): ?array
    {
        return $userId > 0 ? $this->pediatriciansModel->findByUserId($userId) : null;
    }

    public function createPediatrician(array $data): array
    {
        $userId = (int) ($data['user_id'] ?? 0);
        if ($userId <= 0) {
            return ['success' => false, 'error' => 'A Pediatrician user account is required.'];
        }

        $user = $this->usersModel->findById($userId);
        if (!$user || ($user['role'] ?? '') !== 'Pediatrician') {
            return ['success' => false, 'error' => 'The selected user must have the Pediatrician role.'];
        }

        if ($this->pediatriciansModel->findByUserId($userId)) {
            return ['success' => false, 'error' => 'This Pediatrician user already has a pediatrician profile.'];
        }

        $profile = $this->validateProfile($data, true);
        if (isset($profile['error'])) {
            return ['success' => false, 'error' => $profile['error']];
        }

        $pediatricianId = $this->pediatriciansModel->create(array_merge(
            ['user_id' => $userId],
            $profile
        ));

        return ['success' => true, 'pediatrician_id' => $pediatricianId];
    }

    public function updatePediatrician(
        int $pediatricianId,
        array $data,
        ?array $accountUpdate = null,
        ?array $file = null
    ): array
    {
        if (Session::get('user_role', '') !== 'Administrator') {
            return ['success' => false, 'error' => 'Only an administrator can update pediatrician profile information.'];
        }

        $db = null;
        $uploadedPhotoPath = null;
        try {
            $pediatrician = $this->getPediatrician($pediatricianId);
            if (!$pediatrician) {
                return ['success' => false, 'error' => 'Pediatrician profile not found.'];
            }

            $profile = $this->validateProfile(array_merge($pediatrician, $data), true);
            if (isset($profile['error'])) {
                return ['success' => false, 'error' => $profile['error']];
            }

            unset($profile['user_id']);

            $accountData = [];
            $userId = (int) ($pediatrician['user_id'] ?? 0);
            if ($accountUpdate !== null && array_key_exists('username', $accountUpdate)) {
                $username = trim((string) $accountUpdate['username']);
                if ($userId <= 0) {
                    return ['success' => false, 'error' => 'The pediatrician portal account could not be found.'];
                }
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
                if ($userId <= 0) {
                    return ['success' => false, 'error' => 'The pediatrician portal account could not be found.'];
                }
                if (strlen($newPassword) < 6) {
                    return ['success' => false, 'error' => 'Password must be at least 6 characters long.'];
                }
                $accountData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }

            $oldPhotoPath = (string) ($pediatrician['photo'] ?? '');
            $uploadedPhotoPath = $this->handleProfilePhotoUpload($file, $pediatricianId);
            if ($uploadedPhotoPath !== null) {
                $profile['photo'] = $uploadedPhotoPath;
            }

            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();
            try {
                if (!$this->pediatriciansModel->update($pediatricianId, $profile)) {
                    throw new \RuntimeException('No pediatrician profile fields were updated.');
                }
                if ($accountData !== [] && !$this->usersModel->update($userId, $accountData)) {
                    throw new \RuntimeException('Portal account details could not be saved.');
                }
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            if ($uploadedPhotoPath !== null && $oldPhotoPath !== '' && $oldPhotoPath !== $uploadedPhotoPath) {
                $this->deleteProfilePhoto($oldPhotoPath);
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            if ($db instanceof \PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            if ($uploadedPhotoPath !== null) {
                $this->deleteProfilePhoto($uploadedPhotoPath);
            }
            throw $e;
        }
    }

    public function updateOwnProfile(
        int $userId,
        array $data,
        ?array $accountUpdate = null,
        ?array $file = null
    ): array
    {
        if (Session::get('user_role', '') !== 'Pediatrician') {
            return ['success' => false, 'error' => 'Only a pediatrician can update their own profile.'];
        }

        $pediatrician = $this->getPediatricianByUserId($userId);
        if ($userId <= 0 || !$pediatrician) {
            return ['success' => false, 'error' => 'Pediatrician profile not found.'];
        }

        $editableFields = [
            'doctor_code', 'first_name', 'middle_name', 'last_name', 'suffix', 'sex', 'date_of_birth',
            'specialty', 'subspecialty', 'prc_license_number', 'prc_license_expiry',
            'ptr_number', 'philhealth_accreditation_no', 'contact_number', 'email',
            'clinic_address', 'hospital_affiliation', 'education', 'board_certifications',
            'years_experience', 'consultation_fee', 'biography', 'status',
        ];
        $fieldLimits = [
            'doctor_code' => 30,
            'first_name' => 50,
            'middle_name' => 50,
            'last_name' => 50,
            'suffix' => 20,
            'sex' => 10,
            'specialty' => 100,
            'subspecialty' => 100,
            'prc_license_number' => 50,
            'ptr_number' => 50,
            'philhealth_accreditation_no' => 50,
            'contact_number' => 20,
            'email' => 100,
            'clinic_address' => 255,
            'hospital_affiliation' => 150,
            'education' => 65535,
            'board_certifications' => 65535,
            'biography' => 65535,
        ];
        $profileInput = [];
        foreach ($editableFields as $field) {
            $value = $data[$field] ?? '';
            if (!is_string($value)) {
                return ['success' => false, 'error' => 'Profile details must be valid text.'];
            }
            $value = trim($value);
            if (isset($fieldLimits[$field]) && strlen($value) > $fieldLimits[$field]) {
                return ['success' => false, 'error' => ucfirst(str_replace('_', ' ', $field)) . ' is too long.'];
            }
            $profileInput[$field] = $value;
        }

        $validatedProfile = $this->validateProfile(array_merge($pediatrician, $profileInput), true);
        if (isset($validatedProfile['error'])) {
            return ['success' => false, 'error' => $validatedProfile['error']];
        }
        $matchingCode = $this->pediatriciansModel->findByDoctorCode($validatedProfile['doctor_code']);
        if ($matchingCode && (int) $matchingCode['pediatrician_id'] !== (int) $pediatrician['pediatrician_id']) {
            return ['success' => false, 'error' => 'Doctor code is already assigned to another pediatrician.'];
        }
        if ($validatedProfile['email'] !== null && filter_var($validatedProfile['email'], FILTER_VALIDATE_EMAIL) === false) {
            return ['success' => false, 'error' => 'Enter a valid email address.'];
        }
        $profile = array_intersect_key($validatedProfile, array_flip($editableFields));
        $accountData = [];
        if ($accountUpdate !== null && array_key_exists('username', $accountUpdate)) {
            if (!is_string($accountUpdate['username'])) {
                return ['success' => false, 'error' => 'Choose a valid username.'];
            }
            $username = trim($accountUpdate['username']);
            if (strlen($username) < 3 || strlen($username) > 50) {
                return ['success' => false, 'error' => 'Username must be between 3 and 50 characters.'];
            }
            if ($this->usersModel->usernameExists($username, $userId)) {
                return ['success' => false, 'error' => 'Username already exists. Please choose a different username.'];
            }
            $accountData['username'] = $username;
        }

        $newPassword = $accountUpdate['new_password'] ?? '';
        if (!is_string($newPassword)) {
            return ['success' => false, 'error' => 'New password must be valid text.'];
        }
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                return ['success' => false, 'error' => 'Password must be at least 6 characters long.'];
            }
            $accountData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $oldPhotoPath = (string) ($pediatrician['photo'] ?? '');
        $db = null;
        $uploadedPhotoPath = null;
        try {
            $pediatricianId = (int) $pediatrician['pediatrician_id'];
            $uploadedPhotoPath = $this->handleProfilePhotoUpload($file, $pediatricianId);
            if ($uploadedPhotoPath !== null) {
                $profile['photo'] = $uploadedPhotoPath;
            }
            if ($profile === [] && $accountData === []) {
                return ['success' => false, 'error' => 'Choose at least one profile detail to update.'];
            }

            $db = DatabaseConnection::getConnection();
            $db->beginTransaction();
            try {
                if ($profile !== [] && !$this->pediatriciansModel->update($pediatricianId, $profile)) {
                    throw new \RuntimeException('Profile details could not be saved. Please try again.');
                }
                if ($accountData !== [] && !$this->usersModel->update($userId, $accountData)) {
                    throw new \RuntimeException('Portal account details could not be saved.');
                }
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            if ($uploadedPhotoPath !== null && $oldPhotoPath !== '' && $oldPhotoPath !== $uploadedPhotoPath) {
                $this->deleteProfilePhoto($oldPhotoPath);
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            if ($db instanceof \PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            if ($uploadedPhotoPath !== null) {
                $this->deleteProfilePhoto($uploadedPhotoPath);
            }
            throw $e;
        }
    }

    private function handleProfilePhotoUpload(?array $file, int $pediatricianId): ?string
    {
        if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Photo upload failed. Please try again.');
        }
        if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new \RuntimeException('Profile photo must not exceed 5 MB.');
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $temporaryPath !== '' ? $finfo->file($temporaryPath) : false;
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!is_string($mime) || !isset($extensions[$mime])) {
            throw new \RuntimeException('Invalid photo format. Please upload JPG, PNG, WEBP, or GIF.');
        }

        $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'pediatricians';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0777, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException('Could not create the pediatrician photo directory.');
        }

        $fileName = 'pediatrician_' . str_pad((string) $pediatricianId, 10, '0', STR_PAD_LEFT)
            . '_' . bin2hex(random_bytes(6)) . '.' . $extensions[$mime];
        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new \RuntimeException('Could not save pediatrician photo on the server.');
        }

        return 'uploads/pediatricians/' . $fileName;
    }

    private function deleteProfilePhoto(string $relativePath): void
    {
        $normalizedPath = str_replace('\\', '/', $relativePath);
        if (!str_starts_with($normalizedPath, 'uploads/pediatricians/')) {
            return;
        }

        $fileName = basename($normalizedPath);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return;
        }
        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR
            . 'pediatricians' . DIRECTORY_SEPARATOR . $fileName;
        if (is_file($fullPath) && !@unlink($fullPath)) {
            error_log('Could not remove replaced pediatrician photo: ' . $fullPath);
        }
    }

    public function deletePediatrician(int $pediatricianId): array
    {
        $pediatrician = $this->getPediatrician($pediatricianId);
        if (!$pediatrician) {
            return ['success' => false, 'error' => 'Pediatrician profile not found.'];
        }

        if ($this->pediatriciansModel->countServices($pediatricianId) > 0) {
            return [
                'success' => false,
                'error' => 'Reassign this pediatrician’s services before deleting the profile.',
            ];
        }

        return ['success' => $this->pediatriciansModel->delete($pediatricianId)];
    }

    public function countPediatricians(): int
    {
        return $this->pediatriciansModel->countAll();
    }

    private function validateProfile(array $data, bool $requireCoreFields): array
    {
        $required = [
            'doctor_code' => 'Doctor code',
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'specialty' => 'Specialty',
            'prc_license_number' => 'PRC license number',
        ];
        $profile = [];

        foreach ($required as $field => $label) {
            $value = trim((string) ($data[$field] ?? ''));
            if ($requireCoreFields && $value === '') {
                return ['error' => "{$label} is required."];
            }
            $profile[$field] = $value;
        }

        $nullableFields = [
            'middle_name', 'suffix', 'sex', 'date_of_birth', 'subspecialty',
            'prc_license_expiry', 'ptr_number', 'philhealth_accreditation_no',
            'contact_number', 'email', 'clinic_address', 'hospital_affiliation',
            'education', 'board_certifications', 'years_experience', 'biography',
        ];
        foreach ($nullableFields as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            $profile[$field] = $value === '' ? null : $value;
        }

        if ($profile['sex'] !== null && !in_array($profile['sex'], ['Male', 'Female', 'Other'], true)) {
            return ['error' => 'Sex must be Male, Female, or Other.'];
        }

        foreach (['date_of_birth', 'prc_license_expiry'] as $field) {
            if ($profile[$field] !== null) {
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $profile[$field]);
                if (!$date || $date->format('Y-m-d') !== $profile[$field]) {
                    return ['error' => 'Pediatrician dates must use the YYYY-MM-DD format.'];
                }
            }
        }

        $experience = $data['years_experience'] ?? null;
        if ($experience === '' || $experience === null) {
            $profile['years_experience'] = null;
        } elseif (filter_var($experience, FILTER_VALIDATE_INT) === false || (int) $experience < 0 || (int) $experience > 255) {
            return ['error' => 'Years of experience must be a whole number from 0 to 255.'];
        } else {
            $profile['years_experience'] = (int) $experience;
        }

        $fee = $data['consultation_fee'] ?? 0;
        if (!is_numeric($fee) || (float) $fee < 0 || (float) $fee > 99999999.99) {
            return ['error' => 'Consultation fee must be a valid non-negative amount.'];
        }
        $profile['consultation_fee'] = number_format((float) $fee, 2, '.', '');

        $status = trim((string) ($data['status'] ?? 'Active'));
        if (!in_array($status, ['Active', 'Inactive', 'On Leave'], true)) {
            return ['error' => 'Pediatrician status must be Active, Inactive, or On Leave.'];
        }
        $profile['status'] = $status;

        return $profile;
    }
}
