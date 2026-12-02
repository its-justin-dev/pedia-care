<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Csrf;
use PediaCare\Core\Router;
use PediaCare\Models\ServicesModel;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'patient';

if ($role === 'patient'):
    $bookingPayload = $bookingPayload ?? [
        'today' => date('Y-m-d'),
        'first' => date('Y-m-d'),
        'last' => date('Y-m-d', strtotime('+180 days')),
        'calendar' => [],
        'slots' => [],
    ];
    $patientData = $patientData ?? [];
    $patientName = htmlspecialchars(trim((string)($patientData['first_name'] ?? '') . ' ' . (string)($patientData['last_name'] ?? '')));

    try {
        $servicesModel = new ServicesModel();
        $services = $servicesModel->getActive();
    } catch (\Throwable $e) {
        $services = [];
    }

    ob_start();
?>
<form method="POST" id="bookApptForm" class="bk-form" data-patient-id="<?= (int) $patientId ?>" autocomplete="off" novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="book">
    <input type="hidden" name="appointment_id" id="bookAppointmentId" value="0">
    <input type="hidden" name="slot_id" id="bookSlotId" value="0">

    <div class="bk-body">

        <div class="bk-reg-stepper" id="bkStepper" aria-label="Booking steps">
            <div class="reg-stepper-item active" data-step="1">
                <div class="reg-step-badge">1</div>
                <div class="reg-step-text">
                    <span class="reg-step-num">Step 1</span>
                    <span class="reg-step-name">Type</span>
                </div>
            </div>
            <div class="reg-stepper-line" id="bkStepLine1"></div>
            <div class="reg-stepper-item" data-step="2">
                <div class="reg-step-badge">2</div>
                <div class="reg-step-text">
                    <span class="reg-step-num">Step 2</span>
                    <span class="reg-step-name">Date</span>
                </div>
            </div>
            <div class="reg-stepper-line" id="bkStepLine2"></div>
            <div class="reg-stepper-item" data-step="3">
                <div class="reg-step-badge">3</div>
                <div class="reg-step-text">
                    <span class="reg-step-num">Step 3</span>
                    <span class="reg-step-name">Time</span>
                </div>
            </div>
            <div class="reg-stepper-line" id="bkStepLine3"></div>
            <div class="reg-stepper-item" data-step="4">
                <div class="reg-step-badge">4</div>
                <div class="reg-step-text">
                    <span class="reg-step-num">Step 4</span>
                    <span class="reg-step-name">Confirm</span>
                </div>
            </div>
        </div>

        <section class="bk-section" id="bkSection1" data-step="1">
            <div class="bk-section-head">
                <span class="bk-section-badge">Step 1</span>
                <h3 class="bk-section-title">Select a service</h3>
                <p class="bk-section-sub">Choose the type of visit that best describes your child's needs.</p>
            </div>
            <div class="bk-types" role="radiogroup" aria-label="Consultation types">
                <?php foreach ($services as $t): ?>
                    <?php
                    $doctorName = trim(implode(' ', array_filter([
                        $t['doctor_first_name'] ?? '',
                        $t['doctor_middle_name'] ?? '',
                        $t['doctor_last_name'] ?? '',
                        $t['doctor_suffix'] ?? '',
                    ], static fn ($part): bool => trim((string) $part) !== '')));
                    $isDisabled = in_array($t['service_code'] ?? '', ['PEDI_IMMUNIZATION', 'ACUTE_SICK_CARE'], true)
                        || in_array((int) ($t['service_id'] ?? 0), [2, 3], true);
                    ?>
                    <label class="bk-type <?= $isDisabled ? 'is-disabled' : '' ?>"
                            data-value="<?= htmlspecialchars((string)$t['service_name']) ?>"
                            data-doctor-id="<?= (int) ($t['pediatrician_id'] ?? $t['doctor_id'] ?? 0) ?>"
                            data-doctor-name="<?= htmlspecialchars($doctorName, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $isDisabled ? 'aria-disabled="true"' : '' ?>>
                        <input class="bk-type-radio" type="radio" name="service_id"
                               value="<?= (int)$t['service_id'] ?>" <?= $isDisabled ? 'disabled' : 'required' ?>>
                        <span class="bk-type-icon"><i class="bi <?= htmlspecialchars((string)$t['icon']) ?>"></i></span>
                        <span class="bk-type-body">
                            <span class="bk-type-title"><?= htmlspecialchars((string)$t['service_name']) ?></span>
                            <?php if ($isDisabled): ?>
                                <span class="bk-type-badge-disabled"><i class="bi bi-clock-history"></i> Coming Soon</span>
                            <?php endif; ?>
                            <span class="bk-type-desc"><?= htmlspecialchars((string)$t['description']) ?></span>
                            <?php if ($doctorName !== ''): ?>
                                <span class="bk-type-doctor">Dr. <?= htmlspecialchars($doctorName) ?></span>
                            <?php else: ?>
                                <span class="bk-type-doctor">Doctor not assigned</span>
                            <?php endif; ?>
                        </span>
                        <span class="bk-type-check"><i class="bi bi-check-circle-fill"></i></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="bk-section" id="bkSection2" data-step="2" hidden>
            <div class="bk-section-head">
                <span class="bk-section-badge">Step 2</span>
                <h3 class="bk-section-title">Appointment date</h3>
                <p class="bk-section-sub">Choose an available date for your appointment.</p>
            </div>

            <div id="bkDateHint" class="bk-empty">
                <span class="bk-empty-icon"><i class="bi bi-calendar3"></i></span>
                <span id="bkDateHintText" class="bk-empty-text">Select a service to see available dates.</span>
            </div>

            <div id="bkNoCalendar" class="bk-notice bk-notice--info" hidden>
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>No clinic schedule is published yet. Please contact the front desk.</span>
            </div>

            <div class="bk-calendar-stage" id="bkCalendarStage" hidden>
                <div id="bkCalendar"></div>
                <div class="bk-legend" aria-label="Calendar legend">
                    <span class="bk-legend-item"><i class="bk-dot bk-dot--open"></i>Open</span>
                    <span class="bk-legend-item"><i class="bk-dot bk-dot--limited"></i>Limited</span>
                    <span class="bk-legend-item"><i class="bk-dot bk-dot--full"></i>Fully booked</span>
                </div>
            </div>

            <div class="bk-daynote" id="bkDayNote" hidden>
                <i class="bi bi-calendar-event"></i>
                <span id="bkDayNoteText"></span>
            </div>
        </section>

        <section class="bk-section" id="bkSection3" data-step="3" hidden>
            <div class="bk-section-head">
                <span class="bk-section-badge">Step 3</span>
                <h3 class="bk-section-title">Time slot</h3>
                <p class="bk-section-sub">Pick an available time for your appointment.</p>
            </div>

            <div class="bk-slot-legend">
                <span class="bk-legend-item"><i class="bk-swatch bk-swatch--avail"></i>Available</span>
                <span class="bk-legend-item"><i class="bk-swatch bk-swatch--sel"></i>Selected</span>
                <span class="bk-legend-item"><i class="bk-swatch bk-swatch--filled"></i>Filled</span>
            </div>

            <div id="bkSlotHint" class="bk-empty">
                <span class="bk-empty-icon"><i class="bi bi-calendar3"></i></span>
                <span class="bk-empty-text">Pick a date first to see available time slots.</span>
            </div>

            <div id="bkTimeCalendar" class="bk-ampm-wrap" hidden>
                <div id="bkColAm" class="bk-ampm-col" hidden>
                    <div class="bk-ampm-title">
                        <span><i class="bi bi-sun-fill"></i> Morning</span>
                        <span id="bkCountAm" class="bk-ampm-badge"></span>
                    </div>
                    <div id="bkGridAm" class="bk-ampm-grid"></div>
                </div>
                <div id="bkColPm" class="bk-ampm-col" hidden>
                    <div class="bk-ampm-title">
                        <span><i class="bi bi-cloud-sun-fill"></i> Afternoon</span>
                        <span id="bkCountPm" class="bk-ampm-badge"></span>
                    </div>
                    <div id="bkGridPm" class="bk-ampm-grid"></div>
                </div>
            </div>
        </section>

        <section class="bk-section" id="bkSection4" data-step="4" hidden>
            <div class="bk-section-head">
                <span class="bk-section-badge">Step 4</span>
                <h3 class="bk-section-title">Review &amp; confirm</h3>
                <p class="bk-section-sub">Double-check your selection before scheduling.</p>
            </div>

            <?php
            $photo = (string)($patientData['photo'] ?? '');
            $photoExists = !empty($photo) && file_exists(dirname(__DIR__, 3) . '/' . $photo);
            $photoUrl = $photoExists ? Router::url('/' . ltrim($photo, '/')) : '';

            $patientFirstName = htmlspecialchars((string)($patientData['first_name'] ?? ''));
            $patientMiddleName = htmlspecialchars((string)($patientData['middle_name'] ?? ''));
            $patientLastName = htmlspecialchars((string)($patientData['last_name'] ?? ''));
            $patientFullName = trim($patientFirstName . ' ' . $patientMiddleName . ' ' . $patientLastName);

            $birthDate = (string)($patientData['birth_date'] ?? '');
            $formattedBirthDate = '';
            if ($birthDate) {
                try {
                    $dt = new DateTime($birthDate);
                    $formattedBirthDate = $dt->format('F d, Y');
                } catch (Exception $e) {
                    $formattedBirthDate = $birthDate;
                }
            }

            $sex = htmlspecialchars((string)($patientData['sex'] ?? ''));
            $bloodType = htmlspecialchars((string)($patientData['blood_type'] ?? 'Unknown'));
            $address = htmlspecialchars((string)($patientData['address'] ?? ''));
            $patientIdNum = str_pad((string)($patientData['patient_id'] ?? '0'), 8, '0', STR_PAD_LEFT);
            $philhealthNo = htmlspecialchars((string)($patientData['philhealth_no'] ?? 'N/A'));

            $guardianFirstName = htmlspecialchars((string)($patientData['guardian_first_name'] ?? ''));
            $guardianMiddleName = htmlspecialchars((string)($patientData['guardian_middle_name'] ?? ''));
            $guardianLastName = htmlspecialchars((string)($patientData['guardian_last_name'] ?? ''));
            $guardianFullName = trim($guardianFirstName . ' ' . $guardianMiddleName . ' ' . $guardianLastName);
            $guardianRelationship = htmlspecialchars((string)($patientData['guardian_relationship'] ?? ''));
            ?>

            <div class="ph-national-id">
                <div class="ph-id-header">
                    <div class="ph-id-logo">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>
                    <div class="ph-id-header-text">
                        <div class="ph-id-title"><?= htmlspecialchars(strtoupper((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME'))) ?></div>
                        <div class="ph-id-subtitle">Pediatric Patient ID</div>
                    </div>
                    <div class="ph-id-flag">
                        <div class="ph-flag-stripe ph-flag-blue"></div>
                        <div class="ph-flag-stripe ph-flag-red"></div>
                    </div>
                </div>

                <div class="ph-id-body">
                    <div class="ph-id-photo-section">
                        <?php if ($photoExists): ?>
                            <img src="<?= $photoUrl ?>" alt="Patient Photo" class="ph-id-photo">
                        <?php else: ?>
                            <div class="ph-id-photo-placeholder">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        <?php endif; ?>
                        <button type="button" class="pi-info-button" data-patient-info-button
                                data-patient-id="<?= (int) ($patientData['patient_id'] ?? 0) ?>" hidden>
                            <i class="bi bi-person-vcard" aria-hidden="true"></i>
                            <span>Patient information</span>
                        </button>
                    </div>

                    <div class="ph-id-info-section">
                        <div class="ph-id-field">
                            <div class="ph-id-label">PATIENT ID NO.</div>
                            <div class="ph-id-value ph-id-value-primary"><?= $patientIdNum ?></div>
                        </div>

                        <div class="ph-id-field">
                            <div class="ph-id-label">FULL NAME</div>
                            <div class="ph-id-value ph-id-value-name"><?= $patientFullName ?: 'Patient Name' ?></div>
                        </div>

                        <div class="ph-id-field-row">
                            <div class="ph-id-field">
                                <div class="ph-id-label">DATE OF BIRTH</div>
                                <div class="ph-id-value"><?= $formattedBirthDate ?: '—' ?></div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">SEX</div>
                                <div class="ph-id-value"><?= $sex ?: '—' ?></div>
                            </div>
                        </div>

                        <div class="ph-id-field-row">
                            <div class="ph-id-field">
                                <div class="ph-id-label">BLOOD TYPE</div>
                                <div class="ph-id-value"><?= $bloodType ?></div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">PHILHEALTH NO.</div>
                                <div class="ph-id-value"><?= $philhealthNo ?></div>
                            </div>
                        </div>

                        <?php if ($address): ?>
                        <div class="ph-id-field">
                            <div class="ph-id-label">ADDRESS</div>
                            <div class="ph-id-value ph-id-value-address"><?= $address ?></div>
                        </div>
                        <?php endif; ?>

                        <?php if ($guardianFullName): ?>
                        <div class="ph-id-field">
                            <div class="ph-id-label">PARENT / GUARDIAN<?= $guardianRelationship ? ' (' . strtoupper($guardianRelationship) . ')' : '' ?></div>
                            <div class="ph-id-value ph-id-value-guardian"><?= $guardianFullName ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="ph-id-footer">
                    <i class="bi bi-shield-fill-check"></i>
                    <span>Official Patient Record</span>
                </div>
            </div>

            <div class="bk-summary" role="list" aria-label="Appointment summary">
                <div class="bk-summary-item" role="listitem">
                    <span class="bk-summary-icon"><i class="bi bi-stethoscope"></i></span>
                    <div>
                        <span class="bk-summary-label">Consultation type</span>
                        <strong class="bk-summary-value" id="bkSumType">—</strong>
                        <span class="bk-summary-doctor" id="bkSumDoctor" hidden></span>
                    </div>
                </div>
                <div class="bk-summary-item" role="listitem">
                    <span class="bk-summary-icon"><i class="bi bi-calendar-event-fill"></i></span>
                    <div>
                        <span class="bk-summary-label">Date</span>
                        <strong class="bk-summary-value" id="bkSumDate">—</strong>
                    </div>
                </div>
                <div class="bk-summary-item" role="listitem">
                    <span class="bk-summary-icon"><i class="bi bi-clock-fill"></i></span>
                    <div>
                        <span class="bk-summary-label">Time</span>
                        <strong class="bk-summary-value" id="bkSumTime">—</strong>
                    </div>
                </div>
            </div>

            <div class="bk-remarks-group">
                <label for="bookRemarks" class="bk-label">
                    Reason for visit / remarks
                    <span class="bk-label-optional">optional</span>
                </label>
                <textarea name="remarks" id="bookRemarks" rows="3" class="bk-textarea usr-form-control" placeholder="e.g., cough for 3 days, follow-up on previous check-up…"></textarea>
            </div>

        </section>

    </div>

    <footer class="bk-footer">
        <p class="bk-status" id="bkStatus" aria-live="polite">
            <i class="bi bi-info-circle"></i>
            <span id="bkStatusText">Select a service, date and time slot.</span>
        </p>
        <div class="bk-footer-actions">
            <button type="button" class="usr-btn-secondary" id="bkBack" hidden><i class="bi bi-arrow-left"></i><span>Back</span></button>
            <button type="button" class="usr-btn-primary" id="bkContinue"><span>Continue</span><i class="bi bi-arrow-right"></i></button>
            <button type="submit" class="usr-btn-primary" id="bkSubmit" disabled hidden>
                <i class="bi bi-calendar-check-fill"></i> <span id="bkSubmitLabel">Schedule Appointment</span>
            </button>
            <button type="button" class="usr-btn-secondary" aria-label="Close appointment booking drawer" onclick="closeDrawer('bookAppointmentDrawer')">Close</button>
        </div>
    </footer>

</form>

<script src="<?= Router::url('/node_modules/fullcalendar/index.global.min.js') ?>"></script>
<script>
window.PC_BOOKING_PAYLOAD = <?= json_encode(
    $bookingPayload,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?>;
</script>
<?php
    $drawerContent = (string) ob_get_clean();
    $drawerId = 'bookAppointmentDrawer';
    $drawerTitle = 'Book Appointment';
    $drawerIcon = 'bi-calendar-plus-fill';
    $drawerWidth = '78vw';
    include dirname(__DIR__, 2) . '/components/drawer.php';

elseif ($role === 'staff' || $role === 'Administrator'):
    $walkInBloodTypes = ['Unknown', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    $walkInRelationships = ['Mother', 'Father', 'Legal Guardian', 'Grandmother', 'Grandfather', 'Aunt', 'Other'];
    $date = $date ?? date('Y-m-d');
?>
<div class="pc-drawer-overlay" id="walkInAppointmentDrawer-overlay" aria-hidden="true"></div>
<aside
    class="pc-drawer staff-walkin-drawer"
    id="walkInAppointmentDrawer"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="walkInDrawerTitle"
    tabindex="-1"
    data-persist-on-refresh="true"
>
    <header class="pc-drawer-header">
        <div class="pediatrician-appointment-drawer-heading">
            <h2 class="pc-drawer-title" id="walkInDrawerTitle">
                <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                <span>Walk-in appointment</span>
            </h2>
            <p class="staff-walkin-drawer-subtitle">Register the patient and guardian, schedule the visit, and issue a queue ticket.</p>
        </div>
        <button type="button" class="pc-drawer-close" data-drawer-close aria-label="Close drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>

    <form
        class="bk-form staff-walkin-form"
        id="walkInAppointmentForm"
        method="POST"
        enctype="multipart/form-data"
        autocomplete="off"
        novalidate
    >
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="create_walk_in_appointment">
        <input type="hidden" name="slot_id" id="walkInSlotId" value="0">
        <input type="hidden" name="appointment_date" id="walkInAppointmentDate" value="">
        <input type="hidden" name="existing_patient_id" id="walkInExistingPatientId" value="">
        <div class="bk-body" id="walkInWizardBody">
            <div class="bk-reg-stepper staff-walkin-stepper" id="walkInStepper" aria-label="Walk-in appointment steps">
                <?php
                $walkInSteps = [
                    1 => 'Patient',
                    2 => 'Service',
                    3 => 'Date',
                    4 => 'Time',
                    5 => 'Vitals',
                    6 => 'Review',
                ];
                foreach ($walkInSteps as $stepNumber => $stepLabel):
                ?>
                    <?php if ($stepNumber > 1): ?><div class="reg-stepper-line" id="walkInStepLine<?= $stepNumber - 1 ?>"></div><?php endif; ?>
                    <button class="reg-stepper-item <?= $stepNumber === 1 ? 'active' : '' ?>" type="button" data-step="<?= $stepNumber ?>" aria-label="Step <?= $stepNumber ?>: <?= $stepLabel ?>">
                        <span class="reg-step-badge"><?= $stepNumber ?></span>
                        <span class="reg-step-text"><span class="reg-step-num">Step <?= $stepNumber ?></span><span class="reg-step-name"><?= $stepLabel ?></span></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <section class="bk-section staff-walkin-step" id="walkInStep1" data-step="1">
                <div class="bk-section-head">
                    <span class="bk-section-badge">Step 1</span>
                    <h3 class="bk-section-title">Patient and guardian information</h3>
                    <p class="bk-section-sub">Enter the child's identification, baseline health details, and responsible guardian.</p>
                </div>
                <div class="reg-card staff-walkin-registration-card">
                    <div class="reg-card-header"><div class="reg-card-header-inner"><div><h4 class="reg-card-title">Patient (Child) Information</h4><p class="reg-card-subtitle">Demographic and medical identification of the child receiving pediatric care</p></div></div></div>
                    <div class="reg-card-body"><div class="reg-form-grid">
                        <div class="usr-form-group reg-full"><div class="reg-avatar-upload-card"><div class="reg-avatar-preview-wrap"><img id="walkInPhotoPreview" src="" alt="Child photo preview" class="reg-avatar-img" hidden><div id="walkInPhotoPlaceholder" class="reg-avatar-placeholder"><i class="bi bi-person-fill" aria-hidden="true"></i></div></div><div class="reg-avatar-meta"><label class="usr-form-label mb-1" for="walkInPhoto">Child profile photo <span class="usr-req">(required)</span></label><p class="reg-avatar-subtext">Upload a clear photo for patient identification. JPG, PNG, WEBP or GIF, up to 5 MB.</p><div class="reg-avatar-actions"><label for="walkInPhoto" class="reg-upload-btn"><i class="bi bi-camera-fill" aria-hidden="true"></i> Choose photo</label><span id="walkInPhotoFileName" class="reg-avatar-filename">No file chosen</span></div><input type="file" id="walkInPhoto" name="photo" accept="image/png,image/jpeg,image/webp,image/gif" required class="staff-walkin-file-input"></div></div></div>
                        <div class="reg-form-section-divider"><span><i class="bi bi-person-vcard" aria-hidden="true"></i> Child demographics &amp; identification</span></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInFirstName">Child first name <span class="usr-req">(required)</span></label><input type="text" id="walkInFirstName" name="first_name" class="reg-input" maxlength="50" required placeholder="First name" value="<?= htmlspecialchars($walkInFormData['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInMiddleName">Child middle name <span class="reg-opt">(optional)</span></label><input type="text" id="walkInMiddleName" name="middle_name" class="reg-input" maxlength="50" placeholder="Middle name" value="<?= htmlspecialchars($walkInFormData['middle_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInLastName">Child last name <span class="usr-req">(required)</span></label><input type="text" id="walkInLastName" name="last_name" class="reg-input" maxlength="50" required placeholder="Last name" value="<?= htmlspecialchars($walkInFormData['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInBirthDate">Date of birth <span class="usr-req">(required)</span></label><input type="date" id="walkInBirthDate" name="birth_date" class="reg-input" max="<?= date('Y-m-d') ?>" required value="<?= htmlspecialchars($walkInFormData['birth_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInBirthTime">Time of birth <span class="reg-opt">(optional)</span></label><input type="time" id="walkInBirthTime" name="birth_time" class="reg-input" value="<?= htmlspecialchars($walkInFormData['birth_time'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInSex">Biological sex <span class="usr-req">(required)</span></label><select id="walkInSex" name="sex" class="reg-select" required><option value="">-- Select Sex --</option><?php foreach (['Male', 'Female'] as $sex): ?><option value="<?= $sex ?>"><?= $sex ?></option><?php endforeach; ?></select></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInBloodType">Blood type <span class="reg-opt">(optional)</span></label><select id="walkInBloodType" name="blood_type" class="reg-select"><?php foreach ($walkInBloodTypes as $bloodType): ?><option value="<?= $bloodType ?>"><?= $bloodType ?></option><?php endforeach; ?></select></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInContact">Patient contact number <span class="reg-opt">(optional)</span></label><input type="tel" id="walkInContact" name="contact_number" class="reg-input" maxlength="11" pattern="[0-9]{11}" placeholder="09xxxxxxxxx" inputmode="numeric"></div>
                        <div class="usr-form-group"><label class="usr-form-label" for="walkInPhilhealth">PhilHealth identification no. <span class="reg-opt">(optional)</span></label><input type="text" id="walkInPhilhealth" name="philhealth_no" class="reg-input" maxlength="20" placeholder="xx-xxxxxxxxx-x"></div>
                        <div class="usr-form-group reg-full"><label class="usr-form-label" for="walkInAddress">Residential address <span class="usr-req">(required)</span></label><textarea id="walkInAddress" name="address" class="reg-textarea" rows="2" maxlength="255" placeholder="House/Street, Barangay, Municipality/City" required></textarea></div>
                    </div></div>
                </div>
                <div class="reg-card staff-walkin-registration-card"><div class="reg-card-header"><div class="reg-card-header-inner"><div><h4 class="reg-card-title">Parent / Legal Guardian Information</h4><p class="reg-card-subtitle">Primary legal representative responsible for medical consent and clinic visits</p></div></div></div><div class="reg-card-body"><div class="reg-form-grid">
                    <div class="usr-form-group"><label class="usr-form-label" for="walkInGuardianFirst">Guardian first name <span class="usr-req">(required)</span></label><input type="text" id="walkInGuardianFirst" name="guardian_first_name" class="reg-input" maxlength="50" required placeholder="Guardian first name"></div>
                    <div class="usr-form-group"><label class="usr-form-label" for="walkInGuardianMiddle">Guardian middle name <span class="reg-opt">(optional)</span></label><input type="text" id="walkInGuardianMiddle" name="guardian_middle_name" class="reg-input" maxlength="50" placeholder="Guardian middle name"></div>
                    <div class="usr-form-group"><label class="usr-form-label" for="walkInGuardianLast">Guardian last name <span class="usr-req">(required)</span></label><input type="text" id="walkInGuardianLast" name="guardian_last_name" class="reg-input" maxlength="50" required placeholder="Guardian last name"></div>
                    <div class="usr-form-group"><label class="usr-form-label" for="walkInGuardianRelationship">Relationship to patient <span class="usr-req">(required)</span></label><select id="walkInGuardianRelationship" name="guardian_relationship" class="reg-select" required><option value="">-- Select Relationship --</option><?php foreach ($walkInRelationships as $relationship): ?><option value="<?= $relationship ?>"><?= $relationship ?></option><?php endforeach; ?></select></div>
                    <div class="usr-form-group"><label class="usr-form-label" for="walkInGuardianContact">Guardian contact number <span class="usr-req">(required)</span></label><input type="tel" id="walkInGuardianContact" name="guardian_contact" class="reg-input" maxlength="11" pattern="[0-9]{11}" placeholder="09xxxxxxxxx" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)" required></div>
                    <div class="usr-form-group"><label class="usr-form-label" for="walkInGuardianEmail">Email <span class="reg-opt">(optional)</span></label><input type="email" id="walkInGuardianEmail" name="guardian_email" class="reg-input" maxlength="100" placeholder="guardian@example.com"></div>
                    <div class="usr-form-group reg-full"><label class="usr-form-label" for="walkInGuardianAddress">Guardian address <span class="reg-opt">(optional)</span></label><textarea id="walkInGuardianAddress" name="guardian_address" class="reg-textarea" rows="2" maxlength="255" placeholder="House/Street, Barangay, Municipality/City"></textarea></div>
                </div></div></div>
            </section>

            <section class="bk-section staff-walkin-step" id="walkInStep2" data-step="2" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 2</span><h3 class="bk-section-title">Select a service</h3><p class="bk-section-sub">Choose the visit type and assigned pediatrician for this walk-in patient.</p></div>
                <div class="bk-types" role="radiogroup" aria-label="Walk-in service types">
                    <?php foreach ($services as $service): ?>
                        <?php
                        $walkInDoctorName = trim(implode(' ', array_filter([
                            $service['doctor_first_name'] ?? '',
                            $service['doctor_middle_name'] ?? '',
                            $service['doctor_last_name'] ?? '',
                            $service['doctor_suffix'] ?? '',
                        ], static fn ($part): bool => trim((string) $part) !== '')));
                        $isServiceDisabled = in_array($service['service_code'] ?? '', ['PEDI_IMMUNIZATION', 'ACUTE_SICK_CARE'], true)
                            || in_array((int) ($service['service_id'] ?? 0), [2, 3], true);
                        ?>
                        <label class="bk-type <?= $isServiceDisabled ? 'is-disabled' : '' ?>"
                            data-value="<?= htmlspecialchars((string) ($service['service_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-doctor-id="<?= (int) ($service['pediatrician_id'] ?? 0) ?>"
                            data-doctor-name="<?= htmlspecialchars($walkInDoctorName, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $isServiceDisabled ? 'aria-disabled="true"' : '' ?>
                        >
                            <input class="bk-type-radio" type="radio" name="service_id" value="<?= (int) ($service['service_id'] ?? 0) ?>" <?= (int) ($walkInFormData['service_id'] ?? 0) === (int) ($service['service_id'] ?? 0) ? 'checked' : '' ?> <?= $isServiceDisabled ? 'disabled' : '' ?>>
                            <span class="bk-type-icon"><i class="bi <?= htmlspecialchars((string) ($service['icon'] ?? 'bi-heart-pulse'), ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
                            <span class="bk-type-body">
                                <span class="bk-type-title"><?= htmlspecialchars((string) ($service['service_name'] ?? 'Consultation'), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($isServiceDisabled): ?>
                                    <span class="bk-type-badge-disabled"><i class="bi bi-clock-history"></i> Coming Soon</span>
                                <?php endif; ?>
                                <span class="bk-type-desc"><?= htmlspecialchars((string) ($service['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="bk-type-doctor"><?= $walkInDoctorName !== '' ? 'Dr. ' . htmlspecialchars($walkInDoctorName, ENT_QUOTES, 'UTF-8') : 'Doctor not assigned' ?></span>
                            </span>
                            <span class="bk-type-check"><i class="bi bi-check-circle-fill" aria-hidden="true"></i></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="bk-section staff-walkin-step" id="walkInStep3" data-step="3" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 3</span><h3 class="bk-section-title">Choose an appointment date</h3><p class="bk-section-sub">Select an open date with available time slots.</p></div>
                <div id="walkInDateHint" class="bk-empty"><span class="bk-empty-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><span class="bk-empty-text" id="walkInDateHintText">Select a service first to see available dates.</span></div>
                <div id="walkInNoCalendar" class="bk-notice bk-notice--info" hidden><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><span>No clinic schedule is published for the selected service.</span></div>
                <div class="bk-calendar-stage" id="walkInCalendarStage" hidden><div id="bkCalendar"></div><div class="bk-legend" aria-label="Calendar legend"><span class="bk-legend-item"><i class="bk-dot bk-dot--open"></i>Open</span><span class="bk-legend-item"><i class="bk-dot bk-dot--limited"></i>Limited</span><span class="bk-legend-item"><i class="bk-dot bk-dot--full"></i>Fully booked</span></div></div>
                <div class="bk-daynote" id="walkInDayNote" hidden><i class="bi bi-calendar-event" aria-hidden="true"></i><span id="walkInDayNoteText"></span></div>
            </section>

            <section class="bk-section staff-walkin-step" id="walkInStep4" data-step="4" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 4</span><h3 class="bk-section-title">Choose a time slot</h3><p class="bk-section-sub">Walk-in appointments are added to the selected pediatrician's waiting queue.</p></div>
                <div class="bk-slot-legend"><span class="bk-legend-item"><i class="bk-swatch bk-swatch--avail"></i>Available</span><span class="bk-legend-item"><i class="bk-swatch bk-swatch--sel"></i>Selected</span><span class="bk-legend-item"><i class="bk-swatch bk-swatch--filled"></i>Filled</span></div>
                <div id="walkInSlotHint" class="bk-empty"><span class="bk-empty-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><span class="bk-empty-text">Choose a date first to see available times.</span></div>
                <div id="walkInTimeCalendar" class="bk-ampm-wrap" hidden><div id="walkInColAm" class="bk-ampm-col" hidden><div class="bk-ampm-title"><span><i class="bi bi-sun-fill" aria-hidden="true"></i> Morning</span><span id="walkInCountAm" class="bk-ampm-badge"></span></div><div id="walkInGridAm" class="bk-ampm-grid"></div></div><div id="walkInColPm" class="bk-ampm-col" hidden><div class="bk-ampm-title"><span><i class="bi bi-cloud-sun-fill" aria-hidden="true"></i> Afternoon</span><span id="walkInCountPm" class="bk-ampm-badge"></span></div><div id="walkInGridPm" class="bk-ampm-grid"></div></div></div>
            </section>

            <section class="bk-section staff-walkin-step" id="walkInStep5" data-step="5" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 5</span><h3 class="bk-section-title">Record pediatric vital signs</h3><p class="bk-section-sub">Enter the measurements collected at reception or triage. At least one measurement is required; blood pressure must include both values.</p></div>
                <div class="reg-card staff-walkin-registration-card">
                    <div class="reg-card-header"><div class="reg-card-header-inner"><span class="reg-step-circle"><i class="bi bi-heart-pulse" aria-hidden="true"></i></span><div><h4 class="reg-card-title">Vitals &amp; measurements</h4><p class="reg-card-subtitle">Values are range-checked and saved with this patient and appointment.</p></div></div></div>
                    <div class="reg-card-body"><div class="reg-form-grid">
                        <div class="usr-form-group reg-full">
                            <div class="table-ui rx-pedia-table-panel" id="walkInVitalSignsPanel">
                                <div id="walkInVitalSignsRows"></div>
                                <input class="pc-vital-source" type="number" id="walkInTemperature" name="temperature_c" data-vital-measurement min="25" max="45" step="0.1" inputmode="decimal" placeholder="e.g. 37.0" value="">
                                <input class="pc-vital-source" type="number" id="walkInPulse" name="pulse_rate_bpm" data-vital-measurement min="1" max="300" step="1" inputmode="numeric" placeholder="Beats per minute" value="">
                                <input class="pc-vital-source" type="number" id="walkInRespiratoryRate" name="respiratory_rate_per_min" data-vital-measurement min="1" max="150" step="1" inputmode="numeric" placeholder="Breaths per minute" value="">
                                <input class="pc-vital-source" type="number" id="walkInOxygenSaturation" name="oxygen_saturation_pct" data-vital-measurement min="0" max="100" step="0.01" inputmode="decimal" placeholder="e.g. 98" value="">
                                <input class="pc-vital-source" type="number" id="walkInSystolic" name="systolic_bp_mmhg" data-vital-measurement min="1" max="300" step="1" inputmode="numeric" placeholder="Top number" value="">
                                <input class="pc-vital-source" type="number" id="walkInDiastolic" name="diastolic_bp_mmhg" data-vital-measurement min="1" max="200" step="1" inputmode="numeric" placeholder="Bottom number" value="">
                                <input class="pc-vital-source" type="number" id="walkInWeight" name="weight_kg" data-vital-measurement min="0.001" max="300" step="0.001" inputmode="decimal" placeholder="e.g. 12.500" value="">
                                <input class="pc-vital-source" type="number" id="walkInHeight" name="height_cm" data-vital-measurement min="0.1" max="250" step="0.1" inputmode="decimal" placeholder="e.g. 85.0" value="">
                                <input class="pc-vital-source" type="number" id="walkInHeadCircumference" name="head_circumference_cm" data-vital-measurement min="10" max="100" step="0.1" inputmode="decimal" placeholder="e.g. 45.0" value="">
                            </div>
                        </div>
                        <div class="usr-form-group reg-full"><label class="usr-form-label" for="walkInVitalNotes">Measurement notes <span class="reg-opt">(optional)</span></label><textarea class="reg-textarea" id="walkInVitalNotes" name="vital_notes" rows="2" maxlength="1000" placeholder="Optional context for these measurements"></textarea></div>
                    </div></div>
                </div>
            </section>

            <section class="bk-section staff-walkin-step" id="walkInStep6" data-step="6" hidden>
                <div class="bk-section-head"><span class="bk-section-badge">Step 6</span><h3 class="bk-section-title">Review walk-in appointment</h3><p class="bk-section-sub">Confirm the patient, guardian, service, date, time, and vital signs before adding them to the clinic queue.</p></div>

                <div class="ph-national-id">
                    <div class="ph-id-header">
                        <div class="ph-id-logo"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></div>
                        <div class="ph-id-header-text">
                            <div class="ph-id-title"><?= htmlspecialchars(strtoupper((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME'))) ?></div>
                            <div class="ph-id-subtitle">Pediatric Patient ID</div>
                        </div>
                        <div class="ph-id-flag" aria-hidden="true">
                            <div class="ph-flag-stripe ph-flag-blue"></div>
                            <div class="ph-flag-stripe ph-flag-red"></div>
                        </div>
                    </div>

                    <div class="ph-id-body">
                        <div class="ph-id-photo-section">
                            <img id="walkInReviewPhoto" class="ph-id-photo" src="" alt="Patient photo preview" hidden>
                            <div id="walkInReviewPlaceholder" class="ph-id-photo-placeholder"><i class="bi bi-person-fill" aria-hidden="true"></i></div>
                            <button type="button" class="pi-info-button" data-patient-info-button hidden>
                                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                                <span>Patient information</span>
                            </button>
                        </div>

                        <div class="ph-id-info-section">
                            <div class="ph-id-field">
                                <div class="ph-id-label">PATIENT ID NO.</div>
                                <div class="ph-id-value ph-id-value-primary" id="walkInReviewPatientId">WALK-IN</div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">FULL NAME</div>
                                <div class="ph-id-value ph-id-value-name" id="walkInReviewPatientName">Patient Name</div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">DATE OF BIRTH</div>
                                    <div class="ph-id-value" id="walkInReviewBirthDate">—</div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">SEX</div>
                                    <div class="ph-id-value" id="walkInReviewSex">—</div>
                                </div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">BLOOD TYPE</div>
                                    <div class="ph-id-value" id="walkInReviewBloodType">Unknown</div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">CONTACT NO.</div>
                                    <div class="ph-id-value" id="walkInReviewPatientContact">—</div>
                                </div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">ADDRESS</div>
                                <div class="ph-id-value ph-id-value-address" id="walkInReviewAddress">—</div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">PARENT / GUARDIAN</div>
                                <div class="ph-id-value ph-id-value-guardian" id="walkInReviewGuardian">Guardian Name</div>
                            </div>
                        </div>
                    </div>

                    <div class="ph-id-footer">
                        <i class="bi bi-shield-fill-check" aria-hidden="true"></i>
                        <span>Official Patient Record</span>
                    </div>
                </div>

                <div class="bk-summary staff-walkin-review-summary" role="list" aria-label="Walk-in appointment summary">
                    <div class="bk-summary-item" role="listitem">
                        <span class="bk-summary-icon"><i class="bi bi-stethoscope" aria-hidden="true"></i></span>
                        <div>
                            <span class="bk-summary-label">Service</span>
                            <strong class="bk-summary-value" id="walkInSummaryService">—</strong>
                            <span class="bk-summary-doctor" id="walkInSummaryDoctor"></span>
                        </div>
                    </div>
                    <div class="bk-summary-item" role="listitem">
                        <span class="bk-summary-icon"><i class="bi bi-calendar-event-fill" aria-hidden="true"></i></span>
                        <div>
                            <span class="bk-summary-label">Date</span>
                            <strong class="bk-summary-value" id="walkInSummaryDate">—</strong>
                        </div>
                    </div>
                    <div class="bk-summary-item" role="listitem">
                        <span class="bk-summary-icon"><i class="bi bi-clock-fill" aria-hidden="true"></i></span>
                        <div>
                            <span class="bk-summary-label">Time</span>
                            <strong class="bk-summary-value" id="walkInSummaryTime">—</strong>
                        </div>
                    </div>
                    <div class="bk-summary-item staff-walkin-queue-preview" role="listitem" aria-live="polite">
                        <span class="bk-summary-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                        <div>
                            <span class="bk-summary-label">Queue preview</span>
                            <strong class="bk-summary-value" id="walkInSummaryQueueNumber">Select a time</strong>
                            <span class="bk-summary-doctor">Confirmed when saved</span>
                        </div>
                    </div>
                </div>

                <div class="staff-walkin-review-grid">
                    <div class="staff-walkin-review-card staff-walkin-profile-card">
                        <div class="staff-walkin-card-header">
                            <span class="staff-walkin-card-badge"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                            <h4 class="staff-walkin-review-card-title">Guardian &amp; care notes</h4>
                        </div>
                        <ul class="staff-walkin-review-list">
                            <li><span>Guardian</span><strong id="walkInReviewGuardianDetail">—</strong></li>
                            <li><span>Relationship</span><strong id="walkInReviewRelationship">—</strong></li>
                            <li><span>Guardian contact</span><strong id="walkInReviewGuardianContact">—</strong></li>
                        </ul>
                    </div>
                </div>

                <div class="staff-walkin-review-card staff-walkin-profile-card staff-walkin-vitals-review-card">
                    <div class="staff-walkin-card-header">
                        <span class="staff-walkin-card-badge"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></span>
                        <h4 class="staff-walkin-review-card-title">Vital signs recorded</h4>
                    </div>
                    <ul class="staff-walkin-review-list" id="walkInReviewVitalSigns">
                        <li><span>Measurements</span><strong>No vital signs recorded</strong></li>
                    </ul>
                </div>

                <div class="bk-remarks-group"><label for="walkInRemarks" class="bk-label">Reason for visit / remarks <span class="bk-label-optional">optional</span></label><textarea name="remarks" id="walkInRemarks" rows="3" class="bk-textarea usr-form-control" maxlength="255" placeholder="Brief reason for the visit"></textarea></div>
            </section>
        </div>

        <footer class="bk-footer staff-walkin-footer">
            <p class="bk-status" id="walkInStatus" aria-live="polite"><i class="bi bi-info-circle" aria-hidden="true"></i><span id="walkInStatusText">Enter patient and guardian information to begin.</span></p>
            <div class="bk-footer-actions">
                <button type="button" class="usr-btn-secondary" id="walkInClearStep1" hidden><i class="bi bi-x-circle" aria-hidden="true"></i><span>Clear</span></button>
                <button type="button" class="usr-btn-secondary" id="walkInBack" hidden><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Back</span></button>
                <button type="button" class="usr-btn-primary" id="walkInContinue"><span>Continue</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                <button type="submit" class="usr-btn-primary" id="walkInSubmit" hidden><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Add appointment</span></button>
                <button type="button" class="usr-btn-secondary" data-drawer-close aria-label="Close walk-in appointment drawer">Close</button>
            </div>
        </footer>
    </form>
</aside>
<?php endif; ?>

<?php if ($role === 'staff'): ?>
<link rel="stylesheet" href="<?= Router::url('/public/styles/features/appointment/patient_autocomplete.css?v=20261018-nocomment1') ?>">
<script src="<?= Router::url('/public/scripts/features/appointment/patient_autocomplete.js?v=20261018-guardian1') ?>"></script>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/features/patient/patient_information.php'; ?>
