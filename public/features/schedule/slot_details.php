<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$showAddSlotBtn = $showAddSlotBtn ?? true;
$showPediatricianSelector = $showPediatricianSelector ?? false;
$initialTitle = $initialTitle ?? 'Select a Date';
$initialSubtitle = $initialSubtitle ?? 'Choose a date from the calendar above to view and manage time slots.';
?>
<div id="pcScheduleSlotDetails" class="bk-section">
    <div class="bk-section-head" style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
        <div>
            <span class="bk-section-badge">Slots</span>
            <h3 id="pcScheduleSelectedDate" class="bk-section-title"><?= htmlspecialchars($initialTitle) ?></h3>
            <p id="pcScheduleSelectedSummary" class="bk-section-sub"><?= htmlspecialchars($initialSubtitle) ?></p>
        </div>
        <?php if ($showAddSlotBtn): ?>
        <button type="button" class="bk-add-slot-btn" id="addSlotBtn" hidden style="flex: 0 0 auto; padding: 6px 12px; border-radius: 8px; border: none; background: var(--primary, #0284c7); color: #fff; font-weight: 600; cursor: pointer;">
            <i class="bi bi-plus-circle"></i> Add Slot
        </button>
        <?php endif; ?>
    </div>

    <?php if ($showPediatricianSelector): ?>
    <div style="display: flex; justify-content: center; margin: 20px 0 8px;">
        <div style="width: 100%; max-width: 400px;">
            <label for="pediatricianSelector" style="display: block; margin-bottom: 6px; font-weight: 600; color: #475569; text-align: center; font-size: 14px;">
                <i class="bi bi-person-badge"></i> Select Pediatrician
            </label>
            <select id="pediatricianSelector" class="reg-select" style="width: 100%; padding: 10px 14px; border: 2px solid #cbd5e1; border-radius: 8px; font-size: 15px; font-weight: 500; cursor: pointer; text-align: center;">
                <option value="">-- Select a Pediatrician --</option>
            </select>
        </div>
    </div>
    <?php endif; ?>

    <div id="bkTimeCalendar" class="bk-ampm-wrap" hidden>
        <div id="bkColAm" class="bk-ampm-col" hidden>
            <div class="bk-ampm-title">
                <span><i class="bi bi-sun-fill"></i> Morning</span>
                <span id="bkCountAm" class="bk-ampm-badge"></span>
            </div>
            <div id="bkGridAm" class="bk-ampm-grid"></div>
        </div>
        <div id="bkColPm" class="bk-ampm-col" hidden>
            <div class="bk-ampm-title">
                <span><i class="bi bi-cloud-sun-fill"></i> Afternoon</span>
                <span id="bkCountPm" class="bk-ampm-badge"></span>
            </div>
            <div id="bkGridPm" class="bk-ampm-grid"></div>
        </div>
    </div>
</div>
