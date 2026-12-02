<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;
use PediaCare\Core\Csrf;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if (!in_array($role, ['staff', 'Receptionist', 'Administrator', 'Pediatrician'], true)) {
    return;
}

$apiUrl = Router::url('/api/patients');

// Staff and administrators read the registry only, so the editor and the drawer it paints into are
// not rendered at all. Restore: $patientsCanEdit = true;
$patientsCanEdit = false;
?>
<section class="usr-table-panel table-ui" aria-label="Patient Registry">

    <form class="usr-filter-toolbar" id="patientsFilterForm">
        <div class="pat-appt-search-row">
            <label class="usr-search-box">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input
                    type="search"
                    class="usr-search-input"
                    placeholder="Search by name, patient ID, or guardian..."
                    aria-label="Search patients"
                    id="patientsSearchInput"
                    autocomplete="off"
                >
            </label>

            <a class="pat-appt-filter-reset" href="#" id="patientsFilterReset" hidden role="button" aria-label="Clear all filters">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                <span>Clear filters</span>
            </a>
        </div>

        <div class="pat-appt-count-row">
            <p class="pediatrician-appointment-result-count" aria-live="polite" id="patientsResultCount">Loading...</p>
        </div>
    </form>

    <div class="appt-scroll-hint" id="patientsScrollHint" hidden>
        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
        <span>Scroll horizontally to view all columns</span>
    </div>

    <div class="usr-table-responsive" role="region" aria-label="Patient registry table" tabindex="0" id="patientsTableWrapper">
        <table class="usr-table" id="patientsTable">
            <thead>
                <tr>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading">Patient ID</th>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading pediatrician-appointment-group-start">Patient</th>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading pediatrician-appointment-group-start">Blood Type</th>
                    <th colspan="2" class="pediatrician-appointment-group-heading pediatrician-appointment-group-start">Guardian</th>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading pediatrician-appointment-group-start">Contact</th>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading">Address</th>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading pediatrician-appointment-actions-col">Actions</th>
                </tr>
                <tr class="pediatrician-appointment-subheadings">
                    <th class="pediatrician-appointment-group-start">Name</th>
                    <th class="pediatrician-appointment-group-end">Relationship</th>
                </tr>
            </thead>
            <tbody id="patientsTableBody">
                <tr>
                    <td colspan="8" class="pediatrician-appointment-empty-cell">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-hourglass-split"></i>
                            <strong>Loading patients...</strong>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<?php if ($patientsCanEdit): ?>
<div class="pc-drawer-overlay" id="patientDetailsDrawer-overlay" aria-hidden="true"></div>
<aside class="pc-drawer patient-details-drawer staff-walkin-drawer" id="patientDetailsDrawer" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="patientDetailsDrawerTitle" data-persist-on-refresh="true">
    <header class="pc-drawer-header">
        <h2 class="pc-drawer-title">
            <i class="bi bi-person-vcard" aria-hidden="true"></i>
            <span id="patientDetailsDrawerTitle">Patient details</span>
        </h2>
        <div class="patient-details-header-actions">
        </div>
        <button type="button" class="pc-drawer-close" data-drawer-close aria-label="Close patient details drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>
    <div class="pc-drawer-content patient-details-content" id="patientDetailsContent" aria-live="polite">
        <div class="patient-details-loading">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            <span>Select a patient to view their details.</span>
        </div>
    </div>
    <footer class="invoice-drawer-footer">
        <button type="button" class="usr-btn-secondary" id="patientDetailsDrawerCloseBtn" aria-label="Close patient details">Close</button>
    </footer>
</aside>
<?php endif; ?>

<?php // Reading a record uses the same Patient Information modal as the rest of the app. ?>
<?php require dirname(__DIR__, 2) . '/features/patient/patient_information.php'; ?>

<script>
    window.PATIENTS_TABLE_API_URL = <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>;
    window.PATIENTS_TABLE_ROLE = <?= json_encode($role, JSON_UNESCAPED_SLASHES) ?>;
    window.PATIENTS_CSRF_TOKEN = <?= json_encode(Csrf::token(), JSON_UNESCAPED_SLASHES) ?>;
    window.PATIENTS_TABLE_CAN_EDIT = <?= json_encode($patientsCanEdit) ?>;
</script>
