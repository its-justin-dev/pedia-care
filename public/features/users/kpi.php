<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'administrator';

$userCounts = $userCounts ?? [
    'Patient'       => 0,
    'Pediatrician'  => 0,
    'Staff'         => 0,
    'Administrator' => 0,
];

$userKpis = [
    ['label' => 'Patients',       'key' => 'Patient',       'icon' => 'bi-people-fill',      'sub' => 'Registered patient accounts'],
    ['label' => 'Pediatricians',  'key' => 'Pediatrician',  'icon' => 'bi-stethoscope',      'sub' => 'Licensed doctors on staff'],
    ['label' => 'Staff',          'key' => 'Staff',         'icon' => 'bi-person-workspace', 'sub' => 'Clinic personnel accounts'],
    ['label' => 'Administrators', 'key' => 'Administrator', 'icon' => 'bi-person-gear',      'sub' => 'System administrator accounts'],
];
?>
<section class="kpi-ui" aria-label="User counts by role" id="usersKpiSection">
    <?php foreach ($userKpis as $kpi): ?>
        <article class="kpi-element">
            <div class="kpi-element-top">
                <span class="kpi-element-label"><?= htmlspecialchars($kpi['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="kpi-element-icon"><i class="bi <?= htmlspecialchars($kpi['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
            </div>
            <div class="kpi-element-number" id="usersKpi<?= htmlspecialchars($kpi['key'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) ($userCounts[$kpi['key']] ?? 0) ?></div>
            <div class="kpi-element-sub"><?= htmlspecialchars($kpi['sub'], ENT_QUOTES, 'UTF-8') ?></div>
        </article>
    <?php endforeach; ?>
</section>
