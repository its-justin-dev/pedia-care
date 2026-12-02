<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<main class="queue-board-screen">
    <?php require dirname(__DIR__) . '/queue/table.php'; ?>
</main>
