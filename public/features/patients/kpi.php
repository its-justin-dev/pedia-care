<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role   = $role ?? 'staff';
$apiUrl = Router::url('/api/patients');
?>
<section class="kpi-ui" aria-label="Patients Gender Distribution KPI" id="patientsKpiSection">
    <article class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Total Patients</span>
            <span class="kpi-element-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
        </div>
        <div class="kpi-element-number" id="patientsKpiTotal">—</div>
        <div class="kpi-element-sub">Overall patient count</div>
    </article>

    <article class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Male</span>
            <span class="kpi-element-icon"><i class="bi bi-male-fill" aria-hidden="true"></i></span>
        </div>
        <div class="kpi-element-number" id="patientsKpiMale">—</div>
        <div class="kpi-element-sub">Male patients</div>
    </article>

    <article class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Female</span>
            <span class="kpi-element-icon"><i class="bi bi-female-fill" aria-hidden="true"></i></span>
        </div>
        <div class="kpi-element-number" id="patientsKpiFemale">—</div>
        <div class="kpi-element-sub">Female patients</div>
    </article>
</section>

<script>
    window.PATIENTS_API_URL = <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>;
</script>