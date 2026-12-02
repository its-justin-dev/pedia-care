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
            <h1 class="usr-header-title">Medical Records</h1>
            <p class="usr-header-desc">View your child's complete medical history, health summaries, and clinical encounter notes.</p>
        </div>
    </div>
<?php elseif ($role === 'pediatrician'): ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Medical Records</h1>
            <p class="usr-header-desc">Access patient health profiles, longitudinal growth metrics, consultation history, and clinical documentation.</p>
        </div>
    </div>
<?php else:  ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Medical Records</h1>
            <p class="usr-header-desc">Browse patient registry records, manage health profiles, and review clinical chart archives.</p>
        </div>
    </div>
<?php endif; ?>
