<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Navigation;

ComponentAccessMiddleware::handle(__DIR__);

$appConfig  = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$appName    = $appConfig['app']['short_name'] ?? '';
$clinicName = $appConfig['clinic']['name'] ?? '';
$clinicPhone = $appConfig['clinic']['phone'] ?? '';

$landingNav = Navigation::landingPage();
$brand      = $landingNav['brand'];
$navLinks   = $landingNav['links'];
$navActions = $landingNav['actions'];
?>

<header class="main-navbar">
    <div class="navbar-container">
        <a href="<?= htmlspecialchars($brand['path']) ?>" class="navbar-brand">
            <span class="brand-icon">
                <i class="bi <?= htmlspecialchars($brand['icon']) ?>"></i>
            </span>
            <div class="brand-text">
                <span class="brand-title"><?= htmlspecialchars($appName) ?></span>
                <span class="brand-subtitle"><?= htmlspecialchars($brand['subtitle']) ?></span>
            </div>
        </a>

        <nav class="navbar-links">
            <?php foreach ($navLinks as $navItem): ?>
                <a href="<?= htmlspecialchars($navItem['path']) ?>" class="nav-link"><?= htmlspecialchars($navItem['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="navbar-actions">
            <?php if (isset($navActions['signin'])): ?>
                <a href="<?= htmlspecialchars($navActions['signin']['path']) ?>" class="btn <?= htmlspecialchars($navActions['signin']['class']) ?> btn-desktop-only">
                    <i class="bi <?= htmlspecialchars($navActions['signin']['icon']) ?>"></i>
                    <span><?= htmlspecialchars($navActions['signin']['label']) ?></span>
                </a>
            <?php endif; ?>

            <?php if (isset($navActions['booking'])): ?>
                <a href="<?= htmlspecialchars($navActions['booking']['path']) ?>" class="btn <?= htmlspecialchars($navActions['booking']['class']) ?>">
                    <i class="bi <?= htmlspecialchars($navActions['booking']['icon']) ?>"></i>
                    <span><?= htmlspecialchars($navActions['booking']['label']) ?></span>
                </a>
            <?php endif; ?>

            <button type="button" class="mobile-toggle" id="mobileNavToggle" aria-label="Toggle Navigation Menu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-nav-overlay" id="mobileNavOverlay"></div>
<div class="mobile-nav-drawer" id="mobileNavDrawer" aria-hidden="true">
    <div class="mobile-drawer-links">
        <?php foreach ($navLinks as $navItem): ?>
            <a href="<?= htmlspecialchars($navItem['path']) ?>" class="mobile-drawer-link">
                <span><?= htmlspecialchars($navItem['label']) ?></span>
                <i class="bi bi-chevron-right"></i>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="mobile-drawer-actions">
        <?php if (isset($navActions['booking'])): ?>
            <a href="<?= htmlspecialchars($navActions['booking']['path']) ?>" class="btn btn-primary">
                <i class="bi <?= htmlspecialchars($navActions['booking']['icon']) ?>"></i>
                <span><?= htmlspecialchars($navActions['booking']['label']) ?></span>
            </a>
        <?php endif; ?>

        <?php if (isset($navActions['signin'])): ?>
            <a href="<?= htmlspecialchars($navActions['signin']['path']) ?>" class="btn btn-outline">
                <i class="bi <?= htmlspecialchars($navActions['signin']['icon']) ?>"></i>
                <span><?= htmlspecialchars($navActions['signin']['label']) ?></span>
            </a>
        <?php endif; ?>
    </div>

    <div class="mobile-drawer-info">
        <span><i class="bi bi-telephone-fill" style="color:#0284c7; margin-right:4px;"></i> <?= htmlspecialchars($clinicPhone) ?></span>
        <span><i class="bi bi-clock-fill" style="color:#0284c7; margin-right:4px;"></i> Mon - Sat Clinic</span>
    </div>
</div>

<?php require __DIR__ . '/app_config_script.php'; ?>
<?php if (!defined('PEDIA_GLOBAL_JS_LOADED')): define('PEDIA_GLOBAL_JS_LOADED', true); ?>
<script src="<?= \PediaCare\Core\Router::url('/public/scripts/global.js?v=20261020-uiux29') ?>"></script>
<?php endif; ?>
