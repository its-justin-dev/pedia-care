<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Middleware\RoleMiddleware;
use PediaCare\Core\Session;
use PediaCare\Core\Navigation;

ComponentAccessMiddleware::handle(__DIR__);

RoleMiddleware::guardCurrentRequest();

Session::start();

$appConfig   = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$appName     = $appConfig['app']['short_name'] ?? '';
$clinicTitle = $appConfig['clinic']['name'] ?? '';

$username   = (string) Session::get('username', 'Staff');
$userRole   = (string) Session::get('user_role', 'Administrator');
$userAvatar = strtoupper(substr($username, 0, 1) ?: 'U');

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$currentUri  = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$navItems    = Navigation::menu($userRole);
$profilePath = match ($userRole) {
    'Patient' => '/patient/profile',
    'Pediatrician' => '/pediatrician/profile',
    'Administrator' => '/admin/profile',
    'Receptionist' => '/receptionist/profile',
    default => '/staff/profile',
};
?>

<header class="sidebar-mobile-topbar">
    <div class="sidebar-mobile-brand">
        <div class="sidebar-mobile-brand-icon">
            <i class="bi bi-hospital"></i>
        </div>
        <span class="sidebar-mobile-brand-title"><?= htmlspecialchars($appName) ?></span>
    </div>
    <div class="sidebar-mobile-actions">
        <button type="button" class="sidebar-mobile-hamburger" id="sidebarMobileToggle" aria-label="Open Navigation Menu">
            <i class="bi bi-list"></i>
        </button>
    </div>
</header>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand-wrapper">
        <div class="sidebar-brand-logo">
            <i class="bi bi-hospital"></i>
        </div>
        <div class="sidebar-brand-text">
            <span class="sidebar-brand-name"><?= htmlspecialchars($appName) ?></span>
            <span class="sidebar-brand-sub"><?= htmlspecialchars($clinicTitle) ?></span>
        </div>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close Navigation Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-user-card">
        <div class="sidebar-user-header">
            <div class="sidebar-user-avatar">
                <?= htmlspecialchars($userAvatar) ?>
            </div>
            <div class="sidebar-user-meta">
                <div class="sidebar-user-name" title="<?= htmlspecialchars($username) ?>"><?= htmlspecialchars($username) ?></div>
                <span class="sidebar-user-role-badge"><?= htmlspecialchars($userRole) ?></span>
            </div>
        </div>
        <div class="sidebar-user-links">
            <a href="<?= \PediaCare\Core\Router::url($profilePath . '#edit') ?>" class="sidebar-user-link">
                <i class="bi bi-shield-lock"></i> Change Password
            </a>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <?php
                $iconClass = $item['icon'] ?? 'bi-arrow-right-short';
                $itemPath = parse_url($item['path'] ?? '', PHP_URL_PATH) ?? '';
                $cleanCurrent = rtrim($currentUri, '/');
                $cleanTarget = rtrim($itemPath, '/');
                $isActive = ($cleanCurrent === $cleanTarget) || (str_ends_with($cleanCurrent, $cleanTarget));
            ?>
            <a href="<?= htmlspecialchars($item['path']) ?>" class="<?= $isActive ? 'active' : '' ?>">
                <i class="bi <?= htmlspecialchars($iconClass) ?> sidebar-icon"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <a href="<?= \PediaCare\Core\Router::url('/signin?logout=1') ?>" id="sidebarLogoutBtn" class="sidebar-logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            <span>Sign Out</span>
        </a>
    </div>
</aside>

<?php require __DIR__ . '/app_config_script.php'; ?>
<?php if (!defined('PEDIA_GLOBAL_JS_LOADED')): define('PEDIA_GLOBAL_JS_LOADED', true); ?>
<script>window.PC_SESSION_SCOPE = <?= json_encode($userRole . ':' . (int) Session::get('user_id', 0)) ?>;</script>
<script src="<?= \PediaCare\Core\Router::url('/public/scripts/pageStateManager.js?v=20261019-scoped1') ?>"></script>
<script src="<?= \PediaCare\Core\Router::url('/public/scripts/components/fieldDraft.js?v=20261020-paymodal1') ?>"></script>
<script src="<?= \PediaCare\Core\Router::url('/public/scripts/drawerStateManager.js?v=20261020-paymodal1') ?>"></script>
<script src="<?= \PediaCare\Core\Router::url('/public/scripts/global.js?v=20261020-uiux29') ?>"></script>
<?php endif; ?>
