<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Csrf;

ComponentAccessMiddleware::handle(__DIR__);
?>
<form method="POST" action="" autocomplete="on" id="signinForm">
    <?= Csrf::field() ?>

    <div class="form-group">
        <label for="username" class="form-label">Username</label>
        <div class="input-group">
            <i class="bi bi-person input-icon"></i>
            <input
                type="text"
                id="username"
                name="username"
                class="form-control"
                placeholder="Enter your username"
                required
                autofocus
            >
        </div>
    </div>

    <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <div class="input-group input-group-password">
            <i class="bi bi-key input-icon"></i>
            <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                placeholder="Enter your password"
                required
            >
            <button type="button" class="password-toggle-btn" id="passwordToggleBtn" aria-label="Toggle password visibility">
                <i class="bi bi-eye" id="toggleIcon"></i>
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-signin" id="signinSubmitBtn">
        <i class="bi bi-box-arrow-in-right"></i>
        <span>Sign In</span>
    </button>
</form>
