<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'administrator';

if (strtolower((string) $role) !== 'administrator') {
    return;
}

$apiUrl = Router::url('/api/admin/users');
$patientsApiUrl = Router::url('/api/patients');
?>
<section class="usr-table-panel table-ui medrec-page" aria-label="User Accounts">

    <div class="usr-filter-toolbar medrec-filters" id="usersFilterForm">
        <div class="pat-appt-search-row">
            <label class="usr-search-box" style="flex:1 1 auto; max-width:none; min-width:0;">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input
                    type="search"
                    class="usr-search-input"
                    placeholder="Search something..."
                    aria-label="Search user accounts"
                    id="usersSearchInput"
                    autocomplete="off"
                >
            </label>

            <select class="usr-select-filter" aria-label="Filter by role" id="usersRoleFilter">
                <option value="">All Roles</option>
                <option value="Patient">Patient</option>
                <option value="Pediatrician">Pediatrician</option>
                <option value="Staff">Staff</option>
                <option value="Administrator">Administrator</option>
            </select>

            <a class="medrec-filter-reset" href="#" id="usersFilterReset" hidden role="button" aria-label="Clear all filters">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                <span>Clear filters</span>
            </a>
        </div>

        <div class="pat-appt-count-row">
            <p class="medrec-result-count" aria-live="polite" id="usersResultCount">Loading...</p>
        </div>
    </div>

    <div class="medrec-scroll-hint" id="usersScrollHint" hidden>
        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
        <span>Scroll horizontally to view all columns</span>
    </div>

    <div class="usr-table-responsive" role="region" aria-label="User accounts table" tabindex="0" id="usersTableWrapper">
        <table class="usr-table medrec-table" id="usersTable">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Role</th>
                    <th>First Name</th>
                    <th>Middle Name</th>
                    <th>Last Name</th>
                    <th>Contact Number</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
                <tr>
                    <td colspan="7" class="medrec-empty">
                        <i class="bi bi-hourglass-split medrec-loading-spin medrec-empty-icon"></i>
                        <strong class="medrec-empty-title">Loading users...</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<script>
    window.USERS_API_URL = <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>;
    window.PATIENTS_API_URL = <?= json_encode($patientsApiUrl, JSON_UNESCAPED_SLASHES) ?>;
</script>