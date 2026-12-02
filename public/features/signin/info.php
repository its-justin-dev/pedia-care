<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$userCount = $userCount ?? 0;
?>
<div class="auth-footer-help">
    <?php if ($userCount === 0): ?>
        <div style="display:flex; align-items:center; gap:6px; color:#0284c7; font-weight:700; margin-bottom:4px;">
            <i class="bi bi-info-circle-fill"></i> First-Time System Setup
        </div>
        No user accounts exist in the clinic system yet.<br>
        <a href="<?= \PediaCare\Core\Router::url('/signin') ?>" class="auth-link">Create initial administrator account &rarr;</a>
    <?php else: ?>
        <div style="display:flex; align-items:center; gap:6px; color:#475569; font-weight:700; margin-bottom:4px;">
            <i class="bi bi-lock-fill"></i> Staff Access
        </div>
        Need clinic credentials? Contact a system administrator to initialize your staff account under <strong>Users &amp; Staff</strong>.
    <?php endif; ?>
</div>

<div class="patient-register-banner">
    Patient seeking an appointment? <a href="<?= \PediaCare\Core\Router::url('/register') ?>" class="auth-link">Register online</a>
</div>
