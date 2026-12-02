<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\PatientsModel;
use PediaCare\Models\GuardiansModel;
use PediaCare\Models\PatientVitalSignsModel;
use PediaCare\Models\UsersModel;
use PediaCare\Core\Router;

$patientsModel = PatientsModel::class;
$guardiansModel = GuardiansModel::class;

class PatientsService
{
    private PatientsModel $patientsModel;
    private GuardiansModel $guardiansModel;
    private PatientVitalSignsModel $patientVitalSignsModel;
    private UsersModel $usersModel;

    public function __construct(
        ?PatientsModel $patientsModel = null,
        ?GuardiansModel $guardiansModel = null,
        ?PatientVitalSignsModel $patientVitalSignsModel = null,
        ?UsersModel $usersModel = null
    ) {
        $patientsModelClass = PatientsModel::class;
        $guardiansModelClass = GuardiansModel::class;
        $patientVitalSignsModelClass = PatientVitalSignsModel::class;
        $usersModelClass = UsersModel::class;

        $this->patientsModel = $patientsModel ?? new $patientsModelClass();
        $this->guardiansModel = $guardiansModel ?? new $guardiansModelClass();
        $this->patientVitalSignsModel = $patientVitalSignsModel ?? new $patientVitalSignsModelClass();
        $this->usersModel = $usersModel ?? new $usersModelClass();
    }

    public function listPatients(?string $search = null, int $page = 1, int $perPage = 50): array
    {
        try {
            $offset = max(0, ($page - 1) * $perPage);
            $patients = $this->patientsModel->getAll($search, $perPage, $offset);
            $total = $this->patientsModel->countAll($search);

            return [
                'data'         => $patients,
                'total'        => $total,
                'current_page' => $page,
                'per_page'     => $perPage,
                'last_page'    => (int) ceil($total / $perPage),
            ];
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

    public function getAllPatients(?string $search = null, ?int $pediatricianId = null): array
    {
        try {
            return $this->patientsModel->getAll($search, 1000, 0, $pediatricianId);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getPatientProfile(int $patientId): ?array
    {
        try {
            return $this->patientsModel->findById($patientId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getPatientHealthProfile(int $patientId): ?array
    {
        try {
            $patient = $this->patientsModel->findById($patientId);
            if ($patient === null) {
                return null;
            }

            $patient['latest_vital_signs'] = $this->patientVitalSignsModel->getLatestByPatientId($patientId);
            return $patient;
        } catch (\Throwable $e) {
            error_log('Failed to retrieve patient health profile for patient ID ' . $patientId . ': ' . $e->getMessage());
            throw $e;
        }
    }

    public function getPatientComprehensiveDetails(int $patientId): ?array
    {
        try {
            $patient = $this->patientsModel->findByIdWithRoleDetails($patientId);
            if ($patient === null) {
                return null;
            }

            $patient['latest_vital_signs'] = $this->patientVitalSignsModel->getLatestByPatientId($patientId);
            return $patient;
        } catch (\Throwable $e) {
            error_log('Failed to retrieve comprehensive patient details for patient ID ' . $patientId . ': ' . $e->getMessage());
            throw $e;
        }
    }

    public function handlePhotoUpload(?array $file): ?string
    {
        if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Photo upload failed. Please try again.');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new \RuntimeException('Patient photo must not exceed 5MB.');
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : (function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : '');
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!in_array($mime, $allowedMimes, true)) {
            throw new \RuntimeException('Invalid photo format. Please upload JPG, PNG, WEBP, or GIF.');
        }

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            default      => 'jpg',
        };

        $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'patients';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $tempFileName = 'temp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $tempPath = $uploadDir . DIRECTORY_SEPARATOR . $tempFileName;

        if (!move_uploaded_file($file['tmp_name'], $tempPath)) {
            throw new \RuntimeException('Could not save patient photo on server.');
        }

        return 'uploads/patients/' . $tempFileName;
    }

    private function renamePhotoWithPatientId(string $tempPhotoPath, int $patientId): string
    {
        $tempPhotoPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $tempPhotoPath);

        $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'patients';
        $tempFullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . $tempPhotoPath;

        if (!file_exists($tempFullPath)) {
            throw new \RuntimeException('Temporary photo file not found: ' . $tempFullPath);
        }

        $ext = pathinfo($tempFullPath, PATHINFO_EXTENSION);

        $newFileName = 'patient_' . str_pad((string)$patientId, 10, '0', STR_PAD_LEFT) . '.' . $ext;
        $newFullPath = $uploadDir . DIRECTORY_SEPARATOR . $newFileName;

        if (file_exists($newFullPath)) {
            $newFileName = 'patient_' . str_pad((string)$patientId, 10, '0', STR_PAD_LEFT)
                . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $newFullPath = $uploadDir . DIRECTORY_SEPARATOR . $newFileName;
        }

        if (!rename($tempFullPath, $newFullPath)) {
            throw new \RuntimeException('Could not rename patient photo.');
        }

        return 'uploads/patients/' . $newFileName;
    }

    public function finalizeWalkInPatientPhoto(string $tempPhotoPath, int $patientId): string
    {
        $finalPhotoPath = $this->renamePhotoWithPatientId($tempPhotoPath, $patientId);
        if (!$this->patientsModel->update($patientId, ['photo' => $finalPhotoPath])) {
            throw new \RuntimeException('Patient photo could not be saved.');
        }

        return $finalPhotoPath;
    }

    public function resolveGuardian(array $gInput): int
    {
        $gFirst = trim((string) ($gInput['guardian_first_name'] ?? ''));
        $gMiddle = trim((string) ($gInput['guardian_middle_name'] ?? ''));
        $gLast = trim((string) ($gInput['guardian_last_name'] ?? ''));
        $gRel = trim((string) ($gInput['guardian_relationship'] ?? ''));
        $gContact = trim((string) ($gInput['guardian_contact_number'] ?? ''));
        $gAddress = trim((string) ($gInput['guardian_address'] ?? ''));
        $gEmail = trim((string) ($gInput['guardian_email'] ?? ''));

        if ($gFirst === '' || $gLast === '' || $gRel === '' || $gContact === '') {
            throw new \RuntimeException('Guardian first name, last name, relationship, and contact number are required.');
        }

        $existingId = $this->guardiansModel->findIdByExactMatch($gFirst, $gLast, $gRel, $gContact);
        if ($existingId !== null && $existingId > 0) {
            return $existingId;
        }

        return $this->guardiansModel->create([
            'first_name'               => $gFirst,
            'middle_name'              => $gMiddle !== '' ? $gMiddle : null,
            'last_name'                => $gLast,
            'relationship'             => $gRel,
            'contact_number'           => $gContact,
            'email'                    => $gEmail !== '' ? $gEmail : null,
            'address'                  => $gAddress !== '' ? $gAddress : null,
        ]);
    }

    public function registerPatient(array $data, ?array $file = null): array
    {
        try {
            $firstName = trim((string) ($data['first_name'] ?? ''));
            $middleName = trim((string) ($data['middle_name'] ?? ''));
            $lastName = trim((string) ($data['last_name'] ?? ''));
            $birthDate = trim((string) ($data['birth_date'] ?? ''));
            $sex = trim((string) ($data['sex'] ?? ''));
            $address = trim((string) ($data['address'] ?? ''));
            $contactNumber = trim((string) ($data['contact_number'] ?? ''));

            if ($firstName === '' || $lastName === '' || $birthDate === '' || $sex === '') {
                return ['success' => false, 'error' => 'First name, last name, birth date, and sex are required.'];
            }

            $birthDateValue = $this->parseBirthDate($birthDate);
            if ($birthDateValue === null) {
                return ['success' => false, 'error' => 'Please provide a valid birth date.'];
            }

            if ($birthDateValue > new \DateTimeImmutable('today')) {
                return ['success' => false, 'error' => 'Birth date cannot be in the future.'];
            }

            $guardianId = isset($data['guardian_id']) && (int) $data['guardian_id'] > 0
                ? (int) $data['guardian_id']
                : $this->resolveGuardian($data);

            if ($this->patientsModel->isDuplicate($firstName, $lastName, $birthDate, $guardianId)) {
                return ['success' => false, 'error' => 'A patient with the same name, birth date, and guardian already exists.'];
            }

            $photoPath = $this->handlePhotoUpload($file);
            if ($photoPath === null && empty($data['photo'])) {
                return ['success' => false, 'error' => 'Patient photo is required. Please upload a photo.'];
            }
            if ($photoPath === null && !empty($data['photo'])) {
                $photoPath = (string) $data['photo'];
            }

            $patientId = $this->patientsModel->create([
                'first_name'     => $firstName,
                'middle_name'    => $middleName !== '' ? $middleName : null,
                'last_name'      => $lastName,
                'birth_date'     => $birthDate,
                'sex'            => $sex,
                'address'        => $address !== '' ? $address : null,
                'contact_number' => $contactNumber !== '' ? $contactNumber : null,
                'guardian_id'    => $guardianId,
                'photo'          => $photoPath,
            ]);

            if ($photoPath !== null && str_starts_with(basename($photoPath), 'temp_')) {
                $finalPhotoPath = $this->renamePhotoWithPatientId($photoPath, $patientId);
                $this->patientsModel->update($patientId, ['photo' => $finalPhotoPath]);
            }

            return ['success' => true, 'patient_id' => $patientId];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function updatePatientSelfService(
        int $patientId,
        int $userId,
        array $data,
        ?array $file = null,
        ?array $accountUpdate = null
    ): array {
        $db = null;
        $uploadedPhotoPath = null;
        $newPhotoPath = null;

        try {
            $patient = $this->patientsModel->findById($patientId);
            if (!$patient || $userId <= 0 || (int) ($patient['user_id'] ?? 0) !== $userId) {
                return ['success' => false, 'error' => 'Patient profile not found.'];
            }

            $patientUpdate = [];
            foreach (['contact_number', 'address'] as $field) {
                if (array_key_exists($field, $data)) {
                    $value = trim((string) $data[$field]);
                    if ($field === 'contact_number' && $value !== ''
                        && strlen((string) preg_replace('/\D+/', '', $value)) !== 11) {
                        return ['success' => false, 'error' => 'Patient contact number must contain exactly 11 digits.'];
                    }
                    $patientUpdate[$field] = $value === '' ? null : $value;
                }
            }

            $guardianUpdate = [];
            $guardianFields = [
                'guardian_contact_number' => 'contact_number',
                'guardian_email' => 'email',
                'guardian_address' => 'address',
            ];
            foreach ($guardianFields as $input => $column) {
                if (!array_key_exists($input, $data)) {
                    continue;
                }
                $value = trim((string) $data[$input]);
                if ($input === 'guardian_email' && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    return ['success' => false, 'error' => 'Please provide a valid guardian email address.'];
                }
                if ($input === 'guardian_contact_number' && $value !== '' && strlen((string) preg_replace('/\D+/', '', $value)) !== 11) {
                    return ['success' => false, 'error' => 'Guardian contact number must contain exactly 11 digits.'];
                }
                $guardianUpdate[$column] = $value === '' ? null : $value;
            }

            $guardianId = (int) ($patient['guardian_id'] ?? 0);
            if ($guardianUpdate !== [] && $guardianId <= 0) {
                return ['success' => false, 'error' => 'The linked guardian record could not be found.'];
            }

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

            $uploadedPhotoPath = $this->handlePhotoUpload($file);
            if ($uploadedPhotoPath !== null) {
                $newPhotoPath = str_starts_with(basename($uploadedPhotoPath), 'temp_')
                    ? $this->renamePhotoWithPatientId($uploadedPhotoPath, $patientId)
                    : $uploadedPhotoPath;
                $patientUpdate['photo'] = $newPhotoPath;
            }

            $db = \PediaCare\Database\DatabaseConnection::getConnection();
            $db->beginTransaction();
            if ($patientUpdate !== [] && !$this->patientsModel->update($patientId, $patientUpdate)) {
                throw new \RuntimeException('Patient contact details could not be saved.');
            }
            if ($guardianUpdate !== [] && !$this->guardiansModel->update($guardianId, $guardianUpdate)) {
                throw new \RuntimeException('Guardian contact details could not be saved.');
            }
            if ($accountData !== [] && !$this->usersModel->update($userId, $accountData)) {
                throw new \RuntimeException('Portal account details could not be saved.');
            }
            $db->commit();

            $oldPhotoPath = (string) ($patient['photo'] ?? '');
            if ($newPhotoPath !== null && $oldPhotoPath !== '' && $oldPhotoPath !== $newPhotoPath) {
                $oldFullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $oldPhotoPath);
                if (is_file($oldFullPath) && !@unlink($oldFullPath)) {
                    error_log('Could not remove replaced patient photo for patient ID ' . $patientId);
                }
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            if ($db instanceof \PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            foreach (array_unique(array_filter([$uploadedPhotoPath, $newPhotoPath])) as $path) {
                $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $path);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            error_log('Patient self-service profile update failed for patient ID ' . $patientId . ': ' . $e->getMessage());
            return ['success' => false, 'error' => $e instanceof \RuntimeException ? $e->getMessage() : 'Your profile could not be saved. Please try again.'];
        }
    }

    public function updatePatient(int $patientId, array $data, ?array $file = null, ?array $accountUpdate = null): array
    {
        $db = null;
        $uploadedPhotoPath = null;
        $newPhotoPath = null;
        try {
            $patient = $this->patientsModel->findById($patientId);
            if (!$patient) {
                return ['success' => false, 'error' => 'Patient record not found.'];
            }
            $firstName = trim((string) ($data['first_name'] ?? ''));
            $middleName = trim((string) ($data['middle_name'] ?? ''));
            $lastName = trim((string) ($data['last_name'] ?? ''));
            $birthDate = trim((string) ($data['birth_date'] ?? ''));
            $sex = trim((string) ($data['sex'] ?? ''));
            $address = trim((string) ($data['address'] ?? ''));
            $contactNumber = trim((string) ($data['contact_number'] ?? ''));

            if ($firstName === '' || $lastName === '' || $birthDate === '' || $sex === '') {
                return ['success' => false, 'error' => 'First name, last name, birth date, and sex are required.'];
            }

            if ($contactNumber !== '' && strlen((string) preg_replace('/\D+/', '', $contactNumber)) !== 11) {
                return ['success' => false, 'error' => 'Patient contact number must contain exactly 11 digits.'];
            }

            $birthDateValue = $this->parseBirthDate($birthDate);
            if ($birthDateValue === null) {
                return ['success' => false, 'error' => 'Please provide a valid birth date.'];
            }

            if ($birthDateValue > new \DateTimeImmutable('today')) {
                return ['success' => false, 'error' => 'Birth date cannot be in the future.'];
            }

            if (!in_array($sex, ['Male', 'Female'], true)) {
                return ['success' => false, 'error' => 'Please select a valid sex.'];
            }

            $patientEnums = [
                'blood_type' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'],
            ];
            foreach ($patientEnums as $field => $allowedValues) {
                if (isset($data[$field]) && !in_array(trim((string) $data[$field]), $allowedValues, true)) {
                    return ['success' => false, 'error' => 'Please select a valid ' . str_replace('_', ' ', $field) . '.'];
                }
            }

            $guardianId = (int) ($patient['guardian_id'] ?? 0);
            $guardianUpdate = null;
            if ($guardianId > 0 && isset($data['guardian_first_name'])) {
                $gFirst = trim((string) ($data['guardian_first_name'] ?? ''));
                $gMiddle = trim((string) ($data['guardian_middle_name'] ?? ''));
                $gLast = trim((string) ($data['guardian_last_name'] ?? ''));
                $gRel = trim((string) ($data['guardian_relationship'] ?? ''));
                $gContact = trim((string) ($data['guardian_contact_number'] ?? ''));
                $gAddress = trim((string) ($data['guardian_address'] ?? ''));

                if ($gFirst === '' || $gLast === '' || $gRel === '' || $gContact === '') {
                    return ['success' => false, 'error' => 'Guardian first name, last name, relationship, and contact number are required.'];
                }

                if ($gContact !== '' && strlen((string) preg_replace('/\D+/', '', $gContact)) !== 11) {
                    return ['success' => false, 'error' => 'Guardian contact number must contain exactly 11 digits.'];
                }

                $guardianUpdate = [
                    'first_name'     => $gFirst,
                    'middle_name'    => $gMiddle !== '' ? $gMiddle : null,
                    'last_name'      => $gLast,
                    'relationship'   => $gRel,
                    'contact_number' => $gContact,
                    'address'        => $gAddress !== '' ? $gAddress : null,
                ];

                $optionalGuardianFields = [
                    'guardian_email' => 'email',
                ];
                foreach ($optionalGuardianFields as $input => $column) {
                    if (array_key_exists($input, $data)) {
                        $value = trim((string) $data[$input]);
                        $guardianUpdate[$column] = $value === '' ? null : $value;
                    }
                }

                if (array_key_exists('guardian_email', $data)) {
                    $guardianEmail = trim((string) $data['guardian_email']);
                    if ($guardianEmail !== '' && filter_var($guardianEmail, FILTER_VALIDATE_EMAIL) === false) {
                        return ['success' => false, 'error' => 'Please provide a valid guardian email address.'];
                    }
                }
            }

            $updateData = [
                'first_name'     => $firstName,
                'middle_name'    => $middleName !== '' ? $middleName : null,
                'last_name'      => $lastName,
                'birth_date'     => $birthDate,
                'sex'            => $sex,
                'address'        => $address !== '' ? $address : null,
                'contact_number' => $contactNumber !== '' ? $contactNumber : null,
            ];

            $optionalPatientFields = [
                'birth_time', 'blood_type', 'philhealth_no',
            ];
            foreach ($optionalPatientFields as $field) {
                if (!array_key_exists($field, $data)) {
                    continue;
                }
                $value = trim((string) $data[$field]);
                $updateData[$field] = $value === '' ? null : $value;
            }

            $accountData = [];
            $userId = (int) ($patient['user_id'] ?? 0);
            if ($accountUpdate !== null && array_key_exists('username', $accountUpdate)) {
                $username = trim((string) $accountUpdate['username']);
                if ($userId <= 0) {
                    throw new \RuntimeException('The patient portal account could not be found.');
                }
                if (strlen($username) < 3 || strlen($username) > 50) {
                    throw new \RuntimeException('Username must be between 3 and 50 characters.');
                }
                if ($this->usersModel->usernameExists($username, $userId)) {
                    throw new \RuntimeException('Username already exists. Please choose a different username.');
                }
                $accountData['username'] = $username;
            }
            $newPassword = (string) ($accountUpdate['new_password'] ?? '');
            if ($newPassword !== '') {
                if ($userId <= 0) {
                    throw new \RuntimeException('The patient portal account could not be found.');
                }
                if (strlen($newPassword) < 6) {
                    throw new \RuntimeException('Password must be at least 6 characters long.');
                }
                $accountData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }

            $uploadedPhotoPath = $this->handlePhotoUpload($file);
            if ($uploadedPhotoPath !== null) {
                $newPhotoPath = str_starts_with(basename($uploadedPhotoPath), 'temp_')
                    ? $this->renamePhotoWithPatientId($uploadedPhotoPath, $patientId)
                    : $uploadedPhotoPath;
                $updateData['photo'] = $newPhotoPath;
            }

            $db = \PediaCare\Database\DatabaseConnection::getConnection();
            $db->beginTransaction();
            if ($guardianUpdate !== null) {
                if (!$this->guardiansModel->update($guardianId, $guardianUpdate)) {
                    throw new \RuntimeException('Guardian details could not be saved.');
                }
            }
            if (!$this->patientsModel->update($patientId, $updateData)) {
                throw new \RuntimeException('Patient details could not be saved.');
            }
            if ($accountData !== [] && !$this->usersModel->update($userId, $accountData)) {
                throw new \RuntimeException('Portal account details could not be saved.');
            }
            $db->commit();

            $oldPhoto = (string) ($patient['photo'] ?? '');
            if ($newPhotoPath !== null && $oldPhoto !== '' && $oldPhoto !== $newPhotoPath) {
                $oldFullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $oldPhoto);
                if (is_file($oldFullPath) && !@unlink($oldFullPath)) {
                    error_log('Could not remove replaced patient photo for patient ID ' . $patientId);
                }
            }
            return ['success' => true];
        } catch (\Throwable $e) {
            if ($db instanceof \PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            foreach (array_unique(array_filter([$uploadedPhotoPath, $newPhotoPath])) as $path) {
                $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $path);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function removePatient(int $patientId): array
    {
        try {
            if ($patientId <= 0) {
                return ['success' => false, 'error' => 'A valid patient must be selected.'];
            }

            $references = $this->patientsModel->countReferences($patientId);
            if ($references > 0) {
                return [
                    'success' => false,
                    'error'   => 'Cannot delete patient with existing appointments or clinic records. Please check related records first.',
                ];
            }

            $success = $this->patientsModel->delete($patientId);
            return ['success' => $success];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function countTotalPatients(): int
    {
        try {
            return $this->patientsModel->countTotal();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getRecentPatients(int $limit = 5): array
    {
        try {
            return $this->patientsModel->getRecent($limit);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getDemographicAgeBrackets(): array
    {
        try {
            return $this->patientsModel->getAgeBrackets();
        } catch (\Throwable $e) {
            return [
                'Infants (0-1 yr)'     => 0,
                'Toddlers (1-3 yrs)'   => 0,
                'Preschool (4-5 yrs)'  => 0,
                'School Age (6-12 yrs)'=> 0,
                'Adolescents (13+ yrs)' => 0,
            ];
        }
    }

    public function getAllPatientOptions(): array
    {
        try {
            return $this->patientsModel->getAllPatientsOption();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function ensurePhotoColumn(): void
    {
        $this->patientsModel->ensurePhotoColumn();
    }

    public function getHistory(int $patientId): array
    {
        try {
            return $this->patientsModel->getFullHistory($patientId);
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

    public function getFullHistory(int $patientId): array
    {
        return $this->getHistory($patientId);
    }

    public function registerSelfPatient(array $data, ?array $file = null): array
    {
        $photoPath = null;
        $finalPhotoPath = null;
        $db = null;
        $registrationCommitted = false;
        try {
            $username = trim((string) ($data['username'] ?? ''));
            $password = (string) ($data['password'] ?? '');
            $passwordConfirm = (string) ($data['password_confirm'] ?? '');
            $firstName = trim((string) ($data['first_name'] ?? ''));
            $middleName = trim((string) ($data['middle_name'] ?? ''));
            $lastName = trim((string) ($data['last_name'] ?? ''));
            $birthDate = trim((string) ($data['birth_date'] ?? ''));
            $sex = trim((string) ($data['sex'] ?? ''));
            $address = trim((string) ($data['address'] ?? ''));
            $contactNumber = trim((string) ($data['contact_number'] ?? ''));

            $guardianFirstName = trim((string) ($data['guardian_first_name'] ?? ''));
            $guardianMiddleName = trim((string) ($data['guardian_middle_name'] ?? ''));
            $guardianLastName = trim((string) ($data['guardian_last_name'] ?? ''));
            $relationship = trim((string) ($data['relationship'] ?? ''));
            $guardianContact = trim((string) ($data['guardian_contact'] ?? ''));
            $guardianEmail = trim((string) ($data['guardian_email'] ?? ''));
            $guardianAddress = trim((string) ($data['guardian_address'] ?? ''));

            if (
                $username === '' || strlen($username) < 3
                || strlen($password) < 6 || $password !== $passwordConfirm
                || $firstName === '' || $lastName === '' || $birthDate === '' || $sex === ''
                || $address === ''
                || $guardianFirstName === '' || $guardianLastName === '' || $relationship === '' || $guardianContact === ''
            ) {
                return ['success' => false, 'error' => 'Please complete all required fields. Passwords must match and be at least 6 characters.'];
            }

            if (strlen($username) > 50) {
                return ['success' => false, 'error' => 'Username must not exceed 50 characters.'];
            }

            $birthDateValue = $this->parseBirthDate($birthDate);
            if ($birthDateValue === null) {
                return ['success' => false, 'error' => 'Please provide a valid birth date.'];
            }

            if ($birthDateValue > new \DateTimeImmutable('today')) {
                return ['success' => false, 'error' => 'Birth date cannot be in the future.'];
            }

            if (!in_array($sex, ['Male', 'Female'], true)) {
                return ['success' => false, 'error' => 'Please select a valid sex (Male or Female).'];
            }

            $patientEnums = [
                'blood_type' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'],
            ];
            foreach ($patientEnums as $field => $allowedValues) {
                if (isset($data[$field]) && !in_array(trim((string) $data[$field]), $allowedValues, true)) {
                    return ['success' => false, 'error' => 'Please select a valid ' . str_replace('_', ' ', $field) . '.'];
                }
            }

            $birthTime = trim((string) ($data['birth_time'] ?? ''));
            if ($birthTime !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $birthTime)) {
                return ['success' => false, 'error' => 'Please provide a valid birth time.'];
            }
            foreach ([
                'contact_number' => 'Patient contact number',
                'guardian_contact' => 'Guardian contact number',
            ] as $field => $label) {
                $phone = trim((string) ($data[$field] ?? ''));
                if ($phone !== '' && strlen((string) preg_replace('/\D+/', '', $phone)) !== 11) {
                    return ['success' => false, 'error' => $label . ' must contain exactly 11 digits.'];
                }
            }

            $guardianEmail = trim((string) ($data['guardian_email'] ?? ''));
            if ($guardianEmail !== '' && !filter_var($guardianEmail, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'error' => 'Please provide a valid guardian email address.'];
            }

            $usersModel = new \PediaCare\Models\UsersModel();
            if ($usersModel->findByUsername($username)) {
                return ['success' => false, 'error' => 'That username is already taken.'];
            }

            if ($file && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                $photoPath = $this->handlePhotoUpload($file);
            }
            if ($photoPath === null) {
                return ['success' => false, 'error' => 'Patient photo is required. Please upload a clear photo.'];
            }

            $db = \PediaCare\Database\DatabaseConnection::getConnection();
            $db->beginTransaction();

            $guardianInput = [
                'guardian_first_name'              => $guardianFirstName,
                'guardian_middle_name'            => $guardianMiddleName,
                'guardian_last_name'               => $guardianLastName,
                'guardian_relationship'            => $relationship,
                'guardian_contact_number'          => $guardianContact,
                'guardian_email'                   => $guardianEmail,
                'guardian_address'                 => $guardianAddress !== '' ? $guardianAddress : null,
            ];
            $guardianId = $this->resolveGuardian($guardianInput);

            if ($this->patientsModel->isDuplicate($firstName, $lastName, $birthDate, $guardianId)) {
                throw new \RuntimeException('A patient with the same name, birth date, and guardian already exists.');
            }

            $userId = $usersModel->create([
                'username'   => $username,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'role'       => 'Patient',
                'status'     => 'Active',
            ]);

            $patientId = $this->patientsModel->create([
                'first_name'              => $firstName,
                'middle_name'             => $middleName !== '' ? $middleName : null,
                'last_name'               => $lastName,
                'birth_date'              => $birthDate,
                'birth_time'              => !empty($data['birth_time']) ? trim((string) $data['birth_time']) : null,
                'sex'                     => $sex,
                'blood_type'              => !empty($data['blood_type']) ? trim((string) $data['blood_type']) : 'Unknown',
                'address'                 => $address !== '' ? $address : null,
                'contact_number'          => $contactNumber !== '' ? $contactNumber : null,
                'philhealth_no'           => !empty($data['philhealth_no']) ? trim((string) $data['philhealth_no']) : null,
                'guardian_id'             => $guardianId,
                'user_id'                 => $userId,
                'photo'                   => $photoPath,
            ]);

            if ($photoPath !== null && str_starts_with(basename($photoPath), 'temp_')) {
                $finalPhotoPath = $this->renamePhotoWithPatientId($photoPath, $patientId);
                if (!$this->patientsModel->update($patientId, ['photo' => $finalPhotoPath])) {
                    throw new \RuntimeException('Patient photo could not be saved.');
                }
                $photoPath = $finalPhotoPath;
            }

            $db->commit();
            $registrationCommitted = true;

            \PediaCare\Core\Session::start();
            \PediaCare\Core\Session::regenerate();
            \PediaCare\Core\Csrf::rotate();

            $_SESSION['user_id']       = $userId;
            $_SESSION['username']      = $username;
            $_SESSION['user_role']     = 'Patient';
            $_SESSION['patient_id']    = $patientId;
            $_SESSION['guardian_id']   = $guardianId;
            $_SESSION['last_activity'] = time();

            return [
                'success'    => true,
                'patient_id' => $patientId,
                'guardian_id'=> $guardianId,
                'user_id'    => $userId,
                'redirect'   => Router::url('/patient/my_portal?registered=1'),
            ];
        } catch (\Throwable $e) {
            if ($db instanceof \PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            if (!$registrationCommitted) {
                foreach (array_unique(array_filter([$photoPath, $finalPhotoPath])) as $uploadedPath) {
                    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                        . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $uploadedPath);
                    if (is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                }
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function parseBirthDate(string $birthDate): ?\DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            !$date
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $birthDate
        ) {
            return null;
        }

        return $date;
    }

    public function searchPatients(string $query): array
    {
        try {
            return $this->patientsModel->searchByName($query, 10);
        } catch (\Throwable $e) {
            error_log('Failed to search patients: ' . $e->getMessage());
            return [];
        }
    }

    public function searchPatientsWithFilters(string $query, array $filters): array
    {
        try {
            return $this->patientsModel->searchByMultipleFields($query, $filters, 10);
        } catch (\Throwable $e) {
            error_log('Failed to search patients with filters: ' . $e->getMessage());
            return [];
        }
    }

    public function getSexCounts(?int $pediatricianId = null): array
    {
        try {
            return $this->patientsModel->getSexCounts($pediatricianId);
        } catch (\Throwable $e) {
            error_log('Failed to get sex counts: ' . $e->getMessage());
            return ['male' => 0, 'female' => 0];
        }
    }

}
