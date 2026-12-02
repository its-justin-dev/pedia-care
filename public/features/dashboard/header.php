<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient'):
?>
<div class="usr-page-header dashboard-page-header">
    <div>
        <h1 class="usr-header-title">Patient Dashboard</h1>
        <p class="usr-header-desc">An overview of your child's care, upcoming visits, and health activity.</p>
    </div>
</div>
<?php elseif ($role === 'pediatrician'): ?>
<div class="usr-page-header dashboard-page-header">
    <div>
        <h1 class="usr-header-title">Care Dashboard</h1>
        <p class="usr-header-desc">A live overview of your appointments, patient queue, and pediatric care activity.</p>
    </div>
</div>
<?php elseif ($role === 'staff'): ?>
<div class="usr-page-header dashboard-page-header">
    <div>
        <h1 class="usr-header-title">Clinic Operations</h1>
        <p class="usr-header-desc">A live overview of clinic appointments, active patient queue, and operational metrics.</p>
    </div>
</div>
<?php elseif ($role === 'administrator'): ?>
<div class="usr-page-header dashboard-page-header">
    <div>
        <h1 class="usr-header-title">Clinic Administration</h1>
        <p class="usr-header-desc">A live overview of clinic appointments, active patient queue, and administrative metrics.</p>
    </div>
</div>
<?php endif; ?>
