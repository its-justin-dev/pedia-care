<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>

<div class="usr-page-header">
    <div style="flex:1; min-width:240px;">
        <h1 class="usr-header-title">Live Queue</h1>
        <p class="usr-header-desc">View your queue status and follow your place for today's visit.</p>
    </div>
    <div class="pat-appt-header-actions">
        <a class="usr-btn-primary" href="#patCurrentQueueCard">
            <i class="bi bi-person-lines-fill"></i>
            <span>My Queue</span>
        </a>
    </div>
</div>
