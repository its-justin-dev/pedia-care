<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<div class="reg-stepper" id="regStepper">
    <div class="reg-stepper-item active" data-step="1">
        <div class="reg-step-badge">1</div>
        <div class="reg-step-text">
            <span class="reg-step-num">Phase 1</span>
            <span class="reg-step-name">Account</span>
        </div>
    </div>
    <div class="reg-stepper-line" id="stepLine1"></div>
    <div class="reg-stepper-item" data-step="2">
        <div class="reg-step-badge">2</div>
        <div class="reg-step-text">
            <span class="reg-step-num">Phase 2</span>
            <span class="reg-step-name">Patient</span>
        </div>
    </div>
    <div class="reg-stepper-line" id="stepLine2"></div>
    <div class="reg-stepper-item" data-step="3">
        <div class="reg-step-badge">3</div>
        <div class="reg-step-text">
            <span class="reg-step-num">Phase 3</span>
            <span class="reg-step-name">Guardian</span>
        </div>
    </div>
    <div class="reg-stepper-line" id="stepLine3"></div>
    <div class="reg-stepper-item" data-step="4">
        <div class="reg-step-badge">4</div>
        <div class="reg-step-text">
            <span class="reg-step-num">Phase 4</span>
            <span class="reg-step-name">Review</span>
        </div>
    </div>
</div>
