<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'administrator';
?>
<div class="usr-page-header pediatrician-appointment-page-header" style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
    <div style="flex:1; min-width:240px;">
        <h1 class="usr-header-title">Users</h1>
        <p class="usr-header-desc">Manage clinic user accounts, roles, and access permissions.</p>
    </div>
    <button type="button" class="usr-btn-primary" id="addUserBtn"
        onclick="if (typeof openDrawer === 'function') openDrawer('addUserDrawer')">
        <i class="bi bi-person-plus-fill" aria-hidden="true"></i> Add User
    </button>
</div>
