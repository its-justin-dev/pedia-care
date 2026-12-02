<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<div class="reg-header">
    <div class="reg-icon-badge">
        <i class="bi bi-person-plus-fill"></i>
    </div>
    <h1 class="reg-title">Patient Registration</h1>
    <p class="reg-subtitle">
        Create an electronic patient record &amp; portal account to schedule consultations and view clinical history
    </p>
</div>
