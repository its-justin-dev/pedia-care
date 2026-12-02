<?php
declare(strict_types=1);

use PediaCare\Core\Csrf;
use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<div class="pc-drawer-overlay" id="staffAppointmentEditDrawer-overlay" aria-hidden="true"></div>
<aside
    class="pc-drawer staff-appointment-edit-drawer"
    id="staffAppointmentEditDrawer"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="staffAppointmentEditTitle"
    tabindex="-1"
    data-persist-on-refresh="true"
>
    <header class="pc-drawer-header">
        <div class="staff-walkin-drawer-heading">
            <h2 class="pc-drawer-title" id="staffAppointmentEditTitle">
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                <span>Edit appointment</span>
            </h2>
        </div>
        <button type="button" class="pc-drawer-close" data-staff-edit-close aria-label="Close drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>

    <form
        class="bk-form staff-appointment-edit-form"
        id="staffAppointmentEditForm"
        method="POST"
        data-user-role="<?= htmlspecialchars(($role ?? ''), ENT_QUOTES, 'UTF-8') ?>"
        autocomplete="off"
        novalidate
    >
        <?= Csrf::field() ?>
        <input type="hidden" name="appointment_id" id="staffAppointmentEditId" value="">
        <input type="hidden" name="slot_id" id="staffAppointmentEditSlotId" value="">
        <input type="hidden" id="staffAppointmentEditDateValue" value="">

        <div class="bk-body staff-appointment-edit-body" id="staffAppointmentEditWizardBody">
            <div class="bk-reg-stepper staff-walkin-stepper staff-appointment-edit-stepper" id="staffAppointmentEditStepper" aria-label="Edit appointment steps">
                <?php foreach ([2 => 'Service', 3 => 'Date', 4 => 'Time', 5 => 'Vitals', 6 => 'Review'] as $stepNumber => $stepLabel): ?>
                    <?php if ($stepNumber > 2): ?><div class="reg-stepper-line" id="staffAppointmentEditStepLine<?= $stepNumber - 1 ?>"></div><?php endif; ?>
                    <button class="reg-stepper-item <?= $stepNumber === 2 ? 'active' : '' ?>" type="button" data-step="<?= $stepNumber ?>" aria-label="Step <?= $stepNumber ?>: <?= $stepLabel ?>">
                        <span class="reg-step-badge"><?= $stepNumber ?></span>
                        <span class="reg-step-text"><span class="reg-step-num">Step <?= $stepNumber ?></span><span class="reg-step-name"><?= $stepLabel ?></span></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <section class="bk-section staff-appointment-edit-step" id="staffAppointmentEditStep2" data-step="2">
                <div class="bk-section-head"><span class="bk-section-badge">Step 2</span><h3 class="bk-section-title">Select a service</h3><p class="bk-section-sub">Choose the consultation type and assigned pediatrician.</p></div>
                <div class="bk-types" role="radiogroup" aria-label="Appointment services">
                    <?php foreach ($services as $service): ?>
                        <?php
                        $editDoctorName = trim(implode(' ', array_filter([
                            $service['doctor_first_name'] ?? '',
                            $service['doctor_middle_name'] ?? '',
                            $service['doctor_last_name'] ?? '',
                            $service['doctor_suffix'] ?? '',
                        ], static fn ($part): bool => trim((string) $part) !== '')));
                        $editServiceDisabled = in_array($service['service_code'] ?? '', ['PEDI_IMMUNIZATION', 'ACUTE_SICK_CARE'], true)
                            || in_array((int) ($service['service_id'] ?? 0), [2, 3], true);
                        ?>
                        <label class="bk-type <?= $editServiceDisabled ? 'is-disabled' : '' ?>"
                            data-value="<?= htmlspecialchars((string) ($service['service_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-doctor-id="<?= (int) ($service['pediatrician_id'] ?? 0) ?>"
                            data-doctor-name="<?= htmlspecialchars($editDoctorName, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $editServiceDisabled ? 'aria-disabled="true"' : '' ?>
                        >
                            <input class="bk-type-radio" type="radio" name="service_id" value="<?= (int) ($service['service_id'] ?? 0) ?>" <?= $editServiceDisabled ? 'disabled' : '' ?>>
                            <span class="bk-type-icon"><i class="bi <?= htmlspecialchars((string) ($service['icon'] ?? 'bi-heart-pulse'), ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
                            <span class="bk-type-body">
                                <span class="bk-type-title"><?= htmlspecialchars((string) ($service['service_name'] ?? 'Consultation'), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($editServiceDisabled): ?><span class="bk-type-badge-disabled"><i class="bi bi-clock-history" aria-hidden="true"></i> Coming Soon</span><?php endif; ?>
                                <span class="bk-type-desc"><?= htmlspecialchars((string) ($service['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="bk-type-doctor"><?= $editDoctorName !== '' ? 'Dr. ' . htmlspecialchars($editDoctorName, ENT_QUOTES, 'UTF-8') : 'Doctor not assigned' ?></span>
                            </span>
                            <span class="bk-type-check"><i class="bi bi-check-circle-fill" aria-hidden="true"></i></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="bk-section staff-appointment-edit-step" id="staffAppointmentEditStep3" data-step="3" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 3</span><h3 class="bk-section-title">Choose an appointment date</h3><p class="bk-section-sub">Select an open date with available time slots.</p></div>
                <div id="staffAppointmentEditDateHint" class="bk-empty"><span class="bk-empty-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><span class="bk-empty-text" id="staffAppointmentEditDateHintText">Select a service first to see available dates.</span></div>
                <div id="staffAppointmentEditNoCalendar" class="bk-notice bk-notice--warning" hidden><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><span>No clinic schedule is published for the selected service.</span></div>
                <div class="bk-calendar-stage" id="staffAppointmentEditCalendarStage" hidden>
                    <div id="staffAppointmentEditCalendar"></div>
                    <div class="bk-legend" aria-label="Calendar legend"><span class="bk-legend-item"><i class="bk-dot bk-dot--open"></i>Open</span><span class="bk-legend-item"><i class="bk-dot bk-dot--limited"></i>Limited</span><span class="bk-legend-item"><i class="bk-dot bk-dot--full"></i>Fully booked</span></div>
                </div>
                <div class="bk-daynote" id="staffAppointmentEditDayNote" hidden><i class="bi bi-calendar-event" aria-hidden="true"></i><span id="staffAppointmentEditDayNoteText"></span></div>
            </section>

            <section class="bk-section staff-appointment-edit-step" id="staffAppointmentEditStep4" data-step="4" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 4</span><h3 class="bk-section-title">Choose a time slot</h3><p class="bk-section-sub">Select an available appointment time.</p></div>
                <div class="bk-slot-legend"><span class="bk-legend-item"><i class="bk-swatch bk-swatch--avail"></i>Available</span><span class="bk-legend-item"><i class="bk-swatch bk-swatch--sel"></i>Selected</span><span class="bk-legend-item"><i class="bk-swatch bk-swatch--filled"></i>Filled</span></div>
                <div id="staffAppointmentEditSlotHint" class="bk-empty"><span class="bk-empty-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><span class="bk-empty-text">Choose a date first to see available times.</span></div>
                <div id="staffAppointmentEditTimeCalendar" class="bk-ampm-wrap" hidden>
                    <div id="staffAppointmentEditColAm" class="bk-ampm-col" hidden><div class="bk-ampm-title"><span><i class="bi bi-sun-fill" aria-hidden="true"></i> Morning</span><span id="staffAppointmentEditCountAm" class="bk-ampm-badge"></span></div><div id="staffAppointmentEditGridAm" class="bk-ampm-grid"></div></div>
                    <div id="staffAppointmentEditColPm" class="bk-ampm-col" hidden><div class="bk-ampm-title"><span><i class="bi bi-cloud-sun-fill" aria-hidden="true"></i> Afternoon</span><span id="staffAppointmentEditCountPm" class="bk-ampm-badge"></span></div><div id="staffAppointmentEditGridPm" class="bk-ampm-grid"></div></div>
                </div>
            </section>

            <section class="bk-section staff-appointment-edit-step" id="staffAppointmentEditStep5" data-step="5" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 5</span><h3 class="bk-section-title">Record pediatric vital signs</h3><p class="bk-section-sub">Review or update the measurements collected at reception or triage. At least one measurement is required; blood pressure must include both values.</p></div>
                <div class="reg-card staff-walkin-registration-card">
                    <div class="reg-card-header"><div class="reg-card-header-inner"><span class="reg-step-circle"><i class="bi bi-heart-pulse" aria-hidden="true"></i></span><div><h4 class="reg-card-title">Vitals &amp; measurements</h4><p class="reg-card-subtitle">Values are range-checked and saved with this appointment.</p></div></div></div>
                    <div class="reg-card-body"><div class="reg-form-grid">
                        <div class="usr-form-group reg-full">
                            <div class="table-ui rx-pedia-table-panel" id="staffAppointmentEditVitalSignsPanel">
                                <div id="staffAppointmentEditVitalSignsRows"></div>
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditTemperature" name="temperature_c" data-vital-measurement min="25" max="45" step="0.1" inputmode="decimal" placeholder="e.g. 37.0">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditPulse" name="pulse_rate_bpm" data-vital-measurement min="1" max="300" step="1" inputmode="numeric" placeholder="Beats per minute">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditRespiratoryRate" name="respiratory_rate_per_min" data-vital-measurement min="1" max="150" step="1" inputmode="numeric" placeholder="Breaths per minute">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditOxygenSaturation" name="oxygen_saturation_pct" data-vital-measurement min="0" max="100" step="0.01" inputmode="decimal" placeholder="e.g. 98">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditSystolic" name="systolic_bp_mmhg" data-vital-measurement min="1" max="300" step="1" inputmode="numeric" placeholder="Top number">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditDiastolic" name="diastolic_bp_mmhg" data-vital-measurement min="1" max="200" step="1" inputmode="numeric" placeholder="Bottom number">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditWeight" name="weight_kg" data-vital-measurement min="0.001" max="300" step="0.001" inputmode="decimal" placeholder="e.g. 12.500">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditHeight" name="height_cm" data-vital-measurement min="0.1" max="250" step="0.1" inputmode="decimal" placeholder="e.g. 85.0">
                                <input class="pc-vital-source" type="number" id="staffAppointmentEditHeadCircumference" name="head_circumference_cm" data-vital-measurement min="10" max="100" step="0.1" inputmode="decimal" placeholder="e.g. 45.0">
                            </div>
                        </div>
                        <div class="usr-form-group reg-full"><label class="usr-form-label" for="staffAppointmentEditVitalNotes">Measurement notes <span class="reg-opt">(optional)</span></label><textarea class="reg-textarea" id="staffAppointmentEditVitalNotes" name="vital_notes" rows="2" maxlength="1000" placeholder="Optional context for these measurements"></textarea></div>
                    </div></div>
                </div>
            </section>

            <section class="bk-section staff-appointment-edit-step" id="staffAppointmentEditStep6" data-step="6" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 6</span><h3 class="bk-section-title">Review appointment changes</h3><p class="bk-section-sub">Confirm the patient, service, date, time, vital signs<?= ($role ?? '') !== 'pediatrician' ? ', and status' : '' ?> before saving.</p></div>

                <div class="ph-national-id">
                    <div class="ph-id-header">
                        <div class="ph-id-logo"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></div>
                        <div class="ph-id-header-text"><div class="ph-id-title"><?= htmlspecialchars(strtoupper((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME'))) ?></div><div class="ph-id-subtitle">Pediatric Patient ID</div></div>
                        <div class="ph-id-flag" aria-hidden="true"><div class="ph-flag-stripe ph-flag-blue"></div><div class="ph-flag-stripe ph-flag-red"></div></div>
                    </div>
                    <div class="ph-id-body">
                        <div class="ph-id-photo-section"><img id="staffAppointmentEditPhoto" class="ph-id-photo" src="" alt="Patient photo" hidden><div id="staffAppointmentEditPhotoPlaceholder" class="ph-id-photo-placeholder"><i class="bi bi-person-fill" aria-hidden="true"></i></div><button type="button" class="pi-info-button" data-patient-info-button hidden><i class="bi bi-person-vcard" aria-hidden="true"></i><span>Patient information</span></button></div>
                        <div class="ph-id-info-section">
                            <div class="ph-id-field"><div class="ph-id-label">PATIENT ID NO.</div><div class="ph-id-value ph-id-value-primary" id="staffAppointmentEditPatientIdValue">—</div></div>
                            <div class="ph-id-field"><div class="ph-id-label">FULL NAME</div><div class="ph-id-value ph-id-value-name" id="staffAppointmentEditPatientNameValue">—</div></div>
                            <div class="ph-id-field-row"><div class="ph-id-field"><div class="ph-id-label">DATE OF BIRTH</div><div class="ph-id-value" id="staffAppointmentEditBirthDate">—</div></div><div class="ph-id-field"><div class="ph-id-label">SEX</div><div class="ph-id-value" id="staffAppointmentEditSex">—</div></div></div>
                            <div class="ph-id-field-row"><div class="ph-id-field"><div class="ph-id-label">BLOOD TYPE</div><div class="ph-id-value" id="staffAppointmentEditBloodType">Unknown</div></div><div class="ph-id-field"><div class="ph-id-label">CONTACT NO.</div><div class="ph-id-value" id="staffAppointmentEditContact">—</div></div></div>
                            <div class="ph-id-field"><div class="ph-id-label">ADDRESS</div><div class="ph-id-value ph-id-value-address" id="staffAppointmentEditAddress">—</div></div>
                            <div class="ph-id-field"><div class="ph-id-label">PARENT / GUARDIAN</div><div class="ph-id-value ph-id-value-guardian" id="staffAppointmentEditGuardian">—</div></div>
                        </div>
                    </div>
                    <div class="ph-id-footer"><i class="bi bi-shield-fill-check" aria-hidden="true"></i><span>Official Patient Record</span></div>
                </div>

                <div class="bk-summary staff-walkin-review-summary" role="list" aria-label="Appointment edit summary">
                    <div class="bk-summary-item" role="listitem"><span class="bk-summary-icon"><i class="bi bi-stethoscope" aria-hidden="true"></i></span><div><span class="bk-summary-label">Service</span><strong class="bk-summary-value" id="staffAppointmentEditSummaryService">—</strong><span class="bk-summary-doctor" id="staffAppointmentEditSummaryDoctor"></span></div></div>
                    <div class="bk-summary-item" role="listitem"><span class="bk-summary-icon"><i class="bi bi-calendar-event-fill" aria-hidden="true"></i></span><div><span class="bk-summary-label">Date</span><strong class="bk-summary-value" id="staffAppointmentEditSummaryDate">—</strong></div></div>
                    <div class="bk-summary-item" role="listitem"><span class="bk-summary-icon"><i class="bi bi-clock-fill" aria-hidden="true"></i></span><div><span class="bk-summary-label">Time</span><strong class="bk-summary-value" id="staffAppointmentEditSummaryTime">—</strong></div></div>
                    <div class="bk-summary-item staff-walkin-queue-preview" role="listitem"><span class="bk-summary-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span><div><span class="bk-summary-label">Queue</span><strong class="bk-summary-value" id="staffAppointmentEditSummaryQueue">—</strong><span class="bk-summary-doctor" id="staffAppointmentEditSummaryQueueStatus"></span></div></div>
                </div>

                <div class="staff-walkin-review-grid staff-appointment-edit-review-grid">
                    <div class="staff-walkin-review-card staff-walkin-profile-card">
                        <div class="staff-walkin-card-header"><span class="staff-walkin-card-badge"><i class="bi bi-person-vcard" aria-hidden="true"></i></span><h4 class="staff-walkin-review-card-title">Guardian &amp; care notes</h4></div>
                        <ul class="staff-walkin-review-list"><li><span>Guardian</span><strong id="staffAppointmentEditGuardianDetail">—</strong></li><li><span>Relationship</span><strong id="staffAppointmentEditRelationship">—</strong></li><li><span>Guardian contact</span><strong id="staffAppointmentEditGuardianContact">—</strong></li></ul>
                    </div>
                </div>

                <div class="staff-walkin-review-card staff-walkin-profile-card staff-walkin-vitals-review-card">
                    <div class="staff-walkin-card-header">
                        <span class="staff-walkin-card-badge"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></span>
                        <h4 class="staff-walkin-review-card-title">Vital signs recorded</h4>
                    </div>
                    <ul class="staff-walkin-review-list" id="staffAppointmentEditReviewVitalSigns">
                        <li><span>Measurements</span><strong>No vital signs recorded</strong></li>
                    </ul>
                </div>

                <div class="staff-walkin-review-grid staff-appointment-edit-review-grid">
                    <?php if (($role ?? '') !== 'pediatrician'): ?>
                    <div class="staff-walkin-review-card staff-walkin-profile-card">
                        <div class="staff-walkin-card-header"><span class="staff-walkin-card-badge"><i class="bi bi-arrow-left-right" aria-hidden="true"></i></span><h4 class="staff-walkin-review-card-title">Appointment status</h4></div>
                        <label class="staff-appointment-edit-field" for="staffAppointmentEditStatus"><span>Current status</span><select class="reg-select" id="staffAppointmentEditStatus" name="status" required><?php foreach (['Scheduled', 'Arrived', 'Cancelled', 'Missed'] as $appointmentStatus): ?><option value="<?= htmlspecialchars($appointmentStatus, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($appointmentStatus, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                        <p class="staff-appointment-edit-note" id="staffAppointmentEditStatusNote"></p>
                    </div>
                    <?php endif; ?>
                    <div class="staff-walkin-review-card staff-walkin-profile-card">
                        <div class="staff-walkin-card-header"><span class="staff-walkin-card-badge"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span><h4 class="staff-walkin-review-card-title">Booking record</h4></div>
                        <ul class="staff-walkin-review-list"><li><span>Appointment no.</span><strong id="staffAppointmentEditNumber">—</strong></li><li><span>Booking type</span><strong id="staffAppointmentEditBookingType">—</strong></li><li><span>Queue state</span><strong id="staffAppointmentEditQueueDetail">—</strong></li></ul>
                    </div>
                </div>

                <div class="bk-remarks-group"><label for="staffAppointmentEditRemarks" class="bk-label">Reason for visit / remarks <span class="bk-label-optional">optional</span></label><textarea id="staffAppointmentEditRemarks" name="remarks" rows="3" class="bk-textarea usr-form-control" maxlength="255" placeholder="Brief reason for the visit"></textarea></div>
            </section>
        </div>

        <footer class="bk-footer staff-walkin-footer">
            <p class="bk-status" aria-live="polite"><i class="bi bi-info-circle" aria-hidden="true"></i><span id="staffAppointmentEditFeedback">Review changes before saving.</span></p>
            <div class="bk-footer-actions">
                <button type="button" class="usr-btn-secondary" id="staffAppointmentEditBack" hidden><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Back</span></button>
                <button type="button" class="usr-btn-primary" id="staffAppointmentEditContinue"><span>Continue</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                <button type="submit" class="usr-btn-primary" id="staffAppointmentEditSubmit" hidden><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Save changes</span></button>
                <button type="button" class="usr-btn-secondary" data-staff-edit-close aria-label="Close edit appointment drawer">Close</button>
            </div>
        </footer>
    </form>
</aside>
<?php require dirname(__DIR__, 2) . '/features/patient/patient_information.php'; ?>
