<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$doctorId = $doctorId ?? 0;
$showPediatricianSelect = $showPediatricianSelect ?? false;
$role = $role ?? 'staff';
?>
<div class="pc-drawer-overlay" id="addSlotDrawer-overlay" aria-hidden="true"></div>
<aside
    class="pc-drawer"
    id="addSlotDrawer"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="addSlotDrawerTitle"
    tabindex="-1"
    data-persist-on-refresh="true"
>
    <header class="pc-drawer-header">
        <h2 class="pc-drawer-title" id="addSlotDrawerTitle">
            <i class="bi bi-clock" aria-hidden="true"></i>
            <span>Add Time Slot</span>
        </h2>
        <button type="button" class="pc-drawer-close" id="closeAddSlotDrawer" data-drawer-close aria-label="Close add slot drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>

    <div class="bk-body pc-drawer-content" id="addSlotDrawerContent">
        <div class="bk-body">
            <form id="addSlotForm" style="display: flex; flex-direction: column; gap: 18px;">
            <input type="hidden" name="calendar_date" id="slotCalendarDate">
            <input type="hidden" name="pediatrician_id" id="slotPediatricianId" value="<?= $doctorId ?>">

            <div class="usr-form-group">
                <label class="usr-form-label">
                    Selected Date
                </label>
                <div style="padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-weight: 600; color: #475569;">
                    <i class="bi bi-calendar-check"></i>
                    <span id="displaySlotDate">No date selected</span>
                </div>
            </div>

            <?php if ($showPediatricianSelect && $role !== 'administrator'): ?>
            <div class="usr-form-group">
                <label class="usr-form-label" for="slotPediatricianSelect">
                    Pediatrician <span class="usr-req">(required)</span>
                </label>
                <select name="pediatrician_id_select" id="slotPediatricianSelect" class="reg-select" required>
                    <option value="">-- Select Pediatrician --</option>
                </select>
            </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px 12px;">
                <div class="usr-form-group">
                    <label class="usr-form-label" for="slot_start_time">
                        Start Time <span class="usr-req">(required)</span>
                    </label>
                    <input type="time" name="start_time" id="slot_start_time" class="reg-input" required>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="slot_end_time">
                        End Time <span class="usr-req">(required)</span>
                    </label>
                    <input type="time" name="end_time" id="slot_end_time" class="reg-input" required>
                </div>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="slot_status">
                    Status <span class="usr-req">(required)</span>
                </label>
                <select name="status" id="slot_status" class="reg-select" required>
                    <option value="Available" selected>Available</option>
                    <option value="Unavailable">Blocked</option>
                </select>
                <small style="display: block; margin-top: 5px; color: #64748b; font-size: calc(12px * var(--fs-scale));">
                    Set as "Available" to allow appointments, or "Blocked" to reserve this time.
                </small>
            </div>
        </form>
        </div>
    </div>

    <footer class="invoice-drawer-footer">
        <div class="invoice-actions">
            <button type="submit" form="addSlotForm" class="usr-btn-primary" id="addSlotSubmitBtn">
                <i class="bi bi-check-circle" aria-hidden="true"></i>
                <span>Add Slot</span>
            </button>
        </div>
        <button type="button" class="usr-btn-secondary" id="addSlotDrawerFooterCloseBtn" aria-label="Close add slot drawer">Close</button>
    </footer>
</aside>
