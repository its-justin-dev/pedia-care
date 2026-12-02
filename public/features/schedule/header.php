<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'pediatrician'):
?>
<div class="usr-page-header schedule-page-header">
    <div>
        <h1 class="usr-header-title">My Schedule</h1>
        <p class="usr-header-desc">View and manage your assigned pediatrician schedule.</p>
    </div>
</div>
<?php elseif ($role === 'staff'): ?>
<div class="usr-page-header schedule-page-header">
    <div>
        <h1 class="usr-header-title">Clinic Schedule</h1>
        <p class="usr-header-desc">View and manage the clinic appointment schedule.</p>
    </div>
</div>
<?php elseif ($role === 'administrator'): ?>
<div class="usr-page-header schedule-page-header">
    <div>
        <h1 class="usr-header-title">Clinic Schedule</h1>
        <p class="usr-header-desc">View and manage the clinic appointment schedule.</p>
    </div>
</div>
<?php else: ?>
<div class="usr-page-header schedule-page-header">
    <div>
        <h1 class="usr-header-title">Schedule</h1>
        <p class="usr-header-desc">View clinic schedule information.</p>
    </div>
</div>
<?php endif; ?>