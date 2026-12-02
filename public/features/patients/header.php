<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient'):
?>
    <div class="usr-page-header" style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Patients</h1>
            <p class="usr-header-desc">View patient registry and records.</p>
        </div>
    </div>
<?php elseif ($role === 'pediatrician'): ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Patients</h1>
            <p class="usr-header-desc">Access patient registry and manage patient records.</p>
        </div>
    </div>
<?php else:  ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Patients</h1>
            <p class="usr-header-desc">Browse patient registry and manage health profiles.</p>
        </div>
    </div>
<?php endif; ?>