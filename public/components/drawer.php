<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$drawerId      = htmlspecialchars((string)($drawerId ?? 'drawer'), ENT_QUOTES);
$drawerTitle   = htmlspecialchars((string)($drawerTitle ?? ''), ENT_QUOTES);
$drawerIcon    = htmlspecialchars((string)($drawerIcon ?? ''), ENT_QUOTES);
$drawerContent = (string)($drawerContent ?? '');
$drawerFooter  = (string)($drawerFooter ?? '');
?>
<div class="pc-drawer-overlay" id="<?= $drawerId ?>-overlay"></div>
<aside class="pc-drawer" id="<?= $drawerId ?>" data-persist-on-refresh="true" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1" aria-label="<?= $drawerTitle ?>">
    <header class="pc-drawer-header">
        <h2 class="pc-drawer-title">
            <?php if ($drawerIcon !== ''): ?><i class="bi <?= $drawerIcon ?>"></i><?php endif; ?>
            <?= $drawerTitle ?>
        </h2>
        <button type="button" class="pc-drawer-close" data-drawer-close aria-label="Close drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>
    <div class="pc-drawer-content">
        <?= $drawerContent ?>
    </div>
    <?php if ($drawerFooter !== ''): ?>
        <footer class="pc-drawer-footer invoice-drawer-footer"><?= $drawerFooter ?></footer>
    <?php endif; ?>
</aside>
