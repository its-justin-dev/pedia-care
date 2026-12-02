<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$modalId      = htmlspecialchars((string)($modalId ?? 'modal'), ENT_QUOTES);
$modalTitle   = htmlspecialchars((string)($modalTitle ?? ''), ENT_QUOTES);
$modalIcon    = htmlspecialchars((string)($modalIcon ?? ''), ENT_QUOTES);
$modalContent = (string)($modalContent ?? '');
$modalFooter  = (string)($modalFooter ?? '');
$modalSize    = htmlspecialchars((string)($modalSize ?? 'md'), ENT_QUOTES); // sm, md, lg, xl
?>
<div class="pc-modal-overlay" id="<?= $modalId ?>-overlay" aria-hidden="true"></div>
<div class="pc-modal-container" id="<?= $modalId ?>-container" aria-hidden="true">
    <div class="pc-modal pc-modal-<?= $modalSize ?>" id="<?= $modalId ?>" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?= $modalTitle ?>" tabindex="-1">
        <header class="pc-modal-header">
            <h2 class="pc-modal-title">
                <?php if ($modalIcon !== ''): ?><i class="bi <?= $modalIcon ?>"></i><?php endif; ?>
                <span class="pc-modal-title-text"><?= $modalTitle ?></span>
            </h2>
            <button type="button" class="pc-modal-close" data-modal-close aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </header>
        <div class="pc-modal-content">
            <?= $modalContent ?>
        </div>
        <?php if ($modalFooter !== ''): ?>
            <footer class="pc-modal-footer"><?= $modalFooter ?></footer>
        <?php endif; ?>
    </div>
</div>
