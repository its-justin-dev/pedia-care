<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient'):
?>
    <div class="usr-page-header" style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Appointments & Visits</h1>
            <p class="usr-header-desc">Manage upcoming pediatric visits and review appointment history, doctor schedules, and booking status.</p>
        </div>

        <div class="pat-appt-header-actions">
            <button type="button" class="usr-btn-primary" onclick="openNewAppointmentBooking()">
                <i class="bi bi-calendar-plus-fill"></i>
                <span>Book Appointment</span>
            </button>
        </div>
    </div>
<?php elseif ($role === 'pediatrician'): ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Appointments &amp; Visits</h1>
            <p class="usr-header-desc">Manage upcoming pediatric visits and review appointment history, queue details, and booking status.</p>
        </div>
    </div>
<?php else:  ?>
    <div class="usr-page-header pediatrician-appointment-page-header">
        <div style="flex:1; min-width:240px;">
            <h1 class="usr-header-title">Appointments &amp; Visits</h1>
            <p class="usr-header-desc">Manage upcoming clinic consultations, patient arrival check-in, queue progression, and visit history.</p>
        </div>
        <div class="staff-appointment-header-actions">
            <button class="usr-btn-primary" id="openWalkInAppointment" type="button">
                <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                <span>Add Appointment</span>
            </button>
        </div>
    </div>
<?php endif; ?>
