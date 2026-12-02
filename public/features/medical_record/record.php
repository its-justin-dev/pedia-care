<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$drawerId      = 'patientRecordDrawer';
$drawerTitle   = 'Patient Medical Record';
$drawerIcon    = 'bi-folder2-open';
$drawerWidth   = '78vw';

ob_start();
?>
<div class="medrec-drawer-body pc-drawer-content pediatrician-appointment-drawer-content">
    <div class="bk-body">

        <section class="bk-section">
            <div class="bk-section-head">
                <h3 class="bk-section-title">Patient Record Information</h3>
                <p class="bk-section-sub">Official patient registry profile and consultation summary.</p>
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
                        <div id="medrecDrawerPatientPhoto"></div>
                        <button type="button" class="pi-info-button" data-patient-info-button hidden>
                            <i class="bi bi-person-vcard" aria-hidden="true"></i>
                            <span>Patient information</span>
                        </button>
                    </div>
                    <div class="ph-id-info-section">
                        <div class="ph-id-field">
                            <div class="ph-id-label">PATIENT ID NO.</div>
                            <div class="ph-id-value ph-id-value-primary" id="medrecDrawerPatientId">—</div>
                        </div>
                        <div class="ph-id-field">
                            <div class="ph-id-label">FULL NAME</div>
                            <div class="ph-id-value ph-id-value-name" id="medrecDrawerPatientName">—</div>
                        </div>
                        <div class="ph-id-field-row">
                            <div class="ph-id-field">
                                <div class="ph-id-label">DATE OF BIRTH</div>
                                <div class="ph-id-value" id="medrecDrawerBirthDate">—</div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">SEX</div>
                                <div class="ph-id-value" id="medrecDrawerSex">—</div>
                            </div>
                        </div>
                        <div class="ph-id-field-row">
                            <div class="ph-id-field">
                                <div class="ph-id-label">BLOOD TYPE</div>
                                <div class="ph-id-value" id="medrecDrawerBloodType">—</div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">PHILHEALTH NO.</div>
                                <div class="ph-id-value" id="medrecDrawerPhilhealth">—</div>
                            </div>
                        </div>
                        <div class="ph-id-field" id="medrecDrawerAddressField" hidden>
                            <div class="ph-id-label">ADDRESS</div>
                            <div class="ph-id-value ph-id-value-address" id="medrecDrawerAddress">—</div>
                        </div>
                        <div class="ph-id-field" id="medrecDrawerGuardianCardField" hidden>
                            <div class="ph-id-label" id="medrecDrawerGuardianCardLabel">PARENT / GUARDIAN</div>
                            <div class="ph-id-value ph-id-value-guardian" id="medrecDrawerGuardianCardName">—</div>
                        </div>
                    </div>
                </div>
                <div class="ph-id-footer">
                    <i class="bi bi-shield-fill-check" aria-hidden="true"></i>
                    <span>Official Patient Record</span>
                </div>
            </div>

            <div class="pediatrician-appointment-summary" role="list" aria-label="Latest appointment details">
                <div class="pediatrician-appointment-summary-item" role="listitem">
                    <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-stethoscope"></i></span>
                    <div>
                        <span class="pediatrician-appointment-summary-label">Service</span>
                        <strong class="pediatrician-appointment-summary-value" id="medrecDrawerService">—</strong>
                    </div>
                </div>
                <div class="pediatrician-appointment-summary-item" role="listitem">
                    <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-calendar-event-fill"></i></span>
                    <div>
                        <span class="pediatrician-appointment-summary-label">Date</span>
                        <strong class="pediatrician-appointment-summary-value" id="medrecDrawerDate">—</strong>
                    </div>
                </div>
                <div class="pediatrician-appointment-summary-item" role="listitem">
                    <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-clock-fill"></i></span>
                    <div>
                        <span class="pediatrician-appointment-summary-label">Time</span>
                        <strong class="pediatrician-appointment-summary-value" id="medrecDrawerTime">—</strong>
                    </div>
                </div>
                <div class="pediatrician-appointment-summary-item pediatrician-appointment-summary-remarks" id="medrecDrawerRemarksField" role="listitem" hidden>
                    <span class="pediatrician-appointment-summary-icon" aria-hidden="true"><i class="bi bi-chat-left-text-fill"></i></span>
                    <div>
                        <span class="pediatrician-appointment-summary-label">Reason for visit / remarks</span>
                        <p class="pediatrician-appointment-summary-value" id="medrecDrawerRemarks"></p>
                    </div>
                </div>
            </div>

            <section class="pediatrician-wellness-card" id="medrecDrawerWellness" style="margin-top:24px;" aria-labelledby="medrecDrawerWellnessTitle">
                <div class="pediatrician-wellness-header">
                    <div class="pediatrician-wellness-title-wrap">
                        <span class="pediatrician-wellness-badge"><i class="bi bi-clipboard2-pulse-fill" aria-hidden="true"></i> Clinical Documentation</span>
                        <h4 id="medrecDrawerWellnessTitle" class="pediatrician-wellness-title">Patient Wellness Record</h4>
                        <p class="pediatrician-wellness-sub">Documented clinical findings across vitals, physical examination, screening, immunization, encounter, and e-prescriptions.</p>
                    </div>
                    <div style="display:flex; align-items:center; gap:12px; flex-shrink:0;">
                        <select class="usr-select-filter" id="medrecDrawerAppointmentSelect" aria-label="Select patient appointment" style="width:100%; max-width:300px;"></select>
                        <?php /* Medical records are immutable once the appointment is done — documentation happens in the consultation drawer; Edit intentionally hidden for all roles (restore: set $medrecShowEdit true and revert the old condition (($role ?? '') !== 'patient')). */ ?>
                        <?php $medrecShowEdit = false; ?>
                        <?php if ($medrecShowEdit): ?>
                        <button type="button" class="pediatrician-wellness-edit-btn" id="medrecWellnessEditBtn">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            <span>Edit</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="medrecDrawerWellnessDisplay" class="pediatrician-wellness-display" style="display:flex; flex-direction:column; gap:24px;">

                    <div class="pediatrician-wellness-section" id="medrec-section-vitals">
                        <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="medrecWellnessVitalSignsPanel" style="margin-bottom: 20px;">
                            <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-heart-pulse" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">1. Vital Signs Measurements</span>
                                </div>
                                <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                    Recorded vital signs measurements for this consultation.
                                </p>
                            </div>
                            <div id="medrecWellnessVitalSignsRows"></div>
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

                    <div class="pediatrician-wellness-section" id="medrec-section-exam">
                        <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="medrecWellnessPhysicalExamPanel" style="margin-bottom: 20px;">
                            <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-stethoscope" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">2. Physical Examination Findings</span>
                                </div>
                                <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                    Recorded physical examination findings for this consultation.
                                </p>
                            </div>
                            <div id="medrecWellnessPhysicalExamRows"></div>
                        </div>

                        <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                            <span class="pediatrician-wellness-item-label">Physical Exam Abnormalities / Notes</span>
                            <p class="pediatrician-wellness-item-text" id="disp_pe_exam_abnormal_notes">—</p>
                        </div>
                    </div>

                    <div class="pediatrician-wellness-section" id="medrec-section-screening">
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

                        <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="medrecWellnessDevelopmentalDomainPanel" style="margin-bottom: 20px;">
                            <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-person-walking" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Developmental Milestones &amp; Functional Domains</span>
                                </div>
                                <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                    Age-specific motor, language, and social skills evaluation according to WHO milestone standards.
                                </p>
                            </div>
                            <div id="medrecWellnessDevelopmentalDomainRows"></div>
                        </div>

                        <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="medrecWellnessClinicalScreeningPanel" style="margin-bottom: 20px;">
                            <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-clipboard2-data" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">Clinical Screening Status</span>
                                </div>
                                <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                    Recorded clinical screening evaluations for this consultation.
                                </p>
                            </div>
                            <div id="medrecWellnessClinicalScreeningRows"></div>
                        </div>

                        <div class="pediatrician-wellness-item pediatrician-wellness-item-wide">
                            <span class="pediatrician-wellness-item-label">Screening Recommendations</span>
                            <p class="pediatrician-wellness-item-text" id="disp_sc_screening_recommendations">—</p>
                        </div>
                    </div>

                    <div class="pediatrician-wellness-section" id="medrec-section-immunization">
                        <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="medrecWellnessImmunizationPanel" style="margin-bottom: 20px;">
                            <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-shield-fill-plus" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">4. Administered Immunizations</span>
                                </div>
                                <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                    Recorded immunizations for this consultation.
                                </p>
                            </div>
                            <div class="appt-scroll-hint" id="medrecWellnessImmunizationRowsScrollHint" hidden>
                                <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                <span>Scroll horizontally to view all columns</span>
                            </div>
                            <div id="medrecWellnessImmunizationRows"></div>
                        </div>
                    </div>

                    <div class="pediatrician-wellness-section" id="medrec-section-encounter">
                        <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="medrecWellnessEncounterHistoryPanel" style="margin-bottom: 20px;">
                            <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-clipboard2-pulse" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">5. Encounter &amp; History Details</span>
                                </div>
                                <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                    Recorded encounter and history details for this consultation.
                                </p>
                            </div>
                            <div id="medrecWellnessEncounterHistoryRows"></div>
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

                    <div class="pediatrician-wellness-section" id="medrec-section-prescriptions">
                        <div class="table-ui rx-pedia-table-panel pediatrician-wellness-field-wide" id="medrecWellnessPrescriptionsPanel" style="margin-bottom: 20px;">
                            <div class="screening-table-header" style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="bi bi-prescription2" style="font-size: 17px; color: #0284c7;" aria-hidden="true"></i>
                                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">6. Issued Pediatric E-Prescriptions</span>
                                </div>
                                <p style="margin: 4px 0 0; font-size: 12px; color: #64748b; line-height: 1.45;">
                                    Recorded e-prescriptions for this consultation.
                                </p>
                            </div>
                            <div class="appt-scroll-hint" id="medrecWellnessPrescriptionsRowsScrollHint" hidden>
                                <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                <span>Scroll horizontally to view all columns</span>
                            </div>
                            <div id="medrecWellnessPrescriptionsRows"></div>
                        </div>
                    </div>

                </div>

                <?php if (($role ?? '') !== 'patient'): ?>

                <form id="medrecWellnessForm" class="pediatrician-wellness-form" hidden style="display:none; flex-direction:column; gap:28px; margin-top:16px;">

                    <div class="medrec-form-group-block">
                        <div class="medrec-group-title-row" style="display:flex; align-items:center; gap:8px; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid #e2e8f0;">
                            <i class="bi bi-heart-pulse-fill" style="font-size:18px; color:#0284c7;" aria-hidden="true"></i>
                            <h5 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; text-transform:uppercase; letter-spacing:0.02em;">1. Vital Signs &amp; Measurements</h5>
                        </div>
                        <div class="pediatrician-wellness-grid">
                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Weight (kg)</span>
                                <input type="number" name="vt_weight_kg" id="vt_weight_kg" class="pediatrician-wellness-input" min="0.001" max="300" step="0.001" inputmode="decimal" placeholder="e.g. 12.500">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Height / Length (cm)</span>
                                <input type="number" name="vt_height_cm" id="vt_height_cm" class="pediatrician-wellness-input" min="0.1" max="250" step="0.1" inputmode="decimal" placeholder="e.g. 85.0">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Head Circumference (cm)</span>
                                <input type="number" name="vt_head_circumference_cm" id="vt_head_circumference_cm" class="pediatrician-wellness-input" min="10" max="100" step="0.1" inputmode="decimal" placeholder="e.g. 45.0">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Temperature (°C)</span>
                                <input type="number" name="vt_temperature_c" id="vt_temperature_c" class="pediatrician-wellness-input" min="25" max="45" step="0.1" inputmode="decimal" placeholder="e.g. 37.0">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Pulse Rate (bpm)</span>
                                <input type="number" name="vt_pulse_rate_bpm" id="vt_pulse_rate_bpm" class="pediatrician-wellness-input" min="1" max="300" step="1" inputmode="numeric" placeholder="e.g. 110">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Respiratory Rate (breaths/min)</span>
                                <input type="number" name="vt_respiratory_rate_per_min" id="vt_respiratory_rate_per_min" class="pediatrician-wellness-input" min="1" max="150" step="1" inputmode="numeric" placeholder="e.g. 26">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Systolic BP (mmHg)</span>
                                <input type="number" name="vt_systolic_bp_mmhg" id="vt_systolic_bp_mmhg" class="pediatrician-wellness-input" min="1" max="300" step="1" inputmode="numeric" placeholder="Top number, e.g. 95">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Diastolic BP (mmHg)</span>
                                <input type="number" name="vt_diastolic_bp_mmhg" id="vt_diastolic_bp_mmhg" class="pediatrician-wellness-input" min="1" max="200" step="1" inputmode="numeric" placeholder="Bottom number, e.g. 60">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Oxygen Saturation (%)</span>
                                <input type="number" name="vt_oxygen_saturation_pct" id="vt_oxygen_saturation_pct" class="pediatrician-wellness-input" min="0" max="100" step="0.01" inputmode="decimal" placeholder="e.g. 99">
                            </label>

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

                    <div class="medrec-form-group-block">
                        <div class="medrec-group-title-row" style="display:flex; align-items:center; gap:8px; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid #e2e8f0;">
                            <i class="bi bi-heart-pulse" style="font-size:18px; color:#0284c7;" aria-hidden="true"></i>
                            <h5 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; text-transform:uppercase; letter-spacing:0.02em;">2. Physical Examination</h5>
                        </div>
                        <div class="pediatrician-wellness-grid pediatrician-wellness-grid-2col">
                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">General Appearance</span>
                                <select name="pe_general_appearance" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal">Normal</option>
                                    <option value="Abnormal">Abnormal</option>
                                    <option value="Deferred">Deferred</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Head &amp; Fontanelles</span>
                                <select name="pe_head_fontanelles" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal / Open Flat">Normal / Open Flat</option>
                                    <option value="Bulging">Bulging</option>
                                    <option value="Sunken">Sunken</option>
                                    <option value="Closed / Fused">Closed / Fused</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Eyes &amp; Red Reflex</span>
                                <select name="pe_eyes_red_reflex" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal / Symmetric">Normal / Symmetric</option>
                                    <option value="Abnormal">Abnormal</option>
                                    <option value="Absent">Absent</option>
                                    <option value="Strabismus Detected">Strabismus Detected</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Ears, Nose &amp; Throat</span>
                                <select name="pe_ears_nose_throat" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal">Normal</option>
                                    <option value="Abnormal">Abnormal</option>
                                    <option value="Deferred">Deferred</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Teeth &amp; Gums</span>
                                <select name="pe_teeth_and_gums" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal">Normal</option>
                                    <option value="Early Caries">Early Caries</option>
                                    <option value="Teething">Teething</option>
                                    <option value="Erupted Teeth Normal">Erupted Teeth Normal</option>
                                    <option value="Deferred">Deferred</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Cardiovascular</span>
                                <select name="pe_cardiovascular" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal">Normal</option>
                                    <option value="Innocent Flow Murmur">Innocent Flow Murmur</option>
                                    <option value="Pathologic Murmur">Pathologic Murmur</option>
                                    <option value="Abnormal Pulses">Abnormal Pulses</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Respiratory &amp; Lungs</span>
                                <select name="pe_respiratory_lungs" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal Clear">Normal Clear</option>
                                    <option value="Wheezing">Wheezing</option>
                                    <option value="Stridor">Stridor</option>
                                    <option value="Retractions / Distress">Retractions / Distress</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Abdomen &amp; Umbilicus</span>
                                <select name="pe_abdomen_and_umbilicus" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal Soft">Normal Soft</option>
                                    <option value="Umbilical Hernia">Umbilical Hernia</option>
                                    <option value="Organomegaly">Organomegaly</option>
                                    <option value="Tenderness">Tenderness</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Genitourinary</span>
                                <select name="pe_genitourinary" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal Male">Normal Male</option>
                                    <option value="Normal Female">Normal Female</option>
                                    <option value="Undescended Testicle(s)">Undescended Testicle(s)</option>
                                    <option value="Phimosis">Phimosis</option>
                                    <option value="Labial Adhesions">Labial Adhesions</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Musculoskeletal &amp; Hips</span>
                                <select name="pe_musculoskeletal_hips" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal / Stable">Normal / Stable</option>
                                    <option value="Ortolani Positive">Ortolani Positive</option>
                                    <option value="Barlow Positive">Barlow Positive</option>
                                    <option value="Asymmetric Folds">Asymmetric Folds</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Spine &amp; Back</span>
                                <select name="pe_spine_and_back" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal Straight">Normal Straight</option>
                                    <option value="Sacral Dimple">Sacral Dimple</option>
                                    <option value="Scoliosis Detected">Scoliosis Detected</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Skin &amp; Integument</span>
                                <select name="pe_skin_and_integument" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Clear / Normal">Clear / Normal</option>
                                    <option value="Atopic Eczema">Atopic Eczema</option>
                                    <option value="Diaper Dermatitis">Diaper Dermatitis</option>
                                    <option value="Birthmarks / Hemangioma">Birthmarks / Hemangioma</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Neurological &amp; Reflexes</span>
                                <select name="pe_neurological_reflexes" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Normal for Age">Normal for Age</option>
                                    <option value="Hypotonia">Hypotonia</option>
                                    <option value="Hypertonia">Hypertonia</option>
                                    <option value="Primitive Reflexes Intact">Primitive Reflexes Intact</option>
                                    <option value="Abnormal">Abnormal</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                <span class="pediatrician-wellness-label">Physical Exam Abnormalities / Notes</span>
                                <textarea name="pe_exam_abnormal_notes" rows="2" class="pediatrician-wellness-textarea" placeholder="Detail any abnormal findings or specific physical exam notes..."></textarea>
                            </label>
                        </div>
                    </div>

                    <div class="medrec-form-group-block">
                        <div class="medrec-group-title-row" style="display:flex; align-items:center; gap:8px; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid #e2e8f0;">
                            <i class="bi bi-activity" style="font-size:18px; color:#0284c7;" aria-hidden="true"></i>
                            <h5 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; text-transform:uppercase; letter-spacing:0.02em;">3. Developmental Screening</h5>
                        </div>

                        <div class="pediatrician-wellness-milestone-box" id="milestoneChecklistContainer">
                            <div class="pediatrician-wellness-milestone-header">
                                <div class="pediatrician-wellness-milestone-title-group">
                                    <div>
                                        <h5 class="pediatrician-wellness-milestone-title">Age-Tailored Developmental Milestones</h5>
                                        <p class="pediatrician-wellness-milestone-subtitle">
                                            Active Age: <span class="pediatrician-wellness-milestone-age-tag" id="milestoneActiveAgeBadge">Calculating age…</span>
                                        </p>
                                    </div>
                                </div>
                                <div class="pediatrician-wellness-milestone-actions">
                                    <label class="pediatrician-wellness-milestone-bracket-picker">
                                        <span>Milestone Bracket:</span>
                                        <select id="milestoneBracketSelect" class="pediatrician-wellness-select pediatrician-wellness-select-sm">
                                            <option value="auto">Auto (Matched to Age)</option>
                                            <option value="2m">2 Months</option>
                                            <option value="4m">4 Months</option>
                                            <option value="6m">6 Months</option>
                                            <option value="9m">9 Months</option>
                                            <option value="12m">12 Months (1 Year)</option>
                                            <option value="18m">18 Months (1.5 Years)</option>
                                            <option value="24m">24 Months (2 Years)</option>
                                            <option value="36m">36 Months (3 Years)</option>
                                            <option value="48m">48 Months (4 Years)</option>
                                            <option value="60m">60 Months (5 Years)</option>
                                        </select>
                                    </label>
                                </div>
                            </div>

                            <div class="pediatrician-wellness-milestone-domains" id="milestoneChecklistDomains">

                            </div>

                            <div class="pediatrician-wellness-milestone-footer">
                                <span class="pediatrician-wellness-milestone-summary-note">
                                    <i class="bi bi-info-circle" aria-hidden="true"></i> Marking milestone items automatically syncs the developmental domain status dropdowns and clinical notes below.
                                </span>
                            </div>
                        </div>

                        <div class="pediatrician-wellness-grid">
                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Gross Motor Status</span>
                                <select name="sc_gross_motor_status" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Well Ahead for Age">Well Ahead for Age</option>
                                    <option value="Ahead for Age">Ahead for Age</option>
                                    <option value="Developing Well">Developing Well</option>
                                    <option value="On Track for Age">On Track for Age</option>
                                    <option value="Needs Practice / Monitor">Needs Practice / Monitor</option>
                                    <option value="Behind for Age">Behind for Age</option>
                                    <option value="Significantly Behind for Age">Significantly Behind for Age</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Gross Motor Notes</span>
                                <input type="text" name="sc_gross_motor_notes" class="pediatrician-wellness-input" placeholder="e.g. Walking steadily, climbs stairs">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Fine Motor Status</span>
                                <select name="sc_fine_motor_status" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Well Ahead for Age">Well Ahead for Age</option>
                                    <option value="Ahead for Age">Ahead for Age</option>
                                    <option value="Developing Well">Developing Well</option>
                                    <option value="On Track for Age">On Track for Age</option>
                                    <option value="Needs Practice / Monitor">Needs Practice / Monitor</option>
                                    <option value="Behind for Age">Behind for Age</option>
                                    <option value="Significantly Behind for Age">Significantly Behind for Age</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Fine Motor Notes</span>
                                <input type="text" name="sc_fine_motor_notes" class="pediatrician-wellness-input" placeholder="e.g. Pincer grasp present, stacks blocks">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Language &amp; Speech</span>
                                <select name="sc_language_status" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Well Ahead for Age">Well Ahead for Age</option>
                                    <option value="Ahead for Age">Ahead for Age</option>
                                    <option value="Developing Well">Developing Well</option>
                                    <option value="On Track for Age">On Track for Age</option>
                                    <option value="Needs Practice / Monitor">Needs Practice / Monitor</option>
                                    <option value="Behind for Age">Behind for Age</option>
                                    <option value="Significantly Behind for Age">Significantly Behind for Age</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Language Notes</span>
                                <input type="text" name="sc_language_notes" class="pediatrician-wellness-input" placeholder="e.g. 50+ single words, 2-word phrases">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Social &amp; Emotional Status</span>
                                <select name="sc_social_emotional_status" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Well Ahead for Age">Well Ahead for Age</option>
                                    <option value="Ahead for Age">Ahead for Age</option>
                                    <option value="Developing Well">Developing Well</option>
                                    <option value="On Track for Age">On Track for Age</option>
                                    <option value="Needs Practice / Monitor">Needs Practice / Monitor</option>
                                    <option value="Behind for Age">Behind for Age</option>
                                    <option value="Significantly Behind for Age">Significantly Behind for Age</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Social / Emotional Notes</span>
                                <input type="text" name="sc_social_emotional_notes" class="pediatrician-wellness-input" placeholder="e.g. Makes eye contact, engages in pretend play">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">M-CHAT Autism Result</span>
                                <select name="sc_mchat_autism_result" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Strong Social & Play Skills">Strong Social &amp; Play Skills</option>
                                    <option value="Good Social Engagement">Good Social Engagement</option>
                                    <option value="Low Autism Risk (Normal)">Low Autism Risk (Normal)</option>
                                    <option value="Typical Social Response (Pass)">Typical Social Response (Pass)</option>
                                    <option value="Borderline / Follow-Up Needed">Borderline / Follow-Up Needed</option>
                                    <option value="Moderate Autism Risk (Refer)">Moderate Autism Risk (Refer)</option>
                                    <option value="High Autism Risk (Urgent Referral)">High Autism Risk (Urgent Referral)</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Vision Screening</span>
                                <select name="sc_vision_screening_result" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Excellent Vision & Eye Alignment">Excellent Vision &amp; Eye Alignment</option>
                                    <option value="Clear & Sharp Vision">Clear &amp; Sharp Vision</option>
                                    <option value="Good Visual Tracking">Good Visual Tracking</option>
                                    <option value="Normal Vision for Age (Pass)">Normal Vision for Age (Pass)</option>
                                    <option value="Borderline Vision / Recheck Soon">Borderline Vision / Recheck Soon</option>
                                    <option value="Vision Concern (Eye Specialist)">Vision Concern (Eye Specialist)</option>
                                    <option value="Urgent Eye Referral Needed">Urgent Eye Referral Needed</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Hearing Screening</span>
                                <select name="sc_hearing_screening_result" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Excellent Hearing & Ear Health">Excellent Hearing &amp; Ear Health</option>
                                    <option value="Clear Hearing Response">Clear Hearing Response</option>
                                    <option value="Good Sound Awareness">Good Sound Awareness</option>
                                    <option value="Normal Hearing for Age (Pass)">Normal Hearing for Age (Pass)</option>
                                    <option value="Borderline Hearing / Recheck">Borderline Hearing / Recheck</option>
                                    <option value="Hearing Concern (Audiology Refer)">Hearing Concern (Audiology Refer)</option>
                                    <option value="Urgent Hearing Referral Needed">Urgent Hearing Referral Needed</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Anemia Risk Level</span>
                                <select name="sc_anemia_risk_level" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Optimal Iron & Healthy Blood">Optimal Iron &amp; Healthy Blood</option>
                                    <option value="Strong Iron Nutrition">Strong Iron Nutrition</option>
                                    <option value="Low Anemia Risk (Protected)">Low Anemia Risk (Protected)</option>
                                    <option value="Normal Iron Risk for Age">Normal Iron Risk for Age</option>
                                    <option value="Mild Diet Risk (Iron Counseling)">Mild Diet Risk (Iron Counseling)</option>
                                    <option value="Moderate Anemia Risk (Check Blood)">Moderate Anemia Risk (Check Blood)</option>
                                    <option value="High Anemia Risk (Lab & Treatment)">High Anemia Risk (Lab &amp; Treatment)</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Lead Risk Level</span>
                                <select name="sc_lead_risk_level" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Lead-Safe Home & Environment">Lead-Safe Home &amp; Environment</option>
                                    <option value="Very Low Lead Exposure Risk">Very Low Lead Exposure Risk</option>
                                    <option value="Low Lead Risk (Protected)">Low Lead Risk (Protected)</option>
                                    <option value="Normal / Safe Lead Check">Normal / Safe Lead Check</option>
                                    <option value="Possible Exposure (Monitor)">Possible Exposure (Monitor)</option>
                                    <option value="Elevated Lead Risk (Blood Test)">Elevated Lead Risk (Blood Test)</option>
                                    <option value="High Lead Risk (Urgent Blood Test)">High Lead Risk (Urgent Blood Test)</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                <span class="pediatrician-wellness-label">Development Screening Overall Result</span>
                                <select name="sc_asq_developmental_result" class="pediatrician-wellness-select">
                                    <option value="">-- Unspecified --</option>
                                    <option value="Exceptional Overall Progress">Exceptional Overall Progress</option>
                                    <option value="Strong Overall Progress">Strong Overall Progress</option>
                                    <option value="Good Overall Progress">Good Overall Progress</option>
                                    <option value="Healthy & On Track for Age">Healthy &amp; On Track for Age</option>
                                    <option value="Mild Concern / Close Follow-Up">Mild Concern / Close Follow-Up</option>
                                    <option value="Moderate Concern / Needs Evaluation">Moderate Concern / Needs Evaluation</option>
                                    <option value="High Priority / Specialist Referral">High Priority / Specialist Referral</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                <span class="pediatrician-wellness-label">Screening Recommendations</span>
                                <textarea name="sc_screening_recommendations" rows="2" class="pediatrician-wellness-textarea" placeholder="Developmental interventions, therapy referrals, follow-up timeline..."></textarea>
                            </label>
                        </div>
                    </div>

                    <div class="medrec-form-group-block">
                        <div class="medrec-group-title-row" style="display:flex; align-items:center; gap:8px; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid #e2e8f0;">
                            <i class="bi bi-shield-fill-plus" style="font-size:18px; color:#0284c7;" aria-hidden="true"></i>
                            <h5 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; text-transform:uppercase; letter-spacing:0.02em;">4. Immunization</h5>
                        </div>
                        <div class="pediatrician-wellness-grid">
                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Vaccine Name</span>
                                <input type="text" name="im_vaccine_name" class="pediatrician-wellness-input" placeholder="e.g. Pentavalent (DTP-HepB-Hib)">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Dose Number</span>
                                <input type="text" name="im_dose_number" class="pediatrician-wellness-input" placeholder="e.g. Dose 1, Booster 1">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Lot Number</span>
                                <input type="text" name="im_lot_number" class="pediatrician-wellness-input" placeholder="e.g. LOT-2026-X889">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Expiration Date</span>
                                <input type="date" name="im_expiration_date" class="pediatrician-wellness-input">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Injection Site</span>
                                <input type="text" name="im_injection_site" class="pediatrician-wellness-input" placeholder="e.g. Left anterolateral thigh, Right deltoid">
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Date Administered</span>
                                <input type="date" name="im_administered_date" class="pediatrician-wellness-input">
                            </label>

                            <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                <span class="pediatrician-wellness-label">Adverse Reaction / Clinical Notes</span>
                                <textarea name="im_reaction_notes" rows="2" class="pediatrician-wellness-textarea" placeholder="Observations, immediate reactions, post-vaccine instructions..."></textarea>
                            </label>
                        </div>
                    </div>

                    <div class="medrec-form-group-block">
                        <div class="medrec-group-title-row" style="display:flex; align-items:center; gap:8px; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid #e2e8f0;">
                            <i class="bi bi-journal-medical" style="font-size:18px; color:#0284c7;" aria-hidden="true"></i>
                            <h5 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; text-transform:uppercase; letter-spacing:0.02em;">5. Encounter &amp; History</h5>
                        </div>
                        <div class="pediatrician-wellness-grid">
                            <?php
                            $sessionRole = (string) \PediaCare\Core\Session::get('user_role', '');
                            $effectiveRole = strtolower($sessionRole !== '' ? $sessionRole : (string) ($role ?? 'staff'));
                            $isStaffRestricted = in_array($effectiveRole, ['staff', 'receptionist'], true);
                            ?>
                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Milestone Stage</span>
                                <select name="milestone_stage" class="pediatrician-wellness-select" <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit milestone stage."' : '' ?>>
                                    <option value="">-- Select Milestone Stage --</option>
                                    <option value="Newborn">Newborn (0–1 mo)</option>
                                    <option value="Infancy">Infancy (1–12 mos)</option>
                                    <option value="Toddler">Toddler (1–3 yrs)</option>
                                    <option value="Early Childhood">Early Childhood (3–5 yrs)</option>
                                    <option value="Middle Childhood">Middle Childhood (6–11 yrs)</option>
                                    <option value="Adolescence">Adolescence (12–18 yrs)</option>
                                    <option value="Annual">Annual Well-Child</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Feeding Modality</span>
                                <select name="feeding_modality" class="pediatrician-wellness-select" <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit feeding modality."' : '' ?>>
                                    <option value="">-- Select Feeding Modality --</option>
                                    <option value="Exclusive Breastfeeding">Exclusive Breastfeeding</option>
                                    <option value="Formula">Formula</option>
                                    <option value="Mixed Breast &amp; Formula">Mixed Breast &amp; Formula</option>
                                    <option value="Transitioning to Solids">Transitioning to Solids</option>
                                    <option value="Table Foods">Table Foods</option>
                                </select>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Feeding Details</span>
                                <input type="text" name="feeding_details" class="pediatrician-wellness-input" placeholder="e.g. 4 oz every 3 hours, good appetite" <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit feeding details."' : '' ?>>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Sleep Pattern</span>
                                <input type="text" name="sleep_pattern" class="pediatrician-wellness-input" placeholder="e.g. 10 hours nightly, 1 daytime nap" <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit sleep pattern."' : '' ?>>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Elimination Pattern</span>
                                <input type="text" name="elimination_pattern" class="pediatrician-wellness-input" placeholder="e.g. Normal wet diapers 6x/day, soft stools" <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit elimination pattern."' : '' ?>>
                            </label>

                            <label class="pediatrician-wellness-field">
                                <span class="pediatrician-wellness-label">Next Visit Target Date</span>
                                <input type="date" name="next_visit_target_date" class="pediatrician-wellness-input" <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit next visit target date."' : '' ?>>
                            </label>

                            <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                <span class="pediatrician-wellness-label">Anticipatory&nbsp;Guidance</span>
                                <textarea name="anticipatory_guidance" rows="2" class="pediatrician-wellness-textarea" placeholder="Safety, nutrition, sleep safety, dental hygiene advice provided to guardian..." <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit anticipatory guidance."' : '' ?>></textarea>
                            </label>

                            <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                <span class="pediatrician-wellness-label">Clinical Assessment</span>
                                <textarea name="clinical_assessment" rows="2" class="pediatrician-wellness-textarea" placeholder="Overall pediatric growth, wellness assessment, active diagnoses or impression..." <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit clinical assessment."' : '' ?>></textarea>
                            </label>

                            <label class="pediatrician-wellness-field pediatrician-wellness-field-wide">
                                <span class="pediatrician-wellness-label">Treatment Plan &amp; Recommendations</span>
                                <textarea name="treatment_plan" rows="2" class="pediatrician-wellness-textarea" placeholder="Prescriptions, supplements, lifestyle advice, laboratory referrals..." <?= $isStaffRestricted ? 'disabled title="Only pediatricians and administrators can edit treatment plan & recommendations."' : '' ?>></textarea>
                            </label>
                        </div>
                    </div>

                    <div class="medrec-form-group-block">
                        <div class="medrec-group-title-row" style="display:flex; align-items:center; gap:8px; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid #e2e8f0;">
                            <i class="bi bi-prescription2" style="font-size:18px; color:#0284c7;" aria-hidden="true"></i>
                            <h5 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; text-transform:uppercase; letter-spacing:0.02em;">6. E-Prescriptions</h5>
                        </div>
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
                                    <div class="appt-scroll-hint rx-pedia-scroll-hint" id="wellnessPrescriptionRowsScrollHint">
                                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                        <span>Scroll horizontally to view all columns</span>
                                    </div>
                                    <div id="wellnessPrescriptionRows"></div>
                                    <button type="button" id="wellnessAddPrescriptionButton" class="reg-prescription-add">
                                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
                                        <span>Add another prescription</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pediatrician-wellness-actions" style="margin-top:12px; padding:16px 0; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                        <p class="pediatrician-wellness-feedback" id="medrecWellnessFeedback" aria-live="polite" style="margin:0; font-size:13px;"></p>
                        <div class="pediatrician-wellness-btn-group" style="display:flex; gap:10px;">
                            <button class="pediatrician-wellness-cancel-btn" type="button" id="medrecWellnessCancelBtn">
                                <i class="bi bi-x-circle" aria-hidden="true"></i>
                                <span>Cancel</span>
                            </button>
                            <button class="pediatrician-wellness-save-btn" type="submit" id="medrecWellnessSubmitBtn">
                                <i class="bi bi-floppy-fill" aria-hidden="true"></i>
                                <span>Save Medical Record</span>
                            </button>
                        </div>
                    </div>
                </form>
                <?php endif; ?>
            </section>
        </section>
    </div>
</div>

<?php $drawerContent = (string) ob_get_clean(); ?>
<?php ob_start(); ?>
<button type="button" class="usr-btn-secondary" id="medrecPrintRecordBtn">
    <i class="bi bi-printer" aria-hidden="true"></i>
    <span>Print Record</span>
</button>
<button type="button" class="usr-btn-secondary" onclick="closeDrawer('<?= $drawerId ?>')">Close</button>
<?php
$drawerFooter = (string) ob_get_clean();

require dirname(__DIR__, 2) . '/components/drawer.php';
require dirname(__DIR__, 2) . '/features/patient/patient_information.php';
