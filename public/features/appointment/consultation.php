<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Session;

ComponentAccessMiddleware::handle(__DIR__);

$currentRole = (string) Session::get('user_role', '');
$isStaffView = in_array($currentRole, ['Staff', 'Receptionist', 'Administrator'], true);
?>
<div class="pc-drawer-overlay" id="pediatricianAppointmentDrawer-overlay" aria-hidden="true"></div>
<aside
    class="pc-drawer pediatrician-appointment-drawer <?= $isStaffView ? 'staff-appointment-view-only' : '' ?>"
    id="pediatricianAppointmentDrawer"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="appointmentDrawerHeading"
    tabindex="-1"
    data-persist-on-refresh="true"
    data-user-role="<?= htmlspecialchars($currentRole, ENT_QUOTES, 'UTF-8') ?>"
>
    <header class="pc-drawer-header">
        <div class="pediatrician-appointment-drawer-heading">
            <h2 class="pc-drawer-title" id="appointmentDrawerHeading">
                <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                <span>Appointment &amp; Consultation</span>
            </h2>
        </div>
        <button type="button" class="pc-drawer-close" data-drawer-close aria-label="Close drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>

    <div class="pc-drawer-content pediatrician-appointment-drawer-content">
        <div class="bk-body">
            <div class="pediatrician-appointment-queue-progress" id="appointmentDrawerQueueProgress" hidden></div>
            <section class="bk-section">
                <div class="bk-section-head">
                    <h3 class="bk-section-title">Appointment Information</h3>
                    <p class="bk-section-sub">Patient and scheduled consultation details recorded for this appointment.</p>
                </div>
                <div class="ph-national-id">
                    <div class="ph-id-header">
                        <div class="ph-id-logo"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></div>
                        <div class="ph-id-header-text">
                            <div class="ph-id-title"><?= htmlspecialchars(strtoupper((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME'))) ?></div>
                            <div class="ph-id-subtitle">Pediatric Patient ID</div>
                        </div>
                        <div class="ph-id-flag" aria-label="Philippine flag">
                            <div class="ph-flag-stripe ph-flag-blue"></div>
                            <div class="ph-flag-stripe ph-flag-red"></div>
                        </div>
                    </div>
                    <div class="ph-id-body">
                        <div class="ph-id-photo-section">
                            <div id="appointmentDrawerPatientPhoto"></div>
                            <button type="button" class="pi-info-button" data-patient-info-button hidden>
                                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                                <span>Patient information</span>
                            </button>
                        </div>
                        <div class="ph-id-info-section">
                            <div class="ph-id-field">
                                <div class="ph-id-label">PATIENT ID NO.</div>
                                <div class="ph-id-value ph-id-value-primary" id="appointmentDrawerPatientId"></div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">FULL NAME</div>
                                <div class="ph-id-value ph-id-value-name" id="appointmentDrawerPatientName"></div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">DATE OF BIRTH</div>
                                    <div class="ph-id-value" id="appointmentDrawerBirthDate"></div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">SEX</div>
                                    <div class="ph-id-value" id="appointmentDrawerSex"></div>
                                </div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">BLOOD TYPE</div>
                                    <div class="ph-id-value" id="appointmentDrawerBloodType"></div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">PHILHEALTH NO.</div>
                                    <div class="ph-id-value" id="appointmentDrawerPhilhealth"></div>
                                </div>
                            </div>
                            <div class="ph-id-field" id="appointmentDrawerAddressField" hidden>
                                <div class="ph-id-label">ADDRESS</div>
                                <div class="ph-id-value ph-id-value-address" id="appointmentDrawerAddress"></div>
                            </div>
                            <div class="ph-id-field" id="appointmentDrawerGuardianCardField" hidden>
                                <div class="ph-id-label" id="appointmentDrawerGuardianCardLabel">PARENT / GUARDIAN</div>
                                <div class="ph-id-value ph-id-value-guardian" id="appointmentDrawerGuardianCardName"></div>
                            </div>
                        </div>
                    </div>
                    <div class="ph-id-footer">
                        <i class="bi bi-shield-fill-check" aria-hidden="true"></i>
                        <span>Official Patient Record</span>
                    </div>
                </div>
                <div class="pediatrician-appointment-summary" role="list" aria-label="Appointment details">
                    <div class="pediatrician-appointment-summary-item" role="listitem">
                        <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-stethoscope"></i></span>
                        <div>
                            <span class="pediatrician-appointment-summary-label">Service</span>
                            <strong class="pediatrician-appointment-summary-value" id="appointmentDrawerService">—</strong>
                        </div>
                    </div>
                    <div class="pediatrician-appointment-summary-item" role="listitem">
                        <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-calendar-event-fill"></i></span>
                        <div>
                            <span class="pediatrician-appointment-summary-label">Date</span>
                            <strong class="pediatrician-appointment-summary-value" id="appointmentDrawerDate">—</strong>
                        </div>
                    </div>
                    <div class="pediatrician-appointment-summary-item" role="listitem">
                        <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-clock-fill"></i></span>
                        <div>
                            <span class="pediatrician-appointment-summary-label">Time</span>
                            <strong class="pediatrician-appointment-summary-value" id="appointmentDrawerTime">—</strong>
                        </div>
                    </div>
                    <div class="pediatrician-appointment-summary-item pediatrician-appointment-summary-remarks" id="appointmentDrawerRemarksField" role="listitem" hidden>
                        <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-chat-left-text-fill"></i></span>
                        <div>
                            <span class="pediatrician-appointment-summary-label">Reason for visit / remarks</span>
                            <p class="pediatrician-appointment-summary-value" id="appointmentDrawerRemarks"></p>
                        </div>
                    </div>
                </div>

                <section class="pediatrician-wellness-card" id="appointmentDrawerWellness" hidden aria-labelledby="appointmentDrawerWellnessTitle">
                    <div class="pediatrician-wellness-header">
                        <div class="pediatrician-wellness-title-wrap">
                            <span class="pediatrician-wellness-badge"><i class="bi bi-clipboard2-pulse-fill" aria-hidden="true"></i> Clinical Documentation</span>
                            <h4 id="appointmentDrawerWellnessTitle" class="pediatrician-wellness-title">Patient Wellness Record</h4>
                            <p class="pediatrician-wellness-sub">Update clinical findings across encounter, physical examination, screening, and immunization records.</p>
                        </div>
                        <div class="pediatrician-wellness-header-actions">
                            <button class="pediatrician-wellness-clear-btn" type="button" id="appointmentDrawerWellnessClearBtn" hidden>
                                <i class="bi bi-x-circle" aria-hidden="true"></i>
                                <span>Clear</span>
                            </button>
                            <button class="pediatrician-wellness-save-btn" type="button" id="appointmentDrawerWellnessSaveBtn" hidden>
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                <span>Save</span>
                            </button>
                            <button class="pediatrician-wellness-cancel-btn" type="button" id="appointmentDrawerWellnessCancelBtn" hidden>
                                <i class="bi bi-x-circle" aria-hidden="true"></i>
                                <span>Cancel</span>
                            </button>
                            <button type="button" class="pediatrician-wellness-edit-btn" id="appointmentDrawerWellnessEditBtn" aria-label="Edit clinical documentation" hidden>
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                <span>Edit</span>
                            </button>
                        </div>
                    </div>

                    <div class="pediatrician-wellness-tabs" role="tablist" aria-label="Wellness clinical sections">
                        <button type="button" class="pediatrician-wellness-tab <?= $isStaffView ? 'active' : '' ?>" role="tab" aria-selected="<?= $isStaffView ? 'true' : 'false' ?>" data-wellness-tab="vitals" id="tab-vitals" aria-controls="pane-vitals">
                            <i class="bi bi-heart-pulse-fill" aria-hidden="true"></i>
                            <span>1. Vital Signs</span>
                        </button>
                        <button type="button" class="pediatrician-wellness-tab <?= $isStaffView ? 'is-disabled' : '' ?>" role="tab" aria-selected="false" data-wellness-tab="exam" id="tab-exam" aria-controls="pane-exam" <?= $isStaffView ? 'disabled="disabled" aria-disabled="true" title="Physical Exam is restricted to the pediatrician."' : '' ?>>
                            <i class="bi bi-heart-pulse" aria-hidden="true"></i>
                            <span>2. Physical Exam</span>
                        </button>
                        <button type="button" class="pediatrician-wellness-tab <?= $isStaffView ? 'is-disabled' : '' ?>" role="tab" aria-selected="false" data-wellness-tab="screening" id="tab-screening" aria-controls="pane-screening" <?= $isStaffView ? 'disabled="disabled" aria-disabled="true" title="Developmental Screening is restricted to the pediatrician."' : '' ?>>
                            <i class="bi bi-activity" aria-hidden="true"></i>
                            <span>3. Developmental Screening</span>
                        </button>
                        <button type="button" class="pediatrician-wellness-tab <?= $isStaffView ? 'is-disabled' : '' ?>" role="tab" aria-selected="false" data-wellness-tab="immunization" id="tab-immunization" aria-controls="pane-immunization" <?= $isStaffView ? 'disabled="disabled" aria-disabled="true" title="Immunization is restricted to the pediatrician."' : '' ?>>
                            <i class="bi bi-shield-fill-plus" aria-hidden="true"></i>
                            <span>4. Immunization</span>
                        </button>
                        <button type="button" class="pediatrician-wellness-tab <?= $isStaffView ? 'is-disabled' : 'active' ?>" role="tab" aria-selected="<?= $isStaffView ? 'false' : 'true' ?>" data-wellness-tab="encounter" id="tab-encounter" aria-controls="pane-encounter" <?= $isStaffView ? 'disabled="disabled" aria-disabled="true" title="Encounter &amp; History is restricted to the pediatrician."' : '' ?>>
                            <i class="bi bi-journal-medical" aria-hidden="true"></i>
                            <span>5. Encounter &amp; History</span>
                        </button>
                        <button type="button" class="pediatrician-wellness-tab <?= $isStaffView ? 'is-disabled' : '' ?>" role="tab" aria-selected="false" data-wellness-tab="prescriptions" id="tab-prescriptions" aria-controls="pane-prescriptions" <?= $isStaffView ? 'disabled="disabled" aria-disabled="true" title="E-Prescriptions are restricted to the pediatrician."' : '' ?>>
                            <i class="bi bi-prescription2" aria-hidden="true"></i>
                            <span>6. E-Prescriptions</span>
                        </button>
                    </div>

                    <div id="appointmentDrawerWellnessDisplay" class="pediatrician-wellness-display" hidden>

                        <div class="pediatrician-wellness-pane active" id="disp-pane-encounter" role="tabpanel" aria-labelledby="tab-encounter">
                            <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="dispWellnessEncounterHistoryPanel" style="margin-bottom: 20px;">
                                <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="bi bi-clipboard2-pulse" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                        <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Encounter &amp; History Details</span>
                                    </div>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                        Recorded encounter and history details for this consultation.
                                    </p>
                                </div>
                                <div id="dispWellnessEncounterHistoryRows"></div>
                            </div>

                            <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                                <span class="pediatrician-wellness-item-label">Anticipatory&nbsp;Guidance</span>
                                <p class="pediatrician-wellness-item-text" id="disp_anticipatory_guidance">—</p>
                            </div>
                            <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                                <span class="pediatrician-wellness-item-label">Clinical Assessment</span>
                                <p class="pediatrician-wellness-item-text" id="disp_clinical_assessment">—</p>
                            </div>
                            <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                                <span class="pediatrician-wellness-item-label">Treatment Plan &amp; Recommendations</span>
                                <p class="pediatrician-wellness-item-text" id="disp_treatment_plan">—</p>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="disp-pane-exam" role="tabpanel" aria-labelledby="tab-exam" hidden>
                            <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="dispWellnessPhysicalExamPanel" style="margin-bottom: 20px;">
                                <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="bi bi-stethoscope" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                        <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Physical Examination Findings</span>
                                    </div>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                        Recorded physical examination findings for this consultation.
                                    </p>
                                </div>
                                <div id="dispWellnessPhysicalExamRows"></div>
                            </div>

                            <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                                <span class="pediatrician-wellness-item-label">Physical Exam Abnormalities / Notes</span>
                                <p class="pediatrician-wellness-item-text" id="disp_pe_exam_abnormal_notes">—</p>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="disp-pane-screening" role="tabpanel" aria-labelledby="tab-screening" hidden>

                            <div class="pediatrician-wellness-milestone-disp-box" id="dispMilestonesContainer">
                                <div class="pediatrician-wellness-milestone-disp-head">
                                    <div class="pediatrician-wellness-milestone-title-group">
                                        <span class="pediatrician-wellness-item-label" style="font-size:13px; font-weight:700; color:#0f172a;">Developmental Milestones Attainment</span>
                                    </div>
                                    <span class="pediatrician-wellness-milestone-age-tag" id="dispMilestoneBracketBadge">—</span>
                                </div>
                                <div class="pediatrician-wellness-milestone-disp-chips" id="dispMilestonesList">
                                    <em style="color:#64748b; font-size:12px;">No milestones evaluated.</em>
                                </div>
                            </div>

                            <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="dispWellnessDevelopmentalDomainPanel" style="margin-bottom: 20px;">
                                <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="bi bi-person-walking" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                        <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Developmental Milestones &amp; Functional Domains</span>
                                    </div>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                        Age-specific motor, language, and social skills evaluation according to WHO milestone standards.
                                    </p>
                                </div>
                                <div id="dispWellnessDevelopmentalDomainRows"></div>
                            </div>

                            <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="dispWellnessClinicalScreeningPanel" style="margin-bottom: 20px;">
                                <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="bi bi-clipboard2-data" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                        <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Clinical Screening Status</span>
                                    </div>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                        Recorded clinical screening evaluations for this consultation.
                                    </p>
                                </div>
                                <div id="dispWellnessClinicalScreeningRows"></div>
                            </div>

                            <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                                <span class="pediatrician-wellness-item-label">Screening Recommendations</span>
                                <p class="pediatrician-wellness-item-text" id="disp_sc_screening_recommendations">—</p>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="disp-pane-immunization" role="tabpanel" aria-labelledby="tab-immunization" hidden>
                            <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="dispWellnessImmunizationPanel" style="margin-bottom: 20px;">
                                <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="bi bi-shield-fill-plus" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                        <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Administered Immunizations</span>
                                    </div>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                        Recorded immunizations administered during this consultation.
                                    </p>
                                </div>
                                <div class="appt-scroll-hint" id="dispWellnessImmunizationRowsScrollHint" hidden>
                                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                    <span>Scroll horizontally to view all columns</span>
                                </div>
                                <div id="dispWellnessImmunizationRows"></div>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="disp-pane-vitals" role="tabpanel" aria-labelledby="tab-vitals" hidden>
                            <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="dispWellnessVitalSignsPanel" style="margin-bottom: 20px;">
                                <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="bi bi-heart-pulse" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                        <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Vital Signs Measurements</span>
                                    </div>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                        Recorded vital signs measurements for this consultation.
                                    </p>
                                </div>
                                <div id="dispWellnessVitalSignsRows"></div>
                            </div>

                            <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                                <span class="pediatrician-wellness-item-label">Vital Signs Notes / Triage Observations</span>
                                <p class="pediatrician-wellness-item-text" id="disp_vt_vital_notes">—</p>
                            </div>

                            <div class="pediatrician-wellness-growth-chart-card" id="dispWhoGrowthChartContainer">
                                <div class="pediatrician-wellness-growth-chart-header">
                                    <div class="pediatrician-wellness-growth-chart-title-group">
                                        <div>
                                            <h5 class="pediatrician-wellness-growth-chart-title">Longitudinal WHO Child Growth Standard</h5>
                                            <p class="pediatrician-wellness-growth-chart-sub" id="dispWhoGrowthChartSubtitle">
                                                WHO Child Growth Standards (0–5 years / 0–60 months) • Latest official international reference standard (WHO MGRS).
                                                <a href="https://www.who.int/tools/child-growth-standards" target="_blank" rel="noopener noreferrer" class="pediatrician-growth-reference-link">
                                                    <span>View official WHO Growth Reference</span> <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="pediatrician-wellness-growth-chart-controls">
                                        <div class="pediatrician-growth-metric-toggles" role="group" aria-label="Select growth metric">
                                            <button type="button" class="pediatrician-growth-metric-btn active" data-metric="weight" data-target="disp">Weight</button>
                                            <button type="button" class="pediatrician-growth-metric-btn" data-metric="height" data-target="disp">Length / Height</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="pediatrician-wellness-growth-chart-badges" id="dispWhoGrowthSummaryBadges">
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-person"></i> <strong id="dispGrowthSexLabel">Sex: —</strong></span>
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-calendar3"></i> <strong id="dispGrowthAgeLabel">Age: —</strong></span>
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-activity"></i> <strong id="dispGrowthPercentileLabel">Status: —</strong></span>
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-bullseye"></i> <strong id="dispGrowthZScoreLabel">Comparison: —</strong></span>
                                </div>
                                <p class="pediatrician-wellness-growth-chart-notice" id="dispWhoGrowthRangeNotice" role="status" hidden></p>
                                <div class="pediatrician-wellness-growth-canvas-wrap">
                                    <canvas id="dispWhoGrowthCanvas" height="260"></canvas>
                                </div>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="disp-pane-prescriptions" role="tabpanel" aria-labelledby="tab-prescriptions" hidden>
                            <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="dispWellnessPrescriptionsPanel" style="margin-bottom: 20px;">
                                <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="bi bi-prescription2" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                        <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Issued Pediatric E-Prescriptions</span>
                                    </div>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                        Recorded e-prescriptions issued during this consultation.
                                    </p>
                                </div>
                                <div class="appt-scroll-hint" id="dispWellnessPrescriptionsRowsScrollHint" hidden>
                                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                    <span>Scroll horizontally to view all columns</span>
                                </div>
                                <div id="dispWellnessPrescriptionsRows"></div>
                            </div>
                        </div>
                    </div>

                    <form id="appointmentDrawerWellnessForm" class="pediatrician-wellness-form">

                        <div class="pediatrician-wellness-pane active" id="pane-encounter" role="tabpanel" aria-labelledby="tab-encounter">
                            <div class="pediatrician-wellness-grid">
                                <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="wellnessEncounterHistoryPanel" style="margin-bottom: 20px;">
                                    <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <i class="bi bi-clipboard2-pulse" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                            <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Encounter &amp; History Details</span>
                                        </div>
                                        <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                            Click any value cell to edit it &mdash; Milestone Stage and Feeding Modality open a dropdown, the feeding, sleep and elimination patterns take free text and the target date opens a date picker.
                                        </p>
                                    </div>
                                    <div id="wellnessEncounterHistoryRows"></div>
                                    <!-- Hidden form inputs to preserve form submission and serialization compatibility -->
                                    <input type="hidden" name="milestone_stage" id="form_milestone_stage" value="">
                                    <input type="hidden" name="feeding_modality" id="form_feeding_modality" value="">
                                    <input type="hidden" name="feeding_details" id="form_feeding_details" value="">
                                    <input type="hidden" name="sleep_pattern" id="form_sleep_pattern" value="">
                                    <input type="hidden" name="elimination_pattern" id="form_elimination_pattern" value="">
                                    <input type="hidden" name="next_visit_target_date" id="form_next_visit_target_date" value="">
                                </div>

                                <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                    <span class="pediatrician-wellness-label">Anticipatory&nbsp;Guidance</span>
                                    <textarea name="anticipatory_guidance" rows="2" class="pediatrician-wellness-textarea" placeholder="Safety, nutrition, sleep safety, dental hygiene advice provided to guardian..."></textarea>
                                </label>

                                <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                    <span class="pediatrician-wellness-label">Clinical Assessment</span>
                                    <textarea name="clinical_assessment" rows="2" class="pediatrician-wellness-textarea" placeholder="Overall pediatric growth, wellness assessment, active diagnoses or impression..."></textarea>
                                </label>

                                <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                    <span class="pediatrician-wellness-label">Treatment Plan &amp; Recommendations</span>
                                    <textarea name="treatment_plan" rows="2" class="pediatrician-wellness-textarea" placeholder="Prescriptions, supplements, lifestyle advice, laboratory referrals..."></textarea>
                                </label>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="pane-exam" role="tabpanel" aria-labelledby="tab-exam" hidden>
                            <div class="pediatrician-wellness-grid">
                                <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="wellnessPhysicalExamPanel" style="margin-bottom: 20px;">
                                    <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <i class="bi bi-stethoscope" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                            <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Physical Examination Findings</span>
                                        </div>
                                        <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                            Record the finding for each body system examined. Click any value cell to open its dropdown &mdash; green marks a normal finding, amber a benign variant to monitor, orange an abnormality to work up and red a sign that needs same-day referral.
                                        </p>
                                    </div>
                                    <div id="wellnessPhysicalExamRows"></div>
                                    <!-- Hidden form inputs to preserve form submission and serialization compatibility -->
                                    <input type="hidden" name="pe_general_appearance" id="form_pe_general_appearance" value="">
                                    <input type="hidden" name="pe_head_fontanelles" id="form_pe_head_fontanelles" value="">
                                    <input type="hidden" name="pe_eyes_red_reflex" id="form_pe_eyes_red_reflex" value="">
                                    <input type="hidden" name="pe_ears_nose_throat" id="form_pe_ears_nose_throat" value="">
                                    <input type="hidden" name="pe_teeth_and_gums" id="form_pe_teeth_and_gums" value="">
                                    <input type="hidden" name="pe_cardiovascular" id="form_pe_cardiovascular" value="">
                                    <input type="hidden" name="pe_respiratory_lungs" id="form_pe_respiratory_lungs" value="">
                                    <input type="hidden" name="pe_abdomen_and_umbilicus" id="form_pe_abdomen_and_umbilicus" value="">
                                    <input type="hidden" name="pe_genitourinary" id="form_pe_genitourinary" value="">
                                    <input type="hidden" name="pe_musculoskeletal_hips" id="form_pe_musculoskeletal_hips" value="">
                                    <input type="hidden" name="pe_spine_and_back" id="form_pe_spine_and_back" value="">
                                    <input type="hidden" name="pe_skin_and_integument" id="form_pe_skin_and_integument" value="">
                                    <input type="hidden" name="pe_neurological_reflexes" id="form_pe_neurological_reflexes" value="">
                                </div>

                                <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                    <span class="pediatrician-wellness-label">Physical Exam Abnormalities / Notes</span>
                                    <textarea name="pe_exam_abnormal_notes" rows="2" class="pediatrician-wellness-textarea" placeholder="Detail any abnormal findings or specific physical exam notes..."></textarea>
                                </label>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="pane-screening" role="tabpanel" aria-labelledby="tab-screening" hidden>

                            <div class="pediatrician-wellness-grid">
                                <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="wellnessDevelopmentalDomainPanel" style="margin-bottom: 24px;">
                                    <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <i class="bi bi-person-walking" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                            <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Developmental Milestones &amp; Functional Domains</span>
                                        </div>
                                        <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                            Assess age-specific motor, language, and social skills according to WHO milestone standards. Click any domain row or status badge to evaluate milestones in detail.
                                        </p>
                                    </div>
                                    <div class="appt-scroll-hint" id="wellnessDevelopmentalDomainRowsScrollHint" hidden>
                                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                        <span>Scroll horizontally to view all columns</span>
                                    </div>
                                    <div id="wellnessDevelopmentalDomainRows"></div>
                                    <!-- Hidden form inputs to preserve form submission and serialization compatibility -->
                                    <input type="hidden" name="sc_gross_motor_status" id="form_sc_gross_motor_status" value="">
                                    <input type="hidden" name="sc_gross_motor_notes" id="form_sc_gross_motor_notes" value="">
                                    <input type="hidden" name="sc_fine_motor_status" id="form_sc_fine_motor_status" value="">
                                    <input type="hidden" name="sc_fine_motor_notes" id="form_sc_fine_motor_notes" value="">
                                    <input type="hidden" name="sc_language_status" id="form_sc_language_status" value="">
                                    <input type="hidden" name="sc_language_notes" id="form_sc_language_notes" value="">
                                    <input type="hidden" name="sc_social_emotional_status" id="form_sc_social_emotional_status" value="">
                                    <input type="hidden" name="sc_social_emotional_notes" id="form_sc_social_emotional_notes" value="">
                                    <input type="hidden" name="milestone_bracket" id="milestoneBracketSelect" value="auto">
                                </div>

                                <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="wellnessClinicalScreeningPanel" style="margin-bottom: 20px;">
                                    <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <i class="bi bi-clipboard2-pulse" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                            <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Clinical &amp; Specialized Health Screeners</span>
                                        </div>
                                        <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                            Standardized questionnaires and targeted risk evaluations for autism (M-CHAT), sensory function, anemia, and lead exposure. Click any row to review questions and grade findings.
                                        </p>
                                    </div>
                                    <div class="appt-scroll-hint" id="wellnessClinicalScreeningRowsScrollHint" hidden>
                                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                        <span>Scroll horizontally to view all columns</span>
                                    </div>
                                    <div id="wellnessClinicalScreeningRows"></div>
                                    <!-- Hidden form inputs to preserve form submission and serialization compatibility -->
                                    <input type="hidden" name="sc_asq_developmental_result" id="form_sc_asq_developmental_result" value="">
                                    <input type="hidden" name="sc_mchat_autism_result" id="form_sc_mchat_autism_result" value="">
                                    <input type="hidden" name="sc_vision_screening_result" id="form_sc_vision_screening_result" value="">
                                    <input type="hidden" name="sc_hearing_screening_result" id="form_sc_hearing_screening_result" value="">
                                    <input type="hidden" name="sc_anemia_risk_level" id="form_sc_anemia_risk_level" value="">
                                    <input type="hidden" name="sc_lead_risk_level" id="form_sc_lead_risk_level" value="">
                                </div>

                                <div class="pediatrician-wellness-field pediatrician-wellness-field-wide" id="wellnessDevelopmentOverallResultBox" style="margin-bottom: 4px;">
                                    <span class="pediatrician-wellness-label">Development Screening Overall Result</span>
                                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding:12px 16px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px;">
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <i class="bi bi-clipboard2-data" style="font-size:18px; color:#0284c7;" aria-hidden="true"></i>
                                            <div>
                                                <div style="font-size:13px; font-weight:700; color:#0f172a;">Overall Developmental &amp; Clinical Screening Status</div>
                                                <div id="wellnessDevelopmentOverallResultSub" style="font-size:11.5px; color:#64748b;">Automatically computed from evaluated developmental domains and clinical screeners</div>
                                            </div>
                                        </div>
                                        <div style="display:flex; align-items:center; gap:8px;">
                                            <span id="wellnessDevelopmentOverallCountBadge" class="pediatrician-wellness-milestone-domain-score" hidden>0/9 Evaluated</span>
                                            <span id="wellnessDevelopmentOverallStatusBadge" class="pediatrician-wellness-milestone-domain-classification status-unspecified">-- Unspecified --</span>
                                        </div>
                                    </div>
                                </div>

                                <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                    <span class="pediatrician-wellness-label">Screening Recommendations</span>
                                    <textarea name="sc_screening_recommendations" rows="2" maxlength="2000" class="pediatrician-wellness-textarea" placeholder="Developmental interventions, therapy referrals, follow-up timeline..."></textarea>
                                </label>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="pane-immunization" role="tabpanel" aria-labelledby="tab-immunization" hidden>
                            <div class="pediatrician-wellness-rx-wrap" style="padding-top:0;">
                                <div class="usr-form-group reg-full reg-prescription-section reg-prescription-card" style="margin-bottom:0;">
                                    <label class="reg-prescription-toggle">
                                        <input type="checkbox" id="wellness_has_immunization" name="has_immunization" value="1">
                                        <span>Does the patient need any immunization?</span>
                                    </label>
                                    <p class="reg-prescription-help">Record vaccines administered during this visit including dose, lot number, and administration site.</p>
                                    <div id="wellnessImmunizationFields" class="reg-prescription-fields" hidden>
                                        <div class="table-ui rx-pedia-table-panel">
                                            <div class="appt-scroll-hint" id="wellnessImmunizationRowsScrollHint" hidden>
                                                <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                                <span>Scroll horizontally to view all columns</span>
                                            </div>
                                            <div id="wellnessImmunizationRows"></div>
                                        </div>
                                        <button type="button" id="wellnessAddImmunizationButton" class="reg-prescription-add">
                                            <i class="bi bi-plus-circle" aria-hidden="true"></i>
                                            <span>Add another immunization</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="pane-vitals" role="tabpanel" aria-labelledby="tab-vitals" hidden>
                            <div class="pediatrician-wellness-grid">
                                <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="wellnessVitalSignsPanel" style="margin-bottom: 20px;">
                                    <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <i class="bi bi-heart-pulse" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                            <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Vital Signs Measurements</span>
                                        </div>
                                        <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                            Click any measurement cell to type its value &mdash; each row keeps the unit shown in its label and the same accepted range as before, and changing weight or height refreshes the growth chart below.
                                        </p>
                                    </div>
                                    <div id="wellnessVitalSignsRows"></div>
                                    <!-- Hidden form inputs to preserve form submission and serialization compatibility -->
                                    <input type="hidden" name="vt_weight_kg" id="form_vt_weight_kg" value="">
                                    <input type="hidden" name="vt_height_cm" id="form_vt_height_cm" value="">
                                    <input type="hidden" name="vt_head_circumference_cm" id="form_vt_head_circumference_cm" value="">
                                    <input type="hidden" name="vt_temperature_c" id="form_vt_temperature_c" value="">
                                    <input type="hidden" name="vt_pulse_rate_bpm" id="form_vt_pulse_rate_bpm" value="">
                                    <input type="hidden" name="vt_respiratory_rate_per_min" id="form_vt_respiratory_rate_per_min" value="">
                                    <input type="hidden" name="vt_systolic_bp_mmhg" id="form_vt_systolic_bp_mmhg" value="">
                                    <input type="hidden" name="vt_diastolic_bp_mmhg" id="form_vt_diastolic_bp_mmhg" value="">
                                    <input type="hidden" name="vt_oxygen_saturation_pct" id="form_vt_oxygen_saturation_pct" value="">
                                </div>

                                <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                    <span class="pediatrician-wellness-label">Vital Signs Notes / Triage Observations</span>
                                    <textarea name="vt_vital_notes" id="vt_vital_notes" rows="2" maxlength="1000" class="pediatrician-wellness-textarea" placeholder="Optional context or comments on vital sign measurements..."></textarea>
                                </label>
                            </div>

                            <div class="pediatrician-wellness-growth-chart-card" id="formWhoGrowthChartContainer">
                                <div class="pediatrician-wellness-growth-chart-header">
                                    <div class="pediatrician-wellness-growth-chart-title-group">
                                        <div>
                                            <h5 class="pediatrician-wellness-growth-chart-title">Longitudinal WHO Child Growth Standard</h5>
                                            <p class="pediatrician-wellness-growth-chart-sub" id="formWhoGrowthChartSubtitle">
                                                WHO Child Growth Standards (0–5 years / 0–60 months) • Latest official international reference standard (WHO MGRS).
                                                <a href="https://www.who.int/tools/child-growth-standards" target="_blank" rel="noopener noreferrer" class="pediatrician-growth-reference-link">
                                                    <span>View official WHO Growth Reference</span> <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="pediatrician-wellness-growth-chart-controls">
                                        <div class="pediatrician-growth-metric-toggles" role="group" aria-label="Select growth metric">
                                            <button type="button" class="pediatrician-growth-metric-btn active" data-metric="weight" data-target="form">Weight</button>
                                            <button type="button" class="pediatrician-growth-metric-btn" data-metric="height" data-target="form">Length / Height</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="pediatrician-wellness-growth-chart-badges" id="formWhoGrowthSummaryBadges">
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-person"></i> <strong id="formGrowthSexLabel">Sex: —</strong></span>
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-calendar3"></i> <strong id="formGrowthAgeLabel">Age: —</strong></span>
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-activity"></i> <strong id="formGrowthPercentileLabel">Status: —</strong></span>
                                    <span class="pediatrician-growth-stat-pill"><i class="bi bi-bullseye"></i> <strong id="formGrowthZScoreLabel">Comparison: —</strong></span>
                                </div>
                                <p class="pediatrician-wellness-growth-chart-notice" id="formWhoGrowthRangeNotice" role="status" hidden></p>
                                <div class="pediatrician-wellness-growth-canvas-wrap">
                                    <canvas id="formWhoGrowthCanvas" height="260"></canvas>
                                </div>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-pane" id="pane-prescriptions" role="tabpanel" aria-labelledby="tab-prescriptions" hidden>
                            <div class="pediatrician-wellness-rx-top-banner">
                                <div class="pediatrician-wellness-rx-banner-content">
                                    <span class="pediatrician-wellness-rx-banner-icon" aria-hidden="true">
                                        <i class="bi bi-speedometer2"></i>
                                    </span>
                                    <div>
                                        <p class="pediatrician-wellness-rx-banner-title">Dose calculation by age</p>
                                        <p class="pediatrician-wellness-rx-banner-desc">
                                            Pediatric doses are calculated purely on the patient's age reference standards.
                                            <a href="https://www.who.int/tools/child-growth-standards/standards/weight-for-age" target="_blank" rel="noopener noreferrer" class="pediatrician-growth-reference-link" style="color:#0369a1; font-weight:700;">
                                                <span>View WHO Child Growth Standards</span> <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                        </p>
                                    </div>
                                </div>
                                <div class="pediatrician-wellness-rx-live-weight-tag">
                                    <span>Age</span>
                                    <strong id="wellness_rx_active_age_display">—</strong>
                                </div>
                            </div>
                            <div class="pediatrician-wellness-rx-wrap">
                                <div class="usr-form-group reg-full reg-prescription-section reg-prescription-card">
                                    <label class="reg-prescription-toggle">
                                        <input type="checkbox" id="wellness_has_prescriptions" name="has_prescriptions" value="1">
                                        <span>Does the patient need any e-prescriptions?</span>
                                    </label>
                                    <p class="reg-prescription-help">Add each medication with the dose target and instructions required for the visit. Pediatric dosage is calculated purely from the patient's age.</p>
                                    <div id="wellnessPrescriptionFields" class="reg-prescription-fields" hidden>
                                        <div class="table-ui rx-pedia-table-panel">
                                            <div class="appt-scroll-hint" id="wellnessPrescriptionRowsScrollHint" hidden>
                                                <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                                <span>Scroll horizontally to view all columns</span>
                                            </div>
                                            <div id="wellnessPrescriptionRows"></div>
                                        </div>
                                        <button type="button" id="wellnessAddPrescriptionButton" class="reg-prescription-add">
                                            <i class="bi bi-plus-circle" aria-hidden="true"></i>
                                            <span>Add another prescription</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-actions">
                            <p class="pediatrician-wellness-feedback" id="appointmentDrawerWellnessFeedback" aria-live="polite"></p>
                        </div>
                    </form>
                </section>
            </section>
        </div>
    </div>
    <footer class="invoice-drawer-footer">
        <button type="button" class="usr-btn-secondary" aria-label="Close appointment details" onclick="closeDrawer('pediatricianAppointmentDrawer')">Close</button>
    </footer>
</aside>

<?php
$modalId = 'developmentalDomainModal';
$modalTitle = 'Developmental Domain Evaluation';
$modalIcon = 'bi-clipboard2-pulse';
$modalSize = 'md';
$modalContent = '
    <div id="developmentalDomainModalBody" class="developmental-domain-modal-content" style="padding: 4px 0;">
        <div id="developmentalDomainModalChecklistContainer"></div>
    </div>
';
$modalFooter = '
    <button type="button" class="usr-btn-secondary" data-modal-close>Close</button>
';
require dirname(__DIR__, 2) . '/components/modal.php';
require dirname(__DIR__, 2) . '/features/patient/patient_information.php';
?>
