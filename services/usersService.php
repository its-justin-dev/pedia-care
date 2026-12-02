<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\UsersModel;
use PediaCare\Core\Session;
use PediaCare\Core\Csrf;
use PediaCare\Core\Router;
use InvalidArgumentException;

$usersModel = UsersModel::class;

class UsersService
{
    private UsersModel $usersModel;

    public function __construct(?UsersModel $usersModel = null)
    {
        $usersModelClass = UsersModel::class;
        $this->usersModel = $usersModel ?? new $usersModelClass();
    }

    public function getAllUsers(?string $role = null, ?string $status = null): array
    {
        try {
            return $this->usersModel->getAll($role, $status);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getUsersForTable(string $search = '', string $filterRole = ''): array
    {
        if ($filterRole !== '' && !in_array($filterRole, ['Patient', 'Pediatrician', 'Staff', 'Administrator'], true)) {
            throw new InvalidArgumentException('Invalid role filter value.');
        }
        return $this->usersModel->getAllForTable($search, $filterRole);
    }

    public function getTotalUserAccountCount(): int
    {
        return $this->usersModel->getTotalUserCount();
    }

    public function formatUsersForApi(array $records): array
    {
        $normalize = static function ($value): ?string {
            return ($value === null || $value === '') ? null : (string) $value;
        };

        $formatted = [];
        foreach ($records as $record) {
            $formatted[] = [
                'user_id'        => (int) ($record['user_id'] ?? 0),
                'username'       => (string) ($record['username'] ?? ''),
                'role'           => (string) ($record['role'] ?? ''),
                'status'         => (string) ($record['status'] ?? ''),
                'first_name'     => $normalize($record['first_name'] ?? null),
                'middle_name'    => $normalize($record['middle_name'] ?? null),
                'last_name'      => $normalize($record['last_name'] ?? null),
                'contact_number' => $normalize($record['contact_number'] ?? null),
                'patient_id'     => (int) ($record['patient_id'] ?? 0),
            ];
        }
        return $formatted;
    }

    public function getUser(int $userId): ?array
    {
        try {
            return $this->usersModel->findById($userId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getUserDetails(int $userId): array
    {
        try {
            $user = $this->usersModel->findById($userId);
            if (!$user) {
                return ['success' => false, 'error' => 'User not found.'];
            }

            $role = (string) ($user['role'] ?? '');

            if (in_array($role, ['Staff', 'Receptionist', 'Pediatrician', 'Administrator'], true)) {
                $firstName = (string) ($user['pediatrician_first_name'] ?? $user['staff_first_name'] ?? $user['admin_first_name'] ?? $user['first_name'] ?? '');
                $lastName = (string) ($user['pediatrician_last_name'] ?? $user['staff_last_name'] ?? $user['admin_last_name'] ?? $user['last_name'] ?? '');
                $middleName = (string) ($user['pediatrician_middle_name'] ?? $user['middle_name'] ?? '');
            } else {
                $firstName = (string) ($user['first_name'] ?? '');
                $lastName = (string) ($user['last_name'] ?? '');
                $middleName = (string) ($user['middle_name'] ?? '');
            }

            $details = [
                'user_id' => (int) $user['user_id'],
                'username' => (string) ($user['username'] ?? ''),
                'role' => $role,
                'status' => (string) ($user['status'] ?? ''),
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'suffix' => (string) ($user['suffix'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'contact_number' => (string) ($user['contact_number'] ?? ''),
                'created_at' => (string) ($user['created_at'] ?? ''),
            ];

            try {
                if ($role === 'Pediatrician') {
                    $pediatrician = $this->usersModel->getPediatricianProfile($userId);
                    if ($pediatrician) {
                        $details['first_name'] = (string) ($pediatrician['first_name'] ?? $details['first_name']);
                        $details['middle_name'] = (string) ($pediatrician['middle_name'] ?? $details['middle_name']);
                        $details['last_name'] = (string) ($pediatrician['last_name'] ?? $details['last_name']);
                        $details['suffix'] = (string) ($pediatrician['suffix'] ?? $details['suffix']);
                        $details['email'] = (string) ($pediatrician['email'] ?? $details['email']);
                        $details['contact_number'] = (string) ($pediatrician['contact_number'] ?? $details['contact_number']);
                        $details['pediatrician_id'] = (int) ($pediatrician['pediatrician_id'] ?? 0);
                        $details['doctor_code'] = (string) ($pediatrician['doctor_code'] ?? '');
                        $details['pediatrician_first_name'] = (string) ($pediatrician['first_name'] ?? '');
                        $details['pediatrician_middle_name'] = (string) ($pediatrician['middle_name'] ?? '');
                        $details['pediatrician_last_name'] = (string) ($pediatrician['last_name'] ?? '');
                        $details['pediatrician_suffix'] = (string) ($pediatrician['suffix'] ?? '');
                        $details['pediatrician_sex'] = (string) ($pediatrician['sex'] ?? '');
                        $details['pediatrician_date_of_birth'] = (string) ($pediatrician['date_of_birth'] ?? '');
                        $details['pediatrician_contact_number'] = (string) ($pediatrician['contact_number'] ?? '');
                        $details['pediatrician_email'] = (string) ($pediatrician['email'] ?? '');
                        $details['license_number'] = (string) ($pediatrician['prc_license_number'] ?? '');
                        $details['prc_license_number'] = (string) ($pediatrician['prc_license_number'] ?? '');
                        $details['prc_license_expiry'] = (string) ($pediatrician['prc_license_expiry'] ?? '');
                        $details['ptr_number'] = (string) ($pediatrician['ptr_number'] ?? '');
                        $details['philhealth_accreditation_no'] = (string) ($pediatrician['philhealth_accreditation_no'] ?? '');
                        $details['specialization'] = (string) ($pediatrician['specialty'] ?? '');
                        $details['specialty'] = (string) ($pediatrician['specialty'] ?? '');
                        $details['subspecialty'] = (string) ($pediatrician['subspecialty'] ?? '');
                        $details['clinic_address'] = (string) ($pediatrician['clinic_address'] ?? '');
                        $details['hospital_affiliation'] = (string) ($pediatrician['hospital_affiliation'] ?? '');
                        $details['education'] = (string) ($pediatrician['education'] ?? '');
                        $details['board_certifications'] = (string) ($pediatrician['board_certifications'] ?? '');
                        $details['years_experience'] = $pediatrician['years_experience'] !== null && $pediatrician['years_experience'] !== ''
                            ? (int) $pediatrician['years_experience']
                            : null;
                        $details['consultation_fee'] = (float) ($pediatrician['consultation_fee'] ?? 0);
                        $details['biography'] = (string) ($pediatrician['biography'] ?? '');
                        $details['pediatrician_status'] = (string) ($pediatrician['status'] ?? '');
                        $details['pediatrician_created_at'] = (string) ($pediatrician['created_at'] ?? '');
                    }
                } elseif ($role === 'Staff' || $role === 'Receptionist') {
                    $staff = $this->usersModel->getStaffProfile($userId);
                    if ($staff) {
                        $details['staff_id'] = (int) ($staff['staff_id'] ?? 0);
                        $details['staff_code'] = (string) ($staff['staff_code'] ?? '');
                        $details['staff_first_name'] = (string) ($staff['first_name'] ?? '');
                        $details['staff_middle_name'] = (string) ($staff['middle_name'] ?? '');
                        $details['staff_last_name'] = (string) ($staff['last_name'] ?? '');
                        $details['staff_suffix'] = (string) ($staff['suffix'] ?? '');
                        $details['staff_contact_number'] = (string) ($staff['contact_number'] ?? '');
                        $details['staff_email'] = (string) ($staff['email'] ?? '');
                        $details['job_title'] = (string) ($staff['job_title'] ?? '');
                        $details['staff_status'] = (string) ($staff['status'] ?? '');
                        $details['staff_created_at'] = (string) ($staff['created_at'] ?? '');
                    }
                } elseif ($role === 'Administrator') {
                    $admin = $this->usersModel->getAdministratorProfile($userId);
                    if ($admin) {
                        $details['administrator_id'] = (int) ($admin['administrator_id'] ?? 0);
                        $details['admin_code'] = (string) ($admin['admin_code'] ?? '');
                        $details['admin_first_name'] = (string) ($admin['first_name'] ?? '');
                        $details['admin_middle_name'] = (string) ($admin['middle_name'] ?? '');
                        $details['admin_last_name'] = (string) ($admin['last_name'] ?? '');
                        $details['admin_suffix'] = (string) ($admin['suffix'] ?? '');
                        $details['admin_contact_number'] = (string) ($admin['contact_number'] ?? '');
                        $details['admin_email'] = (string) ($admin['email'] ?? '');
                        $details['admin_status'] = (string) ($admin['status'] ?? '');
                        $details['admin_created_at'] = (string) ($admin['created_at'] ?? '');
                    }
                }
            } catch (\Throwable $e) {
                error_log('Failed to fetch role-specific profile for user ' . $userId . ': ' . $e->getMessage());
            }

            return ['success' => true, 'user' => $details];
        } catch (\Throwable $e) {
            error_log('getUserDetails error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to load user details.'];
        }
    }

    public function userCount(): int
    {
        try {
            return count($this->usersModel->getAll());
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function countActiveUsers(): int
    {
        try {
            return $this->usersModel->countActive();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function registerUser(array $data): array
    {
        try {
            $username = trim($data['username'] ?? '');
            $password = $data['password'] ?? '';
            $role = $data['role'] ?? '';

            if ($username === '' || $password === '' || $role === '') {
                return ['success' => false, 'error' => 'Username, password, and role are required.'];
            }

            if (!in_array($role, ['Administrator', 'Staff', 'Receptionist', 'Pediatrician'], true)) {
                return ['success' => false, 'error' => 'Select a supported staff account role.'];
            }

            if (strlen($username) < 3 || strlen($username) > 50) {
                return ['success' => false, 'error' => 'Username must be between 3 and 50 characters.'];
            }

            if (strlen($password) < 6) {
                return ['success' => false, 'error' => 'Password must be at least 6 characters.'];
            }

            $status = $data['status'] ?? 'Active';
            if (!in_array($status, ['Active', 'Inactive'], true)) {
                return ['success' => false, 'error' => 'Select a valid account status.'];
            }

            if ($this->usersModel->findByUsername($username)) {
                return ['success' => false, 'error' => 'Username is already taken.'];
            }

            $userId = $this->usersModel->create([
                'username'   => $username,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'role'       => $role,
                'status'     => $status,
            ]);

            return ['success' => true, 'user_id' => $userId];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Registration error: ' . $e->getMessage()];
        }
    }

    public function authenticate(string $username, string $password): array
    {
        $username = trim($username);
        $password = (string) $password;

        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'error'   => 'Please enter username and password.'
            ];
        }

        try {
            $user = $this->usersModel->findByUsername($username);

            if (!$user || !password_verify($password, (string) ($user['password'] ?? ''))) {
                return [
                    'success' => false,
                    'error'   => 'Invalid username or password. Please try again.'
                ];
            }

            if (($user['status'] ?? '') !== 'Active') {
                return [
                    'success' => false,
                    'error'   => 'This account is inactive. Please contact the administrator.'
                ];
            }

            $role = (string) ($user['role'] ?? '');
            if (!in_array($role, ['Administrator', 'Staff', 'Receptionist', 'Pediatrician', 'Patient'], true)) {
                return [
                    'success' => false,
                    'error'   => 'This account role does not have portal access. Please contact the administrator.'
                ];
            }

            $patientId = isset($user['patient_id']) && $user['patient_id'] !== null
                ? (int) $user['patient_id']
                : 0;
            if (($role === 'Patient') !== ($patientId > 0)) {
                return [
                    'success' => false,
                    'error'   => 'This account is not linked to a valid patient record. Please contact the clinic.'
                ];
            }

            Session::start();
            Session::regenerate();
            Csrf::rotate();

            $_SESSION['user_id']       = (int) $user['user_id'];
            $_SESSION['username']      = (string) $user['username'];
            $_SESSION['user_role']     = $role;
            $_SESSION['patient_id']    = $patientId > 0 ? $patientId : null;
            $_SESSION['last_activity'] = time();

            $redirectUrl = $this->homeFor((string) ($user['role'] ?? ''));

            return [
                'success'  => true,
                'user'     => $user,
                'redirect' => $redirectUrl
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => 'Authentication error: ' . $e->getMessage()
            ];
        }
    }

    public function homeFor(string $role): string
    {
        if ($role === 'Patient') {
            return Router::url('/patient/dashboard');
        }
        if ($role === 'Pediatrician') {
            return Router::url('/pediatrician/dashboard');
        }
        if ($role === 'Administrator') {
            return Router::url('/admin/dashboard');
        }
        if ($role === 'Staff' || $role === 'Receptionist') {
            return Router::url('/staff/dashboard');
        }
        return Router::url('/welcome');
    }

    public function isLoggedIn(): bool
    {
        Session::start();
        return isset($_SESSION['user_id'], $_SESSION['username']);
    }

    public function currentUser(): ?array
    {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        return $this->usersModel->findById($userId);
    }

    public function logout(): void
    {
        Session::destroy();
    }

    public function updateUser(int $userId, array $data): array
    {
        try {
            $user = $this->usersModel->findById($userId);
            if (!$user) {
                return ['success' => false, 'error' => 'User not found.'];
            }

            $currentAuthId = (int) Session::get('user_id', 0);
            $username = isset($data['username']) ? trim((string) $data['username']) : (string) $user['username'];
            $role = isset($data['role']) ? trim((string) $data['role']) : (string) $user['role'];
            $status = isset($data['status']) ? trim((string) $data['status']) : (string) $user['status'];

            if ($username === '' || $role === '') {
                return ['success' => false, 'error' => 'Username and role are required.'];
            }

            if (strlen($username) < 3 || strlen($username) > 50) {
                return ['success' => false, 'error' => 'Username must be between 3 and 50 characters.'];
            }

            if (!in_array($role, ['Administrator', 'Staff', 'Receptionist', 'Pediatrician', 'Patient'], true)) {
                return ['success' => false, 'error' => 'Select a supported account role.'];
            }

            if (!in_array($status, ['Active', 'Inactive'], true)) {
                return ['success' => false, 'error' => 'Select a valid account status.'];
            }

            if ($role === 'Patient' && empty($user['patient_id'])) {
                return ['success' => false, 'error' => 'Patient accounts must be created through Patient Registration.'];
            }

            if ($role !== 'Patient' && !empty($user['patient_id'])) {
                return ['success' => false, 'error' => 'A patient account role cannot be changed to a staff role here.'];
            }

            if (
                ($user['role'] ?? '') === 'Pediatrician'
                && $role !== 'Pediatrician'
                && $this->usersModel->hasDoctorProfile($userId)
            ) {
                return ['success' => false, 'error' => 'Remove or reassign this pediatrician profile before changing the account role.'];
            }

            if (
                in_array($user['role'] ?? '', ['Staff', 'Receptionist'], true)
                && !in_array($role, ['Staff', 'Receptionist'], true)
                && $this->usersModel->hasStaffProfile($userId)
            ) {
                return ['success' => false, 'error' => 'Remove or reassign this staff profile before changing the account role.'];
            }

            if ($userId === $currentAuthId && $status !== 'Active') {
                return ['success' => false, 'error' => 'You cannot deactivate your own account.'];
            }

            if ($role !== 'Administrator' && $this->usersModel->activeAdminCount($userId) === 0) {
                return ['success' => false, 'error' => 'This is the last active Administrator account. Create or activate another Administrator first.'];
            }

            if ($this->usersModel->usernameExists($username, $userId)) {
                return ['success' => false, 'error' => 'Username already exists. Please choose a different username.'];
            }

            $updateData = [
                'username' => $username,
                'role'     => $role,
                'status'   => $status,
            ];

            if (!empty($data['password'])) {
                if (strlen((string) $data['password']) < 6) {
                    return ['success' => false, 'error' => 'Password must be at least 6 characters long.'];
                }
                $updateData['password'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
            }

            $this->usersModel->update($userId, $updateData);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Update user error: ' . $e->getMessage()];
        }
    }

    public function validateUsernameChange(int $userId, string $username): array
    {
        try {
            if ($userId <= 0 || !$this->usersModel->findById($userId)) {
                return ['success' => false, 'error' => 'User not found.'];
            }

            $username = trim($username);
            if (strlen($username) < 3 || strlen($username) > 50) {
                return ['success' => false, 'error' => 'Username must be between 3 and 50 characters.'];
            }

            if ($this->usersModel->usernameExists($username, $userId)) {
                return ['success' => false, 'error' => 'Username already exists. Please choose a different username.'];
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Username could not be validated: ' . $e->getMessage()];
        }
    }

    public function updateUsername(int $userId, string $username): array
    {
        try {
            $validation = $this->validateUsernameChange($userId, $username);
            if (empty($validation['success'])) {
                return $validation;
            }

            $username = trim($username);
            if (!$this->usersModel->update($userId, ['username' => $username])) {
                return ['success' => false, 'error' => 'Username could not be saved. Please try again.'];
            }

            if ((int) Session::get('user_id', 0) === $userId) {
                Session::set('username', $username);
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Username update error: ' . $e->getMessage()];
        }
    }

    public function resetPassword(int $userId, string $newPassword): array
    {
        try {
            if ($userId <= 0 || trim($newPassword) === '') {
                return ['success' => false, 'error' => 'User ID and new password are required.'];
            }

            if (strlen($newPassword) < 6) {
                return ['success' => false, 'error' => 'Password must be at least 6 characters long.'];
            }

            $user = $this->usersModel->findById($userId);
            if (!$user) {
                return ['success' => false, 'error' => 'User not found.'];
            }

            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $this->usersModel->updatePassword($userId, $newHash);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Reset password error: ' . $e->getMessage()];
        }
    }

    public function toggleStatus(int $userId): array
    {
        try {
            $user = $this->usersModel->findById($userId);
            if (!$user) {
                return ['success' => false, 'error' => 'User not found.'];
            }

            $currentAuthId = (int) Session::get('user_id', 0);
            if ($userId === $currentAuthId && $user['status'] === 'Active') {
                return ['success' => false, 'error' => 'You cannot deactivate your own account.'];
            }

            $newStatus = ($user['status'] === 'Active') ? 'Inactive' : 'Active';
            if ($newStatus === 'Inactive' && $user['role'] === 'Administrator' && $this->usersModel->activeAdminCount($userId) === 0) {
                return ['success' => false, 'error' => 'This is the last active Administrator account.'];
            }

            $this->usersModel->updateStatus($userId, $newStatus);
            return ['success' => true, 'status' => $newStatus];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Toggle status error: ' . $e->getMessage()];
        }
    }

    public function deleteUser(int $userId): array
    {
        try {
            $currentAuthId = (int) Session::get('user_id', 0);
            if ($userId === $currentAuthId) {
                return ['success' => false, 'error' => 'You cannot delete your own account.'];
            }

            if ($this->usersModel->activeAdminCount($userId) === 0) {
                return ['success' => false, 'error' => 'This is the last active Administrator account. Create or activate another Administrator first.'];
            }

            if ($this->usersModel->checkReferencesCount($userId) > 0) {
                return ['success' => false, 'error' => 'Cannot delete a user account that is already referenced by check-ups or appointment history.'];
            }

            if ($this->usersModel->hasDoctorProfile($userId)) {
                return ['success' => false, 'error' => 'Delete the linked pediatrician profile before deleting this account.'];
            }

            if ($this->usersModel->hasStaffProfile($userId)) {
                return ['success' => false, 'error' => 'Delete the linked staff profile before deleting this account.'];
            }

            $success = $this->usersModel->delete($userId);
            return ['success' => $success];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Delete user error: ' . $e->getMessage()];
        }
    }
}
