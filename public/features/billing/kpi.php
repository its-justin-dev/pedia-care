<?php
$kpiRole = $role ?? 'staff';
$kpiPediatricianId = $pediatricianId ?? 0;
$metrics = require __DIR__ . '/kpiMetrics.php';
?>
<section class="kpi-ui" aria-label="Billing summary">
    <?php foreach ($metrics as $metric): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="kpi-element-icon"><i class="bi <?= htmlspecialchars($metric['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
            </div>
            <div class="kpi-element-number" id="<?= htmlspecialchars($metric['id'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="kpi-element-sub" id="<?= htmlspecialchars($metric['id'] . 'Sub', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($metric['sub'], ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>
