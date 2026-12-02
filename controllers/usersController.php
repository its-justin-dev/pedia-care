<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Services\UsersService;
use PediaCare\Core\Csrf;
use PediaCare\Core\Session;
use InvalidArgumentException;
use RuntimeException;

$usersService = UsersService::class;

class UsersController
{
    private UsersService $usersService;

    public function __construct(?UsersService $usersService = null)
    {
        $usersServiceClass = UsersService::class;
        $this->usersService = $usersService ?? new $usersServiceClass();
    }

    public function index(?string $role = null, ?string $status = null): array
    {
        try {
            return $this->usersService->getAllUsers($role, $status);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getAuthenticatedUsers(array $params = []): array
    {
        try {
            $userId   = (int) Session::get('user_id', 0);
            $userRole = (string) Session::get('user_role', '');

            if ($userId <= 0) {
                return ['success' => false, 'error' => 'Authentication required.', 'code' => 401];
            }

            $search     = trim((string) ($params['search'] ?? ''));
            $filterRole = trim((string) ($params['role'] ?? ''));

            if ($filterRole !== '' && !in_array($filterRole, ['Patient', 'Pediatrician', 'Staff', 'Administrator'], true)) {
                $filterRole = '';
            }

            if ($userRole !== 'Administrator') {
                return ['success' => false, 'error' => 'Unauthorized access. Valid role required.', 'code' => 403];
            }

            $records    = $this->usersService->getUsersForTable($search, $filterRole);
            $totalCount = $this->usersService->getTotalUserAccountCount();

            $filteredCount    = count($records);
            $formattedRecords = $this->usersService->formatUsersForApi($records);

            return [
                'success' => true,
                'data' => [
                    'records' => $formattedRecords,
                    'meta' => [
                        'total_count'    => $totalCount,
                        'filtered_count' => $filteredCount,
                        'filters'        => ['search' => $search, 'role' => $filterRole],
                    ],
                ],
            ];

        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 400];
        } catch (RuntimeException $e) {
            error_log('UsersController error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Unable to load users. Please try again.', 'code' => 500];
        } catch (\Throwable $e) {
            error_log('UsersController unexpected error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'An unexpected error occurred.', 'code' => 500];
        }
    }

    public function store(array $input): array
    {
        try {
            return $this->usersService->registerUser($input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function login(array $postData): array
    {
        $token = $postData['csrf_token'] ?? null;
        if (!Csrf::isValid($token)) {
            return [
                'success' => false,
                'error'   => 'Security token invalid or expired. Please refresh the page and try again.'
            ];
        }

        $username = (string) ($postData['username'] ?? '');
        $password = (string) ($postData['password'] ?? '');

        return $this->usersService->authenticate($username, $password);
    }

    public function checkUserCount(): int
    {
        return $this->usersService->userCount();
    }

    public function logout(): void
    {
        $this->usersService->logout();
    }

    public function isAuthenticated(): bool
    {
        return $this->usersService->isLoggedIn();
    }

    public function getHomeUrl(string $role): string
    {
        return $this->usersService->homeFor($role);
    }

    public function update(int $userId, array $input): array
    {
        try {
            return $this->usersService->updateUser($userId, $input);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function validateUsernameChange(int $userId, string $username): array
    {
        try {
            return $this->usersService->validateUsernameChange($userId, $username);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Username could not be validated. Please try again.'];
        }
    }

    public function updateUsername(int $userId, string $username): array
    {
        try {
            return $this->usersService->updateUsername($userId, $username);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Username could not be updated. Please try again.'];
        }
    }

    public function toggleStatus(int $userId): array
    {
        try {
            return $this->usersService->toggleStatus($userId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function resetPassword(int $userId, string $newPassword): array
    {
        try {
            return $this->usersService->resetPassword($userId, $newPassword);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function destroy(int $userId): array
    {
        try {
            return $this->usersService->deleteUser($userId);
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getDetails(int $userId): array
    {
        try {
            return $this->usersService->getUserDetails($userId);
        } catch (\Throwable $e) {
            error_log('UsersController getDetails error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to load user details.'];
        }
    }
}
