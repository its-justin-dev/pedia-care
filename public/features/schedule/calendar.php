<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';
?>
<div class="bk-calendar-stage" id="pcScheduleCalendarStage">
    <div id="bkCalendar"></div>
    <div class="bk-legend" aria-label="Calendar legend">
        <span class="bk-legend-item"><i class="bk-dot bk-dot--open"></i>Open</span>
        <span class="bk-legend-item"><i class="bk-dot bk-dot--limited"></i>Limited</span>
        <span class="bk-legend-item"><i class="bk-dot bk-dot--full"></i>Fully booked</span>
    </div>
</div>
