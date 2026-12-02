<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<div class="auth-header">
    <div class="auth-icon-badge">
        <i class="bi bi-shield-lock-fill"></i>
    </div>
    <h1 class="auth-title">Welcome Back</h1>
    <p class="auth-subtitle">Sign in to access your clinical dashboard &amp; patient records</p>
</div>
