<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if (!in_array($role, ['pediatrician', 'patient', 'staff', 'Receptionist', 'Administrator'], true)) {
    return;
}

$isPediatrician = ($role === 'pediatrician');
$isPatient = ($role === 'patient');

$apiUrl = Router::url('/api/appointments');

$appointmentDateDefault = date('Y-m-d');
if (array_key_exists('date', $_GET)) {
    $requestedDate = trim((string) $_GET['date']);
    $requestedValue = $requestedDate === '' ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $requestedDate);
    if ($requestedDate === '' || ($requestedValue && $requestedValue->format('Y-m-d') === $requestedDate)) {
        $appointmentDateDefault = $requestedDate;
    }
}
$appointmentSearchDefault = trim((string) ($_GET['search'] ?? ''));
$appointmentDateInputId = $isPatient ? 'patientApptDateInput' : 'pediatricianApptDateInput';
$appointmentDateCountScope = ($isPatient || $isPediatrician) ? 'your appointments' : 'clinic appointments';
$appointmentDatePicker = <<<HTML
                <div class="pediatrician-appointment-date-picker">
                    <i class="bi bi-calendar3 pediatrician-appointment-date-icon" aria-hidden="true"></i>
                    <input type="text" id="{$appointmentDateInputId}" name="date" class="usr-search-input"
                           readonly autocomplete="off" placeholder="Filter by date"
                           aria-label="Filter appointments by date" aria-expanded="false" aria-haspopup="dialog"
                           value="{$appointmentDateDefault}" data-default-date="{$appointmentDateDefault}">
                    <div class="pediatrician-appointment-date-calendar" id="pediatricianAppointmentDateCalendar" hidden>
                        <div class="pediatrician-appointment-date-calendar-view" id="pediatricianAppointmentDateCalendarView"></div>
                        <p class="pediatrician-appointment-calendar-legend">
                            <i class="bi bi-circle-fill" aria-hidden="true"></i>
                            <span>Each date shows the number of {$appointmentDateCountScope} booked.</span>
                        </p>
                    </div>
                </div>
HTML;

if ($isPatient):
?>
<div class="usr-table-panel table-ui patient-appointment-panel">
    <form class="usr-filter-toolbar pat-appt-table-toolbar" id="patientApptFilterForm">
        <div class="pat-appt-search-row">
            <?= $appointmentDatePicker ?>
            <div class="usr-search-box">
                <i class="bi bi-search"></i>
                <input type="search" name="search" class="usr-search-input" placeholder="Search something..." id="patientApptSearchInput"
                       value="<?= htmlspecialchars($appointmentSearchDefault, ENT_QUOTES) ?>">
            </div>
            <a class="pat-appt-filter-reset" href="#" id="patientApptFilterReset" hidden>
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                <span>Clear filters</span>
            </a>
        </div>
        <div class="pat-appt-count-row">
            <p class="pat-appt-results-count" aria-live="polite" id="patientApptResultsCount">Loading...</p>
        </div>
    </form>

    <div class="appt-scroll-hint" id="patientApptScrollHint" hidden>
        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
        <span>Scroll horizontally to view all columns</span>
    </div>

    <div class="usr-table-responsive" role="region" aria-label="Appointment history table" tabindex="0" id="patientApptTableWrapper">
        <table class="usr-table" id="patientApptTable">
            <thead>
                <tr>
                    <th rowspan="2" class="pat-appt-rowspan-heading">Appointment ID</th>
                    <th colspan="2" class="pat-appt-group-heading pat-appt-group-start">Date &amp; time</th>
                    <th colspan="3" class="pat-appt-group-heading pat-appt-group-start">Service &amp; reason</th>
                    <th rowspan="2" class="pat-appt-rowspan-heading pat-appt-group-start">Booking method</th>
                    <th rowspan="2" class="pat-appt-rowspan-heading">Status</th>
                    <th rowspan="2" class="pat-appt-rowspan-heading pat-appt-actions-heading">Actions</th>
                </tr>
                <tr class="pat-appt-subheadings">
                    <th class="pat-appt-group-start">Date</th>
                    <th class="pat-appt-group-end">Time</th>
                    <th class="pat-appt-group-start">Service</th>
                    <th>Doctor</th>
                    <th class="pat-appt-group-end">Reason / remarks</th>
                </tr>
            </thead>
            <tbody id="patientApptTableBody">
                <tr>
                    <td colspan="9" class="pat-appt-empty">
                        <i class="bi bi-hourglass-split" style="font-size: 2rem; color: #94a3b8;"></i>
                        <strong>Loading appointments...</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php else:
    $formAction = $isPediatrician ? Router::url('/pediatrician/appointment') : Router::url('/staff/appointment');
    $panelAriaLabel = $isPediatrician ? 'Pediatrician appointment worklist' : 'Clinic appointment worklist';
    $legendText = $isPediatrician ? 'Each date shows appointments and services assigned to you.' : 'Each date shows scheduled appointments and services across the clinic.';
?>
<section class="usr-table-panel table-ui pediatrician-appointment-panel" aria-label="<?= $panelAriaLabel ?>">
    <form class="usr-filter-toolbar pediatrician-appointment-filters" id="pediatricianAppointmentFilterForm">
        <div class="pat-appt-search-row">
            <?= $appointmentDatePicker ?>
            <label class="usr-search-box">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="search" class="usr-search-input" placeholder="Search something..." aria-label="Search appointments" id="pediatricianApptSearchInput"
                       value="<?= htmlspecialchars($appointmentSearchDefault, ENT_QUOTES) ?>">
            </label>
            <a class="pat-appt-filter-reset pediatrician-appointment-clear" href="#" id="pediatricianAppointmentFilterReset" hidden>
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                <span>Clear filters</span>
            </a>
        </div>
        <div class="pat-appt-count-row">
            <p class="pediatrician-appointment-result-count" aria-live="polite" id="pediatricianAppointmentResultsCount">Loading...</p>
        </div>
    </form>

    <div class="appt-scroll-hint" id="pediatricianAppointmentScrollHint" hidden>
        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
        <span>Scroll horizontally to view all columns</span>
    </div>

    <div class="usr-table-responsive" role="region" aria-label="Appointment results" tabindex="0" id="pediatricianAppointmentTableWrapper">
        <table class="usr-table pediatrician-appointment-table" id="pediatricianAppointmentTable">
            <thead>
                <tr>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading">Appointment ID</th>
                    <th colspan="2" class="pediatrician-appointment-group-heading pediatrician-appointment-group-start">Date &amp; time</th>
                    <th colspan="3" class="pediatrician-appointment-group-heading pediatrician-appointment-group-start"><?= $isPediatrician ? 'Service &amp; reason' : 'Service &amp; doctor' ?></th>
                    <th colspan="2" class="pediatrician-appointment-group-heading pediatrician-appointment-group-start">Queue</th>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading">Status</th>
                    <th rowspan="2" class="pediatrician-appointment-rowspan-heading pediatrician-appointment-actions-col">Actions</th>
                </tr>
                <tr class="pediatrician-appointment-subheadings">
                    <th class="pediatrician-appointment-group-start">Date</th>
                    <th class="pediatrician-appointment-group-end">Time</th>
                    <th class="pediatrician-appointment-group-start">Patient</th>
                    <th><?= $isPediatrician ? 'Service' : 'Service &amp; doctor' ?></th>
                    <th class="pediatrician-appointment-group-end">Reason / remarks</th>
                    <th class="pediatrician-appointment-group-start">Number</th>
                    <th class="pediatrician-appointment-group-end">Status</th>
                </tr>
            </thead>
            <tbody id="pediatricianAppointmentTableBody">
                <tr>
                    <td colspan="10">
                        <div class="pediatrician-appointment-empty">
                            <i class="bi bi-hourglass-split" style="font-size: 2rem; color: #94a3b8;"></i>
                            <strong>Loading appointments...</strong>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<script>
    window.APPOINTMENT_API_URL = <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>;
    window.APPOINTMENT_ROLE = <?= json_encode($role, JSON_UNESCAPED_SLASHES) ?>;
</script>
