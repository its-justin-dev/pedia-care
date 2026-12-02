<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Csrf;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);
?>

<div class="pc-modal-overlay" id="cancelApptModal-overlay"></div>
<div class="pc-modal-container" id="cancelApptModal-container" onclick="if (event.target === this) closeCancelModal()">
<div class="pc-modal pc-modal-sm" id="cancelApptModal" role="dialog" aria-modal="true" aria-labelledby="cancelApptModalTitle" aria-hidden="true">
    <div class="pc-modal-header">
        <h2 class="pc-modal-title" id="cancelApptModalTitle">
            <i class="bi bi-x-circle-fill" style="color:#ef4444;"></i>
            Cancel Appointment
        </h2>
        <button type="button" class="pc-modal-close" onclick="closeCancelModal()" aria-label="Close">&times;</button>
    </div>
    <form method="POST" action="<?= Router::url('/patient/appointments') ?>" id="cancelApptForm" style="display:flex; flex-direction:column; min-height:0; flex:1 1 auto;">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="cancel_appointment">
        <input type="hidden" name="appointment_id" id="cancelApptId" value="0">
        <div class="pc-modal-content">
            <p style="font-size:var(--fs-small); color:var(--text-muted); margin-bottom:16px;">
                You are about to cancel appointment <strong id="cancelApptLabel">No. APT-00000</strong> scheduled for <strong id="cancelApptDateLabel">—</strong>.
                This will reopen the time slot so others can book it.
            </p>
            <label for="cancelReason" style="display:block; font-size:var(--fs-small); font-weight:700; color:var(--text-main); margin-bottom:8px;">
                Reason for cancellation (optional)
            </label>
            <textarea name="reason" id="cancelReason" rows="3"
                style="width:100%; padding:10px 12px; font-size:var(--fs-small); font-family:inherit; border:1px solid var(--border-color); border-radius:var(--radius-sm); resize:vertical; outline:none;"
                placeholder="e.g., child is feeling better, rescheduling..."></textarea>
        </div>
        <div class="pc-modal-footer">
            <button type="button" class="usr-btn-secondary" onclick="closeCancelModal()">Keep Appointment</button>
            <button type="submit" class="usr-btn-danger" id="cancelApptSubmit">
                <i class="bi bi-x-circle"></i> Yes, Cancel It
            </button>
        </div>
    </form>
</div>
</div>
