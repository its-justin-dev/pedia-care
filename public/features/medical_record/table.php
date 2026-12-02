<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'pediatrician';

if (!in_array($role, ['pediatrician', 'patient', 'staff', 'Receptionist', 'Administrator'], true)) {
    return;
}

$apiUrl = Router::url('/api/pediatrician/medical-records');
?>
<section class="usr-table-panel table-ui medrec-page" aria-label="Patient Medical Records">

    <div class="usr-filter-toolbar medrec-filters" id="medrecFilterForm">
        <div class="pat-appt-search-row">
            <label class="usr-search-box" style="flex:1 1 auto; max-width:none; min-width:0;">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input
                    type="search"
                    class="usr-search-input"
                    placeholder="Search something..."
                    aria-label="Search patient medical records"
                    id="medrecSearchInput"
                    autocomplete="off"
                >
            </label>

            <a class="medrec-filter-reset" href="#" id="medrecFilterReset" hidden role="button" aria-label="Clear all filters">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                <span>Clear filters</span>
            </a>
        </div>

        <div class="pat-appt-count-row">
            <p class="medrec-result-count" aria-live="polite" id="medrecResultCount">Loading...</p>
        </div>
    </div>

    <div class="medrec-scroll-hint" id="medrecScrollHint" hidden>
        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
        <span>Scroll horizontally to view all columns</span>
    </div>

    <div class="usr-table-responsive" role="region" aria-label="Patient medical records table" tabindex="0" id="medrecTableWrapper">
        <table class="usr-table medrec-table" id="medrecTable">
            <thead>
                <tr>
                    <th rowspan="3" class="medrec-rowspan-heading">Patient</th>
                    <th rowspan="3" class="medrec-rowspan-heading medrec-group-start">Age</th>
                    <th rowspan="3" class="medrec-rowspan-heading medrec-group-start">Sex</th>
                    <th colspan="3" class="medrec-group-heading medrec-group-start">Visit Summary</th>
                    <th colspan="2" class="medrec-group-heading medrec-group-start">Latest Vitals</th>
                    <th rowspan="3" class="medrec-rowspan-heading" style="text-align:right;">Actions</th>
                </tr>
                <tr class="medrec-subheadings">
                    <th class="medrec-group-start" rowspan="2">Total</th>
                    <th colspan="2" class="medrec-group-heading" style="background:#f8fafc; color:#64748b; border-bottom-color:#cbd5e1;">Last Visit</th>
                    <th class="medrec-group-start" rowspan="2">Weight</th>
                    <th class="medrec-group-end" rowspan="2">Height</th>
                </tr>
                <tr class="medrec-subheadings">
                    <th class="medrec-group-start">Date</th>
                    <th class="medrec-group-end">Service</th>
                </tr>
            </thead>
            <tbody id="medrecTableBody">
                <tr>
                    <td colspan="9" class="medrec-empty">
                        <i class="bi bi-hourglass-split medrec-loading-spin medrec-empty-icon"></i>
                        <strong class="medrec-empty-title">Loading medical records...</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<script>
    window.MEDREC_API_URL = <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>;
</script>
