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
            <h1 class="usr-header-title">Billing & Statements</h1>
            <p class="usr-header-desc">View your consultation invoices, official receipts, and payment transaction history.</p>
        </div>
    </div>
<?php elseif ($role === 'pediatrician'): ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Billing & Invoices</h1>
            <p class="usr-header-desc">Review professional fees, consultation invoices, and patient settlement statuses.</p>
        </div>
    </div>
    <?php require __DIR__ . '/kpi.php'; ?>
    <?php require __DIR__ . '/table.php'; ?>
<?php else:  ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Billing & Cashier Desk</h1>
            <p class="usr-header-desc">Manage patient invoices, collect payments, process settlements, and issue official receipts.</p>
        </div>
    </div>
    <?php require __DIR__ . '/kpi.php'; ?>
    <?php require __DIR__ . '/table.php'; ?>
<?php endif; ?>
