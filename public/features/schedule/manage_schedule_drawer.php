<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<div class="pc-drawer-overlay" id="manageCalendarDrawer-overlay" aria-hidden="true"></div>
<aside
    class="pc-drawer"
    id="manageCalendarDrawer"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="manageCalendarDrawerTitle"
    tabindex="-1"
    data-persist-on-refresh="true"
>
    <header class="pc-drawer-header">
        <h2 class="pc-drawer-title" id="manageCalendarDrawerTitle">
            <i class="bi bi-calendar-event" aria-hidden="true"></i>
            <span>Manage Schedule</span>
        </h2>
        <button type="button" class="pc-drawer-close" id="closeManageCalendarDrawer" data-drawer-close aria-label="Close schedule drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>

    <div class="bk-body pc-drawer-content" id="manageCalendarDrawerContent">
        <div class="bk-body">
            <form id="manageCalendarForm" style="display: flex; flex-direction: column; gap: 18px;">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="csrf_token" id="manageCalendarCsrfToken">
            <input type="hidden" name="calendar_date" id="manageCalendarDate">

            <div class="usr-form-group">
                <label class="usr-form-label">
                    Selected Date
                </label>
                <div style="padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-weight: 600; color: #475569;">
                    <i class="bi bi-calendar-check"></i>
                    <span id="displayManageCalendarDate">No date selected</span>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px 12px;">
                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageIsOpen">
                        Clinic Status <span class="usr-req">(required)</span>
                    </label>
                    <select name="is_open" id="manageIsOpen" class="reg-select" required>
                        <option value="1" selected>Open</option>
                        <option value="0">Closed</option>
                    </select>
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageAvailabilityStatus">
                        Availability Status
                    </label>
                    <select name="availability_status" id="manageAvailabilityStatus" class="reg-select">
                        <option value="Full Day" selected>Full Day</option>
                        <option value="Morning Only">Morning Only</option>
                        <option value="Afternoon Only">Afternoon Only</option>
                        <option value="Custom">Custom Hours</option>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px 12px;">
                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageOpeningTime">
                        Opening Time
                    </label>
                    <input type="time" name="opening_time" id="manageOpeningTime" class="reg-input" value="08:00">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageClosingTime">
                        Closing Time
                    </label>
                    <input type="time" name="closing_time" id="manageClosingTime" class="reg-input" value="17:00">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px 12px;">
                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageBreakStartTime">
                        Break Start Time
                    </label>
                    <input type="time" name="break_start_time" id="manageBreakStartTime" class="reg-input" value="12:00">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageBreakEndTime">
                        Break End Time
                    </label>
                    <input type="time" name="break_end_time" id="manageBreakEndTime" class="reg-input" value="13:00">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px 12px;">
                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageSlotDuration">
                        Slot Duration (minutes)
                    </label>
                    <input type="number" name="slot_duration_mins" id="manageSlotDuration" class="reg-input" value="30" min="10" max="120">
                </div>

                <div class="usr-form-group">
                    <label class="usr-form-label" for="manageMaxAppointments">
                        Max Appointments per Slot
                    </label>
                    <input type="number" name="max_appointments" id="manageMaxAppointments" class="reg-input" value="1" min="1" max="10">
                </div>
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="manageHolidayTitle">
                    Holiday Title (if closed for holiday)
                </label>
                <input type="text" name="holiday_title" id="manageHolidayTitle" class="reg-input" placeholder="e.g., Christmas Day, New Year Holiday">
            </div>

            <div class="usr-form-group">
                <label class="usr-form-label" for="manageNotes">
                    Notes
                </label>
                <textarea name="notes" id="manageNotes" class="reg-textarea" rows="3" placeholder="Any additional notes for this date..."></textarea>
            </div>
        </form>
        </div>
    </div>

    <footer class="invoice-drawer-footer">
        <div class="invoice-actions">
            <button type="submit" form="manageCalendarForm" class="usr-btn-primary" id="manageCalendarSubmitBtn">
                <i class="bi bi-save" aria-hidden="true"></i>
                <span>Save Schedule</span>
            </button>
        </div>
        <button type="button" class="usr-btn-secondary" id="manageCalendarDrawerFooterCloseBtn" aria-label="Close manage schedule drawer">Close</button>
    </footer>
</aside>
