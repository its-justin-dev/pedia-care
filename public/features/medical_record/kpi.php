<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role   = $role ?? 'staff';
$apiUrl = Router::url('/api/pediatrician/medical-records');
?>
<section class="kpi-ui" aria-label="Medical Records KPI Summary" id="medrecKpiSection">
    <article class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label" id="medrecKpiPatientLabel">
                <?= $role === 'pediatrician' ? 'Handled Patients' : ($role === 'patient' ? 'Patient Profile' : 'Total Patients') ?>
            </span>
            <span class="kpi-element-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
        </div>
        <div class="kpi-element-number" id="medrecKpiPatients">—</div>
        <div class="kpi-element-sub">Registered patient records</div>
    </article>

    <article class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Clinical Encounters</span>
            <span class="kpi-element-icon"><i class="bi bi-file-earmark-medical-fill" aria-hidden="true"></i></span>
        </div>
        <div class="kpi-element-number" id="medrecKpiEncounters">—</div>
        <div class="kpi-element-sub">Visit records on file</div>
    </article>

    <article class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Completed Visits</span>
            <span class="kpi-element-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
        </div>
        <div class="kpi-element-number" id="medrecKpiCompleted">—</div>
        <div class="kpi-element-sub">Finished doctor check-ups</div>
    </article>

    <article class="kpi-element">
        <div class="kpi-element-top">
            <span class="kpi-element-label">Prescriptions Issued</span>
            <span class="kpi-element-icon"><i class="bi bi-capsule" aria-hidden="true"></i></span>
        </div>
        <div class="kpi-element-number" id="medrecKpiPrescriptions">—</div>
        <div class="kpi-element-sub">Active prescriptions</div>
    </article>
</section>

<script>
    window.MEDREC_API_URL = <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>;
</script>
