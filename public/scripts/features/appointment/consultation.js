(function () {

    document.addEventListener('openAppointmentDrawer', (event) => {
        const drawer = document.getElementById('pediatricianAppointmentDrawer');
        if (!drawer) {
            console.error('Consultation drawer not found');
            return;
        }
        try {
            openDrawer(event.detail, null);
        } catch (error) {
            console.error('Could not open patient ID card from custom event.', error);
        }
    });

    const drawer = document.getElementById('pediatricianAppointmentDrawer');
    if (!drawer) return;

    const overlay = document.getElementById('pediatricianAppointmentDrawer-overlay');
    const queueProgressReadOnly = drawer.classList.contains('staff-appointment-view-only');
    let opener = null;
    let activeAppointmentRecord = null;
    let queueUpdateInProgress = false;
    let queueUpdateError = '';
    const queueStatusClasses = {
        'In Progress': 'pediatrician-appointment-queue-status-in-progress',
        Waiting: 'pediatrician-appointment-queue-status-waiting',
        Done: 'pediatrician-appointment-queue-status-done',
        Skipped: 'pediatrician-appointment-queue-status-skipped'
    };

    const drawerId = 'pediatricianAppointmentDrawer';

    function decodeJSON(encoded) {
        return JSON.parse(decodeURIComponent(atob(encoded)));
    }

    function encodeJSON(obj) {
        return btoa(encodeURIComponent(JSON.stringify(obj)));
    }

    const display = (value, fallback) => {
        if (value === null || value === undefined || String(value).trim() === '') return fallback;
        return String(value);
    };

    const formatDate = (value) => {
        if (!value) return '—';
        const parts = String(value).slice(0, 10).split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) return String(value);
        return new Intl.DateTimeFormat(undefined, {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        }).format(new Date(parts[0], parts[1] - 1, parts[2]));
    };

    const formatTime = (value) => {
        const match = String(value || '').match(/^(\d{1,2}):(\d{2})/);
        if (!match) return '—';
        const hour = Number(match[1]);
        const minute = Number(match[2]);
        if (hour > 23 || minute > 59) return '—';
        const period = hour >= 12 ? 'PM' : 'AM';
        return `${hour % 12 || 12}:${String(minute).padStart(2, '0')} ${period}`;
    };

    const fullName = (record, keys) => keys
        .map((key) => String(record[key] || '').trim())
        .filter(Boolean)
        .join(' ');

    function confirmQueueStatusChange(status, record) {
        const queueNumber = Number(record.queue_number || 0);
        const patientName = fullName(record, [
            'patient_first_name',
            'patient_middle_name',
            'patient_last_name'
        ]) || 'this patient';
        const title = `Set the patient queue as ${status}?`;
        const text = `Set ${patientName}'s queue${queueNumber > 0 ? ` (No. ${queueNumber})` : ''} to ${status}?`;
        const options = {
            title,
            text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: `Set ${status}`,
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#0284c7',
            reverseButtons: true
        };

        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire(options).then((result) => result.isConfirmed);
        }
        return Promise.resolve(window.confirm(`${title}\n${text}`));
    }

    function showQueueStatusToast(type, message) {
        const options = {
            position: 'top-end',
            timer: type === 'success' ? 2500 : 4000,
            showConfirmButton: false,
            timerProgressBar: true
        };
        if (window.Alert) {
            type === 'success'
                ? window.Alert.toastSuccess(message, options)
                : window.Alert.toastError(message, options);
        } else if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                ...options
            });
        } else {
            window.alert(message);
        }
    }

    function renderQueueProgress(record) {
        const container = document.getElementById('appointmentDrawerQueueProgress');
        container.replaceChildren();
        container.hidden = false;

        const heading = document.createElement('div');
        heading.className = 'pediatrician-appointment-queue-progress-heading';
        const title = document.createElement('strong');
        title.textContent = 'Queue progress';
        heading.append(title);

        const queueNumber = Number(record.queue_number || 0);
        const queueStatus = String(record.queue_status || '');
        const stages = ['Waiting', 'In Progress', 'Done', 'Skipped'];
        const activeStage = stages.indexOf(queueStatus);
        const isSkipped = queueStatus === 'Skipped';
        const isDone = queueStatus === 'Done';

        if (queueNumber <= 0 || activeStage < 0) {
            const message = document.createElement('p');
            message.className = 'pediatrician-appointment-queue-progress-message';
            message.textContent = queueNumber <= 0
                ? 'Queue progress will appear once a queue ticket is assigned.'
                : 'Queue progress is unavailable for this status.';
            if (queueNumber > 0) {
                console.error(`Unsupported queue status for appointment ${record.appointment_id}: ${queueStatus}`);
            }
            container.append(heading, message);
            return;
        }

        const ticket = document.createElement('span');
        ticket.className = 'pediatrician-appointment-queue-ticket';
        ticket.textContent = `No. ${queueNumber}`;
        heading.append(ticket);

        let instruction = null;
        if (!queueProgressReadOnly) {
            instruction = document.createElement('p');
            instruction.className = 'pediatrician-appointment-queue-instruction';
            const instructionIcon = document.createElement('i');
            instructionIcon.className = 'bi bi-info-circle-fill';
            instructionIcon.setAttribute('aria-hidden', 'true');
            const instructionText = document.createElement('span');
            instructionText.textContent = 'Click a step below to update the queue status.';
            instruction.append(instructionIcon, instructionText);
        }

        const progress = document.createElement('div');
        progress.className = 'pat-queue-progress pediatrician-appointment-queue-progress-steps';
        if (isSkipped) progress.classList.add('is-skipped');
        if (isDone) progress.classList.add('is-done');
        progress.setAttribute('role', queueProgressReadOnly ? 'list' : 'group');
        progress.setAttribute('aria-label', 'Queue status progress');

        stages.forEach((stage, index) => {
            const completed = index < activeStage && !isSkipped;
            const skipped = isSkipped && index < stages.length - 1;
            const active = index === activeStage;
            if (index > 0) {
                const line = document.createElement('span');
                const lineCompleted = index <= activeStage && !(isDone && stage === 'Skipped');
                line.className = `pat-queue-progress-line${lineCompleted ? ' completed' : ''}`;
                line.setAttribute('aria-hidden', 'true');
                progress.append(line);
            }

            const stageElement = document.createElement(queueProgressReadOnly ? 'div' : 'button');
            stageElement.className = `pat-queue-progress-stage${completed ? ' completed' : active ? ' active' : ''}${skipped ? ' is-skipped' : ''}`;
            if (queueProgressReadOnly) {
                stageElement.setAttribute('role', 'listitem');
            } else {
                stageElement.type = 'button';
                stageElement.dataset.queueStatus = stage;
                stageElement.disabled = queueUpdateInProgress;
                stageElement.setAttribute('aria-pressed', active ? 'true' : 'false');
                stageElement.setAttribute('aria-label', `Set queue status to ${stage}`);
            }
            if (active) stageElement.setAttribute('aria-current', 'step');

            const marker = document.createElement('span');
            marker.className = 'pat-queue-progress-marker';
            const icon = document.createElement('i');
            icon.className = `bi ${skipped ? 'bi-x-lg' : completed ? 'bi-check-lg' : {
                Waiting: 'bi-hourglass-split',
                'In Progress': 'bi-play-fill',
                Done: 'bi-check-lg',
                Skipped: 'bi-skip-forward-fill'
            }[stage]}`;
            icon.setAttribute('aria-hidden', 'true');
            marker.append(icon);

            const label = document.createElement('span');
            label.className = 'pat-queue-progress-label';
            label.textContent = stage;
            stageElement.append(marker, label);
            progress.append(stageElement);
        });

        if (queueProgressReadOnly) {
            container.append(heading, progress);
            return;
        }

        const feedback = document.createElement('p');
        feedback.className = 'pediatrician-appointment-queue-progress-message';
        feedback.id = 'appointmentDrawerQueueProgressFeedback';
        feedback.setAttribute('aria-live', 'polite');
        feedback.textContent = queueUpdateError;
        if (queueUpdateError) feedback.setAttribute('role', 'alert');
        container.append(heading, instruction, progress, feedback);
    }

    function renderPatientIdCard(record, button) {
        activeAppointmentRecord = record;
        manualMilestoneBracket = null;
        const patientName = fullName(record, [
            'patient_first_name',
            'patient_middle_name',
            'patient_last_name'
        ]);
        const guardianName = fullName(record, [
            'guardian_first_name',
            'guardian_middle_name',
            'guardian_last_name'
        ]);

        document.getElementById('appointmentDrawerPatientId').textContent = record.patient_record_id
            ? String(record.patient_record_id).padStart(8, '0')
            : '00000000';
        document.getElementById('appointmentDrawerPatientName').textContent = display(patientName, 'Patient Name');
        document.getElementById('appointmentDrawerBirthDate').textContent = formatDate(record.birth_date);
        document.getElementById('appointmentDrawerSex').textContent = display(record.sex, '—');
        document.getElementById('appointmentDrawerBloodType').textContent = display(record.blood_type, 'Unknown');
        document.getElementById('appointmentDrawerPhilhealth').textContent = display(record.philhealth_no, 'N/A');
        document.getElementById('appointmentDrawerService').textContent = display(record.service_name, 'Service');
        document.getElementById('appointmentDrawerDate').textContent = formatDate(record.appointment_date);
        const startTime = formatTime(record.start_time);
        const endTime = formatTime(record.end_time);
        document.getElementById('appointmentDrawerTime').textContent =
            startTime === '—' ? '—' : `${startTime}${endTime === '—' ? '' : ` – ${endTime}`}`;
        const remarks = String(record.remarks || '').trim();
        const remarksField = document.getElementById('appointmentDrawerRemarksField');
        remarksField.hidden = remarks === '';
        document.getElementById('appointmentDrawerRemarks').textContent = remarks;

        const address = String(record.patient_address || '').trim();
        document.getElementById('appointmentDrawerAddressField').hidden = address === '';
        document.getElementById('appointmentDrawerAddress').textContent = address;

        const guardianField = document.getElementById('appointmentDrawerGuardianCardField');
        guardianField.hidden = guardianName === '';
        document.getElementById('appointmentDrawerGuardianCardName').textContent = guardianName;
        const relationship = String(record.guardian_relationship || '').trim();
        document.getElementById('appointmentDrawerGuardianCardLabel').textContent =
            `PARENT / GUARDIAN${relationship ? ` (${relationship.toUpperCase()})` : ''}`;
        renderQueueProgress(record);

        const photoSection = document.getElementById('appointmentDrawerPatientPhoto');
        photoSection.replaceChildren();
        if (record.patient_photo_url) {
            const image = document.createElement('img');
            image.className = 'ph-id-photo';
            image.src = record.patient_photo_url;
            image.alt = `Patient photo: ${display(patientName, 'Patient')}`;
            photoSection.append(image);
        } else {
            const placeholder = document.createElement('div');
            placeholder.className = 'ph-id-photo-placeholder';
            placeholder.setAttribute('aria-label', 'No patient photo available');
            const icon = document.createElement('i');
            icon.className = 'bi bi-person-fill';
            icon.setAttribute('aria-hidden', 'true');
            placeholder.append(icon);
            photoSection.append(placeholder);
        }

        window.PatientInformation?.setButton(
            photoSection.closest('.ph-national-id'),
            record.patient_id || record.patient_record_id
        );

        opener = button;
    }

    async function collectWellnessFormData() {
        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form) return null;

        const getVal = (name) => {
            const el = form.elements.namedItem(name);
            return el ? el.value.trim() : '';
        };

        const payload = {
            appointment_id: Number(activeAppointmentRecord.appointment_id),
            action: 'save',
            milestone_stage: getVal('milestone_stage'),
            feeding_modality: getVal('feeding_modality'),
            feeding_details: getVal('feeding_details'),
            sleep_pattern: getVal('sleep_pattern'),
            elimination_pattern: getVal('elimination_pattern'),
            next_visit_target_date: getVal('next_visit_target_date'),
            anticipatory_guidance: getVal('anticipatory_guidance'),
            clinical_assessment: getVal('clinical_assessment'),
            treatment_plan: getVal('treatment_plan'),
            status: 'Completed',
            physical_exam: {
                general_appearance: getVal('pe_general_appearance') || null,
                head_fontanelles: getVal('pe_head_fontanelles') || null,
                eyes_red_reflex: getVal('pe_eyes_red_reflex') || null,
                ears_nose_throat: getVal('pe_ears_nose_throat') || null,
                teeth_and_gums: getVal('pe_teeth_and_gums') || null,
                cardiovascular: getVal('pe_cardiovascular') || null,
                respiratory_lungs: getVal('pe_respiratory_lungs') || null,
                abdomen_and_umbilicus: getVal('pe_abdomen_and_umbilicus') || null,
                genitourinary: getVal('pe_genitourinary') || null,
                musculoskeletal_hips: getVal('pe_musculoskeletal_hips') || null,
                spine_and_back: getVal('pe_spine_and_back') || null,
                skin_and_integument: getVal('pe_skin_and_integument') || null,
                neurological_reflexes: getVal('pe_neurological_reflexes') || null,
                exam_abnormal_notes: getVal('pe_exam_abnormal_notes') || null
            },
            screenings: {
                gross_motor_status: getVal('sc_gross_motor_status') || null,
                gross_motor_notes: getVal('sc_gross_motor_notes') || null,
                fine_motor_status: getVal('sc_fine_motor_status') || null,
                fine_motor_notes: getVal('sc_fine_motor_notes') || null,
                language_status: getVal('sc_language_status') || null,
                language_notes: getVal('sc_language_notes') || null,
                social_emotional_status: getVal('sc_social_emotional_status') || null,
                social_emotional_notes: getVal('sc_social_emotional_notes') || null,
                asq_developmental_result: getVal('sc_asq_developmental_result') || null,
                mchat_autism_result: getVal('sc_mchat_autism_result') || null,
                vision_screening_result: getVal('sc_vision_screening_result') || null,
                hearing_screening_result: getVal('sc_hearing_screening_result') || null,
                anemia_risk_level: getVal('sc_anemia_risk_level') || null,
                lead_risk_level: getVal('sc_lead_risk_level') || null,
                screening_recommendations: (() => {
                    const rawRecs = getVal('sc_screening_recommendations');
                    const milestoneCbs = document.querySelectorAll('#developmentalDomainModalChecklistContainer .pediatrician-wellness-milestone-checkbox[data-milestone-key]');
                    const milestoneMap = { ...activeMilestonesStore };
                    milestoneCbs.forEach((cb) => {
                        const key = cb.dataset.milestoneKey;
                        if (key) {
                            milestoneMap[key] = cb.checked;
                        }
                    });

                    const screenerTypes = ['asq', 'mchat', 'vision', 'hearing', 'anemia', 'lead'];
                    const screenerMaps = {};
                    screenerTypes.forEach((sType) => {
                        screenerMaps[sType] = { ...(activeScreenersStore[sType] || {}) };
                    });

                    const modalScreenerCbs = document.querySelectorAll('#developmentalDomainModalChecklistContainer .pediatrician-wellness-screener-checkbox');
                    modalScreenerCbs.forEach((cb) => {
                        const sType = cb.dataset.screenerType;
                        const sKey = cb.dataset.screenerKey;
                        if (sType && sKey && screenerMaps[sType]) {
                            screenerMaps[sType][sKey] = cb.checked;
                        }
                    });

                    const bundle = {
                        bracket: currentMilestoneBracket(),
                        milestones: milestoneMap,
                        asq: screenerMaps.asq,
                        mchat: screenerMaps.mchat,
                        vision: screenerMaps.vision,
                        hearing: screenerMaps.hearing,
                        anemia: screenerMaps.anemia,
                        lead: screenerMaps.lead,
                        text: rawRecs || null
                    };
                    return JSON.stringify(bundle);
                })()
            },
            immunization: (() => {
                const hasImmunization = document.getElementById('wellness_has_immunization')?.checked;
                if (!hasImmunization) return null;
                const imms = getImmunizationTable()?.getRows() || [];
                return imms.length > 0 ? imms[0] : null;
            })(),
            immunizations: (() => {
                const hasImmunization = document.getElementById('wellness_has_immunization')?.checked;
                if (!hasImmunization) return [];
                return getImmunizationTable()?.getRows() || [];
            })(),
            vital_signs: {
                weight_kg: getVal('vt_weight_kg') || null,
                height_cm: getVal('vt_height_cm') || null,
                head_circumference_cm: getVal('vt_head_circumference_cm') || null,
                temperature_c: getVal('vt_temperature_c') || null,
                pulse_rate_bpm: getVal('vt_pulse_rate_bpm') || null,
                respiratory_rate_per_min: getVal('vt_respiratory_rate_per_min') || null,
                systolic_bp_mmhg: getVal('vt_systolic_bp_mmhg') || null,
                diastolic_bp_mmhg: getVal('vt_diastolic_bp_mmhg') || null,
                oxygen_saturation_pct: getVal('vt_oxygen_saturation_pct') || null,
                notes: getVal('vt_vital_notes') || null
            },
            prescriptions: getRxTable()?.getRows() || []
        };
        saveRxRows();
        saveImmunizationRows();
        return payload;
    }

    async function saveWellnessDataBeforeDone() {
        const wellnessEndpoint = document.querySelector('meta[name="pediatrician-clinical-encounter-url"]')?.content || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        if (!wellnessEndpoint || !csrfToken || !activeAppointmentRecord) return true;

        const formData = await collectWellnessFormData();
        if (!formData) return true;

        const dataFields = ['milestone_stage', 'feeding_modality', 'feeding_details', 'sleep_pattern', 'elimination_pattern', 'next_visit_target_date', 'anticipatory_guidance', 'clinical_assessment', 'treatment_plan', 'physical_exam', 'screenings', 'immunization', 'vital_signs', 'prescriptions'];
        const hasAnyData = dataFields.some(field => {
            const val = formData[field];
            if (val === null || val === undefined) return false;
            if (typeof val === 'object') return Object.keys(val).length > 0;
            if (Array.isArray(val)) return val.length > 0;
            return String(val).trim() !== '';
        });

        if (!hasAnyData) return true;

        try {
            const response = await fetch(wellnessEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(formData)
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                console.error('Failed to save wellness data before Done:', result.error);
                showQueueStatusToast('error', result.error || 'Failed to save wellness data.');
                return false;
            }
            if (result.billing_error) {
                console.warn('Billing issue encountered:', result.billing_error);
            }
            clearRxRows();
            return true;
        } catch (err) {
            console.error('Error saving wellness data before Done:', err);
            showQueueStatusToast('error', 'Network error saving wellness data. Please try again.');
            return false;
        }
    }

    async function updateQueueStatus(status) {
        if (!activeAppointmentRecord || queueUpdateInProgress) return false;

        const currentStatus = String(activeAppointmentRecord.queue_status || '');

        if (currentStatus === 'Skipped' && status === 'Done') {
            showQueueStatusToast('error', 'Cannot mark as Done directly from Skipped. Please set to Waiting first.');
            return false;
        }

        if (currentStatus === 'Skipped' && status === 'In Progress') {
            showQueueStatusToast('error', 'Cannot mark as In Progress directly from Skipped. Please set to Waiting first.');
            return false;
        }

        if (currentStatus === 'In Progress' && status === 'Waiting') {
            showQueueStatusToast('error', 'Cannot revert to Waiting from In Progress. Either complete or skip the appointment.');
            return false;
        }

        if (currentStatus === 'Done' && status === 'Skipped') {
            showQueueStatusToast('error', 'Cannot skip a completed appointment.');
            return false;
        }

        if (status === 'Done') {
            // Held across the pre-save so a second click cannot start a parallel transition.
            queueUpdateInProgress = true;
            let saved = false;
            try {
                saved = await saveWellnessDataBeforeDone();
            } finally {
                if (!saved) queueUpdateInProgress = false;
            }
            if (!saved) {
                showQueueStatusToast('error', 'Failed to save wellness data. Queue status not updated. Please try again.');
                return false;
            }
        }

        const record = activeAppointmentRecord;
        const recordOpener = opener;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const endpoint = document.querySelector('meta[name="pediatrician-queue-status-url"]')?.content || '';
        const feedback = document.getElementById('appointmentDrawerQueueProgressFeedback');
        if (!csrfToken || !endpoint) {
            const message = 'Queue status controls are unavailable. Refresh the page and try again.';
            if (feedback) feedback.textContent = message;
            console.error(message);
            return false;
        }

        queueUpdateInProgress = true;
        queueUpdateError = '';
        renderQueueProgress(record);
        const appointmentId = Number(record.appointment_id);
        try {
            const payload = { appointment_id: appointmentId, status };
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(payload)
            });
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('The server returned an invalid response while updating the queue.');
            }
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Queue status could not be updated.');
            }

            const previousAppointmentStatus = String(record.status || '');
            const appointmentStatus = String(result.appointment_status || previousAppointmentStatus);
            record.queue_status = result.status;
            record.status = appointmentStatus;
            let row = recordOpener?.closest('.pediatrician-appointment-row');
            if (!row && appointmentId > 0) {
                const code = `APT-${String(appointmentId).padStart(5, '0')}`;
                const allRows = document.querySelectorAll('.pediatrician-appointment-row');
                for (const r of allRows) {
                    const idEl = r.querySelector('.pediatrician-appointment-id');
                    if (idEl && idEl.textContent.trim() === code) {
                        row = r;
                        break;
                    }
                }
            }
            if (row) {
                const encodedData = encodeJSON(record);
                row.dataset.appointmentData = encodedData;
                const viewBtn = row.querySelector('.pediatrician-appointment-view-details');
                if (viewBtn) viewBtn.dataset.appointment = encodedData;
                const editBtn = row.querySelector('.staff-appointment-edit-button');
                if (editBtn) editBtn.dataset.appointment = encodedData;
                const invoiceBtn = row.querySelector('.staff-appointment-billing-button');
                if (invoiceBtn) invoiceBtn.dataset.appointment = encodedData;

                const queueStatusLabel = row.querySelector('.pediatrician-appointment-queue-status');
                if (queueStatusLabel) {
                    queueStatusLabel.textContent = result.status;
                    queueStatusLabel.classList.remove(...Object.values(queueStatusClasses));
                    const queueStatusClass = queueStatusClasses[result.status];
                    if (queueStatusClass) queueStatusLabel.classList.add(queueStatusClass);
                }
                const statusBadge = row.querySelector('.sq-status-badge');
                if (statusBadge) {
                    statusBadge.classList.remove('sq-status-completed', 'sq-status-scheduled', 'sq-status-arrived', 'sq-status-missed', 'sq-status-cancelled');
                    const statusClasses = {
                        Completed: 'sq-status-completed',
                        Scheduled: 'sq-status-scheduled',
                        Arrived: 'sq-status-arrived',
                        Missed: 'sq-status-missed',
                        Cancelled: 'sq-status-cancelled'
                    };
                    const statusClass = statusClasses[appointmentStatus];
                    if (statusClass) statusBadge.classList.add(statusClass);
                    statusBadge.textContent = appointmentStatus;
                }
            }
            if (previousAppointmentStatus !== appointmentStatus) {
                document.dispatchEvent(new CustomEvent('appointmentStatusUpdated', {
                    detail: {
                        appointmentId: appointmentId,
                        previousStatus: previousAppointmentStatus,
                        newStatus: appointmentStatus
                    }
                }));
            }
            showQueueStatusToast(
                'success',
                `Patient queue status updated to ${result.status}.`
            );

            if (result.invoice && result.invoice.invoice_id) {
                const total = Number(result.invoice.total_amount) || 0;
                const invoiceMsg = result.invoice.existing
                    ? `Existing invoice #${result.invoice.invoice_number} retained. Total: ${((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '')}${total.toFixed(2)}`
                    : `Invoice #${result.invoice.invoice_number} generated successfully. Total: ${((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '')}${total.toFixed(2)}`;
                showQueueStatusToast('success', invoiceMsg);
            } else if (result.billing_error) {
                showQueueStatusToast('error', `Queue updated but billing failed: ${result.billing_error}`);
            }

            if (result.billing_deleted && result.billing_deleted.invoice_number) {
                const billingMsg = `Invoice #${result.billing_deleted.invoice_number} deleted due to status change.`;
                showQueueStatusToast('success', billingMsg);
            }

            const previousState = window.DrawerStateManager?.getData(drawerId);
            window.DrawerStateManager?.setData(drawerId, {
                ...record,
                editing: Boolean(previousState?.editing)
            });

            if (activeAppointmentRecord === record) {
                renderQueueProgress(record);
                // Same record, so the open tab and the unsaved draft survive the status change.
                renderWellnessCard(record, true);
            }
            return true;
        } catch (error) {
            const message = error instanceof Error
                ? error.message
                : 'Queue status could not be updated. Please try again.';
            if (activeAppointmentRecord === record) {
                queueUpdateError = message;
                renderQueueProgress(record);
            }
            showQueueStatusToast('error', message);
            console.error('Could not update appointment queue status.', error);
            return false;
        } finally {
            queueUpdateInProgress = false;
            if (activeAppointmentRecord === record) renderQueueProgress(record);
        }
    }

    let wellnessLoading = false;
    let wellnessSaving = false;
    let isDoneEditing = false;
    let originalWellnessFormData = null;

    const wellnessChangeGroups = [
        { label: 'Vital Signs', fields: ['vital_signs'] },
        { label: 'Physical Examination', fields: ['physical_exam'] },
        { label: 'Developmental Screening', fields: ['screenings'] },
        { label: 'Immunization', fields: ['immunization'] },
        {
            label: 'Encounter & History',
            fields: ['milestone_stage', 'feeding_modality', 'feeding_details', 'sleep_pattern', 'elimination_pattern', 'next_visit_target_date', 'anticipatory_guidance', 'clinical_assessment', 'treatment_plan']
        },
        { label: 'E-Prescriptions', fields: ['prescriptions'] }
    ];

    function normalizeWellnessValue(value) {
        if (Array.isArray(value)) return value.map(normalizeWellnessValue);
        if (value && typeof value === 'object') {
            return Object.keys(value).sort().reduce((normalized, key) => {
                normalized[key] = normalizeWellnessValue(value[key]);
                return normalized;
            }, {});
        }
        return typeof value === 'string' ? value.trim() : (value ?? null);
    }

    function getChangedWellnessSections(formData) {
        if (!originalWellnessFormData) return [];

        return wellnessChangeGroups
            .filter((group) => group.fields.some((field) => (
                JSON.stringify(normalizeWellnessValue(originalWellnessFormData[field]))
                !== JSON.stringify(normalizeWellnessValue(formData[field]))
            )))
            .map((group) => group.label);
    }

    function formatWellnessSectionList(sections) {
        if (sections.length < 2) return sections[0] || 'clinical documentation';
        if (sections.length === 2) return `${sections[0]} and ${sections[1]}`;
        return `${sections.slice(0, -1).join(', ')}, and ${sections[sections.length - 1]}`;
    }

    async function confirmWellnessChanges(sections) {
        const changedText = formatWellnessSectionList(sections);
        const title = 'Save clinical documentation changes?';
        const text = `You changed ${changedText}. Save these updates to the patient wellness record?`;

        if (window.Swal && typeof window.Swal.fire === 'function') {
            const result = await window.Swal.fire({
                title,
                text,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Save Changes',
                cancelButtonText: 'Review',
                confirmButtonColor: '#0284c7',
                reverseButtons: true
            });
            return result.isConfirmed;
        }

        return window.confirm(`${title}\n${text}`);
    }

    function setWellnessEditButtonState(editing) {
        const editBtn = document.getElementById('appointmentDrawerWellnessEditBtn');
        if (!editBtn) return;

        const icon = editBtn.querySelector('i');
        const label = editBtn.querySelector('span');
        if (icon) icon.className = editing ? 'bi bi-check-lg' : 'bi bi-pencil-square';
        if (label) label.textContent = editing ? 'Save' : 'Edit';
        editBtn.setAttribute('aria-label', editing ? 'Save clinical documentation' : 'Edit clinical documentation');
    }

    async function saveWellnessEdits() {
        if (wellnessSaving || !activeAppointmentRecord || !isDoneEditing) return;
        if (wellnessLoading) return;

        const endpoint = document.querySelector('meta[name="pediatrician-clinical-encounter-url"]')?.content || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const feedback = document.getElementById('appointmentDrawerWellnessFeedback');
        const saveBtn = document.getElementById('appointmentDrawerWellnessEditBtn');
        const cancelBtn = document.getElementById('appointmentDrawerWellnessCancelBtn');

        if (!endpoint || !csrfToken) {
            const message = 'Clinical documentation could not be saved. Refresh and try again.';
            if (feedback) {
                feedback.textContent = message;
                feedback.className = 'pediatrician-wellness-feedback is-error';
            }
            showQueueStatusToast('error', message);
            return;
        }

        wellnessSaving = true;
        if (saveBtn) saveBtn.disabled = true;
        if (cancelBtn) cancelBtn.disabled = true;
        if (feedback) {
            feedback.textContent = '';
            feedback.className = 'pediatrician-wellness-feedback';
        }

        try {
            const formData = await collectWellnessFormData();
            if (!formData) throw new Error('The clinical documentation form is unavailable.');

            if (!originalWellnessFormData) {
                throw new Error('Saved clinical documentation has not finished loading. Please try again.');
            }

            const changedSections = getChangedWellnessSections(formData);
            if (changedSections.length === 0) {
                if (feedback) {
                    feedback.textContent = 'No changes to save.';
                    feedback.className = 'pediatrician-wellness-feedback';
                }
                return;
            }

            const confirmed = await confirmWellnessChanges(changedSections);
            if (!confirmed) {
                if (feedback) {
                    feedback.textContent = 'Changes not saved.';
                    feedback.className = 'pediatrician-wellness-feedback';
                }
                return;
            }

            if (feedback) feedback.textContent = 'Saving clinical documentation…';

            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(formData)
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Clinical documentation could not be saved.');
            }

            const savedEncounter = result.encounter || formData;
            clearRxRows();
            currentEncounterData = savedEncounter;
            populateWellnessForm(savedEncounter);
            populateWellnessDisplay(savedEncounter);
            originalWellnessFormData = await collectWellnessFormData();
            setWellnessEditMode(false);
            const successMessage = `Saved changes to ${formatWellnessSectionList(changedSections)}.`;
            if (feedback) {
                feedback.textContent = successMessage;
                feedback.className = 'pediatrician-wellness-feedback is-success';
            }
            showQueueStatusToast('success', successMessage);
            window.DrawerStateManager?.completeSubmit(drawerId);
        } catch (error) {
            const message = error instanceof Error ? error.message : 'Clinical documentation could not be saved.';
            if (feedback) {
                feedback.textContent = message;
                feedback.className = 'pediatrician-wellness-feedback is-error';
            }
            showQueueStatusToast('error', message);
            console.error('Failed to save clinical documentation.', error);
        } finally {
            wellnessSaving = false;
            if (saveBtn) saveBtn.disabled = false;
            if (cancelBtn) cancelBtn.disabled = false;
        }
    }

    function setWellnessEditMode(editing) {
        isDoneEditing = editing;
        if (activeAppointmentRecord && String(activeAppointmentRecord.queue_status || '') === 'Done') {
            window.DrawerStateManager?.setData(drawerId, {
                ...activeAppointmentRecord,
                editing
            });
        }
        const form = document.getElementById('appointmentDrawerWellnessForm');
        const displayContainer = document.getElementById('appointmentDrawerWellnessDisplay');
        const editBtn = document.getElementById('appointmentDrawerWellnessEditBtn');
        const cancelBtn = document.getElementById('appointmentDrawerWellnessCancelBtn');
        const card = document.getElementById('appointmentDrawerWellness');

        if (editing) {
            if (form) form.hidden = false;
            if (displayContainer) displayContainer.hidden = true;
            if (editBtn) editBtn.hidden = false;
            if (cancelBtn) cancelBtn.hidden = false;
        } else {
            if (form) form.hidden = true;
            if (displayContainer) displayContainer.hidden = false;
            if (editBtn) editBtn.hidden = false;
            if (cancelBtn) cancelBtn.hidden = true;
        }
        setWellnessEditButtonState(editing);

        if (card) {
            const activeTabBtn = card.querySelector('.pediatrician-wellness-tab.active');
            const targetTab = activeTabBtn ? activeTabBtn.dataset.wellnessTab : 'encounter';
            card.querySelectorAll('.pediatrician-wellness-pane').forEach((p) => {
                const isTarget = p.id === `pane-${targetTab}` || p.id === `disp-pane-${targetTab}`;
                p.classList.toggle('active', isTarget);
                p.hidden = !isTarget;
            });
        }
    }

    let hasUnsavedChanges = false;
    let inProgressSaveInProgress = false;

    function checkForUnsavedChanges() {
        if (!activeAppointmentRecord) return false;
        const queueStatus = String(activeAppointmentRecord.queue_status || '');
        if (queueStatus !== 'In Progress') return false;

        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form || !originalWellnessFormData) return false;

        try {
            const currentData = collectWellnessFormDataSync();
            if (!currentData) return false;

            const changed = !deepEqualWellnessData(originalWellnessFormData, currentData);
            return changed;
        } catch (e) {
            console.warn('Failed to check for unsaved changes', e);
            return false;
        }
    }

    function collectWellnessFormDataSync() {
        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form) return null;

        const getVal = (name) => {
            const el = form.elements.namedItem(name);
            return el ? el.value.trim() : '';
        };

        return {
            physical_exam: {
                general_appearance: getVal('pe_general_appearance') || null,
                head_fontanelles: getVal('pe_head_fontanelles') || null,
                eyes_red_reflex: getVal('pe_eyes_red_reflex') || null,
                ears_nose_throat: getVal('pe_ears_nose_throat') || null,
                teeth_and_gums: getVal('pe_teeth_and_gums') || null,
                cardiovascular: getVal('pe_cardiovascular') || null,
                respiratory_lungs: getVal('pe_respiratory_lungs') || null,
                abdomen_and_umbilicus: getVal('pe_abdomen_and_umbilicus') || null,
                genitourinary: getVal('pe_genitourinary') || null,
                musculoskeletal_hips: getVal('pe_musculoskeletal_hips') || null,
                spine_and_back: getVal('pe_spine_and_back') || null,
                skin_and_integument: getVal('pe_skin_and_integument') || null,
                neurological_reflexes: getVal('pe_neurological_reflexes') || null,
                exam_abnormal_notes: getVal('pe_exam_abnormal_notes') || null
            },
            screenings: {
                gross_motor_status: getVal('sc_gross_motor_status') || null,
                gross_motor_notes: getVal('sc_gross_motor_notes') || null,
                fine_motor_status: getVal('sc_fine_motor_status') || null,
                fine_motor_notes: getVal('sc_fine_motor_notes') || null,
                language_status: getVal('sc_language_status') || null,
                language_notes: getVal('sc_language_notes') || null,
                social_emotional_status: getVal('sc_social_emotional_status') || null,
                social_emotional_notes: getVal('sc_social_emotional_notes') || null,
                asq_developmental_result: getVal('sc_asq_developmental_result') || null,
                mchat_autism_result: getVal('sc_mchat_autism_result') || null,
                vision_screening_result: getVal('sc_vision_screening_result') || null,
                hearing_screening_result: getVal('sc_hearing_screening_result') || null,
                anemia_risk_level: getVal('sc_anemia_risk_level') || null,
                lead_risk_level: getVal('sc_lead_risk_level') || null
            },
            immunization: (() => {
                const hasImmunization = document.getElementById('wellness_has_immunization')?.checked;
                if (!hasImmunization) return null;
                const imms = getImmunizationTable()?.getSummaryRows() || [];
                return imms.length > 0 ? imms[0] : null;
            })(),
            immunizations: (() => {
                const hasImmunization = document.getElementById('wellness_has_immunization')?.checked;
                if (!hasImmunization) return [];
                return getImmunizationTable()?.getSummaryRows() || [];
            })(),
            vital_signs: {
                weight_kg: getVal('vt_weight_kg') || null,
                height_cm: getVal('vt_height_cm') || null,
                head_circumference_cm: getVal('vt_head_circumference_cm') || null,
                temperature_c: getVal('vt_temperature_c') || null,
                pulse_rate_bpm: getVal('vt_pulse_rate_bpm') || null,
                respiratory_rate_per_min: getVal('vt_respiratory_rate_per_min') || null,
                systolic_bp_mmhg: getVal('vt_systolic_bp_mmhg') || null,
                diastolic_bp_mmhg: getVal('vt_diastolic_bp_mmhg') || null,
                oxygen_saturation_pct: getVal('vt_oxygen_saturation_pct') || null,
                notes: getVal('vt_vital_notes') || null
            },
            prescriptions: (() => {
                const hasPrescriptions = document.getElementById('wellness_has_prescriptions')?.checked;
                if (!hasPrescriptions) return [];
                return getRxTable()?.getSummaryRows() || [];
            })()
        };
    }

    function deepEqualWellnessData(data1, data2) {
        const sections = ['physical_exam', 'screenings', 'vital_signs'];
        for (const section of sections) {
            const sec1 = data1[section] || {};
            const sec2 = data2[section] || {};
            const keys = new Set([...Object.keys(sec1), ...Object.keys(sec2)]);
            for (const key of keys) {
                const v1 = sec1[key] || null;
                const v2 = sec2[key] || null;
                if (v1 !== v2) return false;
            }
        }

        const arrayFields = ['immunizations', 'prescriptions'];
        for (const field of arrayFields) {
            const arr1 = data1[field] || [];
            const arr2 = data2[field] || [];

            if (arr1.length !== arr2.length) return false;

            const json1 = JSON.stringify(arr1);
            const json2 = JSON.stringify(arr2);
            if (json1 !== json2) return false;
        }

        return true;
    }

    function updateInProgressButtons() {
        const saveBtn = document.getElementById('appointmentDrawerWellnessSaveBtn');
        const clearBtn = document.getElementById('appointmentDrawerWellnessClearBtn');

        if (!activeAppointmentRecord) {
            if (saveBtn) saveBtn.hidden = true;
            if (clearBtn) clearBtn.hidden = true;
            return;
        }

        const queueStatus = String(activeAppointmentRecord.queue_status || '');
        if (queueStatus !== 'In Progress') {
            if (saveBtn) saveBtn.hidden = true;
            if (clearBtn) clearBtn.hidden = true;
            return;
        }

        const hasChanges = checkForUnsavedChanges();
        hasUnsavedChanges = hasChanges;

        if (saveBtn) {
            saveBtn.hidden = !hasChanges;
            saveBtn.disabled = inProgressSaveInProgress;
        }
        if (clearBtn) {
            clearBtn.hidden = !hasChanges;
            clearBtn.disabled = inProgressSaveInProgress;
        }
    }

    async function saveInProgressWellnessData() {
        if (!activeAppointmentRecord || inProgressSaveInProgress) return;

        const queueStatus = String(activeAppointmentRecord.queue_status || '');
        if (queueStatus !== 'In Progress') return;

        const confirmed = await confirmInProgressSave();
        if (!confirmed) return;

        const endpoint = document.querySelector('meta[name="pediatrician-clinical-encounter-url"]')?.content || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        if (!endpoint || !csrfToken) {
            showQueueStatusToast('error', 'Clinical documentation could not be saved. Please refresh the page and try again.');
            return;
        }

        inProgressSaveInProgress = true;
        updateInProgressButtons();

        try {
            const formData = await collectWellnessFormData();
            if (!formData) throw new Error('Unable to collect form data.');

            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(formData)
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Failed to save clinical documentation.');
            }

            const savedEncounter = result.encounter || formData;
            clearRxRows();
            currentEncounterData = savedEncounter;
            populateWellnessForm(savedEncounter);
            populateWellnessDisplay(savedEncounter);
            originalWellnessFormData = await collectWellnessFormData();

            showQueueStatusToast('success', 'Clinical documentation has been saved successfully.');
            hasUnsavedChanges = false;
            updateInProgressButtons();
            window.DrawerStateManager?.completeSubmit(drawerId);
        } catch (error) {
            const message = error instanceof Error ? error.message : 'Failed to save clinical documentation.';
            showQueueStatusToast('error', message);
            console.error('Failed to save in-progress wellness data', error);
        } finally {
            inProgressSaveInProgress = false;
            updateInProgressButtons();
        }
    }

    async function clearInProgressWellnessData() {
        if (!activeAppointmentRecord || inProgressSaveInProgress) return;

        const queueStatus = String(activeAppointmentRecord.queue_status || '');
        if (queueStatus !== 'In Progress') return;

        const confirmed = await confirmInProgressClear();
        if (!confirmed) return;

        clearRxRows();
        if (currentEncounterData) {
            populateWellnessForm(currentEncounterData);
        }

        originalWellnessFormData = await collectWellnessFormData();

        showQueueStatusToast('success', 'All unsaved changes have been discarded. The form has been reset to the last saved state.');
        hasUnsavedChanges = false;
        updateInProgressButtons();
    }

    async function confirmInProgressSave() {
        const title = 'Save Clinical Documentation?';
        const text = 'This will save all clinical findings entered across Vital Signs, Physical Exam, Developmental Screening, Immunization, and other sections to the patient\'s medical record.';

        if (window.Swal && typeof window.Swal.fire === 'function') {
            const result = await window.Swal.fire({
                title,
                text,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Save Documentation',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#0284c7',
                reverseButtons: true
            });
            return result.isConfirmed;
        }

        return window.confirm(`${title}\n\n${text}`);
    }

    async function confirmInProgressClear() {
        const title = 'Discard Unsaved Changes?';
        const text = 'This will reset all form fields to their last saved state. Any unsaved changes to Vital Signs, Physical Exam, Developmental Screening, Immunization, and other sections will be permanently lost.';

        if (window.Swal && typeof window.Swal.fire === 'function') {
            const result = await window.Swal.fire({
                title,
                text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Discard Changes',
                cancelButtonText: 'Keep Editing',
                confirmButtonColor: '#d97706',
                cancelButtonColor: '#64748b',
                reverseButtons: true
            });
            return result.isConfirmed;
        }

        return window.confirm(`${title}\n\n${text}`);
    }

    function renderWellnessCard(record, restoreDraft = false) {
        const card = document.getElementById('appointmentDrawerWellness');
        if (!card) return;

        const queueStatus = String(record.queue_status || '');

        if (queueStatus !== 'In Progress' && queueStatus !== 'Done') {
            card.hidden = true;
            return;
        }

        card.hidden = false;
        const isDone = queueStatus === 'Done';
        isDoneEditing = false;
        originalWellnessFormData = null;
        setWellnessEditButtonState(false);

        const editBtn = document.getElementById('appointmentDrawerWellnessEditBtn');
        const cancelBtn = document.getElementById('appointmentDrawerWellnessCancelBtn');
        const saveBtn = document.getElementById('appointmentDrawerWellnessSaveBtn');
        const clearBtn = document.getElementById('appointmentDrawerWellnessClearBtn');
        const form = document.getElementById('appointmentDrawerWellnessForm');
        const displayContainer = document.getElementById('appointmentDrawerWellnessDisplay');

        const subTitle = card.querySelector('.pediatrician-wellness-sub');
        if (subTitle) {
            subTitle.textContent = isDone
                ? 'Review or edit documented clinical findings across encounter, physical examination, screening, and immunization records.'
                : 'Update clinical findings across encounter, physical examination, screening, and immunization records.';
        }

        if (isDone) {
            if (editBtn) {
                editBtn.hidden = false;
                editBtn.disabled = true;
            }
            if (cancelBtn) cancelBtn.hidden = true;
            if (saveBtn) saveBtn.hidden = true;
            if (clearBtn) clearBtn.hidden = true;
            if (form) form.hidden = true;
            if (displayContainer) displayContainer.hidden = false;
        } else {
            if (editBtn) editBtn.hidden = true;
            if (cancelBtn) cancelBtn.hidden = true;
            if (saveBtn) saveBtn.hidden = true;
            if (clearBtn) clearBtn.hidden = true;
            if (form) form.hidden = false;
            if (displayContainer) displayContainer.hidden = true;
        }

        const restrictedTabs = ['exam', 'screening', 'immunization', 'encounter', 'prescriptions'];
        const restrictedTitles = {
            exam: 'Physical Exam is restricted to the pediatrician.',
            screening: 'Developmental Screening is restricted to the pediatrician.',
            immunization: 'Immunization is restricted to the pediatrician.',
            encounter: 'Encounter & History is restricted to the pediatrician.',
            prescriptions: 'E-Prescriptions are restricted to the pediatrician.'
        };

        restrictedTabs.forEach((tabName) => {
            const tabBtn = card.querySelector(`.pediatrician-wellness-tab[data-wellness-tab="${tabName}"]`);
            if (tabBtn) {
                if (queueProgressReadOnly) {
                    tabBtn.classList.add('is-disabled');
                    tabBtn.setAttribute('disabled', 'disabled');
                    tabBtn.setAttribute('aria-disabled', 'true');
                    tabBtn.setAttribute('title', restrictedTitles[tabName] || 'Restricted to the pediatrician.');
                } else {
                    tabBtn.classList.remove('is-disabled');
                    tabBtn.removeAttribute('disabled');
                    tabBtn.removeAttribute('aria-disabled');
                    tabBtn.removeAttribute('title');
                }
            }
        });

        const fallbackTabName = queueProgressReadOnly ? 'vitals' : 'encounter';
        const savedTab = restoreDraft
            ? String(window.DrawerStateManager?.getUi(drawerId)?.activeTab || '')
            : '';
        const savedTabBtn = savedTab
            ? card.querySelector(`.pediatrician-wellness-tab[data-wellness-tab="${savedTab}"]`)
            : null;
        const defaultTabName = savedTabBtn && !savedTabBtn.classList.contains('is-disabled') && !savedTabBtn.disabled
            ? savedTab
            : fallbackTabName;
        const targetDefaultTabBtn = card.querySelector(`.pediatrician-wellness-tab[data-wellness-tab="${defaultTabName}"]`);

        card.querySelectorAll('.pediatrician-wellness-tab').forEach((t) => {
            const isActive = t === targetDefaultTabBtn;
            t.classList.toggle('active', isActive);
            t.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        card.querySelectorAll('.pediatrician-wellness-pane').forEach((p) => {
            const isTarget = p.id === `pane-${defaultTabName}` || p.id === `disp-pane-${defaultTabName}`;
            p.classList.toggle('active', isTarget);
            p.hidden = !isTarget;
        });

        loadWellnessData(record, restoreDraft);
    }

    async function loadWellnessData(record, restoreDraft = false) {
        const feedback = document.getElementById('appointmentDrawerWellnessFeedback');
        const endpoint = document.querySelector('meta[name="pediatrician-clinical-encounter-url"]')?.content || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        if (!endpoint || !csrfToken) return;

        wellnessLoading = true;
        if (feedback) {
            feedback.textContent = 'Loading clinical wellness data…';
            feedback.className = 'pediatrician-wellness-feedback';
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    appointment_id: Number(record.appointment_id),
                    action: 'load'
                })
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Failed to load wellness record.');
            }

            if (activeAppointmentRecord !== record) return;

            const encounter = result.encounter || {};
            currentEncounterData = encounter;

            if (!encounter.vital_signs && record && (record.temperature_c || record.weight_kg || record.height_cm || record.head_circumference_cm || record.pulse_rate_bpm || record.respiratory_rate_per_min || record.systolic_bp_mmhg || record.oxygen_saturation_pct)) {
                encounter.vital_signs = {
                    temperature_c: record.temperature_c,
                    pulse_rate_bpm: record.pulse_rate_bpm,
                    respiratory_rate_per_min: record.respiratory_rate_per_min,
                    systolic_bp_mmhg: record.systolic_bp_mmhg,
                    diastolic_bp_mmhg: record.diastolic_bp_mmhg,
                    oxygen_saturation_pct: record.oxygen_saturation_pct,
                    weight_kg: record.weight_kg,
                    height_cm: record.height_cm,
                    head_circumference_cm: record.head_circumference_cm,
                    notes: record.vital_notes
                };
            }
            // Populating from the server record discards a stored table draft, so hold the typed
            // rows and hand them back to the panels once they have been painted.
            const draftRxRows = restoreDraft ? readRxRows() : [];
            const draftImmunizationRows = restoreDraft ? readImmunizationRows() : [];

            populateWellnessForm(encounter);
            populateWellnessDisplay(encounter);
            if (restoreDraft) {
                const drawerState = window.DrawerStateManager?.getData(drawerId);
                if (drawerState?.editing && String(record.queue_status || '') === 'Done') {
                    setWellnessEditMode(true);
                }
                window.DrawerStateManager?.restoreFormState(drawerId);
                const rxToggle = document.getElementById('wellness_has_prescriptions');
                const rxFields = document.getElementById('wellnessPrescriptionFields');
                if (rxToggle && rxFields) rxFields.hidden = !rxToggle.checked;
                const immToggle = document.getElementById('wellness_has_immunization');
                const immFields = document.getElementById('wellnessImmunizationFields');
                if (immToggle && immFields) immFields.hidden = !immToggle.checked;
                if (draftRxRows.length) getRxTable()?.setData(draftRxRows);
                if (draftImmunizationRows.length) getImmunizationTable()?.setData(draftImmunizationRows);
            }
            originalWellnessFormData = await collectWellnessFormData();
            const editBtn = document.getElementById('appointmentDrawerWellnessEditBtn');
            if (editBtn) editBtn.disabled = false;
            if (feedback) feedback.textContent = '';

        } catch (err) {
            if (activeAppointmentRecord !== record) return;
            console.error('Wellness data load failed:', err);
            if (feedback) feedback.textContent = '';
        } finally {
            wellnessLoading = false;
        }
    }

    function populateWellnessDisplay(encounter) {
        const setDisp = (id, val) => {
            const el = document.getElementById(id);
            if (!el) return;
            const text = val !== null && val !== undefined && String(val).trim() !== ''
                ? String(val).trim()
                : '—';
            el.textContent = text;
        };

        let pe = encounter.physical_exam || {};
        const sc = encounter.screenings || {};

        let computedOverallDisp = sc.asq_developmental_result || '';
        const dispConstituents = [
            sc.gross_motor_status,
            sc.fine_motor_status,
            sc.language_status,
            sc.social_emotional_status,
            sc.mchat_autism_result,
            sc.vision_screening_result,
            sc.hearing_screening_result,
            sc.anemia_risk_level,
            sc.lead_risk_level
        ];
        let dispRankSum = 0;
        let dispRankCount = 0;
        dispConstituents.forEach((v) => {
            const trimmed = String(v || '').trim();
            if (trimmed && Object.prototype.hasOwnProperty.call(OVERALL_STATUS_TO_RANK, trimmed)) {
                dispRankSum += OVERALL_STATUS_TO_RANK[trimmed];
                dispRankCount++;
            }
        });
        if (dispRankCount > 0) {
            const avgIdx = Math.max(0, Math.min(6, Math.round(dispRankSum / dispRankCount)));
            computedOverallDisp = OVERALL_RANK_TO_STATUS[avgIdx];
        }

        let cleanRecsText = sc.screening_recommendations || '';
        if (cleanRecsText.startsWith('{') && cleanRecsText.endsWith('}')) {
            try {
                const parsed = JSON.parse(cleanRecsText);
                cleanRecsText = parsed.text || '';
            } catch {

            }
        }
        setDisp('disp_sc_screening_recommendations', cleanRecsText);

        populateMilestonesDisplay(encounter);

        const dispImmunizationContainer = document.getElementById('dispWellnessImmunizationRows');
        if (dispImmunizationContainer && window.ImmunizationTableReadOnly) {
            dispImmunizationContainer.innerHTML = '';
            const dispImmTable = window.ImmunizationTableReadOnly.mount(dispImmunizationContainer, {
                onChange: () => {}
            });
            if (dispImmTable) {
                const imms = encounter.immunizations || [];
                if (imms.length > 0) {
                    dispImmTable.setData(imms);
                }
                dispImmTable.refreshLayout();
            }
        }

        const vt = encounter.vital_signs || {};

        const dispVitalSignsContainer = document.getElementById('dispWellnessVitalSignsRows');
        if (dispVitalSignsContainer && window.VitalSignsTable) {
            dispVitalSignsContainer.innerHTML = '';

            const dispTable = window.VitalSignsTable.mount(dispVitalSignsContainer, {
                onChange: () => {} // No-op for read-only
            });

            if (dispTable) {
                dispTable.setValues({
                    vt_weight_kg: vt.weight_kg ?? '',
                    vt_height_cm: vt.height_cm ?? '',
                    vt_head_circumference_cm: vt.head_circumference_cm ?? '',
                    vt_temperature_c: vt.temperature_c ?? '',
                    vt_pulse_rate_bpm: vt.pulse_rate_bpm ?? '',
                    vt_respiratory_rate_per_min: vt.respiratory_rate_per_min ?? '',
                    vt_systolic_bp_mmhg: vt.systolic_bp_mmhg ?? '',
                    vt_diastolic_bp_mmhg: vt.diastolic_bp_mmhg ?? '',
                    vt_oxygen_saturation_pct: vt.oxygen_saturation_pct ?? ''
                });

                dispTable.setReadOnly(true);
            }
        }

        setDisp('disp_vt_vital_notes', vt.notes || vt.vital_notes || '—');

        pe = encounter.physical_exam || {};
        const dispPhysicalExamContainer = document.getElementById('dispWellnessPhysicalExamRows');
        if (dispPhysicalExamContainer && window.PhysicalExamTable) {
            dispPhysicalExamContainer.innerHTML = '';
            const dispTable = window.PhysicalExamTable.mount(dispPhysicalExamContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    pe_general_appearance: pe.general_appearance ?? '',
                    pe_head_fontanelles: pe.head_fontanelles ?? '',
                    pe_eyes_red_reflex: pe.eyes_red_reflex ?? '',
                    pe_ears_nose_throat: pe.ears_nose_throat ?? '',
                    pe_teeth_and_gums: pe.teeth_and_gums ?? '',
                    pe_cardiovascular: pe.cardiovascular ?? '',
                    pe_respiratory_lungs: pe.respiratory_lungs ?? '',
                    pe_abdomen_and_umbilicus: pe.abdomen_and_umbilicus ?? '',
                    pe_genitourinary: pe.genitourinary ?? '',
                    pe_musculoskeletal_hips: pe.musculoskeletal_hips ?? '',
                    pe_spine_and_back: pe.spine_and_back ?? '',
                    pe_skin_and_integument: pe.skin_and_integument ?? '',
                    pe_neurological_reflexes: pe.neurological_reflexes ?? ''
                });
                dispTable.setReadOnly(true);
            }
        }
        setDisp('disp_pe_exam_abnormal_notes', pe.exam_abnormal_notes || '—');

        // The encounter API returns these fields flat on the record; only older payloads nested them.
        const eh = encounter.encounter_history || encounter || {};
        const dispEncounterContainer = document.getElementById('dispWellnessEncounterHistoryRows');
        if (dispEncounterContainer && window.EncounterHistoryTable) {
            dispEncounterContainer.innerHTML = '';
            const dispTable = window.EncounterHistoryTable.mount(dispEncounterContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    milestone_stage: eh.milestone_stage ?? '',
                    feeding_modality: eh.feeding_modality ?? '',
                    feeding_details: eh.feeding_details ?? '',
                    sleep_pattern: eh.sleep_pattern ?? '',
                    elimination_pattern: eh.elimination_pattern ?? '',
                    next_visit_target_date: eh.next_visit_target_date ?? ''
                });
                dispTable.setReadOnly(true);
            }
        }
        setDisp('disp_anticipatory_guidance', eh.anticipatory_guidance || '—');
        setDisp('disp_clinical_assessment', eh.clinical_assessment || '—');
        setDisp('disp_treatment_plan', eh.treatment_plan || '—');

        const dispDevelopmentalDomainContainer = document.getElementById('dispWellnessDevelopmentalDomainRows');
        if (dispDevelopmentalDomainContainer && window.DevelopmentalDomainTable) {
            dispDevelopmentalDomainContainer.innerHTML = '';
            const dispTable = window.DevelopmentalDomainTable.mount(dispDevelopmentalDomainContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    sc_gross_motor_status: sc.gross_motor_status ?? '',
                    sc_gross_motor_notes: sc.gross_motor_notes ?? '',
                    sc_fine_motor_status: sc.fine_motor_status ?? '',
                    sc_fine_motor_notes: sc.fine_motor_notes ?? '',
                    sc_language_status: sc.language_status ?? '',
                    sc_language_notes: sc.language_notes ?? '',
                    sc_social_emotional_status: sc.social_emotional_status ?? '',
                    sc_social_emotional_notes: sc.social_emotional_notes ?? ''
                });
                dispTable.setReadOnly(true);
                // Force refresh after a delay to ensure container is visible
                setTimeout(() => dispTable.refreshLayout(), 150);
            }
        }

        const dispClinicalScreeningContainer = document.getElementById('dispWellnessClinicalScreeningRows');
        if (dispClinicalScreeningContainer && window.ClinicalScreeningTable) {
            dispClinicalScreeningContainer.innerHTML = '';
            const dispTable = window.ClinicalScreeningTable.mount(dispClinicalScreeningContainer, {
                onChange: () => {}
            });
            if (dispTable) {
                dispTable.setValues({
                    sc_mchat_autism_result: sc.mchat_autism_result ?? '',
                    sc_vision_screening_result: sc.vision_screening_result ?? '',
                    sc_hearing_screening_result: sc.hearing_screening_result ?? '',
                    sc_anemia_risk_level: sc.anemia_risk_level ?? '',
                    sc_lead_risk_level: sc.lead_risk_level ?? ''
                });
                dispTable.setReadOnly(true);
                // Force refresh after a delay to ensure container is visible
                setTimeout(() => dispTable.refreshLayout(), 150);
            }
        }

        renderWhoGrowthChart('disp', currentGrowthMetricDisp, encounter);

        const dispPrescriptionsContainer = document.getElementById('dispWellnessPrescriptionsRows');
        if (dispPrescriptionsContainer && window.RxTableReadOnly) {
            dispPrescriptionsContainer.innerHTML = '';
            const dispRxTable = window.RxTableReadOnly.mount(dispPrescriptionsContainer, {
                onChange: () => {}
            });
            if (dispRxTable) {
                const rxs = encounter.prescriptions || [];
                if (rxs.length > 0) {
                    dispRxTable.setData(rxs);
                }
                dispRxTable.refreshLayout();
            }
        }
    }

    function populateWellnessForm(encounter) {
        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form) return;

        form.reset();

        const setVal = (name, val) => {
            const el = form.elements.namedItem(name);
            if (el) el.value = val !== null && val !== undefined ? String(val) : '';
        };

        setVal('milestone_stage', encounter.milestone_stage || '');
        setVal('feeding_modality', encounter.feeding_modality || '');
        setVal('feeding_details', encounter.feeding_details || '');
        setVal('sleep_pattern', encounter.sleep_pattern || '');
        setVal('elimination_pattern', encounter.elimination_pattern || '');
        setVal('next_visit_target_date', encounter.next_visit_target_date || '');
        setVal('anticipatory_guidance', encounter.anticipatory_guidance || '');
        setVal('clinical_assessment', encounter.clinical_assessment || '');
        setVal('treatment_plan', encounter.treatment_plan || '');

        const pe = encounter.physical_exam || {};
        setVal('pe_general_appearance', pe.general_appearance || '');
        setVal('pe_head_fontanelles', pe.head_fontanelles || '');
        setVal('pe_eyes_red_reflex', pe.eyes_red_reflex || '');
        setVal('pe_ears_nose_throat', pe.ears_nose_throat || '');
        setVal('pe_teeth_and_gums', pe.teeth_and_gums || '');
        setVal('pe_cardiovascular', pe.cardiovascular || '');
        setVal('pe_respiratory_lungs', pe.respiratory_lungs || '');
        setVal('pe_abdomen_and_umbilicus', pe.abdomen_and_umbilicus || '');
        setVal('pe_genitourinary', pe.genitourinary || '');
        setVal('pe_musculoskeletal_hips', pe.musculoskeletal_hips || '');
        setVal('pe_spine_and_back', pe.spine_and_back || '');
        setVal('pe_skin_and_integument', pe.skin_and_integument || '');
        setVal('pe_neurological_reflexes', pe.neurological_reflexes || '');
        setVal('pe_exam_abnormal_notes', pe.exam_abnormal_notes || '');

        const sc = encounter.screenings || {};
        setVal('sc_gross_motor_status', sc.gross_motor_status || '');
        setVal('sc_gross_motor_notes', sc.gross_motor_notes || '');
        setVal('sc_fine_motor_status', sc.fine_motor_status || '');
        setVal('sc_fine_motor_notes', sc.fine_motor_notes || '');
        setVal('sc_language_status', sc.language_status || '');
        setVal('sc_language_notes', sc.language_notes || '');
        setVal('sc_social_emotional_status', sc.social_emotional_status || '');
        setVal('sc_social_emotional_notes', sc.social_emotional_notes || '');
        setVal('sc_asq_developmental_result', sc.asq_developmental_result || '');
        setVal('sc_mchat_autism_result', sc.mchat_autism_result || '');
        setVal('sc_vision_screening_result', sc.vision_screening_result || '');
        setVal('sc_hearing_screening_result', sc.hearing_screening_result || '');
        setVal('sc_anemia_risk_level', sc.anemia_risk_level || '');
        setVal('sc_lead_risk_level', sc.lead_risk_level || '');

        let cleanFormRecs = sc.screening_recommendations || '';
        if (cleanFormRecs.startsWith('{') && cleanFormRecs.endsWith('}')) {
            try {
                const parsed = JSON.parse(cleanFormRecs);
                cleanFormRecs = parsed.text || '';
            } catch {

            }
        }
        setVal('sc_screening_recommendations', cleanFormRecs);

        renderMilestoneChecklist(encounter);
        renderAsqChecklist(encounter);
        renderMchatChecklist(encounter);
        renderVisionChecklist(encounter);
        renderHearingChecklist(encounter);
        renderAnemiaChecklist(encounter);
        renderLeadChecklist(encounter);

        populateWellnessEncounterDetails(encounter);
        populateWellnessPhysicalExam(encounter);
        populateWellnessDevelopmentalDomains(encounter);
        populateWellnessClinicalScreenings(encounter);
        populateWellnessImmunizations(encounter);

        const vt = encounter.vital_signs || {};
        setVal('vt_weight_kg', vt.weight_kg ?? '');
        setVal('vt_height_cm', vt.height_cm ?? '');
        setVal('vt_head_circumference_cm', vt.head_circumference_cm ?? '');
        setVal('vt_temperature_c', vt.temperature_c ?? '');
        setVal('vt_pulse_rate_bpm', vt.pulse_rate_bpm ?? '');
        setVal('vt_respiratory_rate_per_min', vt.respiratory_rate_per_min ?? '');
        setVal('vt_systolic_bp_mmhg', vt.systolic_bp_mmhg ?? '');
        setVal('vt_diastolic_bp_mmhg', vt.diastolic_bp_mmhg ?? '');
        setVal('vt_oxygen_saturation_pct', vt.oxygen_saturation_pct ?? '');
        setVal('vt_vital_notes', vt.notes || vt.vital_notes || '');
        populateWellnessVitalSigns(encounter);

        renderWhoGrowthChart('form', currentGrowthMetricForm, encounter);

        populateWellnessPrescriptions(encounter);
    }

    const PEDIATRIC_MILESTONE_DATASETS = {
        '2m': {
            label: '2 Months',
            minMonths: 0,
            maxMonths: 3,
            domains: {
                gross: [
                    'Lifts head and chest 45° to 90° with sturdy forearm prop (Advanced)',
                    'Rolls partly from side to back or sustains head vertical when upright (Advanced)',
                    'Bears slight weight on legs when held upright (Early Emerging)',
                    'Turns head toward sounds/light smoothly from side to side (Early Emerging)',
                    'Holds head up 45 degrees steadily when prone on tummy (Expected Average)',
                    'Moves both arms and both legs equally with smooth reciprocal kicks (Average Benchmark)',
                    'Opens hands briefly from tight neonatal fists (Baseline Skill)',
                    'Briefly lifts chin off mattress when placed on tummy (Red-Flag Deficit)',
                    'Maintains symmetrical limb posture without persistent hyperextension (Red-Flag Deficit)'
                ],
                fine: [
                    'Swipes accurately at dangling toys overhead with targeted reaching (Advanced)',
                    'Clasps both hands together across midline intentionally (Advanced)',
                    'Retains and shakes small rattle placed in hand for >10 seconds (Early Emerging)',
                    'Follows moving object or human face smoothly through full 180° arc (Early Emerging)',
                    'Tracks moving object or face past midline (90° to 120°) (Expected Average)',
                    'Brings hands to mouth or face spontaneously (Average Benchmark)',
                    'Holds rattle briefly when placed into palm before dropping (Baseline Skill)',
                    'Opens hands intermittently rather than maintaining tight continuous fists (Red-Flag Deficit)',
                    'Demonstrates bilateral active grasp reflex without asymmetry (Red-Flag Deficit)'
                ],
                lang: [
                    'Vocalizes prolonged vowel chains ("ah-goo", "eh-heh") in social dialogue (Advanced)',
                    'Laughs, chuckles, or squeals when playful sounds are made (Advanced)',
                    'Responds to mother\'s voice with distinct happy pitch modulation (Early Emerging)',
                    'Smiles and coos reciprocally when spoken to by caregiver (Early Emerging)',
                    'Makes distinct vocal sounds other than crying (cooing, gurgling "ooh", "aah") (Expected Average)',
                    'Quiets down or alerts when caregiver speaks nearby (Average Benchmark)',
                    'Turns eyes or head toward sound of caregiver\'s voice (Baseline Skill)',
                    'Startles, blinks, or widens eyes in response to sudden loud noises (Red-Flag Deficit)',
                    'Produces variable cry intonations to signal hunger, fatigue, or discomfort (Red-Flag Deficit)'
                ],
                social: [
                    'Initiates social engagement with vocalization and bright gaze to caregiver (Advanced)',
                    'Sustains joyful eye contact and mirrors basic caregiver facial expressions (Advanced)',
                    'Excitedly kicks and smiles upon seeing parent approaching crib (Early Emerging)',
                    'Smiles spontaneously at familiar people and faces (social smile) (Early Emerging)',
                    'Locks eyes on caregiver\'s face and smiles in direct response (Expected Average)',
                    'Calms down within 1–2 minutes when spoken to, held, or comforted (Average Benchmark)',
                    'Maintains sustained visual attention on human face within 8–12 inches (Baseline Skill)',
                    'Shows brief comforting response to gentle rocking, swaddling, or touch (Red-Flag Deficit)',
                    'Demonstrates awareness of environment and alerts to visual presence (Red-Flag Deficit)'
                ]
            }
        },
        '4m': {
            label: '4 Months',
            minMonths: 3.1,
            maxMonths: 5,
            domains: {
                gross: [
                    'Rolls fully from tummy to back independently and reliably (Advanced)',
                    'Maintains stable sitting with light hand support at hips (Advanced)',
                    'Pushes chest completely clear of surface with elbows extended (Early Emerging)',
                    'Bears almost full weight on legs when supported upright on flat surface (Early Emerging)',
                    'Pushes up onto forearms/elbows with head held high (90°) when on tummy (Expected Average)',
                    'Holds head steady without head lag or bobbing when held in seated position (Average Benchmark)',
                    'Turns head freely in all directions while supported upright (Baseline Skill)',
                    'Lifts head and shoulders at least 45° during tummy time without distress (Red-Flag Deficit)',
                    'Brings feet together and kicks symmetrically when resting on back (Red-Flag Deficit)'
                ],
                fine: [
                    'Transfers objects tentatively between hands across midline (Advanced)',
                    'Reaches smoothly with one hand to grab a dangling toy (Advanced)',
                    'Holds toy with two hands simultaneously and brings it to mouth (Early Emerging)',
                    'Shakes, bats, and manipulates toys with intentional wrist movement (Early Emerging)',
                    'Reaches for and successfully grasps dangling toy with both hands (Expected Average)',
                    'Brings hands together in midline over chest during play (Average Benchmark)',
                    'Holds small toy placed in palm for >30 seconds without dropping (Baseline Skill)',
                    'Keeps hands mostly open and relaxed rather than fisted (Red-Flag Deficit)',
                    'Looks at and visually tracks hands and objects held in view (Red-Flag Deficit)'
                ],
                lang: [
                    'Produces multisyllabic consonant-vowel combinations ("ba-ba", "da-da") (Advanced)',
                    'Imitates pitch, tone, or rhythm of adult vocalization (Advanced)',
                    'Blows raspberries or produces bubbly vocal trills with lips (Early Emerging)',
                    'Vocalizes loudly to express excitement, pleasure, or displeasure (Early Emerging)',
                    'Chuckles and laughs out loud during play or tickling (Expected Average)',
                    'Makes sounds back ("cooing", "gurgling") when spoken to in conversation (Average Benchmark)',
                    'Turns head and eyes promptly toward direction of speaking voice (Baseline Skill)',
                    'Makes varied vocalizations other than crying when alert and comfortable (Red-Flag Deficit)',
                    'Responds consistently to sudden noises or parent\'s voice across room (Red-Flag Deficit)'
                ],
                social: [
                    'Reaches out arms toward caregiver eagerly to request being picked up (Advanced)',
                    'Anticipates feeding or peek-a-boo with excited body movements (Advanced)',
                    'Shows distinct preference and warmer response to primary caregivers (Early Emerging)',
                    'Laughs, squeals, and smiles spontaneously to initiate interaction (Early Emerging)',
                    'Smiles spontaneously at people and chuckles when someone tries to make laugh (Expected Average)',
                    'Looks at you, moves arms/legs, or makes sounds to keep your attention (Average Benchmark)',
                    'Calms easily when soothed and enjoys social face-to-face play (Baseline Skill)',
                    'Establishes and maintains reciprocal eye contact with caregivers (Red-Flag Deficit)',
                    'Shows distinct affective response (crying, quiet alert) to emotional tone (Red-Flag Deficit)'
                ]
            }
        },
        '6m': {
            label: '6 Months',
            minMonths: 5.1,
            maxMonths: 7.5,
            domains: {
                gross: [
                    'Pivots in circles on tummy and pulls self forward along floor (combat crawl) (Advanced)',
                    'Sits erect without any hand support for >1 minute (Advanced)',
                    'Rolls effortlessly in both directions (tummy to back, back to tummy) (Early Emerging)',
                    'Bounces actively on legs when supported in standing position (Early Emerging)',
                    'Rolls from tummy to back and back to tummy; sits with tripod hand support (Expected Average)',
                    'Pushes up with straight arms lifting upper abdomen off floor during tummy time (Average Benchmark)',
                    'Supports considerable body weight on feet when held upright (Baseline Skill)',
                    'Lifts head and chest steadily without head lag when pulled to sit (Red-Flag Deficit)',
                    'Tolerates tummy time with head lifted without constant flopping or arching (Red-Flag Deficit)'
                ],
                fine: [
                    'Uses radial-palmar grasp to pick up small 1-inch cube or biscuit (Advanced)',
                    'Bangs two toys together held in each hand (Advanced)',
                    'Reaches accurately with one hand while stabilizing body with other (Early Emerging)',
                    'Drops one toy deliberately when offered another interesting toy (Early Emerging)',
                    'Transfers toys and objects smoothly from one hand to the other (Expected Average)',
                    'Reaches for and grabs desired objects within easy reach (Average Benchmark)',
                    'Brings items to mouth to explore texture, shape, and taste (Baseline Skill)',
                    'Grasps objects placed into palm and retains them intentionally (Red-Flag Deficit)',
                    'Extends fingers symmetrically to touch and explore presented surfaces (Red-Flag Deficit)'
                ],
                lang: [
                    'Responds consistently to own name by stopping activity and turning (Advanced)',
                    'Produces distinct repetitive syllables ("ma-ma-ma", "ba-ba-ba") (Advanced)',
                    'Vocalizes different sounds for happiness, hunger, tiredness, and discomfort (Early Emerging)',
                    'Imitates simple sounds like coughs, tongue clicks, or lip bubbles (Early Emerging)',
                    'Babbles with string of consonant-vowel sounds ("ba", "da", "ga", "ma") (Expected Average)',
                    'Takes turns exchanging sounds and pauses in conversation with caregiver (Average Benchmark)',
                    'Blows "raspberries" and makes squealing or high-pitched playful sounds (Baseline Skill)',
                    'Vocalizes when spoken to or when looking in a mirror (Red-Flag Deficit)',
                    'Reacts attentively to voices without needing visual cues (Red-Flag Deficit)'
                ],
                social: [
                    'Initiates interactive games like peek-a-boo or clapping games (Advanced)',
                    'Shows clear stranger anxiety or wariness toward unfamiliar people (Advanced)',
                    'Looks at self in mirror and pats mirror reflection playfully (Early Emerging)',
                    'Smiles and reaches out to other children or siblings (Early Emerging)',
                    'Knows familiar caregivers and clearly distinguishes them from strangers (Expected Average)',
                    'Enjoys playful interaction and laughs happily during games (patty-cake, tickles) (Average Benchmark)',
                    'Shows emotions of joy, excitement, frustration, and sadness (Baseline Skill)',
                    'Reaches out toward primary caregiver for comfort when distressed (Red-Flag Deficit)',
                    'Maintains warm social reciprocity and shared gaze during feeding and play (Red-Flag Deficit)'
                ]
            }
        },
        '9m': {
            label: '9 Months',
            minMonths: 7.5,
            maxMonths: 10.5,
            domains: {
                gross: [
                    'Cruises while holding furniture or stands alone for a couple of seconds (Advanced)',
                    'Creeps on hands and knees smoothly and rapidly across room (Advanced)',
                    'Transitions independently from sitting down to hands-and-knees crawl (Early Emerging)',
                    'Pulls up to a stand at furniture and lowers self down with control (Early Emerging)',
                    'Gets into a seated position without help and sits steadily without hand support (Expected Average)',
                    'Crawls on belly (commando crawl) or scoots across floor to reach objects (Average Benchmark)',
                    'Bears full weight on feet and bounces vigorously when supported standing (Baseline Skill)',
                    'Sits stably without falling backward when lightly bumped or reaching (Red-Flag Deficit)',
                    'Shows symmetrical use and movement of both legs and both arms (Red-Flag Deficit)'
                ],
                fine: [
                    'Pokes and explores small details or holes using isolated index finger (Advanced)',
                    'Picks up tiny crumb or raisin using neat pincer grasp (thumb and index fingertip) (Advanced)',
                    'Bangs two blocks together enthusiastically with bilateral coordination (Early Emerging)',
                    'Releases objects intentionally into adult\'s open hand (Early Emerging)',
                    'Uses early/inferior pincer grasp (thumb and side of index finger) to pick up food (Expected Average)',
                    'Transfers objects easily between hands and passes item from hand to hand (Average Benchmark)',
                    'Reaches with one hand while holding another toy in opposite hand (Baseline Skill)',
                    'Reaches accurately for toys without tremor or persistent unsteadiness (Red-Flag Deficit)',
                    'Opens fingers to drop objects rather than maintaining persistent grasp (Red-Flag Deficit)'
                ],
                lang: [
                    'Understands "no" and simple verbal prohibitions by pausing (Advanced)',
                    'Waves "bye-bye" or shakes head "no" meaningfully upon verbal request (Advanced)',
                    'Imitates distinct speech sounds or rhythm patterns spoken by adult (Early Emerging)',
                    'Says "mama" or "dada" nonspecifically to attract attention (Early Emerging)',
                    'Babbles repetitive syllable chains ("tatata", "mamama", "bababa") (Expected Average)',
                    'Lifts arms up high in clear gestural signal to be picked up (Average Benchmark)',
                    'Responds immediately when own name is called by turning head (Baseline Skill)',
                    'Looks at familiar everyday objects when named (e.g. "where is the ball?") (Red-Flag Deficit)',
                    'Uses vocalizations and gestures to request help or express protest (Red-Flag Deficit)'
                ],
                social: [
                    'Plays interactive give-and-take games (hands ball and expects it back) (Advanced)',
                    'Follows adult point to locate distant toy across room (joint attention) (Advanced)',
                    'Demonstrates marked separation distress when primary caregiver leaves view (Early Emerging)',
                    'Explores environment confidently while visually checking back with parent (Early Emerging)',
                    'Is clingy or cautious around strangers and seeks comfort from familiar adults (Expected Average)',
                    'Plays social games eagerly (peek-a-boo, pat-a-cake, waving) (Average Benchmark)',
                    'Shows varied emotional expressions (delight, fear, surprise, stubbornness) (Baseline Skill)',
                    'Smiles and coos when looking at own reflection in mirror (Red-Flag Deficit)',
                    'Responds to emotional expressions of others (e.g. looks concerned if baby cries) (Red-Flag Deficit)'
                ]
            }
        },
        '12m': {
            label: '12 Months (1 Year)',
            minMonths: 10.5,
            maxMonths: 15,
            domains: {
                gross: [
                    'Walks well independently across room without assistance or stumbling (Advanced)',
                    'Bends down to pick up a toy from floor and stands back up without support (Advanced)',
                    'Takes 4 to 8 independent steps with arms high in "high guard" position (Early Emerging)',
                    'Stands alone unsupported for 5 to 10 seconds (Early Emerging)',
                    'Pulls up to stand at furniture and cruises smoothly along edge (Expected Average)',
                    'Lowers self gently from standing to sitting on floor without falling (Average Benchmark)',
                    'Crawls rapidly on hands and knees up small obstacles or steps (Baseline Skill)',
                    'Sits securely on floor and reaches in all directions without losing balance (Red-Flag Deficit)',
                    'Bears full weight on legs when standing with handheld support (Red-Flag Deficit)'
                ],
                fine: [
                    'Stacks two 1-inch blocks on top of each other successfully (Advanced)',
                    'Turns cardboard book pages one by one with adult (Advanced)',
                    'Points with isolated index finger to indicate items of interest (Early Emerging)',
                    'Taps two blocks together intentionally in rhythmic clapping motion (Early Emerging)',
                    'Uses neat pincer grasp (tips of thumb and index finger) to pick up tiny crumbs (Expected Average)',
                    'Puts small items into a cup/container and takes them back out (Average Benchmark)',
                    'Releases objects deliberately into another person\'s hand upon request (Baseline Skill)',
                    'Holds small toys with both hands and manipulates moving parts (Red-Flag Deficit)',
                    'Reaches and grabs without preference for only one hand (no early handedness) (Red-Flag Deficit)'
                ],
                lang: [
                    'Uses 2 to 3 specific recognizable words correctly in addition to mama/dada (Advanced)',
                    'Follows 1-step verbal command without gestures (e.g. "give it to me") (Advanced)',
                    'Says "mama" or "dada" specifically to the correct parent (Early Emerging)',
                    'Points to picture or object when asked "where is the puppy?" (Early Emerging)',
                    'Says at least 1 specific word with meaning ("mama", "dada", "baba", "milk") (Expected Average)',
                    'Waves "bye-bye" and shakes head vigorously for "no" (Average Benchmark)',
                    'Understands simple words like "no", "up", "bottle", and "bye-bye" (Baseline Skill)',
                    'Responds reliably to name even when absorbed in looking at toys (Red-Flag Deficit)',
                    'Babbles with expressive inflection and cadence that mimics speech (Red-Flag Deficit)'
                ],
                social: [
                    'Brings book or favorite toy to caregiver specifically to share enjoyment (Advanced)',
                    'Initiates pretend play (e.g. pretends to drink from empty toy cup) (Advanced)',
                    'Shows empathy or distress when hearing another child cry (Early Emerging)',
                    'Reaches out and hands toy to adult to ask for play or assistance (Early Emerging)',
                    'Plays interactive games like patty-cake, peek-a-boo, and rolling ball (Expected Average)',
                    'Searches persistently for object hidden under cloth (understands object permanence) (Average Benchmark)',
                    'Shows clear wariness of unfamiliar people and checks parent\'s face in new places (Baseline Skill)',
                    'Responds with joy to social praise, clapping, or cheering from family (Red-Flag Deficit)',
                    'Maintains warm joint attention and eye contact during play (Red-Flag Deficit)'
                ]
            }
        },
        '18m': {
            label: '18 Months (1.5 Years)',
            minMonths: 15.1,
            maxMonths: 21,
            domains: {
                gross: [
                    'Runs with coordination and stops without falling or running into walls (Advanced)',
                    'Kicks a stationary ball forward without losing balance (Advanced)',
                    'Walks up stairs with one hand held or holding handrail (step-to pattern) (Early Emerging)',
                    'Walks backwards 2 or 3 steps smoothly (Early Emerging)',
                    'Walks steadily across rooms without holding onto anyone or anything (Expected Average)',
                    'Climbs onto low adult chairs or sofa and turns around to sit down (Average Benchmark)',
                    'Pulls wheeled pull-toys behind while walking forward (Baseline Skill)',
                    'Walks independently without broad-base ataxia or frequent unprovoked falls (Red-Flag Deficit)',
                    'Can squat to retrieve a dropped item and stand back up (Red-Flag Deficit)'
                ],
                fine: [
                    'Builds a stable tower of 4 to 5 blocks (Advanced)',
                    'Draws vertical crayon line or imitates horizontal stroke after demonstration (Advanced)',
                    'Uses child spoon to feed self applesauce with minimal spilling (Early Emerging)',
                    'Removes socks, hat, and unzips large zippers independently (Early Emerging)',
                    'Stacks at least 3 blocks on top of each other without toppling (Expected Average)',
                    'Scribbles spontaneously and enthusiastically with a crayon on paper (Average Benchmark)',
                    'Drinks from an open cup with both hands with only minor spills (Baseline Skill)',
                    'Uses fine pincer grasp to pick up tiny snacks and insert into narrow openings (Red-Flag Deficit)',
                    'Turns pages of board book 2 or 3 pages at a time (Red-Flag Deficit)'
                ],
                lang: [
                    'Uses 20 or more spoken words and speaks in 2-word spontaneous phrases (Advanced)',
                    'Points to at least 4 named body parts on self or doll (Advanced)',
                    'Says 10 to 15 recognizable words spontaneously (Early Emerging)',
                    'Follows 2-step related verbal command (e.g. "pick up shoe and bring to mommy") (Early Emerging)',
                    'Says at least 3 to 10 single recognizable words consistently (Expected Average)',
                    'Points with index finger to ask for an item or show something interesting (Average Benchmark)',
                    'Follows simple 1-step verbal directions without needing physical gestures (Baseline Skill)',
                    'Shakes head "no" and nods "yes" or combines gestures with vocal sounds (Red-Flag Deficit)',
                    'Responds consistently to simple questions like "where is daddy?" (Red-Flag Deficit)'
                ],
                social: [
                    'Engages in elaborate symbolic pretend play (tucks stuffed teddy into bed) (Advanced)',
                    'Shows awareness of emotional states and comforts caregiver who acts hurt (Advanced)',
                    'Enjoys imitating household chores (sweeping, wiping table, folding) (Early Emerging)',
                    'Plays alongside other toddlers cooperatively and shares giggles (Early Emerging)',
                    'Points to show you something interesting across room to share attention (Expected Average)',
                    'Looks at picture pages in a book together and points when caregiver asks (Average Benchmark)',
                    'Engages in simple pretend play (e.g. feeding doll or teddy bear with toy spoon) (Baseline Skill)',
                    'Walks away from caregiver to explore room but glances back periodically for safety (Red-Flag Deficit)',
                    'Shows spontaneous affection (hugs, kisses) to familiar family members (Red-Flag Deficit)'
                ]
            }
        },
        '24m': {
            label: '24 Months (2 Years)',
            minMonths: 21.1,
            maxMonths: 30,
            domains: {
                gross: [
                    'Alternates feet going up stairs without holding onto rail (Advanced)',
                    'Pedals a small tricycle forward or rides balance bike with control (Advanced)',
                    'Jumps down from bottom stair tread with both feet landing together (Early Emerging)',
                    'Stands momentarily on one foot without tipping over (Early Emerging)',
                    'Kicks a ball forward and runs smoothly without frequent tripping (Expected Average)',
                    'Walks up and down stairs two feet per step holding onto railing or wall (Average Benchmark)',
                    'Throws a small ball overhead forward toward adult (Baseline Skill)',
                    'Runs with steady gait and changes direction without falling (Red-Flag Deficit)',
                    'Climbs onto furniture and playground structures safely (Red-Flag Deficit)'
                ],
                fine: [
                    'Copies a vertical line (|) and circular stroke with crayon (Advanced)',
                    'Strings large wooden beads or threads pasta onto yarn (Advanced)',
                    'Builds a tower of 6 to 7 blocks reliably (Early Emerging)',
                    'Uses child safety scissors or snips paper edges (Early Emerging)',
                    'Builds a tower of 4 or more small blocks (Expected Average)',
                    'Uses a child spoon and fork to feed self without major spilling (Average Benchmark)',
                    'Turns door knobs, unscrews wide lids, and flips light switches (Baseline Skill)',
                    'Turns pages of book one page at a time (Red-Flag Deficit)',
                    'Holds crayon with thumb and fingertips rather than closed fist (Red-Flag Deficit)'
                ],
                lang: [
                    'Speaks in 3- to 4-word sentences and asks "what\'s that?" questions (Advanced)',
                    'Speech is intelligible to family members >75% of the time (Advanced)',
                    'Uses pronouns ("I", "me", "you") and prepositions ("in", "on") correctly (Early Emerging)',
                    'Follows 2-step unrelated verbal instructions (e.g. "close door and sit down") (Early Emerging)',
                    'Says at least 2-word phrases spontaneously (e.g. "more milk", "big car", "bye dada") (Expected Average)',
                    'Has vocabulary of at least 50 distinct spoken words (Average Benchmark)',
                    'Points to at least 4 named body parts and 4 familiar objects in picture book (Baseline Skill)',
                    'Repeats words overheard in conversations (Red-Flag Deficit)',
                    'Names familiar pictures in a book when asked "what is this?" (Red-Flag Deficit)'
                ],
                social: [
                    'Plays interactive role-play games with peers (e.g. playing restaurant or hospital) (Advanced)',
                    'Shows early awareness of personal ownership ("mine") and negotiates toys (Advanced)',
                    'Expresses empathy by comforting a sad or crying peer with a toy (Early Emerging)',
                    'Takes pride in achievements and shows enthusiasm ("look at me!") (Early Emerging)',
                    'Plays alongside other toddlers (parallel play) and watches what they do (Expected Average)',
                    'Notices when others are hurt or upset and looks concerned or offers hugs (Average Benchmark)',
                    'Demonstrates defiance and asserts independence ("no", "me do it") (Baseline Skill)',
                    'Enjoys interactive action rhymes and mimics actions in group songs (Red-Flag Deficit)',
                    'Shows wide range of emotions and transitions between activities with preparation (Red-Flag Deficit)'
                ]
            }
        },
        '36m': {
            label: '36 Months (3 Years)',
            minMonths: 30.1,
            maxMonths: 42,
            domains: {
                gross: [
                    'Hops on one foot 2 to 3 times consecutively without falling (Advanced)',
                    'Catches a large kicked or bounced ball with arms and chest (Advanced)',
                    'Walks down stairs alternating feet while holding railing (Early Emerging)',
                    'Balances on one foot for 3 to 5 seconds steadily (Early Emerging)',
                    'Pedals a tricycle or 3-wheel scooter across paved surface (Expected Average)',
                    'Walks up stairs alternating feet without holding handrail (Average Benchmark)',
                    'Jumps forward with both feet taking off and landing together (Baseline Skill)',
                    'Runs easily and climbs large playground slides independently (Red-Flag Deficit)',
                    'Walks in straight heel-to-toe line or carries cups of water without spilling (Red-Flag Deficit)'
                ],
                fine: [
                    'Draws a recognizable person with a head and 1–2 facial features or limbs (Advanced)',
                    'Cuts across a paper sheet with safety scissors along a line (Advanced)',
                    'Copies a cross (+) after demonstration (Early Emerging)',
                    'Builds a tower of 8 or more small blocks (Early Emerging)',
                    'Copies a circle (O) after being shown how (Expected Average)',
                    'Strings large beads or buttons on a lace or cord (Average Benchmark)',
                    'Puts on some clothes independently (loose jacket, pants, slip-on shoes) (Baseline Skill)',
                    'Unbuttons large buttons and zips pre-hooked zippers (Red-Flag Deficit)',
                    'Holds crayon or marker with tripod/finger grasp rather than fist (Red-Flag Deficit)'
                ],
                lang: [
                    'Speaks in 5- to 6-word complete sentences with plural nouns and prepositions (Advanced)',
                    'Understands concepts of size ("biggest"), quantity ("more"), and time ("yesterday") (Advanced)',
                    'Tells a simple sequence of events or recounts an experience from earlier (Early Emerging)',
                    'Speech is intelligible to unfamiliar adults >75% of the time (Early Emerging)',
                    'Converses in at least 2 to 3 back-and-forth verbal turns (Expected Average)',
                    'Asks questions starting with "who", "what", "where", or "why" (Average Benchmark)',
                    'Says own first name, age, and gender when asked (Baseline Skill)',
                    'Understands prepositions like "in", "on", and "under" (Red-Flag Deficit)',
                    'Follows 2- to 3-step instructions without reminder (Red-Flag Deficit)'
                ],
                social: [
                    'Negotiates solutions to peer conflicts ("you have it, then my turn") (Advanced)',
                    'Shows sophisticated imaginative play with complex storyline and roles (Advanced)',
                    'Cooperates with other children in associative play (builds castle together) (Early Emerging)',
                    'Shares toys with minimal adult prompting (Early Emerging)',
                    'Calms down within 10 minutes after parent departs in familiar care setting (Expected Average)',
                    'Notices and joins other children in play and shares toys (Average Benchmark)',
                    'Talks about feelings (happy, mad, scared) and recognizes feelings in others (Baseline Skill)',
                    'Shows wide range of facial expressions and social engagement (Red-Flag Deficit)',
                    'Dresses and undresses self with minimal adult assistance (Red-Flag Deficit)'
                ]
            }
        },
        '48m': {
            label: '48 Months (4 Years)',
            minMonths: 42.1,
            maxMonths: 54,
            domains: {
                gross: [
                    'Skips smoothly with alternating rhythm across room (Advanced)',
                    'Stands on one foot for 10 seconds or longer without tipping (Advanced)',
                    'Performs forward somersault on mat with adult supervision (Early Emerging)',
                    'Pumps legs on a playground swing to maintain momentum (Early Emerging)',
                    'Hops on one foot for 1 or 2 hops without losing balance (Expected Average)',
                    'Catches a large bounced ball with both hands most of the time (Average Benchmark)',
                    'Walks down stairs alternating feet without hand support (Baseline Skill)',
                    'Pours juice from small pitcher into cup with minimal spilling (Red-Flag Deficit)',
                    'Jumps over low obstacle (2–3 inches) and lands on both feet (Red-Flag Deficit)'
                ],
                fine: [
                    'Prints some legible capital letters of own first name (Advanced)',
                    'Draws a person with 4 to 6 identifiable body parts (head, eyes, body, arms, legs) (Advanced)',
                    'Copies a square (□) after viewing sample model (Early Emerging)',
                    'Cuts out a printed circle with child safety scissors (Early Emerging)',
                    'Holds pencil or crayon with mature dynamic tripod grasp (fingers/thumb) (Expected Average)',
                    'Uses safety scissors to cut paper along a straight line (Average Benchmark)',
                    'Buttons and unbuttons medium-sized buttons on shirts or coats (Baseline Skill)',
                    'Pours, cuts soft foods with plastic knife, and mashes own food (Red-Flag Deficit)',
                    'Builds complex structures with blocks, Legos, or interlocking toys (Red-Flag Deficit)'
                ],
                lang: [
                    'Recites nursery rhymes, songs, or recounts stories with clear beginning and end (Advanced)',
                    'Uses future and past tense correctly ("we will go", "we walked") (Advanced)',
                    'Speech is 100% understood by unfamiliar listeners and strangers (Early Emerging)',
                    'Answers complex questions ("what do you do when you are cold or hungry?") (Early Emerging)',
                    'Speaks in sentences of 4 or more words with complex vocabulary (Expected Average)',
                    'Tells simple stories from memory or pictures of past events (Average Benchmark)',
                    'Correctly uses pronouns ("he", "she", "they") and understands comparisons (Baseline Skill)',
                    'Understands basic concepts of opposites (big/little, fast/slow, heavy/light) (Red-Flag Deficit)',
                    'Follows 3-step multistage directions reliably (Red-Flag Deficit)'
                ],
                social: [
                    'Cooperates smoothly in group games with rules and handles losing gracefully (Advanced)',
                    'Shows high awareness of gender identity and family roles in dramatic play (Advanced)',
                    'Comforts friends who are hurt or crying without needing adult prompting (Early Emerging)',
                    'Plays mom, dad, or doctor in elaborate role-play with several children (Early Emerging)',
                    'Pretends to be something or someone else during imaginative play (Expected Average)',
                    'Asks to play with other children and invites friends to join games (Average Benchmark)',
                    'Likes to do new things independently and shows pride in original work (Baseline Skill)',
                    'Cooperates with routines and transitions smoothly without severe tantrums (Red-Flag Deficit)',
                    'Expresses wide range of emotions and articulates what caused feelings (Red-Flag Deficit)'
                ]
            }
        },
        '60m': {
            label: '60 Months (5 Years)',
            minMonths: 54.1,
            maxMonths: 84,
            domains: {
                gross: [
                    'Rides a 2-wheel bicycle without training wheels (Advanced)',
                    'Performs continuous jumping jacks or jump rope coordination (Advanced)',
                    'Hops forward on one foot for 6 or more consecutive hops (Early Emerging)',
                    'Catches a tennis-ball sized ball with hands rather than chest (Early Emerging)',
                    'Hops and skips smoothly with alternating feet (Expected Average)',
                    'Stands on one foot for 10 seconds or longer without touching down (Average Benchmark)',
                    'Swings on playground swing independently, pumping legs continuously (Baseline Skill)',
                    'Walks backwards toe-to-heel in straight balance beam line (Red-Flag Deficit)',
                    'Climbs ladders and plays actively on monkey bars or playground jungle gyms (Red-Flag Deficit)'
                ],
                fine: [
                    'Prints first and last name legibly with correct lowercase and capital letters (Advanced)',
                    'Ties shoelaces independently into bow knot (Advanced)',
                    'Copies a triangle (△) accurately after viewing sample (Early Emerging)',
                    'Cuts out intricate shapes from construction paper along curved lines (Early Emerging)',
                    'Prints some capital letters and numbers (1–10) legibly (Expected Average)',
                    'Draws a person with at least 6 distinct body parts (Average Benchmark)',
                    'Ties simple knots or zippers jackets independently from start (Baseline Skill)',
                    'Uses butter knife to spread butter and cut bread independently (Red-Flag Deficit)',
                    'Uses mature dynamic pencil grasp with dominant hand established (Red-Flag Deficit)'
                ],
                lang: [
                    'Reads simple phonetic words and recognizes rhyming word endings (Advanced)',
                    'Explains rules of a board game or complex sports game clearly to another (Advanced)',
                    'Uses past, present, and future tenses and conditional phrasing ("if/then") (Early Emerging)',
                    'Defines words in terms of their use ("a ball is something you throw") (Early Emerging)',
                    'Tells a structured story using full grammatical sentences and details (Expected Average)',
                    'Uses future tense (e.g. "We will go to the park and play after lunch") (Average Benchmark)',
                    'Speaks clearly with adult-like grammar and is 100% understood by strangers (Baseline Skill)',
                    'Counts 10 or more items accurately with 1-to-1 correspondence (Red-Flag Deficit)',
                    'Knows own full name, home address, and telephone number or birthday (Red-Flag Deficit)'
                ],
                social: [
                    'Serves as mediator or peacemaker during peer disagreements (Advanced)',
                    'Demonstrates deep empathy and helps younger children or pets with care (Advanced)',
                    'Shows good sportsmanship and abides by formal rules in board games (Early Emerging)',
                    'Expresses complex feelings like embarrassment, pride, and disappointment (Early Emerging)',
                    'Follows rules and takes turns willingly when playing games with others (Expected Average)',
                    'Sings, dances, or performs playfully for parents and audience (Average Benchmark)',
                    'Wants to please friends, be like friends, and shows loyal friendships (Baseline Skill)',
                    'Understands difference between real events and make-believe/pretend (Red-Flag Deficit)',
                    'Demonstrates independence in bathroom, handwashing, and dressing routines (Red-Flag Deficit)'
                ]
            }
        }
    };

    function computeChildAgeInMonths(birthDateStr) {
        if (!birthDateStr) return null;
        const bParts = String(birthDateStr).slice(0, 10).split('-').map(Number);
        if (bParts.length !== 3 || bParts.some(Number.isNaN)) return null;

        const birth = new Date(bParts[0], bParts[1] - 1, bParts[2]);
        const now = new Date();
        const diffMs = now - birth;
        if (diffMs < 0) return 0;

        const ageDays = diffMs / (1000 * 60 * 60 * 24);
        return ageDays / 30.4375;
    }

    function determineOptimalMilestoneBracket(months) {
        if (months === null || months === undefined || isNaN(months)) return '12m';
        if (months <= 3) return '2m';
        if (months <= 5) return '4m';
        if (months <= 7.5) return '6m';
        if (months <= 10.5) return '9m';
        if (months <= 15) return '12m';
        if (months <= 21) return '18m';
        if (months <= 30) return '24m';
        if (months <= 42) return '36m';
        if (months <= 54) return '48m';
        return '60m';
    }

    function formatAgeText(months) {
        if (months === null || months === undefined) return 'Age unspecified';
        if (months < 1) return `${Math.max(1, Math.round(months * 30.4375))} days old`;
        if (months < 24) {
            const m = Math.floor(months);
            const d = Math.round((months - m) * 30.4375);
            return `${m} mo${m > 1 ? 's' : ''}${d > 0 ? ` ${d}d` : ''}`;
        }
        const years = Math.floor(months / 12);
        const remMonths = Math.floor(months % 12);
        return `${years} yr${years > 1 ? 's' : ''}${remMonths > 0 ? ` ${remMonths} mo${remMonths > 1 ? 's' : ''}` : ''}`;
    }

    // The domain and screener modals share one bracket picker, and each re-render replaces the
    // <select>, so the manual override is kept here instead of on the element it belongs to.
    let manualMilestoneBracket = null;

    function activeAgeMonths() {
        return computeChildAgeInMonths(activeAppointmentRecord?.birth_date || '');
    }

    function autoMilestoneBracket() {
        return determineOptimalMilestoneBracket(activeAgeMonths());
    }

    function currentMilestoneBracket() {
        return manualMilestoneBracket || autoMilestoneBracket();
    }

    const SCREENING_STATUS_SCALES = {
        domain: [
            'Well Ahead for Age',
            'Ahead for Age',
            'Developing Well',
            'On Track for Age',
            'Needs Practice / Monitor',
            'Behind for Age',
            'Significantly Behind for Age'
        ],
        mchat: [
            'Strong Social & Play Skills',
            'Good Social Engagement',
            'Low Autism Risk (Normal)',
            'Typical Social Response (Pass)',
            'Borderline / Follow-Up Needed',
            'Moderate Autism Risk (Refer)',
            'High Autism Risk (Urgent Referral)'
        ],
        vision: [
            'Excellent Vision & Eye Alignment',
            'Clear & Sharp Vision',
            'Good Visual Tracking',
            'Normal Vision for Age (Pass)',
            'Borderline Vision / Recheck Soon',
            'Vision Concern (Eye Specialist)',
            'Urgent Eye Referral Needed'
        ],
        hearing: [
            'Excellent Hearing & Ear Health',
            'Clear Hearing Response',
            'Good Sound Awareness',
            'Normal Hearing for Age (Pass)',
            'Borderline Hearing / Recheck',
            'Hearing Concern (Audiology Refer)',
            'Urgent Hearing Referral Needed'
        ],
        anemia: [
            'Optimal Iron & Healthy Blood',
            'Strong Iron Nutrition',
            'Low Anemia Risk (Protected)',
            'Normal Iron Risk for Age',
            'Mild Diet Risk (Iron Counseling)',
            'Moderate Anemia Risk (Check Blood)',
            'High Anemia Risk (Lab & Treatment)'
        ],
        lead: [
            'Lead-Safe Home & Environment',
            'Very Low Lead Exposure Risk',
            'Low Lead Risk (Protected)',
            'Normal / Safe Lead Check',
            'Possible Exposure (Monitor)',
            'Elevated Lead Risk (Blood Test)',
            'High Lead Risk (Urgent Blood Test)'
        ],
        overall: [
            'Exceptional Overall Progress',
            'Strong Overall Progress',
            'Good Overall Progress',
            'Healthy & On Track for Age',
            'Mild Concern / Close Follow-Up',
            'Moderate Concern / Needs Evaluation',
            'High Priority / Specialist Referral'
        ]
    };

    const TIER_INDEX_TO_CLASS = [
        'status-sig-advanced',
        'status-advanced',
        'status-early-emerging',
        'status-average',
        'status-mild-delay',
        'status-moderate-delay',
        'status-sig-delayed'
    ];

    const OVERALL_STATUS_TO_RANK = {
        'Significantly Advanced': 6,
        'Advanced': 5,
        'Early Emerging': 4,
        'Average / Expected for Age': 3,
        'Achieved for Age': 3,
        'Emerging': 4,
        'Mild Delay': 2,
        'Moderate Delay': 1,
        'Significantly Delayed': 0,
        'Delayed / Not Achieved': 0
    };

    const STATUS_TO_BADGE_CLASS = {
        'Significantly Advanced': 'status-sig-advanced',
        'Advanced': 'status-advanced',
        'Early Emerging': 'status-early-emerging',
        'Average / Expected for Age': 'status-average',
        'Mild Delay': 'status-mild-delay',
        'Moderate Delay': 'status-moderate-delay',
        'Significantly Delayed': 'status-sig-delayed',
        'Achieved for Age': 'status-average',
        'Emerging': 'status-early-emerging',
        'Delayed / Not Achieved': 'status-sig-delayed'
    };

    Object.values(SCREENING_STATUS_SCALES).forEach((scale) => {
        scale.forEach((label, idx) => {
            OVERALL_STATUS_TO_RANK[label] = 6 - idx;
            STATUS_TO_BADGE_CLASS[label] = TIER_INDEX_TO_CLASS[idx] || 'status-average';
        });
    });

    const OVERALL_RANK_TO_STATUS = [
        'High Priority / Specialist Referral',
        'Moderate Concern / Needs Evaluation',
        'Mild Concern / Close Follow-Up',
        'Healthy & On Track for Age',
        'Good Overall Progress',
        'Strong Overall Progress',
        'Exceptional Overall Progress'
    ];

    function getDomainClassificationClass(status) {
        return STATUS_TO_BADGE_CLASS[status] || 'status-unspecified';
    }

    function getTierIndexFromAchievedCount(achievedCount, total) {
        if (!total || total <= 0) return 3;
        if (total === 9) {
            if (achievedCount >= 9) return 0;
            if (achievedCount >= 7) return 1;
            if (achievedCount >= 5) return 2;
            if (achievedCount >= 4) return 3;
            if (achievedCount >= 2) return 4;
            if (achievedCount === 1) return 5;
            return 6;
        }
        if (total === 7) {
            if (achievedCount >= 7) return 0;
            if (achievedCount === 6) return 1;
            if (achievedCount === 5) return 2;
            if (achievedCount === 4) return 3;
            if (achievedCount === 2 || achievedCount === 3) return 4;
            if (achievedCount === 1) return 5;
            return 6;
        }
        if (total === 5) {
            if (achievedCount >= 5) return 0;
            if (achievedCount === 4) return 2;
            if (achievedCount === 3) return 3;
            if (achievedCount === 2) return 4;
            if (achievedCount === 1) return 5;
            return 6;
        }
        if (total === 15) {
            if (achievedCount >= 14) return 0;
            if (achievedCount >= 12) return 1;
            if (achievedCount >= 10) return 2;
            if (achievedCount >= 8) return 3;
            if (achievedCount >= 5) return 4;
            if (achievedCount >= 2) return 5;
            return 6;
        }
        if (total === 14) {
            if (achievedCount >= 13) return 0;
            if (achievedCount >= 11) return 1;
            if (achievedCount >= 9) return 2;
            if (achievedCount >= 7) return 3;
            if (achievedCount >= 4) return 4;
            if (achievedCount >= 2) return 5;
            return 6;
        }
        const ratio = achievedCount / total;
        if (ratio >= 0.95) return 0;
        if (ratio >= 0.75) return 1;
        if (ratio >= 0.55) return 2;
        if (ratio >= 0.40) return 3;
        if (ratio >= 0.22) return 4;
        if (ratio > 0) return 5;
        return 6;
    }

    function getDomainStatusFromAchievedCount(achievedCount, total, scaleKey = 'domain') {
        const scale = SCREENING_STATUS_SCALES[scaleKey] || SCREENING_STATUS_SCALES.domain;
        const tierIdx = getTierIndexFromAchievedCount(achievedCount, total);
        return scale[tierIdx] || scale[3];
    }

    function generateMilestoneClinicalNotes(status, achievedTitles, unachievedTitles) {
        if (!achievedTitles || achievedTitles.length === 0) {
            return `${status}: Critical developmental delay observed; unable to demonstrate fundamental baseline skills. Pediatric developmental intervention recommended.`;
        }

        const achievedSummary = achievedTitles.slice(0, 3).join(', ');
        const rank = OVERALL_STATUS_TO_RANK[status] ?? 3;
        if (rank >= 5) {
            return `${status}: Displays advanced milestone competencies beyond expected age bracket (${achievedSummary}). Mastery demonstrated across evaluated tasks.`;
        }
        if (rank === 4) {
            return `${status}: Demonstrates progress toward emerging developmental skills (${achievedSummary}). Positive developmental progression noted.`;
        }
        if (rank === 3) {
            return `${status}: Age-appropriate milestone development confirmed (${achievedSummary}). Functioning consistently at age baseline.`;
        }
        if (rank === 2) {
            const missingSummary = unachievedTitles && unachievedTitles.length > 0 ? ` Lacks expected age competencies (${unachievedTitles.slice(0, 2).join(', ')}).` : '';
            return `${status}: Partial achievement (${achievedSummary}).${missingSummary} Continue active stimulation and monitor progress.`;
        }
        if (rank === 1) {
            const missingSummary = unachievedTitles && unachievedTitles.length > 0 ? ` Red-flag deficit noted in baseline skills (${unachievedTitles.slice(0, 2).join(', ')}).` : '';
            return `${status}: Limited milestone acquisition (${achievedSummary}).${missingSummary} Clinical follow-up advised.`;
        }
        return `${status}: Significant developmental gap noted. Further formal developmental evaluation recommended.`;
    }

    function computeAndSyncOverallDevelopmentResult() {
        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form) return;

        const constituentFields = [
            'sc_gross_motor_status',
            'sc_fine_motor_status',
            'sc_language_status',
            'sc_social_emotional_status',
            'sc_mchat_autism_result',
            'sc_vision_screening_result',
            'sc_hearing_screening_result',
            'sc_anemia_risk_level',
            'sc_lead_risk_level'
        ];

        let totalRank = 0;
        let evaluatedCount = 0;

        constituentFields.forEach((fieldName) => {
            const val = String(form.elements.namedItem(fieldName)?.value || '').trim();
            if (val && Object.prototype.hasOwnProperty.call(OVERALL_STATUS_TO_RANK, val)) {
                totalRank += OVERALL_STATUS_TO_RANK[val];
                evaluatedCount++;
            }
        });

        let overallStatus = '';
        if (evaluatedCount > 0) {
            const avgRank = Math.max(0, Math.min(6, Math.round(totalRank / evaluatedCount)));
            overallStatus = OVERALL_RANK_TO_STATUS[avgRank] || 'Healthy & On Track for Age';
        }

        const asqInput = form.elements.namedItem('sc_asq_developmental_result');
        if (asqInput) {
            asqInput.value = overallStatus;
        }

        const badgeEl = document.getElementById('wellnessDevelopmentOverallStatusBadge');
        if (badgeEl) {
            badgeEl.textContent = overallStatus || '-- Unspecified --';
            badgeEl.className = `pediatrician-wellness-milestone-domain-classification ${getDomainClassificationClass(overallStatus)}`;
        }

        const countEl = document.getElementById('wellnessDevelopmentOverallCountBadge');
        if (countEl) {
            countEl.hidden = evaluatedCount === 0;
            countEl.textContent = `${evaluatedCount}/${constituentFields.length} Evaluated`;
        }
    }

    const activeMilestonesStore = {};

    function syncMilestoneDomainStatus(domainKey) {
        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form) return;

        const domainCard = document.querySelector(`.pediatrician-wellness-milestone-domain-card[data-domain="${domainKey}"]`);
        if (!domainCard) return;

        const checkboxes = domainCard.querySelectorAll('.pediatrician-wellness-milestone-checkbox');
        const total = checkboxes.length;
        if (total === 0) return;

        let achievedCount = 0;
        const achievedTitles = [];
        const unachievedTitles = [];
        checkboxes.forEach((cb) => {
            const key = cb.dataset.milestoneKey;
            if (key) {
                activeMilestonesStore[key] = cb.checked;
            }
            if (cb.checked) {
                achievedCount++;
                achievedTitles.push(cb.value);
            } else {
                unachievedTitles.push(cb.value);
            }
        });

        const scoreBadge = domainCard.querySelector('.pediatrician-wellness-milestone-domain-score');
        if (scoreBadge) {
            scoreBadge.textContent = `${achievedCount}/${total} Achieved`;
        }

        const targetStatus = getDomainStatusFromAchievedCount(achievedCount, total, 'domain');

        const classBadge = domainCard.querySelector('.pediatrician-wellness-milestone-domain-classification');
        if (classBadge) {
            classBadge.textContent = targetStatus;
            classBadge.className = `pediatrician-wellness-milestone-domain-classification ${getDomainClassificationClass(targetStatus)}`;
        }

        const statusFieldMap = {
            gross: 'sc_gross_motor_status',
            fine: 'sc_fine_motor_status',
            lang: 'sc_language_status',
            social: 'sc_social_emotional_status'
        };

        const notesFieldMap = {
            gross: 'sc_gross_motor_notes',
            fine: 'sc_fine_motor_notes',
            lang: 'sc_language_notes',
            social: 'sc_social_emotional_notes'
        };

        const statusInput = form.elements.namedItem(statusFieldMap[domainKey]);
        if (statusInput) {
            statusInput.value = targetStatus;
        }

        const notesInput = form.elements.namedItem(notesFieldMap[domainKey]);
        let calculatedNotes = undefined;
        if (notesInput && (!notesInput.value || notesInput.dataset.autoGenerated === 'true')) {
            const autoNote = generateMilestoneClinicalNotes(targetStatus, achievedTitles, unachievedTitles);
            notesInput.value = autoNote;
            notesInput.dataset.autoGenerated = 'true';
            calculatedNotes = autoNote;
        }

        const domainTable = getDevelopmentalDomainTable();
        if (domainTable) {
            domainTable.updateDomain(domainKey, targetStatus, calculatedNotes);
        }

        computeAndSyncOverallDevelopmentResult();
        updateInProgressButtons();
    }

    function renderMilestoneChecklist(encounter = {}) {
        const sc = encounter.screenings || {};
        if (sc.screening_recommendations) {
            try {
                if (sc.screening_recommendations.startsWith('{') && sc.screening_recommendations.endsWith('}')) {
                    const parsed = JSON.parse(sc.screening_recommendations);
                    if (parsed && typeof parsed.milestones === 'object') {
                        Object.assign(activeMilestonesStore, parsed.milestones);
                    }
                }
            } catch {

            }
        }
    }

    let activeModalDomainKey = 'gross';

    function renderModalMilestoneChecklist(domainKey) {
        const modalContainer = document.getElementById('developmentalDomainModalChecklistContainer');
        const modalTitleEl = document.getElementById('developmentalDomainModalTitle');
        if (!modalContainer) return;

        activeModalDomainKey = domainKey || activeModalDomainKey;
        const domKey = activeModalDomainKey;

        const birthDate = activeAppointmentRecord?.birth_date || '';
        const ageMonths = computeChildAgeInMonths(birthDate);
        const bracketKey = currentMilestoneBracket();

        const bracketData = PEDIATRIC_MILESTONE_DATASETS[bracketKey] || PEDIATRIC_MILESTONE_DATASETS['12m'];

        const domainConfigs = {
            gross: { key: 'gross', title: 'Gross Motor', icon: 'bi-person-walking', statusKey: 'sc_gross_motor_status' },
            fine: { key: 'fine', title: 'Fine Motor', icon: 'bi-hand-index-thumb', statusKey: 'sc_fine_motor_status' },
            lang: { key: 'lang', title: 'Language & Speech', icon: 'bi-chat-dots', statusKey: 'sc_language_status' },
            social: { key: 'social', title: 'Social & Emotional', icon: 'bi-emoji-smile', statusKey: 'sc_social_emotional_status' }
        };

        const dom = domainConfigs[domKey] || domainConfigs.gross;
        const items = bracketData.domains[dom.key] || [];

        if (modalTitleEl) {
            modalTitleEl.textContent = `Developmental Domain Evaluation - ${dom.title}`;
        }

        const form = document.getElementById('appointmentDrawerWellnessForm');
        const currentFormStatus = form?.elements.namedItem(dom.statusKey)?.value || '';

        modalContainer.replaceChildren();

        const headerBox = document.createElement('div');
        headerBox.className = 'pediatrician-wellness-milestone-header';
        headerBox.style.marginBottom = '14px';
        headerBox.style.paddingBottom = '10px';
        headerBox.style.borderBottom = '1px solid #e2e8f0';

        const ageText = ageMonths !== null ? formatAgeText(ageMonths) : 'Age unspecified';

        headerBox.innerHTML = `
            <div class="pediatrician-wellness-milestone-title-group">
                <i class="bi bi-person-bounding-box" style="font-size:20px; color:#0284c7;"></i>
                <div>
                    <h6 style="margin:0; font-size:13px; font-weight:700; color:#0f172a;">Patient Developmental Stage</h6>
                    <p class="pediatrician-wellness-milestone-subtitle" style="margin:2px 0 0; font-size:12px; color:#64748b;">
                        Patient Age: <span class="pediatrician-wellness-milestone-age-tag">${ageText}</span>
                        <span style="margin-left:6px; color:#94a3b8;">•</span>
                        <span style="margin-left:6px; font-weight:600; color:#0369a1;">Standard: ${bracketData.label}</span>
                    </p>
                </div>
            </div>
            <div class="pediatrician-wellness-milestone-bracket-picker">
                <label for="modalMilestoneBracketSelect" style="font-size:12px; font-weight:600; color:#475569;">Milestone Age Bracket:</label>
                <select id="modalMilestoneBracketSelect" class="pediatrician-wellness-select-sm" style="font-size:12px; padding:4px 8px; border-radius:6px; border:1px solid #cbd5e1;">
                    <option value="auto">Auto (Match ${ageText})</option>
                    <option value="2m">2 Months (0–3 mos)</option>
                    <option value="4m">4 Months (3–5 mos)</option>
                    <option value="6m">6 Months (5–7.5 mos)</option>
                    <option value="9m">9 Months (7.5–10.5 mos)</option>
                    <option value="12m">12 Months (10.5–15 mos)</option>
                    <option value="18m">18 Months (15–21 mos)</option>
                    <option value="24m">24 Months (21–30 mos)</option>
                    <option value="36m">36 Months (30–42 mos / 3 yrs)</option>
                    <option value="48m">48 Months (42–54 mos / 4 yrs)</option>
                    <option value="60m">60 Months (54–84 mos / 5 yrs)</option>
                </select>
            </div>
        `;

        modalContainer.append(headerBox);

        const bracketSelectEl = headerBox.querySelector('#modalMilestoneBracketSelect');
        if (bracketSelectEl) {
            const autoKey = autoMilestoneBracket();
            bracketSelectEl.value = bracketKey === autoKey && !manualMilestoneBracket ? 'auto' : bracketKey;
            bracketSelectEl.addEventListener('change', () => {
                manualMilestoneBracket = bracketSelectEl.value === 'auto' ? null : bracketSelectEl.value;
                renderModalMilestoneChecklist(domKey);
            });
        }

        const card = document.createElement('div');
        card.className = 'pediatrician-wellness-milestone-domain-card';
        card.dataset.domain = dom.key;
        card.style.border = '1px solid #e2e8f0';
        card.style.borderRadius = '10px';
        card.style.background = '#ffffff';
        card.style.padding = '14px 16px';
        card.style.boxShadow = '0 1px 3px rgba(0,0,0,0.02)';

        let achievedCount = 0;
        const rowsHtml = items.map((itemText, idx) => {
            const itemKey = `${bracketKey}_${dom.key}_${idx}`;
            let isChecked = activeMilestonesStore[itemKey] === true;
            if (activeMilestonesStore[itemKey] === undefined && (currentFormStatus === 'On Track for Age' || currentFormStatus === 'Average / Expected for Age') && idx >= 4) {
                isChecked = true;
                activeMilestonesStore[itemKey] = true;
            }
            if (isChecked) achievedCount++;

            let pillHtml = '';
            if (idx === 0 || idx === 1) {
                pillHtml = '<span class="milestone-tier-pill tier-adv">Adv +3</span>';
            } else if (idx === 2 || idx === 3) {
                pillHtml = '<span class="milestone-tier-pill tier-emg">Emg +2</span>';
            } else if (idx === 4 || idx === 5) {
                pillHtml = '<span class="milestone-tier-pill tier-avg">Avg Benchmark</span>';
            } else if (idx === 6 || idx === 7) {
                pillHtml = '<span class="milestone-tier-pill tier-base">Base -2</span>';
            } else {
                pillHtml = '<span class="milestone-tier-pill tier-redflag">Deficit -3</span>';
            }

            return `
                <label class="pediatrician-wellness-milestone-item-row${isChecked ? ' is-achieved' : ''}" data-item-idx="${idx}">
                    <input type="checkbox" class="pediatrician-wellness-milestone-checkbox" data-milestone-key="${itemKey}" data-item-idx="${idx}" data-domain="${dom.key}" value="${itemText}" ${isChecked ? 'checked' : ''}>
                    ${pillHtml}
                    <span class="pediatrician-wellness-milestone-item-text">${itemText}</span>
                </label>
            `;
        }).join('');

        let initialStatus = currentFormStatus || getDomainStatusFromAchievedCount(achievedCount, items.length, 'domain');

        card.innerHTML = `
            <div class="pediatrician-wellness-milestone-domain-header" style="margin-bottom: 8px; padding-bottom: 8px;">
                <h6 style="font-size: 14px;"><i class="bi ${dom.icon}"></i> ${dom.title}</h6>
                <div class="pediatrician-wellness-milestone-domain-badges">
                    <span class="pediatrician-wellness-milestone-domain-score">${achievedCount}/${items.length} Achieved</span>
                    <span class="pediatrician-wellness-milestone-domain-classification ${getDomainClassificationClass(initialStatus)}">${initialStatus}</span>
                </div>
            </div>
            <div class="pediatrician-milestone-quick-presets">
                <span style="font-size:var(--fs-tiny); font-weight:700; color:#475569; margin-right:4px;">Quick Preset:</span>
                <button type="button" class="milestone-quick-btn btn-expected" data-action="expected" title="Selects baseline and average age milestones (Expected 5/9)">
                    <i class="bi bi-check2-circle"></i> Set Expected for Age (Center)
                </button>
                <button type="button" class="milestone-quick-btn" data-action="all" title="Selects all 9 items (Well Ahead)">
                    <i class="bi bi-check-all"></i> Check All (9/9)
                </button>
                <button type="button" class="milestone-quick-btn" data-action="clear" title="Unchecks all items">
                    <i class="bi bi-x-circle"></i> Clear All
                </button>
            </div>
            <div class="pediatrician-wellness-milestone-item-list">
                ${rowsHtml}
            </div>
            <div class="pediatrician-wellness-milestone-footer" style="margin-top: 14px; padding-top: 10px;">
                <span class="pediatrician-wellness-milestone-summary-note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i> Items are arranged from <strong>Well Ahead (Top)</strong> down to <strong>Baseline / Deficit (Bottom)</strong>. The center items represent the expected age benchmark.
                </span>
            </div>
        `;

        modalContainer.append(card);

        card.querySelectorAll('.milestone-quick-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.dataset.action;
                const cbs = card.querySelectorAll('.pediatrician-wellness-milestone-checkbox');
                cbs.forEach((cb) => {
                    const idx = parseInt(cb.dataset.itemIdx, 10);
                    if (action === 'expected') {
                        cb.checked = idx >= 4;
                    } else if (action === 'all') {
                        cb.checked = true;
                    } else if (action === 'clear') {
                        cb.checked = false;
                    }
                    const row = cb.closest('.pediatrician-wellness-milestone-item-row');
                    if (row) {
                        row.classList.toggle('is-achieved', cb.checked);
                    }
                });
                syncMilestoneDomainStatus(dom.key);
            });
        });

        modalContainer.querySelectorAll('.pediatrician-wellness-milestone-checkbox').forEach((cb) => {
            cb.addEventListener('change', (e) => {
                const row = e.target.closest('.pediatrician-wellness-milestone-item-row');
                if (row) {
                    row.classList.toggle('is-achieved', e.target.checked);
                }
                const domKey = e.target.dataset.domain;
                if (domKey) {
                    syncMilestoneDomainStatus(domKey);
                }
            });
        });
    }

    function openDomainMilestoneModal(domainKey) {
        // Prevent opening modal when queue status is Done (read-only mode)
        if (activeAppointmentRecord && String(activeAppointmentRecord.queue_status || '') === 'Done') {
            return;
        }
        renderModalMilestoneChecklist(domainKey);
        if (typeof window.openModal === 'function') {
            window.openModal('developmentalDomainModal', { view: 'milestone', domainKey });
        }
    }

    window.openDomainMilestoneModal = openDomainMilestoneModal;

    function populateMilestonesDisplay(encounter = {}) {
        const badge = document.getElementById('dispMilestoneBracketBadge');
        const list = document.getElementById('dispMilestonesList');
        if (!list) return;

        const birthDate = activeAppointmentRecord?.birth_date || '';
        const ageMonths = computeChildAgeInMonths(birthDate);
        const bracketKey = determineOptimalMilestoneBracket(ageMonths);
        const bracketData = PEDIATRIC_MILESTONE_DATASETS[bracketKey] || PEDIATRIC_MILESTONE_DATASETS['12m'];

        if (badge) {
            badge.textContent = `${bracketData.label} (${ageMonths !== null ? formatAgeText(ageMonths) : '—'})`;
        }

        const sc = encounter.screenings || {};
        list.replaceChildren();

        const domainLabels = [
            { key: 'gross', label: 'Gross Motor', statusKey: 'gross_motor_status' },
            { key: 'fine', label: 'Fine Motor', statusKey: 'fine_motor_status' },
            { key: 'lang', label: 'Language', statusKey: 'language_status' },
            { key: 'social', label: 'Social', statusKey: 'social_emotional_status' }
        ];

        let hasAnyItem = false;
        domainLabels.forEach((d) => {
            const status = sc[d.statusKey] || 'Unspecified';
            const chip = document.createElement('span');
            const rank = OVERALL_STATUS_TO_RANK[status];
            let chipClass = 'chip-emerging';
            let icon = 'bi-dash-circle';

            if (rank !== undefined && rank >= 3 && rank !== 4) {
                chipClass = 'chip-achieved';
                icon = 'bi-check-circle-fill';
            } else if (rank !== undefined && rank <= 1) {
                chipClass = 'chip-delayed';
                icon = 'bi-exclamation-triangle-fill';
            }

            chip.className = `pediatrician-milestone-chip ${chipClass}`;
            chip.innerHTML = `<i class="bi ${icon}"></i> <strong>${d.label}:</strong> ${status}`;
            list.append(chip);
            hasAnyItem = true;
        });

        if (!hasAnyItem) {
            list.innerHTML = '<em style="color:#64748b; font-size:12px;">No milestones recorded.</em>';
        }
    }

    const activeScreenersStore = {
        mchat: {},
        vision: {},
        hearing: {},
        anemia: {},
        lead: {}
    };

    // Age-bracket-specific items for the Clinical & Specialized Health Screeners modal.
    // Keyed exactly like PEDIATRIC_MILESTONE_DATASETS so the screener checklist follows the
    // patient's computed age the same way the developmental domain checklist does.
    // Within each list, index 0 is the strongest evidence of normalcy and the last index is the
    // must-confirm baseline finding, so a checked box always means "this is true for this child".
    const PEDIATRIC_CLINICAL_SCREENERS = {
        '2m': {
            mchat: {
                social: [
                    'Enjoys being held and settles with eyes open and face relaxed (Positive +2)',
                    'Eyes track your face through about 90 degrees while held upright (Emerging +1)',
                    'Looks at your face for several seconds during feeding (Expected Average)',
                    'Watches your face closely when you speak near him or her (Baseline -1)',
                    'Makes eye contact and has begun a social smile rather than avoiding faces (At-Risk Deficit -2)'
                ],
                comm: [
                    'Coos or gurgles back when you talk to him or her (Positive +2)',
                    'Settles or pauses sucking when a familiar voice starts (Emerging +1)',
                    'Turns eyes or head toward your voice from across the room (Expected Average)',
                    'Startles, blinks, or widens the eyes to a sudden loud sound (Baseline -1)',
                    'Responds to sound at all and has not lost the early reflexes to voice (At-Risk Deficit -2)'
                ],
                play: [
                    'Looks at and reaches toward a bright face or high-contrast toy (Positive +2)',
                    'Calms to rhythmic rocking or swaddling and self-quietly with hand near mouth (Emerging +1)',
                    'Is soothed by holding, feeding, or gentle rocking (Expected Average)',
                    'Tolerates handling, bathing, and position changes without constant crying (Baseline -1)',
                    'Has regular quiet-alert periods rather than being unsettled or floppy all day (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Eyes look straight and aligned most of the time with symmetric corneal light reflex (Advanced +3)',
                    'Pupils are round, equal, and black with no white or gray area in either pupil (Advanced +2)',
                    'Eyes move together smoothly when following an interesting face (Emerging +1)',
                    'Brief, intermittent eye crossing or drift that resolves quickly, common at this age (Expected Average)',
                    'No drooping eyelid, no constant tearing, and no cloudiness over either cornea (Baseline -1)',
                    'No constant or repeating eye turn and no unusual back-and-forth eye movements (Deficit -2)',
                    'Fixes briefly on a face or bright toy, or follows it past the midline (Deficit -3)'
                ],
                function: [
                    'Prefers faces over objects and holds gaze on your eyes (Advanced +3)',
                    'Calms or attends to a familiar face at 8 to 12 inches (Advanced +2)',
                    'Eyes move smoothly together while following a slow-moving toy (Emerging +1)',
                    'Fixes momentarily on a large high-contrast toy at about 10 to 12 inches (Expected Average)',
                    'Blinks or turns toward a quickly approaching face or light (Baseline -1)',
                    'Does not show eye turning past about 4 months of age (Deficit -2)',
                    'Is not totally unresponsive to light and does not have absent fixation altogether (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Settles or quiets specifically to a familiar voice rather than to any sound (Advanced +3)',
                    'Pauses sucking or activity when a voice begins (Advanced +2)',
                    'Wakes or stirs to sound during light sleep (Emerging +1)',
                    'Startles, blinks, or quiets to a sudden loud noise (Expected Average)',
                    'Turns eyes briefly toward a voice from the side (Baseline -1)',
                    'Responds to voice or environmental sound at all and is not unresponsive (Deficit -2)',
                    'Has any response to loud sound, so hearing is not silently absent (Deficit -3)'
                ],
                clinical: [
                    'Newborn hearing screen passed in both ears and the result is on record (Advanced +3)',
                    'No JCIH risk indicators: birthweight above 2000 g, no NICU stay, no ECMO, no serious infection (Advanced +2)',
                    'No family history of permanent childhood hearing loss (Emerging +1)',
                    'Ears look normal with no discharge and no redness of the ear canal (Expected Average)',
                    'No caregiver worry about hearing or to sound response (Baseline -1)',
                    'No prolonged icterus needing exchange transfusion and no ototoxic medicines given (Deficit -2)',
                    'Newborn hearing screen was done (or is now arranged), so hearing is not unchecked (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'If formula-fed, iron-fortified formula is used and mixed at full strength (Optimal +3)',
                    'Formula is never diluted to stretch supplies, and no water, tea, or juice is given instead of milk (Optimal +2)',
                    'Term infant whose iron stores are still adequate, so no oral iron is required before 4 months (Protective +1)',
                    'Exclusively breastfed or iron-fortified formula fed, with no other food or drink (Expected Average)',
                    'No cow milk, goat milk, tea, coffee, or plain rice water given as a drink (Baseline -1)',
                    'No chronic vomiting, diarrhea, or blood in stool that would deplete iron (Deficit -2)',
                    'If preterm or low birth weight, iron drops have already started at the right dose (Deficit -3)'
                ],
                clinical: [
                    'Weight gain following the infant own growth curve with no fluid or soil exposure (Optimal +3)',
                    'No blood loss from the cord, gut, or routine procedures so far (Optimal +2)',
                    'Mother had no iron deficiency anemia in late pregnancy (Protective +1)',
                    'Conjunctivae, palms, and nail beds are pink on today exam (Expected Average)',
                    'Activity and feeding are brisk, with no breathlessness or sweating during feeds (Baseline -1)',
                    'No early jaundice requiring transfusion and no neonatal blood tests showing anemia (Deficit -2)',
                    'The infant was born at term with a normal birth weight, or preterm iron drops are already given (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Home is recent concrete or hollow-block construction with intact factory-applied paint and no peeling anywhere (Optimal +3)',
                    'Drinking and formula water is from treated municipal supply or a tested deep well, kept in clean covered containers (Optimal +2)',
                    'No renovation, sanding, scraping, or demolition is going on in the home or next door (Protective +1)',
                    'No peeling, chipping, or flaking paint at home or in homes visited regularly (Expected Average)',
                    'No imported pottery, ceramic jars, or painted clayware used for cooking or for storing water (Baseline -1)',
                    'No household member works in battery recycling, welding, soldering, smelting, or informal gold processing (Deficit -2)',
                    'The home has no actively peeling old paint and no untested shallow-well or stored rainwater as the main drinking source (Deficit -3)'
                ],
                exposure: [
                    'Blood lead level already tested and documented below 3.5 micrograms per deciliter (Optimal +3)',
                    'No leaded fuel use, no battery-repair or metal-melting work, and no home-based e-waste sorting (Optimal +2)',
                    'All infant bottles, cups, and toys are from verified safe stock, not repainted or unlabeled items (Protective +1)',
                    'No sibling, playmate, or household member is known to have a raised blood lead level (Expected Average)',
                    'No amulet (agimat), diwata-pagong, painted pearl powder, or unlabeled traditional remedy kept or given (Baseline -1)',
                    'No imported glazed, aluminum, or tin cookware and no painted ceramic storage jars used for acidic food (Deficit -2)',
                    'No paint chip, plaster, or bare soil mouthing is possible at this age, and none is reported (Deficit -3)'
                ]
            }
        },
        '4m': {
            mchat: {
                social: [
                    'Answers your smile with a big smile and excited whole-body movement (Positive +2)',
                    'Watches you intently and waits for you to speak or make a face (Emerging +1)',
                    'Smiles spontaneously at familiar people, without being prompted (Expected Average)',
                    'Prefers faces over objects and turns to see who is talking (Baseline -1)',
                    'Does not avoid eye contact and has not lost the reciprocal social smile (At-Risk Deficit -2)'
                ],
                comm: [
                    'Turns head and eyes promptly toward a voice coming from out of sight (Positive +2)',
                    'Vocalizes loudly to express delight or displeasure, with clear change in tone (Emerging +1)',
                    'Coos and gurgles back when spoken to, taking turns in sound (Expected Average)',
                    'Quiets or alerts when you speak nearby (Baseline -1)',
                    'Is not silent to voice and does not show flat or absent response to people (At-Risk Deficit -2)'
                ],
                play: [
                    'Reaches deliberately for a dangling toy and grasps it (Positive +2)',
                    'Enjoys peek-a-boo or tickle games and keeps them going (Emerging +1)',
                    'Bats, shakes, and mouths toys with interest (Expected Average)',
                    'Tolerates normal household sounds, bathing, and handling without distress (Baseline -1)',
                    'Is not unusually rigid, floppy, or hard to settle at all times (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Eyes are straight with a symmetric corneal light reflex in all gazes (Advanced +3)',
                    'Full smooth eye movements in every direction with no limitation (Advanced +2)',
                    'Pupils equal, round, and reactive with no white glow in either pupil (Emerging +1)',
                    'Red reflex bright and symmetric in both eyes on flashlight testing (Expected Average)',
                    'No drooping eyelid, corneal clouding, or constant tearing (Baseline -1)',
                    'Intermittent eye turning only, and it never stays turned (Deficit -2)',
                    'No unusual back-and-forth eye movements and no unusual eye size difference (Deficit -3)'
                ],
                function: [
                    'Follows a small interesting object smoothly through a full 180-degree arc (Advanced +3)',
                    'Recognizes familiar faces and toys across the room (Advanced +2)',
                    'Coordinates both eyes together when tracking (Emerging +1)',
                    'Fixes and follows a dangling toy or a face past the midline (Expected Average)',
                    'Brings hands toward what it sees without bumping (Baseline -1)',
                    'Does not stare blankly past objects or faces (Deficit -2)',
                    'Responds visually to light and faces at all (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Quiets or smiles in response to a familiar voice (Advanced +3)',
                    'Bounces, coos, or takes turns with sound during play (Advanced +2)',
                    'Turns head to the side toward a sound source (Emerging +1)',
                    'Startles, blinks, or quiets to a sudden loud noise (Expected Average)',
                    'Pauses sucking or activity when a voice begins (Baseline -1)',
                    'Wakes or stirs to sound during sleep (Deficit -2)',
                    'Shows some behavioral response to voice and loud sound (Deficit -3)'
                ],
                clinical: [
                    'Newborn hearing screen passed in both ears and documented (Advanced +3)',
                    'No JCIH risk indicators: no NICU stay, ECMO, birthweight under 2000 g, or serious infection (Advanced +2)',
                    'No family history of permanent childhood hearing loss (Emerging +1)',
                    'Ears look normal with no discharge, redness, or eczema in the canal (Expected Average)',
                    'No caregiver concern about response to sound (Baseline -1)',
                    'No prolonged jaundice needing exchange transfusion and no ototoxic medicines (Deficit -2)',
                    'Hearing has been screened at least once, or a screen is now arranged (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Iron-fortified formula used at full strength, or an iron plan is agreed for a breastfed infant (Optimal +3)',
                    'Formula is never watered down, and no tea, coffee, or sugary drink is offered (Optimal +2)',
                    'Exclusively breastfed or iron-fortified formula fed with no cow or goat milk (Protective +1)',
                    'Milk feeds remain the main source of iron at this age, with solids not yet started (Expected Average)',
                    'No rice water, plain broth, or sweetened beverage replacing milk feeds (Baseline -1)',
                    'No chronic diarrhea, vomiting, or blood in stool (Deficit -2)',
                    'If preterm, low birth weight, or exclusively breastfed at risk, iron drops have started (Deficit -3)'
                ],
                clinical: [
                    'Steady weight gain along the infant own growth curve (Optimal +3)',
                    'No neonatal transfusion, severe jaundice, or antenatal corticosteroid exposure (Optimal +2)',
                    'Mother had no iron deficiency anemia in pregnancy (Protective +1)',
                    'Conjunctivae, palms, and nail beds are pink on exam (Expected Average)',
                    'Alert and active between feeds with no breathlessness during feeding (Baseline -1)',
                    'No maternal diabetes-related macrosomia or perinatal blood loss (Deficit -2)',
                    'Born at term with normal birth weight, or preterm iron supplementation is documented (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Recent concrete or hollow-block home with intact factory paint and no peeling anywhere (Optimal +3)',
                    'Drinking water from treated supply or tested deep well, always kept in a clean covered container (Optimal +2)',
                    'No renovation, sanding, scraping, or demolition at home or in homes visited daily (Protective +1)',
                    'No peeling, chipping, or flaking paint in the sleeping or play area (Expected Average)',
                    'No imported pottery, ceramic jars, or painted clayware used for cooking or water storage (Baseline -1)',
                    'No household member works with batteries, welding, soldering, smelting, or informal gold processing (Deficit -2)',
                    'No actively peeling old paint and no untested shallow-well or stored rainwater as the main drink (Deficit -3)'
                ],
                exposure: [
                    'Blood lead level tested and documented below 3.5 micrograms per deciliter (Optimal +3)',
                    'No painted, unlabeled, or repainted feeding bowls, cups, and spoons used for the infant (Optimal +2)',
                    'Bottles, nipples, and toys are verified lead-safe stock and not second-hand painted items (Protective +1)',
                    'No sibling or playmate with a known raised blood lead level (Expected Average)',
                    'No amulet (agimat), painted pearl powder, guava leaf, or unlabeled herbal remedy given (Baseline -1)',
                    'No imported glazed or tin-aluminum cookware and no painted ceramic water jar for acidic drinks (Deficit -2)',
                    'The infant does not mouth non-food items, and none is kept within reach (Deficit -3)'
                ]
            }
        },
        '6m': {
            mchat: {
                social: [
                    'Turns toward and watches another baby or child, then looks to you (Positive +2)',
                    'Looks at what you point at, then back at your face (Emerging +1)',
                    'Smiles back warmly and holds the exchange for several rounds (Expected Average)',
                    'Watches objects you look at rather than only your face (Baseline -1)',
                    'Does not avoid eye contact, and the reciprocal smile has not been lost (At-Risk Deficit -2)'
                ],
                comm: [
                    'Babbles with different sounds for joy, hunger, and displeasure (Positive +2)',
                    'Looks up at you when your voice comes from the next room (Emerging +1)',
                    'Takes turns exchanging sounds and pauses in conversation (Expected Average)',
                    'Vocalizes when spoken to or when looking in a mirror (Baseline -1)',
                    'Is not unresponsive to voice without visual cues (At-Risk Deficit -2)'
                ],
                play: [
                    'Reaches for and takes toys with one hand while sitting unsupported (Positive +2)',
                    'Bangs a toy or object deliberately and shakes it for sound (Emerging +1)',
                    'Transfers objects hand to hand and mouths them to explore (Expected Average)',
                    'Enjoys peek-a-boo and patty-cake and keeps the game going (Baseline -1)',
                    'Is not overly distressed by ordinary household sounds and shows no unusual self-stimulation (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Corneal light reflex symmetric in all six gazes with full extraocular motility (Advanced +3)',
                    'Red reflex bright and symmetric in both eyes, with clear media (Advanced +2)',
                    'No ptosis, no corneal clouding, and no tearing or discharge (Emerging +1)',
                    'Eyes aligned straight most of the time with only brief drift (Expected Average)',
                    'No large-angle deviation noted by the caregiver at home (Baseline -1)',
                    'Any intermittent misalignment is documented and scheduled for recheck (Deficit -2)',
                    'No white pupillary reflex (leukocoria) and no fixed eye turn (Deficit -3)'
                ],
                function: [
                    'Tracks a small moving object smoothly in all directions (Advanced +3)',
                    'Reaches accurately for a suspended toy without hesitation (Advanced +2)',
                    'Looks from one object to another across the visual field (Emerging +1)',
                    'Fixes on and follows faces and objects past the midline (Expected Average)',
                    'Shows equal use of both eyes with no preference (Baseline -1)',
                    'Does not consistently find dropped objects by sight (Deficit -2)',
                    'Is not failing to fixate and track (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Localizes a quiet sound from the side and from behind (Advanced +3)',
                    'Babbles with consonant combinations such as ba-da-ma (Advanced +2)',
                    'Turns to soft sounds that are out of sight (Emerging +1)',
                    'Responds consistently when name is called (Expected Average)',
                    'Turns toward a voice from an adjacent room (Baseline -1)',
                    'Does not need visual cues to respond to sound (Deficit -2)',
                    'Has a consistent response to voice and to environmental sound (Deficit -3)'
                ],
                clinical: [
                    'Passes bilateral hearing screening with otoacoustic emissions in record (Advanced +3)',
                    'Normal otoscopy with intact tympanic membranes and clear canals (Advanced +2)',
                    'No caregiver concern about hearing or response to voice (Emerging +1)',
                    'No family history of permanent childhood hearing loss (Expected Average)',
                    'No history of meningitis, head injury, or NICU admission (Baseline -1)',
                    'No recurrent ear infections or persistent middle-ear effusion (Deficit -2)',
                    'Newborn hearing screen was passed or referred results already have a diagnostic follow-up (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin screening is planned at 12 months, and iron drops are prescribed if indicated (Optimal +3)',
                    'Iron-rich complementary foods (meat, fish, egg, iron-fortified cereal) started at about 6 months (Optimal +2)',
                    'Continued breastfeeding alongside complementary foods, with iron-fortified formula if not breastfed (Protective +1)',
                    'Complementary foods given two or more times daily, not replaced by plain lugaw or instant noodles (Expected Average)',
                    'No tea, coffee, or sugary beverage given with meals (Baseline -1)',
                    'Cow or carab milk is not used as a main drink before 12 months (Deficit -2)',
                    'Not exclusively breastfed beyond 6 months without iron-rich foods or supplementation (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin or hematocrit already tested and normal for age (Optimal +3)',
                    'Full-term birth with normal birth weight and adequate iron stores (Optimal +2)',
                    'No maternal iron deficiency in pregnancy and no perinatal blood loss (Protective +1)',
                    'Growth tracking along the infant own curve at this visit (Expected Average)',
                    'Pink conjunctivae and nail beds, no tachycardia (Baseline -1)',
                    'No chronic diarrhea, recurrent infection, or failure to thrive (Deficit -2)',
                    'Not preterm or low birth weight without documented iron supplementation (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Recent home with intact factory paint, treated or tested water, and no peeling surfaces (Optimal +3)',
                    'No crawling or mouthing on old painted floors, window sills, or bare soil (Optimal +2)',
                    'Drinking and food-prep water from treated supply or a tested source, kept covered (Protective +1)',
                    'No peeling or chipping paint where the infant crawls or plays (Expected Average)',
                    'No home renovation, sanding, or paint stripping underway (Baseline -1)',
                    'No family use of lead-glazed pottery or traditional painted remedies (Deficit -2)',
                    'Not living in or visiting a pre-1978 house with deteriorated paint, and no untested well water (Deficit -3)'
                ],
                exposure: [
                    'Blood lead level tested and below 3.5 micrograms per deciliter (Optimal +3)',
                    'No imported ceramics, glazed pottery, painted toys, or folk amulets kept in the home (Optimal +2)',
                    'All mouthing items are known-safe bottles, teethers, and food (Protective +1)',
                    'No persistent non-food mouthing or pica observed (Expected Average)',
                    'No sibling or playmate with raised blood lead level (Baseline -1)',
                    'No caregiver working with lead and no use of imported glazed ware for food (Deficit -2)',
                    'No mouthing of paint chips, plaster, or soil, and no elevated blood lead in the household (Deficit -3)'
                ]
            }
        },
        '9m': {
            mchat: {
                social: [
                    'Brings objects to show you, then looks at your face for a reaction (Positive +2)',
                    'Points with the index finger to indicate something interesting (Emerging +1)',
                    'Plays peek-a-boo and pat-a-cake, sharing the fun back and forth (Expected Average)',
                    'Looks at where you point rather than only at your hand (Baseline -1)',
                    'Does not avoid eye contact and does not ignore people or name (At-Risk Deficit -2)'
                ],
                comm: [
                    'Uses several consonant combinations such as mama, dada, baba with intent (Positive +2)',
                    'Understands no-no and bye-bye without a gesture prompt (Emerging +1)',
                    'Turns promptly toward a voice coming from another room (Expected Average)',
                    'Vocalizes back to you across the room (Baseline -1)',
                    'Has not lost babbling or words, and responds consistently when name is called (At-Risk Deficit -2)'
                ],
                play: [
                    'Bangs two objects together and finds a hidden toy under a cloth (Positive +2)',
                    'Waves bye-bye and claps hands on request (Emerging +1)',
                    'Passes objects back and forth and pounds, throws, and rolls them (Expected Average)',
                    'Explores toys by shaking, banging, and turning them (Baseline -1)',
                    'Shows no repetitive finger or hand movements close to the eyes (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Corneal light reflex symmetric with full motility in all six gazes (Advanced +3)',
                    'No drift on cover testing, or drift resolves at once (Advanced +2)',
                    'Pupils equal and reactive, media clear (Emerging +1)',
                    'Red reflex bright and symmetric bilaterally (Expected Average)',
                    'No ptosis, tearing, corneal clouding, or red eye (Baseline -1)',
                    'No intermittent deviation observed by caregiver or clinician (Deficit -2)',
                    'No leukocoria, no fixed strabismus, and no nystagmus (Deficit -3)'
                ],
                function: [
                    'Finds a tiny object such as a raisin or crumb across the room (Advanced +3)',
                    'Reaches accurately for small objects and picks up tiny pieces (Advanced +2)',
                    'Uses vision at distance to look around the room (Emerging +1)',
                    'Looks for a toy when only partly hidden (Expected Average)',
                    'Coordinates both eyes when reaching for objects (Baseline -1)',
                    'No squinting or unusual head posture when looking (Deficit -2)',
                    'Fixates and tracks faces and objects (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Localizes a sound from behind or from above (Advanced +3)',
                    'Understands no-no and simple requests without gestures (Advanced +2)',
                    'Turns consistently when name is called (Emerging +1)',
                    'Responds to a voice from another room (Expected Average)',
                    'Quiets or stops activity when a sound happens (Baseline -1)',
                    'Localization to voice is consistent, not patchy (Deficit -2)',
                    'Responds to voice and environmental sound with no loss of babbling (Deficit -3)'
                ],
                clinical: [
                    'Passes bilateral hearing screening with documented normal otoacoustic emissions or audiometry (Advanced +3)',
                    'Normal otoscopy: canals clear, tympanic membranes intact and mobile-appearing (Advanced +2)',
                    'No caregiver concern about hearing, and normal babbling reported (Emerging +1)',
                    'No family history of permanent childhood hearing loss (Expected Average)',
                    'No recurrent otitis media or ear drainage (Baseline -1)',
                    'No NICU stay, meningitis, head injury, or ototoxic medication exposure (Deficit -2)',
                    'Newborn screen passed, or any refer result has completed diagnostic follow-up (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin checked and normal, or an iron plan is documented at this visit (Optimal +3)',
                    'Meat, fish, egg, or iron-fortified rice cereal eaten most days (Optimal +2)',
                    'Vitamin C rich fruit or vegetable served with iron-containing meals (Protective +1)',
                    'Three meals plus two snacks daily with family foods, not only rice or diluted soup (Expected Average)',
                    'Cow or carab milk still not introduced as a drink (Baseline -1)',
                    'No meal skipping and no reliance on biscuits, chichirya, or sweetened drinks (Deficit -2)',
                    'Not an exclusive or predominant breastfed infant past 9 months without iron-rich foods or drops (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin 11 g/dL or higher with normal red cell indices for age (Optimal +3)',
                    'Steady weight and length gain along the child own curve (Optimal +2)',
                    'No blood loss, no chronic infection, and no frequent hospitalizations (Protective +1)',
                    'Alert and active, feeding well, with normal color (Expected Average)',
                    'No pallor of conjunctivae, palms, or nail beds (Baseline -1)',
                    'No history of prematurity, low birth weight, or twin pregnancy without iron follow-up (Deficit -2)',
                    'No pica, no tachycardia, and no failure to thrive (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Blood lead level below 3.5 micrograms per deciliter documented at this visit (Optimal +3)',
                    'Water from treated supply or a tested source, and floors cleaned damp daily (Optimal +2)',
                    'No bare soil or deteriorated paint in the area where the child crawls (Protective +1)',
                    'No peeling, chipping, or flaking paint at home or at the daycare (Expected Average)',
                    'No renovation, scraping, or sanding underway (Baseline -1)',
                    'No household member works with batteries, welding, soldering, or smelting (Deficit -2)',
                    'No old painted surfaces within reach, and no untested shallow-well water for food or drink (Deficit -3)'
                ],
                exposure: [
                    'Blood lead level tested and reviewed, below 3.5 micrograms per deciliter (Optimal +3)',
                    'No imported ceramics, glazed clayware, or painted unlabeled toys in daily use (Optimal +2)',
                    'Mouthing is limited to known-safe food and toys under supervision (Protective +1)',
                    'No persistent non-food mouthing or pica (Expected Average)',
                    'No sibling or playmate with elevated blood lead level (Baseline -1)',
                    'No caregiver lead exposure brought home on clothes or shoes (Deficit -2)',
                    'No paint chip, plaster, or soil eating, and no known elevated lead in the household (Deficit -3)'
                ]
            }
        },
        '12m': {
            mchat: {
                social: [
                    'Points with index finger to show you something exciting, then checks your face (Positive +2)',
                    'Brings objects over to show you without needing help (Emerging +1)',
                    'Points with the index finger to show interest in something like a dog or plane (Expected Average)',
                    'Shares interest by looking, pointing, then looking back (Baseline -1)',
                    'Does not pull your hand to use it as a tool instead of pointing (At-Risk Deficit -2)'
                ],
                comm: [
                    'Uses one or two clear words besides mama and dada (Positive +2)',
                    'Responds to a simple spoken request without a gesture (Emerging +1)',
                    'Turns and looks up consistently when name is called (Expected Average)',
                    'Says mama or dada specifically for a parent (Baseline -1)',
                    'Has not lost words or gestures, and responds to name reliably (At-Risk Deficit -2)'
                ],
                play: [
                    'Uses objects correctly in simple pretend, such as drinking from a cup (Positive +2)',
                    'Puts a doll or teddy to its mouth with a spoon (Emerging +1)',
                    'Plays simple games like peek-a-boo and pat-a-cake (Expected Average)',
                    'Imitates actions such as clapping or sweeping (Baseline -1)',
                    'Shows no repetitive finger movements near the eyes and tolerates ordinary sounds (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Straight eyes with symmetric light reflex and full motility (Advanced +3)',
                    'No deviation on cover test at distance and near (Advanced +2)',
                    'Pupils equal and reactive, media clear (Emerging +1)',
                    'Red reflex bright and symmetric in both eyes (Expected Average)',
                    'No ptosis, leukocoria, corneal opacity, or tearing (Baseline -1)',
                    'No constant or increasing eye turn after 12 months (Deficit -2)',
                    'No asymmetry of the red reflex, and no absent reflex (Deficit -3)'
                ],
                function: [
                    'Looks at distant objects and points at things across the room (Advanced +3)',
                    'Picks up tiny cereal pieces accurately with a mature pincer grasp (Advanced +2)',
                    'Smooth pursuit in all gazes without catch-up saccades (Emerging +1)',
                    'Fixes and follows objects smoothly through a full range (Expected Average)',
                    'Equal fixation preference with no eye closure or crying when one eye is covered (Baseline -1)',
                    'No head tilting, squinting, or rubbing when looking (Deficit -2)',
                    'Fixates and tracks faces, toys, and small objects (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Turns to soft sounds from behind and from out of sight (Advanced +3)',
                    'Follows simple instructions without gestures (Advanced +2)',
                    'Babbles with mama, dada, baba and varies pitch (Emerging +1)',
                    'Responds consistently when name is called (Expected Average)',
                    'Startles or turns to loud sounds even when not looking (Baseline -1)',
                    'Responds to voice without relying on visual cues (Deficit -2)',
                    'No loss of babbling or words, and responds to environmental sound (Deficit -3)'
                ],
                clinical: [
                    'Passes bilateral otoacoustic emissions or audiometry screening with strong signal (Advanced +3)',
                    'Normal tympanometry (Type A) with intact mobile tympanic membranes (Advanced +2)',
                    'Canals clear and tympanic membranes pearly gray with visible landmarks (Emerging +1)',
                    'Normal ear examination with no effusion or perforation (Expected Average)',
                    'No caregiver concern about hearing or speech (Baseline -1)',
                    'No recurrent otitis media or persistent effusion (Deficit -2)',
                    'Newborn hearing screen passed, or referral already completed (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin drawn at the 12-month visit (universal screening) and normal (Optimal +3)',
                    'Iron-fortified formula used at full strength if not fully breastfed (Optimal +2)',
                    'Iron drops given if preterm, low birth weight, or exclusively breastfed (Protective +1)',
                    'Iron-containing family foods eaten most days alongside continued milk feeds (Expected Average)',
                    'Cow milk intake limited to about 500 mL (16-24 oz) per day and not replacing solids (Baseline -1)',
                    'Cow or carab milk is not the main drink, and the diet is not only rice, noodles, or bread (Deficit -2)',
                    'Not exclusively breastfed past 12 months without iron-rich foods or supplements (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin 11.5 g/dL or higher with normal indices, and ferritin checked if available (Optimal +3)',
                    'Full-term birth with normal birth weight and no neonatal transfusion (Optimal +2)',
                    'No maternal iron deficiency in pregnancy and no perinatal blood loss (Protective +1)',
                    'Steady growth along the child own curve (Expected Average)',
                    'Pink conjunctivae, palms, and nail beds on exam (Baseline -1)',
                    'Not preterm or low birth weight without documented iron supplementation (Deficit -2)',
                    'No pallor, tachycardia, or pica, and hemoglobin is not below 11 g/dL (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Blood lead level tested at 12 to 15 months and below 3.5 micrograms per deciliter (Optimal +3)',
                    'Home is recent with intact paint, and water comes from a safe covered source (Optimal +2)',
                    'No crawling on old painted floors or window sills and no bare soil play area (Protective +1)',
                    'No peeling, chipping, or flaking paint anywhere the child plays (Expected Average)',
                    'No renovation, sanding, or demolition underway at home (Baseline -1)',
                    'No use of imported glazed pottery, clay water jars, or painted folk remedies (Deficit -2)',
                    'No pre-1978 house with deteriorated paint, and no untested shallow-well or tank water (Deficit -3)'
                ],
                exposure: [
                    'Blood lead result documented below 3.5 micrograms per deciliter and reviewed (Optimal +3)',
                    'No imported ceramic or glazed ware, tin-aluminum cookware, or painted pottery used for food (Optimal +2)',
                    'Mouthing limited to known-safe food and toys, with supervision (Protective +1)',
                    'No persistent non-food mouthing or pica (Expected Average)',
                    'No sibling or playmate with a raised blood lead level (Baseline -1)',
                    'No household lead work such as battery repair, welding, or informal gold processing (Deficit -2)',
                    'No access to paint chips, plaster, or contaminated soil, and no elevated lead in the household (Deficit -3)'
                ]
            }
        },
        '18m': {
            mchat: {
                social: [
                    'Points at what he or she sees to share it, then checks your face (Positive +2)',
                    'Brings objects over just to show you, not to be helped (Emerging +1)',
                    'Points with the index finger to show interest in something (Expected Average)',
                    'Smiles back warmly and looks you in the eye when talking or playing (Baseline -1)',
                    'Does not avoid eye contact and does not fail to follow a point (At-Risk Deficit -2)'
                ],
                comm: [
                    'Engages in back-and-forth exchanges with words and sounds (Positive +2)',
                    'Tries to attract your attention to watch own actions (Emerging +1)',
                    'Responds and looks up consistently when name is called (Expected Average)',
                    'Follows your gaze or point to look at a toy across the room (Baseline -1)',
                    'Responds when name is called, with no loss of babbling or words (At-Risk Deficit -2)'
                ],
                play: [
                    'Pretend play with several actions, such as feeding a doll then putting it to bed (Positive +2)',
                    'Imitates household routines such as talking on a toy phone or sweeping (Emerging +1)',
                    'Engages in age-appropriate pretend play like feeding a doll or stirring a pot (Expected Average)',
                    'Shows interest in other children and tolerates everyday household sounds (Baseline -1)',
                    'No repetitive finger movements near the eyes and no extreme distress at normal sounds (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Symmetric corneal light reflex with full motility in all six cardinal gazes (Advanced +3)',
                    'Normal cover-uncover test with no refixation movement (Advanced +2)',
                    'Brisk symmetric pupillary responses with no relative defect (Emerging +1)',
                    'Red reflex present, bright, and symmetric bilaterally (Expected Average)',
                    'Ocular surfaces and lids normal, with no ptosis or tearing (Baseline -1)',
                    'Any intermittent misalignment is recorded and scheduled for recheck (Deficit -2)',
                    'No leukocoria, no fixed strabismus, and no severe ptosis (Deficit -3)'
                ],
                function: [
                    'Matches simple shapes or pictures at near and shows sharp attention to detail (Advanced +3)',
                    'Walks up and down steps holding a rail while carrying a toy (Advanced +2)',
                    'Smoothly converges on a near target without breaking (Emerging +1)',
                    'Fixes and follows a small toy or pellet smoothly (Expected Average)',
                    'Equal fixation preference with no resistance when either eye is covered (Baseline -1)',
                    'No squinting, head tilting, or holding objects unusually close (Deficit -2)',
                    'No absent fixation and tracking (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Turns to a whispered voice from behind at 1 to 2 m (Advanced +3)',
                    'Follows a verbal instruction with no gesture in quiet (Advanced +2)',
                    'Imitates sounds and words readily (Emerging +1)',
                    'Turns head or eyes consistently toward quiet sounds (Expected Average)',
                    'Startles or quiets appropriately to loud environmental sound (Baseline -1)',
                    'Localization to voice is consistent, with no frequent re-calling (Deficit -2)',
                    'Responds to voice, and previously acquired sounds have not been lost (Deficit -3)'
                ],
                clinical: [
                    'Passes behavioral audiometry or otoacoustic emissions bilaterally (Advanced +3)',
                    'Normal Type A tympanometry with mobile tympanic membranes (Advanced +2)',
                    'Clear canals with pearly gray translucent membranes (Emerging +1)',
                    'Normal otoscopy with no effusion or perforation (Expected Average)',
                    'No caregiver concern about hearing, speech, or recurrent ear infections (Baseline -1)',
                    'No persistent middle-ear effusion beyond 3 months and no frequent otitis media (Deficit -2)',
                    'Newborn hearing screen passed, or refer results have completed diagnostic follow-up (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin normal for age, with diverse iron-containing meals daily (Optimal +3)',
                    'Meat, fish, poultry, egg, or legumes eaten most days with a vitamin C source (Optimal +2)',
                    'Cow or carab milk limited to under 500-700 mL per day (Protective +1)',
                    'Adequate daily dietary iron appropriate for this stage, with three meals and snacks (Expected Average)',
                    'Iron-fortified cereal, bread, or rice included regularly (Baseline -1)',
                    'Excessive cow milk intake above 700 mL per day is absent, and the diet is not only rice or biscuits (Deficit -2)',
                    'Not eating soil, ice, or starch (pica), and no severe dietary restriction (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin at least 11.5 g/dL with normal red cell indices on screening (Optimal +3)',
                    'Full-term birth with normal birth weight and no neonatal transfusion (Optimal +2)',
                    'No maternal iron deficiency in pregnancy and no perinatal blood loss (Protective +1)',
                    'Absence of clinical pallor on conjunctivae, oral mucosa, palms, and nail beds (Expected Average)',
                    'Normal activity tolerance with no unexplained fatigue (Baseline -1)',
                    'No history of prematurity or low birth weight without iron catch-up (Deficit -2)',
                    'No clinical pallor, tachycardia, or pica, and hemoglobin is not below 11 g/dL (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Blood lead level below 3.5 micrograms per deciliter, with a lead-safe home (Optimal +3)',
                    'Home built recently with intact paint; floors and sills damp-wiped daily (Optimal +2)',
                    'No peeling paint or renovation dust where the toddler plays (Protective +1)',
                    'No peeling, chipping, or flaking paint at home or regularly visited homes (Expected Average)',
                    'No recent sanding, scraping, or remodeling in an older house (Baseline -1)',
                    'No lead-glazed pottery, imported ceramics, or painted folk remedies in the home (Deficit -2)',
                    'No active peeling lead paint, no untreated shallow-well drinking water, and no play on deteriorated painted floors (Deficit -3)'
                ],
                exposure: [
                    'Blood lead level drawn and below 3.5 micrograms per deciliter (Optimal +3)',
                    'No household occupational exposure to lead dust, batteries, smelting, or welding (Optimal +2)',
                    'Only certified lead-free cookware, dishware, and toys in use (Protective +1)',
                    'No sibling, housemate, or playmate with a history of elevated blood lead level (Expected Average)',
                    'No persistent mouthing of non-food items (Baseline -1)',
                    'No caregiver lead work and no imported glazed pottery or folk remedies at home (Deficit -2)',
                    'No paint-chip or soil pica, and no sibling with elevated blood lead (Deficit -3)'
                ]
            }
        },
        '24m': {
            mchat: {
                social: [
                    'Points at interesting things in the distance and shows them to others (Positive +2)',
                    'Brings objects to show you without needing help (Emerging +1)',
                    'Points with the index finger to indicate something interesting (Expected Average)',
                    'Smiles back warmly and looks the caregiver in the eye when talking or playing (Baseline -1)',
                    'Does not use the caregiver hand as a tool and does not avoid eye contact (At-Risk Deficit -2)'
                ],
                comm: [
                    'Combines two words, such as more milk or go up (Positive +2)',
                    'Tries to attract attention to watch own actions, showing off (Emerging +1)',
                    'Responds and looks up consistently when his or her name is called (Expected Average)',
                    'Follows a one-step instruction with a gesture (Baseline -1)',
                    'Responds to name and has no regression of language or gestures (At-Risk Deficit -2)'
                ],
                play: [
                    'Pretend play with more than one step and props (Positive +2)',
                    'Imitates household routines such as talking on a phone or sweeping (Emerging +1)',
                    'Engages in age-appropriate pretend play like feeding a doll or stirring a pot (Expected Average)',
                    'Shows interest in other children and tolerates everyday household sounds (Baseline -1)',
                    'No repetitive finger or hand movements near the eyes and no extreme sound sensitivity (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Cover-uncover and alternate cover testing normal at distance and near (Advanced +3)',
                    'Symmetric corneal light reflex with full extraocular motility (Advanced +2)',
                    'Brisk symmetric pupillary responses with no relative afferent defect (Emerging +1)',
                    'Red reflex bright and symmetric bilaterally (Expected Average)',
                    'Normal ocular surfaces and lids, with no tearing or photophobia (Baseline -1)',
                    'No intermittent or constant eye turn, and no head turn to look (Deficit -2)',
                    'No white pupillary reflex, no clouded cornea, and no ptosis covering the visual axis (Deficit -3)'
                ],
                function: [
                    'Cooperates with instrument-based photoscreening and passes it (Advanced +3)',
                    'Names familiar pictures on a distance card (Advanced +2)',
                    'Spontaneously looks at distant objects and points at them (Emerging +1)',
                    'Fixes and follows a small target smoothly through a full range (Expected Average)',
                    'Equal fixation preference with no cry or resistance when either eye is covered (Baseline -1)',
                    'No squinting, eye rubbing, or head tilting when watching television (Deficit -2)',
                    'No absent fixation and tracking of faces, television, and toys (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Follows two-step instructions with no gesture (Advanced +3)',
                    'Speaks in two-word combinations and can be understood by a familiar listener (Advanced +2)',
                    'Turns to a soft sound from out of sight (Emerging +1)',
                    'Responds consistently when name is called (Expected Average)',
                    'Hears and turns to loud sounds from another room (Baseline -1)',
                    'Responds consistently to voice with no need to repeat or raise the television volume (Deficit -2)',
                    'Responds to voice and sound, with no loss of words or speech (Deficit -3)'
                ],
                clinical: [
                    'Passes bilateral hearing screening (otoacoustic emissions or behavioral audiometry) (Advanced +3)',
                    'Normal otoscopy with intact tympanic membranes and clear canals (Advanced +2)',
                    'Normal tympanometry (Type A) with no middle-ear effusion (Emerging +1)',
                    'No caregiver concern about hearing or speech (Expected Average)',
                    'No family history of hearing loss before age 6 and no syndromic features (Baseline -1)',
                    'No persistent middle-ear effusion or recurrent otitis media (Deficit -2)',
                    'Newborn hearing screen passed, or refer results already have audiology follow-up (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin checked at this visit and normal, with no microcytosis (Optimal +3)',
                    'Variety of iron-rich foods (meat, fish, egg, liver, legumes) with vitamin C daily (Optimal +2)',
                    'Milk limited to about 500 mL or less per day and not replacing meals (Protective +1)',
                    'Adequate dietary iron for this stage, eating family foods (Expected Average)',
                    'Iron-fortified rice or cereal included most days (Baseline -1)',
                    'Cow or carab milk does not provide most calories, and plain lugaw or sweetened drinks are not staples (Deficit -2)',
                    'Not a heavy milk drinker above 900 mL per day, and not eating almost no iron-containing food (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin 12 g/dL or higher with normal mean corpuscular volume (Optimal +3)',
                    'Full-term birth with normal birth weight and adequate neonatal iron stores (Optimal +2)',
                    'No maternal iron deficiency in pregnancy and no perinatal blood loss (Protective +1)',
                    'Steady growth along the child own curve, with no failure to thrive (Expected Average)',
                    'No pallor of conjunctivae, palms, or nail beds on exam (Baseline -1)',
                    'No history of prematurity, low birth weight, or multiple birth without iron supplementation (Deficit -2)',
                    'No pica, tachycardia, or fatigue, and hemoglobin is not below 11 g/dL (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Blood lead level at the 24-month screening below 3.5 micrograms per deciliter (Optimal +3)',
                    'Home with intact paint, covered water storage, and daily damp cleaning (Optimal +2)',
                    'No access to peeling paint, bare soil, or renovation dust in play areas (Protective +1)',
                    'No peeling, chipping, or flaking paint at home or at visited homes (Expected Average)',
                    'No active renovation, sanding, or paint stripping in the house (Baseline -1)',
                    'No imported glazed pottery, enamelware, or traditional remedies that may contain lead (Deficit -2)',
                    'No house with actively peeling old paint, no untreated shallow-well or rainwater drinking source, and no play on deteriorated painted surfaces (Deficit -3)'
                ],
                exposure: [
                    'Documented blood lead level below 3.5 micrograms per deciliter with follow-up plan (Optimal +3)',
                    'No household occupational or hobby lead exposure such as battery recycling, welding, or casting (Optimal +2)',
                    'Only lead-free dishware and toys, and no imported or painted pottery used for food (Protective +1)',
                    'No sibling or playmate with a history of elevated blood lead level (Expected Average)',
                    'No persistent non-food mouthing or pica behavior (Baseline -1)',
                    'No caregiver working with lead, no imported glazed cookware or folk remedies, and no paint or soil exposure near a busy road (Deficit -2)',
                    'No active paint-chip or soil pica and no sibling with elevated blood lead (Deficit -3)'
                ]
            }
        },
        '36m': {
            mchat: {
                social: [
                    'Plays a simple turn-taking game with another child and keeps it going (Positive +2)',
                    'Joins pretend play with a peer, taking a role (Emerging +1)',
                    'Shows interest in other children and plays alongside them (Expected Average)',
                    'Looks to a caregiver for reaction when something surprising happens (Baseline -1)',
                    'Does not show restricted interests or flat expression when interacting (At-Risk Deficit -2)'
                ],
                comm: [
                    'Carries on a three-turn conversation about something other than needs (Positive +2)',
                    'Speech about 75 percent understandable to a stranger (Emerging +1)',
                    'Answers a simple question without prompting (Expected Average)',
                    'Uses me, mine, and my in speech (Baseline -1)',
                    'Responds to name and does not have lost language skills (At-Risk Deficit -2)'
                ],
                play: [
                    'Runs through an imaginative storyline with several props and roles (Positive +2)',
                    'Imitates household routines and plays being a parent or doctor (Emerging +1)',
                    'Engages in pretend play such as feeding a doll or stirring a pot (Expected Average)',
                    'Repeats the same play sequence or lines toys up rather than varying play (Baseline -1)',
                    'No repetitive hand or finger movements near the eyes, and tolerates everyday sounds (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Orthophoric at distance and near with normal alternate cover test (Advanced +3)',
                    'Full extraocular motility with symmetric corneal light reflex (Advanced +2)',
                    'Pupils equal and reactive with no relative afferent defect (Emerging +1)',
                    'Red reflex bright and symmetric bilaterally (Expected Average)',
                    'No ptosis, no leukocoria, and no abnormal head posture (Baseline -1)',
                    'No intermittent exotropia or esotropia seen by caregiver or clinician (Deficit -2)',
                    'No manifest constant squint, and no asymmetry of the red reflex (Deficit -3)'
                ],
                function: [
                    'Matches LEA symbols or HOTV at 20/40 or better in each eye (Advanced +3)',
                    'Passes instrument-based photoscreening within referral criteria (Advanced +2)',
                    'Names pictures on a distance acuity card with ease (Emerging +1)',
                    'Fixes and tracks smoothly, and can find a small toy across the room (Expected Average)',
                    'Equal fixation preference with no covering or squinting of either eye (Baseline -1)',
                    'No failure to reach the 20/50 threshold at 3 to 4 years (Deficit -2)',
                    'No absent fixation or tracking of faces and objects (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Repeats words in background noise and localizes soft sounds from behind (Advanced +3)',
                    'Follows a two-step instruction with no gesture (Advanced +2)',
                    'Speech with about 50 percent intelligibility to a stranger (Emerging +1)',
                    'Responds consistently to voice and to sound from out of sight (Expected Average)',
                    'Turns to loud sound even when asleep or absorbed in play (Baseline -1)',
                    'No inconsistent response to voice and no need to repeat or raise volume (Deficit -2)',
                    'Responds to voice, and there is no loss of speech or words (Deficit -3)'
                ],
                clinical: [
                    'Passes conditioned play audiometry or pure-tone screening bilaterally (Advanced +3)',
                    'Normal Type A tympanometry bilaterally with mobile membranes (Advanced +2)',
                    'Clear canals and normal tympanic membrane landmarks (Emerging +1)',
                    'Normal otoscopy with no effusion, retraction, or perforation (Expected Average)',
                    'No caregiver concern about hearing, speech, or language (Baseline -1)',
                    'No recurrent otitis media or persistent effusion (Deficit -2)',
                    'Newborn screen passed, and no unilateral hearing loss signs (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin tested and normal, with ferritin adequate if measured (Optimal +3)',
                    'Lean red meat, fish, egg, or legumes most days, with vitamin C rich fruit (Optimal +2)',
                    'Milk and dairy limited to about 500-600 mL per day, with meals taken first (Protective +1)',
                    'Three meals and two snacks with iron-containing food most days (Expected Average)',
                    'No juice or sweetened drinks from a bottle or cup throughout the day (Baseline -1)',
                    'Not a very picky eater with milk above 700 mL daily, and no reliance on biscuits and instant noodles (Deficit -2)',
                    'No total avoidance of iron-containing food, and no eating of ice, soil, or starch (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin 12 g/dL or higher with normal indices on a recent screen (Optimal +3)',
                    'Steady growth along the child own curve with no failure to thrive (Optimal +2)',
                    'No chronic blood loss, no chronic infection, and no recent hospitalization (Protective +1)',
                    'Absence of clinical pallor on conjunctivae, oral mucosa, palms, and nail beds (Expected Average)',
                    'Normal activity tolerance without unexplained fatigue or breathlessness (Baseline -1)',
                    'No pica for ice, soil, or starch, and no Paget disease-like signs (Deficit -2)',
                    'No tachycardia, no murmurs of anemia, and hemoglobin is not below 11 g/dL (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Blood lead level below 3.5 micrograms per deciliter documented, and home verified lead-safe (Optimal +3)',
                    'Home painted with modern lead-free paint, with covered safe water and cleaned play areas (Optimal +2)',
                    'Handwashing before meals and after play outdoors (Protective +1)',
                    'No peeling or chipping paint in the home, daycare, or regularly visited homes (Expected Average)',
                    'No renovation, scraping, or sanding underway where the child spends time (Baseline -1)',
                    'No family use of imported glazed pottery or traditional remedies that may contain lead (Deficit -2)',
                    'Not living in or regularly visiting a home with deteriorated lead paint, and no untested well or tank water for cooking (Deficit -3)'
                ],
                exposure: [
                    'Recent blood lead level below 3.5 micrograms per deciliter on record (Optimal +3)',
                    'No household occupational or hobby exposure to lead, and no leaded fuel or generator use indoors (Optimal +2)',
                    'Certified lead-free toys and dishware, with no imported or handmade glazed pottery (Protective +1)',
                    'No sibling or playmate with a history of elevated blood lead (Expected Average)',
                    'Absence of persistent non-food mouthing or pica (Baseline -1)',
                    'Caregiver works with lead (battery repair, welding, paint, smelting) or the household uses imported glazed pottery and folk remedies (Deficit -2)',
                    'No pica for paint chips, plaster, or soil, and no sibling with an elevated blood lead level (Deficit -3)'
                ]
            }
        },
        '48m': {
            mchat: {
                social: [
                    'Plays cooperative group games, taking turns and following rules (Positive +2)',
                    'Shares toys and takes turns without prompting (Emerging +1)',
                    'Plays with other children, alternating roles in pretend (Expected Average)',
                    'Seeks out a familiar peer to play with (Baseline -1)',
                    'No restricted interests, no monotone speech, and no one-sided conversation (At-Risk Deficit -2)'
                ],
                comm: [
                    'Tells a simple story that a stranger can follow (Positive +2)',
                    'Speech fully intelligible to unfamiliar listeners (Emerging +1)',
                    'Answers what and who questions and uses future tense (Expected Average)',
                    'Converses back and forth on a topic for several turns (Baseline -1)',
                    'No flat prosody and no one-sided conversation; speech is clear (At-Risk Deficit -2)'
                ],
                play: [
                    'Elaborate pretend play with several connected scenes and roles (Positive +2)',
                    'Draws a person with 3 or more parts and builds elaborate block structures (Emerging +1)',
                    'Copies a circle, builds a tower of 8 blocks, and jumps with both feet (Expected Average)',
                    'Plays flexibly with a theme and shares props without distress (Baseline -1)',
                    'No hand-flapping, no intense fixation on spinning objects or lights, and no distress at routine change (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Normal alternate cover test at distance and near with full recovery (Advanced +3)',
                    'Symmetric corneal light reflex and full motility in all gazes (Advanced +2)',
                    'Pupils equal and reactive with no relative afferent defect (Emerging +1)',
                    'Red reflex bright and symmetric, media clear (Expected Average)',
                    'No ptosis, no conjunctival abnormality, and no tearing (Baseline -1)',
                    'No intermittent exotropia or esotropia reported or seen (Deficit -2)',
                    'No asymmetry or dullness of the red reflex, and no leukocoria (Deficit -3)'
                ],
                function: [
                    'Visual acuity 20/25 or better in each eye on HOTV or LEA symbols (Advanced +3)',
                    'Less than one line of inter-eye difference on acuity testing (Advanced +2)',
                    'Passes instrument-based photoscreening within referral criteria (Emerging +1)',
                    'Acuity meets the 20/40 threshold at this age (Expected Average)',
                    'No squinting, head turning, or eye closure when focusing (Baseline -1)',
                    'No failure to reach the 20/50 threshold at 4 years (Deficit -2)',
                    'No more than two lines of inter-eye difference, which would need referral (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Repeats sentences in the presence of background noise (Advanced +3)',
                    'Responds to whispered voice at 1 to 2 m, ear not visible (Advanced +2)',
                    'Speech 100 percent intelligible to a stranger (Emerging +1)',
                    'Follows two-step commands with no visual cue (Expected Average)',
                    'Responds consistently to questions and to soft sounds (Baseline -1)',
                    'No inconsistent listening behavior and no need to raise television volume (Deficit -2)',
                    'No severe hearing concern: responds to voice and to environmental sound (Deficit -3)'
                ],
                clinical: [
                    'Passes pure-tone screening at 20 dB (500, 1000, 2000, 4000 Hz) bilaterally (Advanced +3)',
                    'Normal Type A tympanometry with no air-bone gap (Advanced +2)',
                    'Canals clear, membranes pearly gray with landmarks visible (Emerging +1)',
                    'Normal otoscopy with no effusion or perforation (Expected Average)',
                    'Caregiver reports no hearing, speech, or school-readiness concern (Baseline -1)',
                    'No recurrent otitis media or persistent effusion (Deficit -2)',
                    'No failed screening or unilateral hearing loss signs (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin in the past year 11.5 g/dL or higher with normal mean corpuscular volume (Optimal +3)',
                    'Iron-rich foods (meat, fish, egg, liver, beans) with vitamin C at most meals (Optimal +2)',
                    'Milk under 500-600 mL daily, water between meals, and no grazing on sweets (Protective +1)',
                    'Balanced family diet with three meals and two nutritious snacks (Expected Average)',
                    'Iron-fortified rice or cereal included regularly (Baseline -1)',
                    'Milk above 700 mL daily with low-iron diet is absent (Deficit -2)',
                    'No pica for ice, soil, or starch, and no hemoglobin below 11 g/dL (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin and ferritin documented normal, with no microcytosis (Optimal +3)',
                    'Growth velocity normal along the child own percentile curve (Optimal +2)',
                    'No chronic blood loss, no chronic disease, and no frequent infections (Protective +1)',
                    'Absence of clinical pallor on conjunctivae, oral mucosa, palms, and nail beds (Expected Average)',
                    'Normal activity and endurance without easy fatigue (Baseline -1)',
                    'No tachycardia, no exertional breathlessness, and no koilonychia (Deficit -2)',
                    'Hemoglobin not below 11 g/dL, with no pallor or signs of heart failure (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Blood lead level below 3.5 micrograms per deciliter documented (Optimal +3)',
                    'Home with intact modern paint, treated or tested water, and damp-cleaned floors (Optimal +2)',
                    'Child washes hands before eating and after outdoor play (Protective +1)',
                    'No peeling or chipping paint at home, preschool, or visited homes (Expected Average)',
                    'No renovation, sanding, or demolition at home or next door (Baseline -1)',
                    'No imported or handmade glazed cookware, ceramic water jars, or folk remedies in use (Deficit -2)',
                    'No actively peeling old paint in the play area, and no untested shallow-well or tank drinking water (Deficit -3)'
                ],
                exposure: [
                    'Blood lead level tested and documented below 3.5 micrograms per deciliter (Optimal +3)',
                    'No use of imported pottery, painted ceramics, or unlabeled spices and candies from informal vendors (Optimal +2)',
                    'Toys, pacifiers, and tableware are certified lead-free (Protective +1)',
                    'No sibling or playmate with a raised blood lead level (Expected Average)',
                    'No persistent mouthing of non-food items (Baseline -1)',
                    'Household members do not work with lead, and no contaminated work clothes or shoes are brought indoors (Deficit -2)',
                    'No pica for paint chips or soil, and no household exposure from battery recycling, welding, or artisanal mining (Deficit -3)'
                ]
            }
        },
        '60m': {
            mchat: {
                social: [
                    'Plays complex group games, negotiates rules, and adjusts behavior to peers (Positive +2)',
                    'Has a favorite friend and seeks that child out (Emerging +1)',
                    'Plays cooperatively and shares in make-believe with other children (Expected Average)',
                    'Reads simple social cues and reacts to how others feel (Baseline -1)',
                    'No one-sided friendships, no flat facial expression, and no lack of peer interest (At-Risk Deficit -2)'
                ],
                comm: [
                    'Tells a longer story with a clear sequence that a stranger follows (Positive +2)',
                    'Speech completely intelligible to unfamiliar listeners (Emerging +1)',
                    'Answers why and how questions and uses future tense (Expected Average)',
                    'Converses about a topic for several turns (Baseline -1)',
                    'No unclear or repetitive speech and no absence of social conversation (At-Risk Deficit -2)'
                ],
                play: [
                    'Elaborate pretend play with several scenes and changing roles (Positive +2)',
                    'Draws a person with 6 parts, copies a cross, and writes some letters (Emerging +1)',
                    'Plays make-believe with connected scenes and uses imagination in games (Expected Average)',
                    'Plays flexibly and copes when a game ends or rules change (Baseline -1)',
                    'No stereotypies such as hand-flapping or lining up toys, and no extreme distress at transitions (At-Risk Deficit -2)'
                ]
            },
            vision: {
                alignment: [
                    'Orthophoric with normal alternate cover test and full motility (Advanced +3)',
                    'Symmetric corneal light reflex with no deviation in any gaze (Advanced +2)',
                    'Pupils equal and reactive with no relative afferent defect (Emerging +1)',
                    'Red reflex bright and symmetric in both eyes, media clear (Expected Average)',
                    'No ptosis, no conjunctival injection, and no abnormal head posture (Baseline -1)',
                    'No intermittent exotropia or esotropia seen at near or distance (Deficit -2)',
                    'No constant strabismus and no asymmetry or dullness of the red reflex (Deficit -3)'
                ],
                function: [
                    'Acuity 20/20 to 20/25 each eye with less than one line difference (Advanced +3)',
                    'Passes instrument photoscreening with no amblyogenic refractive error (Advanced +2)',
                    'Passes stereopsis testing of depth perception (Emerging +1)',
                    'Meets the 20/30 to 20/32 acuity threshold for age (Expected Average)',
                    'No squinting, eye rubbing, or holding reading material very close (Baseline -1)',
                    'No failure of the acuity threshold in either eye (Deficit -2)',
                    'No more than two lines of inter-eye difference and no consistently poor red reflex (Deficit -3)'
                ]
            },
            hearing: {
                behavioral: [
                    'Localizes a whispered voice from behind at 1 to 2 m in both ears (Advanced +3)',
                    'Repeats digits or words in the presence of background noise (Advanced +2)',
                    'Speech fully intelligible to strangers, with age-appropriate grammar (Emerging +1)',
                    'Follows two-step commands with no visual cue and answers questions (Expected Average)',
                    'Responds consistently to questions and to soft sounds out of sight (Baseline -1)',
                    'No inconsistent listening and no request to repeat the television volume (Deficit -2)',
                    'No absent response to voice or environmental sound (Deficit -3)'
                ],
                clinical: [
                    'Pure-tone audiometry normal at 20 dB (500, 1000, 2000, 4000, 8000 Hz) bilaterally (Advanced +3)',
                    'Normal Type A tympanometry bilaterally, no middle-ear pathology (Advanced +2)',
                    'Canals clear with pearly gray membranes and visible landmarks (Emerging +1)',
                    'Normal ear examination and passes hearing screening at this visit (Expected Average)',
                    'Caregiver reports no hearing, speech, or school concern (Baseline -1)',
                    'No history of recurrent otitis media or effusion (Deficit -2)',
                    'No failed newborn screen or unrecognized hearing loss without intervention (Deficit -3)'
                ]
            },
            anemia: {
                diet: [
                    'Hemoglobin tested recently and 11.5 g/dL or higher, with ferritin adequate (Optimal +3)',
                    'Regular iron-rich foods (meat, fish, egg, fortified cereal, legumes) with vitamin C (Optimal +2)',
                    'Milk intake under 500-600 mL daily and no sweetened drinks throughout the day (Protective +1)',
                    'Balanced diet meeting requirements for this stage, with three meals and snacks (Expected Average)',
                    'No excessive juice, no grazing on biscuits, and no coffee or sweetened milk drinks (Baseline -1)',
                    'No very picky low-iron diet with milk above 700 mL daily, and no hemoglobin never checked despite risk (Deficit -2)',
                    'No pica, and hemoglobin is not below 11 g/dL (Deficit -3)'
                ],
                clinical: [
                    'Hemoglobin 12 g/dL or higher with normal mean corpuscular volume and red cell distribution width (Optimal +3)',
                    'Normal growth velocity along the child own percentile curve (Optimal +2)',
                    'No chronic blood loss, no chronic kidney or inflammatory disease (Protective +1)',
                    'Absence of clinical pallor on eyelids, oral mucosa, palms, and nail beds (Expected Average)',
                    'Normal endurance and attention at school and in play (Baseline -1)',
                    'No tachycardia, no exertional breathlessness, and no glossitis or brittle nails (Deficit -2)',
                    'No hemoglobin below 11 g/dL, no pallor, and no pagophagia or geophagia (Deficit -3)'
                ]
            },
            lead: {
                housing: [
                    'Blood lead level below 3.5 micrograms per deciliter with school or clinic screening on record (Optimal +3)',
                    'Home with intact paint, treated or bottled drinking water, and routine damp wiping of sills and floors (Optimal +2)',
                    'Child washes hands before eating and after outdoor play (Protective +1)',
                    'No peeling or chipping paint at home, school, or play areas (Expected Average)',
                    'No renovation, sanding, or paint stripping at home or next door (Baseline -1)',
                    'No imported or handmade glazed pottery, tin containers, or imported spices kept in leaded packaging (Deficit -2)',
                    'No deteriorated paint on floors, sills, or doors, and no shallow-well or rainwater drinking source that has never been tested (Deficit -3)'
                ],
                exposure: [
                    'Blood lead level below 3.5 micrograms per deciliter on record with the child (Optimal +3)',
                    'No household use of imported ceramics, painted pottery, or unlabeled traditional remedies and amulets (Optimal +2)',
                    'Toys, school supplies, and tableware are certified lead-free (Protective +1)',
                    'No pica for paint, soil, or plaster, and no sibling with elevated blood lead (Expected Average)',
                    'No caregiver hobby or work involving lead (Baseline -1)',
                    'Household does not use imported glazed cookware or folk remedies, and no family member handles lead at work (Deficit -2)',
                    'No active pica for paint chips or soil, and no venous blood lead level at or above 3.5 micrograms per deciliter (Deficit -3)'
                ]
            }
        }
    };
    const CLINICAL_SCREENER_CONFIGS = {
        mchat: {
            id: 'mchat',
            title: 'M-CHAT-R/F Autism Screener',
            icon: 'bi-puzzle',
            statusField: 'sc_mchat_autism_result',
            categories: [
                { key: 'social', title: 'Social & Joint Attention', icon: 'bi-people' },
                { key: 'comm', title: 'Communication & Social Response', icon: 'bi-chat-quote' },
                { key: 'play', title: 'Play & Sensory Behaviors', icon: 'bi-joystick' }
            ]
        },
        vision: {
            id: 'vision',
            title: 'Pediatric Vision Screening',
            icon: 'bi-eye',
            statusField: 'sc_vision_screening_result',
            categories: [
                { key: 'alignment', title: 'Alignment & Structural Exam', icon: 'bi-eye' },
                { key: 'function', title: 'Fixation & Visual Acuity', icon: 'bi-bullseye' }
            ]
        },
        hearing: {
            id: 'hearing',
            title: 'Pediatric Hearing Screening',
            icon: 'bi-ear',
            statusField: 'sc_hearing_screening_result',
            categories: [
                { key: 'behavioral', title: 'Behavioral Auditory Response', icon: 'bi-ear' },
                { key: 'clinical', title: 'Clinical Ear & Hearing Screen', icon: 'bi-soundwave' }
            ]
        },
        anemia: {
            id: 'anemia',
            title: 'Iron Deficiency Anemia Risk Screener',
            icon: 'bi-droplet-half',
            statusField: 'sc_anemia_risk_level',
            categories: [
                { key: 'diet', title: 'Dietary & Nutritional Status', icon: 'bi-cup-straw' },
                { key: 'clinical', title: 'Clinical & Hematologic Status', icon: 'bi-heart-pulse' }
            ]
        },
        lead: {
            id: 'lead',
            title: 'Lead Poisoning Risk Questionnaire',
            icon: 'bi-shield-exclamation',
            statusField: 'sc_lead_risk_level',
            categories: [
                { key: 'housing', title: 'Housing & Environmental Safety', icon: 'bi-house-door' },
                { key: 'exposure', title: 'Occupational & Consumer Exposure Safety', icon: 'bi-shield-check' }
            ]
        }
    };

    function loadSavedScreenerStore(screenerId, encounter = {}) {
        const sc = encounter.screenings || {};
        if (sc.screening_recommendations) {
            try {
                if (sc.screening_recommendations.startsWith('{') && sc.screening_recommendations.endsWith('}')) {
                    const parsed = JSON.parse(sc.screening_recommendations);
                    if (parsed && typeof parsed[screenerId] === 'object' && parsed[screenerId] !== null) {
                        activeScreenersStore[screenerId] = { ...parsed[screenerId] };
                    }
                }
            } catch {
                // ignore malformed JSON
            }
        }
    }

    function renderAsqChecklist() {
        computeAndSyncOverallDevelopmentResult();
    }

    function renderMchatChecklist(encounter = {}) {
        loadSavedScreenerStore('mchat', encounter);
    }

    function renderVisionChecklist(encounter = {}) {
        loadSavedScreenerStore('vision', encounter);
    }

    function renderHearingChecklist(encounter = {}) {
        loadSavedScreenerStore('hearing', encounter);
    }

    function renderAnemiaChecklist(encounter = {}) {
        loadSavedScreenerStore('anemia', encounter);
    }

    function renderLeadChecklist(encounter = {}) {
        loadSavedScreenerStore('lead', encounter);
    }

    let activeModalScreenerId = 'mchat';

    function syncClinicalScreenerStatus(screenerId) {
        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form) return;

        const cfg = CLINICAL_SCREENER_CONFIGS[screenerId];
        if (!cfg) return;

        const modalContainer = document.getElementById('developmentalDomainModalChecklistContainer');
        if (!modalContainer) return;

        const categoryCards = modalContainer.querySelectorAll(`.pediatrician-wellness-milestone-domain-card[data-screener-id="${screenerId}"]`);
        if (categoryCards.length === 0) return;

        let totalAchieved = 0;
        let totalItems = 0;

        categoryCards.forEach((card) => {
            const cbs = card.querySelectorAll('.pediatrician-wellness-screener-checkbox');
            let catAchieved = 0;
            cbs.forEach((cb) => {
                const sKey = cb.dataset.screenerKey;
                if (sKey) {
                    activeScreenersStore[screenerId][sKey] = cb.checked;
                }
                if (cb.checked) catAchieved++;
            });
            totalAchieved += catAchieved;
            totalItems += cbs.length;

            const catStatus = getDomainStatusFromAchievedCount(catAchieved, cbs.length, screenerId);
            const scoreBadge = card.querySelector('.pediatrician-wellness-milestone-domain-score');
            if (scoreBadge) {
                scoreBadge.textContent = `${catAchieved}/${cbs.length} Achieved`;
            }
            const classBadge = card.querySelector('.pediatrician-wellness-milestone-domain-classification');
            if (classBadge) {
                classBadge.textContent = catStatus;
                classBadge.className = `pediatrician-wellness-milestone-domain-classification ${getDomainClassificationClass(catStatus)}`;
            }
        });

        const avgItemsPerCategory = Math.round(totalItems / categoryCards.length) || 9;
        const avgAchievedPerCategory = Math.round(totalAchieved / categoryCards.length);
        const targetStatus = totalItems === 15
            ? getDomainStatusFromAchievedCount(totalAchieved, 15, screenerId)
            : getDomainStatusFromAchievedCount(avgAchievedPerCategory, avgItemsPerCategory, screenerId);

        const overallBadge = modalContainer.querySelector('#modalScreenerOverallStatusBadge');
        if (overallBadge) {
            overallBadge.textContent = targetStatus;
            overallBadge.className = `pediatrician-wellness-milestone-domain-classification ${getDomainClassificationClass(targetStatus)}`;
        }

        const overallCountBadge = modalContainer.querySelector('#modalScreenerOverallCountBadge');
        if (overallCountBadge) {
            overallCountBadge.textContent = `${totalAchieved}/${totalItems} Total Achieved`;
        }

        const statusInput = form.elements.namedItem(cfg.statusField);
        if (statusInput) {
            statusInput.value = targetStatus;
        }

        const clinicalTable = getClinicalScreeningTable();
        if (clinicalTable) {
            clinicalTable.updateScreener(screenerId, targetStatus);
        }

        computeAndSyncOverallDevelopmentResult();
        updateInProgressButtons();
    }

    function renderModalClinicalScreenerChecklist(screenerId) {
        const modalContainer = document.getElementById('developmentalDomainModalChecklistContainer');
        const modalTitleEl = document.getElementById('developmentalDomainModalTitle');
        if (!modalContainer) return;

        activeModalScreenerId = screenerId || activeModalScreenerId;
        const cfg = CLINICAL_SCREENER_CONFIGS[activeModalScreenerId] || CLINICAL_SCREENER_CONFIGS.mchat;

        const birthDate = activeAppointmentRecord?.birth_date || '';
        const ageMonths = computeChildAgeInMonths(birthDate);

        const bracketKey = currentMilestoneBracket();

        const bracketData = PEDIATRIC_MILESTONE_DATASETS[bracketKey] || PEDIATRIC_MILESTONE_DATASETS['12m'];
        const screenerBracket = PEDIATRIC_CLINICAL_SCREENERS[bracketKey] || PEDIATRIC_CLINICAL_SCREENERS['12m'];

        if (modalTitleEl) {
            modalTitleEl.textContent = `${cfg.title} Evaluation`;
        }

        const form = document.getElementById('appointmentDrawerWellnessForm');
        const screenerScale = SCREENING_STATUS_SCALES[cfg.id] || SCREENING_STATUS_SCALES.domain;
        const defaultCenterStatus = screenerScale[3];
        const currentFormStatus = form?.elements.namedItem(cfg.statusField)?.value || defaultCenterStatus;

        modalContainer.replaceChildren();

        const ageText = ageMonths !== null ? formatAgeText(ageMonths) : 'Age unspecified';

        const headerBox = document.createElement('div');
        headerBox.className = 'pediatrician-wellness-milestone-header';
        headerBox.style.marginBottom = '14px';
        headerBox.style.paddingBottom = '10px';
        headerBox.style.borderBottom = '1px solid #e2e8f0';

        headerBox.innerHTML = `
            <div class="pediatrician-wellness-milestone-title-group">
                <i class="bi ${cfg.icon}" style="font-size:20px; color:#0284c7;"></i>
                <div>
                    <h6 style="margin:0; font-size:13px; font-weight:700; color:#0f172a;">${cfg.title}</h6>
                    <p class="pediatrician-wellness-milestone-subtitle" style="margin:2px 0 0; font-size:12px; color:#64748b;">
                        Patient Age: <span class="pediatrician-wellness-milestone-age-tag">${ageText}</span>
                        <span style="margin-left:6px; color:#94a3b8;">•</span>
                        <span style="margin-left:6px; font-weight:600; color:#0369a1;">Bracket: ${bracketData.label}</span>
                    </p>
                </div>
            </div>
            <div class="pediatrician-wellness-milestone-bracket-picker" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <label for="modalMilestoneBracketSelect" style="font-size:12px; font-weight:600; color:#475569;">Milestone Age Bracket:</label>
                <select id="modalMilestoneBracketSelect" class="pediatrician-wellness-select-sm" style="font-size:12px; padding:4px 8px; border-radius:6px; border:1px solid #cbd5e1;">
                    <option value="auto">Auto (Match ${ageText})</option>
                    <option value="2m">2 Months (0–3 mos)</option>
                    <option value="4m">4 Months (3–5 mos)</option>
                    <option value="6m">6 Months (5–7.5 mos)</option>
                    <option value="9m">9 Months (7.5–10.5 mos)</option>
                    <option value="12m">12 Months (10.5–15 mos)</option>
                    <option value="18m">18 Months (15–21 mos)</option>
                    <option value="24m">24 Months (21–30 mos)</option>
                    <option value="36m">36 Months (30–42 mos / 3 yrs)</option>
                    <option value="48m">48 Months (42–54 mos / 4 yrs)</option>
                    <option value="60m">60 Months (54–84 mos / 5 yrs)</option>
                </select>
            </div>
        `;

        modalContainer.append(headerBox);

        const bracketSelectEl = headerBox.querySelector('#modalMilestoneBracketSelect');
        if (bracketSelectEl) {
            const autoKey = autoMilestoneBracket();
            bracketSelectEl.value = bracketKey === autoKey && !manualMilestoneBracket ? 'auto' : bracketKey;
            bracketSelectEl.addEventListener('change', () => {
                manualMilestoneBracket = bracketSelectEl.value === 'auto' ? null : bracketSelectEl.value;
                renderModalClinicalScreenerChecklist(cfg.id);
            });
        }

        const sampleCategoryItems = screenerBracket[cfg.id]?.[cfg.categories[0].key]
            || (screenerBracket['12m'] && screenerBracket['12m'][cfg.id] && screenerBracket['12m'][cfg.id][cfg.categories[0].key])
            || [];
        const perCatCount = sampleCategoryItems.length || 9;

        const globalControlsBar = document.createElement('div');
        globalControlsBar.style.display = 'flex';
        globalControlsBar.style.alignItems = 'center';
        globalControlsBar.style.justifyContent = 'space-between';
        globalControlsBar.style.flexWrap = 'wrap';
        globalControlsBar.style.gap = '10px';
        globalControlsBar.style.marginBottom = '14px';
        globalControlsBar.style.padding = '10px 14px';
        globalControlsBar.style.background = '#f8fafc';
        globalControlsBar.style.border = '1px solid #e2e8f0';
        globalControlsBar.style.borderRadius = '8px';

        globalControlsBar.innerHTML = `
            <div class="pediatrician-milestone-quick-presets" style="margin:0; padding:0; border:none; background:transparent;">
                <span style="font-size:var(--fs-tiny); font-weight:700; color:#475569; margin-right:4px;">Quick Preset (All Categories):</span>
                <button type="button" class="milestone-quick-btn btn-expected" data-global-action="expected" title="Selects baseline and average age benchmarks across all categories">
                    <i class="bi bi-check2-circle"></i> Set Expected for Age (Center)
                </button>
                <button type="button" class="milestone-quick-btn" data-global-action="all" title="Selects all items across all categories">
                    <i class="bi bi-check-all"></i> Check All (${perCatCount}/${perCatCount})
                </button>
                <button type="button" class="milestone-quick-btn" data-global-action="clear" title="Unchecks all items">
                    <i class="bi bi-x-circle"></i> Clear All
                </button>
            </div>
            <div class="pediatrician-wellness-milestone-domain-badges" style="display:flex; align-items:center; gap:8px;">
                <span id="modalScreenerOverallCountBadge" class="pediatrician-wellness-milestone-domain-score">0/0 Total Achieved</span>
                <span id="modalScreenerOverallStatusBadge" class="pediatrician-wellness-milestone-domain-classification ${getDomainClassificationClass(currentFormStatus)}">${currentFormStatus}</span>
            </div>
        `;

        modalContainer.append(globalControlsBar);

        const categoriesGrid = document.createElement('div');
        categoriesGrid.style.display = 'flex';
        categoriesGrid.style.flexDirection = 'column';
        categoriesGrid.style.gap = '14px';

        let grandTotalAchieved = 0;
        let grandTotalItems = 0;

        cfg.categories.forEach((cat) => {
            const items = (screenerBracket[cfg.id] && screenerBracket[cfg.id][cat.key])
                || (screenerBracket['12m'] && screenerBracket['12m'][cfg.id] && screenerBracket['12m'][cfg.id][cat.key])
                || [];
            const catLen = items.length;
            const catExpectedIdx = catLen === 5 ? 2 : (catLen === 7 ? 3 : 4);

            const card = document.createElement('div');
            card.className = 'pediatrician-wellness-milestone-domain-card';
            card.dataset.screenerId = cfg.id;
            card.dataset.categoryKey = cat.key;
            card.style.border = '1px solid #e2e8f0';
            card.style.borderRadius = '10px';
            card.style.background = '#ffffff';
            card.style.padding = '14px 16px';
            card.style.boxShadow = '0 1px 3px rgba(0,0,0,0.02)';

            let catAchieved = 0;
            const rowsHtml = items.map((itemText, idx) => {
                const itemKey = `${bracketKey}_${cfg.id}_${cat.key}_${idx}`;
                let isChecked = activeScreenersStore[cfg.id]?.[itemKey] === true;
                if (activeScreenersStore[cfg.id]?.[itemKey] === undefined && (currentFormStatus === defaultCenterStatus || currentFormStatus === 'Average / Expected for Age') && idx >= catExpectedIdx) {
                    isChecked = true;
                    activeScreenersStore[cfg.id][itemKey] = true;
                }
                if (isChecked) {
                    catAchieved++;
                    grandTotalAchieved++;
                }
                grandTotalItems++;

                let pillHtml = '';
                if (catLen === 5) {
                    if (idx === 0) {
                        pillHtml = '<span class="milestone-tier-pill tier-adv">Adv +2</span>';
                    } else if (idx === 1) {
                        pillHtml = '<span class="milestone-tier-pill tier-emg">Emg +1</span>';
                    } else if (idx === 2) {
                        pillHtml = '<span class="milestone-tier-pill tier-avg">Avg Benchmark</span>';
                    } else if (idx === 3) {
                        pillHtml = '<span class="milestone-tier-pill tier-base">Base -1</span>';
                    } else {
                        pillHtml = '<span class="milestone-tier-pill tier-redflag">Deficit -2</span>';
                    }
                } else if (catLen === 7) {
                    if (idx === 0) {
                        pillHtml = '<span class="milestone-tier-pill tier-adv">Adv +3</span>';
                    } else if (idx === 1) {
                        pillHtml = '<span class="milestone-tier-pill tier-adv">Adv +2</span>';
                    } else if (idx === 2) {
                        pillHtml = '<span class="milestone-tier-pill tier-emg">Emg +1</span>';
                    } else if (idx === 3) {
                        pillHtml = '<span class="milestone-tier-pill tier-avg">Avg Benchmark</span>';
                    } else if (idx === 4) {
                        pillHtml = '<span class="milestone-tier-pill tier-base">Base -1</span>';
                    } else if (idx === 5) {
                        pillHtml = '<span class="milestone-tier-pill tier-base">Deficit -2</span>';
                    } else {
                        pillHtml = '<span class="milestone-tier-pill tier-redflag">Deficit -3</span>';
                    }
                } else {
                    if (idx === 0 || idx === 1) {
                        pillHtml = '<span class="milestone-tier-pill tier-adv">Adv +3</span>';
                    } else if (idx === 2 || idx === 3) {
                        pillHtml = '<span class="milestone-tier-pill tier-emg">Emg +2</span>';
                    } else if (idx === 4 || idx === 5) {
                        pillHtml = '<span class="milestone-tier-pill tier-avg">Avg Benchmark</span>';
                    } else if (idx === 6 || idx === 7) {
                        pillHtml = '<span class="milestone-tier-pill tier-base">Base -2</span>';
                    } else {
                        pillHtml = '<span class="milestone-tier-pill tier-redflag">Deficit -3</span>';
                    }
                }

                return `
                    <label class="pediatrician-wellness-milestone-item-row${isChecked ? ' is-achieved' : ''}" data-item-idx="${idx}">
                        <input type="checkbox" class="pediatrician-wellness-milestone-checkbox pediatrician-wellness-screener-checkbox" data-screener-type="${cfg.id}" data-screener-key="${itemKey}" data-category="${cat.key}" data-item-idx="${idx}" data-cat-len="${catLen}" value="${itemText}" ${isChecked ? 'checked' : ''}>
                        ${pillHtml}
                        <span class="pediatrician-wellness-milestone-item-text">${itemText}</span>
                    </label>
                `;
            }).join('');

            const catStatus = getDomainStatusFromAchievedCount(catAchieved, items.length, cfg.id);

            card.innerHTML = `
                <div class="pediatrician-wellness-milestone-domain-header" style="margin-bottom: 8px; padding-bottom: 8px;">
                    <h6 style="font-size: 14px;"><i class="bi ${cat.icon}"></i> ${cat.title}</h6>
                    <div class="pediatrician-wellness-milestone-domain-badges">
                        <span class="pediatrician-wellness-milestone-domain-score">${catAchieved}/${items.length} Achieved</span>
                        <span class="pediatrician-wellness-milestone-domain-classification ${getDomainClassificationClass(catStatus)}">${catStatus}</span>
                    </div>
                </div>
                <div class="pediatrician-wellness-milestone-item-list">
                    ${rowsHtml}
                </div>
            `;

            categoriesGrid.append(card);
        });

        modalContainer.append(categoriesGrid);

        const footerNote = document.createElement('div');
        footerNote.className = 'pediatrician-wellness-milestone-footer';
        footerNote.style.marginTop = '14px';
        footerNote.style.paddingTop = '10px';
        footerNote.innerHTML = `
            <span class="pediatrician-wellness-milestone-summary-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i> Items in each category are graded from <strong>Positive / Advanced (Top)</strong> through <strong>Average Benchmark (Center)</strong> down to <strong>Negative / Deficit (Bottom)</strong>.
            </span>
        `;
        modalContainer.append(footerNote);

        const overallCountBadge = globalControlsBar.querySelector('#modalScreenerOverallCountBadge');
        if (overallCountBadge) {
            overallCountBadge.textContent = `${grandTotalAchieved}/${grandTotalItems} Total Achieved`;
        }

        globalControlsBar.querySelectorAll('[data-global-action]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.dataset.globalAction;
                const allCbs = categoriesGrid.querySelectorAll('.pediatrician-wellness-screener-checkbox');
                allCbs.forEach((cb) => {
                    const idx = parseInt(cb.dataset.itemIdx, 10);
                    const cLen = parseInt(cb.dataset.catLen || String(perCatCount), 10);
                    const expStart = cLen === 5 ? 2 : (cLen === 7 ? 3 : 4);
                    if (action === 'expected') {
                        cb.checked = idx >= expStart;
                    } else if (action === 'all') {
                        cb.checked = true;
                    } else if (action === 'clear') {
                        cb.checked = false;
                    }
                    const row = cb.closest('.pediatrician-wellness-milestone-item-row');
                    if (row) {
                        row.classList.toggle('is-achieved', cb.checked);
                    }
                });
                syncClinicalScreenerStatus(cfg.id);
            });
        });

        categoriesGrid.querySelectorAll('.pediatrician-wellness-screener-checkbox').forEach((cb) => {
            cb.addEventListener('change', (e) => {
                const row = e.target.closest('.pediatrician-wellness-milestone-item-row');
                if (row) {
                    row.classList.toggle('is-achieved', e.target.checked);
                }
                syncClinicalScreenerStatus(cfg.id);
            });
        });
    }

    function openClinicalScreenerModal(screenerId) {
        // Prevent opening modal when queue status is Done (read-only mode)
        if (activeAppointmentRecord && String(activeAppointmentRecord.queue_status || '') === 'Done') {
            return;
        }
        renderModalClinicalScreenerChecklist(screenerId);
        if (typeof window.openModal === 'function') {
            window.openModal('developmentalDomainModal', { view: 'screener', screenerId });
        }
    }

    window.openClinicalScreenerModal = openClinicalScreenerModal;

    function getDoseReference() {
        const rx = window.RxControl;
        const record = activeAppointmentRecord || {};
        const ageMonths = rx ? rx.ageInMonths(record.birth_date, record.appointment_date) : null;
        const weight = (ageMonths !== null && rx) ? rx.doseWeight(record.sex, ageMonths) : null;
        return {
            kg: weight ? weight.kg : 0,
            ageText: ageMonths !== null ? rx.formatAge(ageMonths) : 'Age unavailable',
            source: weight ? weight.source : 'Patient age unavailable, so no reference weight is set.'
        };
    }

    function getDoseWeight() {
        return getDoseReference().kg;
    }

    function updateActiveWeightDisplay() {
        const ref = getDoseReference();
        const ageEl = document.getElementById('wellness_rx_active_age_display');
        const displayEl = document.getElementById('wellness_rx_active_weight_display');
        if (ageEl) ageEl.textContent = ref.ageText;
        if (displayEl) {
            displayEl.textContent = ref.kg > 0 ? `${ref.kg.toFixed(3)} kg` : '— kg';
            displayEl.title = ref.source;
        }
    }

    let onRxTableChange = () => {};

    const rxDraftKey = () => `rxdraft_${activeAppointmentRecord?.appointment_id || 'none'}`;

    let rxDraftTimer = null;

    function saveRxRows() {
        if (!activeAppointmentRecord) return;
        const rows = getRxTable()?.getRows();
        if (!rows) return;
        window.PageStateManager?.set('consultation', rxDraftKey(), rows);
    }

    function scheduleRxRowsSave() {
        clearTimeout(rxDraftTimer);
        rxDraftTimer = setTimeout(saveRxRows, 200);
    }

    function readRxRows() {
        if (!activeAppointmentRecord) return [];
        const rows = window.PageStateManager?.get('consultation', rxDraftKey(), []);
        return Array.isArray(rows) ? rows.filter((row) => row && typeof row === 'object') : [];
    }

    function clearRxRows() {
        clearTimeout(rxDraftTimer);
        window.PageStateManager?.remove('consultation', rxDraftKey());
    }

    function getRxTable() {
        const container = document.getElementById('wellnessPrescriptionRows');
        if (!container) return null;
        return window.RxTable?.mount(container, {
            getWeight: () => getDoseWeight(),
            onChange: () => {
                updatePrescriptionCountBadge();
                scheduleRxRowsSave();
                onRxTableChange();
            }
        }) || null;
    }

    function updatePrescriptionCountBadge() {
        const count = getRxTable()?.count() || 0;
        const badge = document.getElementById('wellness_rx_count_badge');
        if (badge) badge.textContent = count;
    }

    window.updatePrescriptionCountBadge = updatePrescriptionCountBadge;

    function populateWellnessPrescriptions(encounter) {
        const table = getRxTable();
        if (!table) return;

        let rxs = encounter.prescriptions || [];
        if (rxs.length === 0) rxs = readRxRows();
        else clearRxRows();
        table.setData(rxs);

        const toggle = document.getElementById('wellness_has_prescriptions');
        const fields = document.getElementById('wellnessPrescriptionFields');
        if (toggle) toggle.checked = rxs.length > 0;
        if (fields) fields.hidden = rxs.length === 0;
        if (rxs.length > 0) {
            try {
                table.refreshLayout();
            } catch (e) {
                console.warn('Failed to refresh Rx table layout:', e);
            }
        }

        updateActiveWeightDisplay();
        updatePrescriptionCountBadge();
    }

    let onImmunizationTableChange = () => {};

    const immunizationDraftKey = () => `immdraft_${activeAppointmentRecord?.appointment_id || 'none'}`;

    let immunizationDraftTimer = null;

    function saveImmunizationRows() {
        if (!activeAppointmentRecord) return;
        const rows = getImmunizationTable()?.getRows();
        if (!rows) return;
        window.PageStateManager?.set('consultation', immunizationDraftKey(), rows);
    }

    function scheduleImmunizationRowsSave() {
        clearTimeout(immunizationDraftTimer);
        immunizationDraftTimer = setTimeout(saveImmunizationRows, 200);
    }

    function readImmunizationRows() {
        if (!activeAppointmentRecord) return [];
        const rows = window.PageStateManager?.get('consultation', immunizationDraftKey(), []);
        return Array.isArray(rows) ? rows.filter((row) => row && typeof row === 'object') : [];
    }

    function clearImmunizationRows() {
        clearTimeout(immunizationDraftTimer);
        window.PageStateManager?.remove('consultation', immunizationDraftKey());
    }

    let onVitalSignsTableChange = () => {};

    function getVitalSignsTable() {
        const container = document.getElementById('wellnessVitalSignsRows');
        if (!container) return null;
        return window.VitalSignsTable?.mount(container, {
            onChange: () => {
                const values = window.VitalSignsTable?.getInstance(container)?.getValues() || {};
                const form = document.getElementById('appointmentDrawerWellnessForm');
                if (form) {
                    Object.entries(values).forEach(([name, val]) => {
                        const input = form.elements.namedItem(name);
                        if (!input) return;
                        const changed = input.value !== val;
                        input.value = val;
                        if (changed && (name === 'vt_weight_kg' || name === 'vt_height_cm')) {
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                }
                onVitalSignsTableChange();
            }
        }) || null;
    }

    function populateWellnessVitalSigns(encounter) {
        const table = getVitalSignsTable();
        if (!table) return;
        const vt = encounter.vital_signs || {};
        table.setValues({
            vt_weight_kg: vt.weight_kg ?? '',
            vt_height_cm: vt.height_cm ?? '',
            vt_head_circumference_cm: vt.head_circumference_cm ?? '',
            vt_temperature_c: vt.temperature_c ?? '',
            vt_pulse_rate_bpm: vt.pulse_rate_bpm ?? '',
            vt_respiratory_rate_per_min: vt.respiratory_rate_per_min ?? '',
            vt_systolic_bp_mmhg: vt.systolic_bp_mmhg ?? '',
            vt_diastolic_bp_mmhg: vt.diastolic_bp_mmhg ?? '',
            vt_oxygen_saturation_pct: vt.oxygen_saturation_pct ?? ''
        });
    }

    let onEncounterHistoryTableChange = () => {};

    function getEncounterHistoryTable() {
        const container = document.getElementById('wellnessEncounterHistoryRows');
        if (!container) return null;
        return window.EncounterHistoryTable?.mount(container, {
            onChange: () => {
                const values = window.EncounterHistoryTable?.getInstance(container)?.getValues() || {};
                const form = document.getElementById('appointmentDrawerWellnessForm');
                if (form) {
                    Object.entries(values).forEach(([name, val]) => {
                        const input = form.elements.namedItem(name);
                        if (input) input.value = val;
                    });
                }
                onEncounterHistoryTableChange();
            }
        }) || null;
    }

    function populateWellnessEncounterDetails(encounter) {
        const table = getEncounterHistoryTable();
        if (!table) return;
        table.setValues({
            milestone_stage: encounter.milestone_stage || '',
            feeding_modality: encounter.feeding_modality || '',
            feeding_details: encounter.feeding_details || '',
            sleep_pattern: encounter.sleep_pattern || '',
            elimination_pattern: encounter.elimination_pattern || '',
            next_visit_target_date: encounter.next_visit_target_date || ''
        });
    }

    let onPhysicalExamTableChange = () => {};

    function getPhysicalExamTable() {
        const container = document.getElementById('wellnessPhysicalExamRows');
        if (!container) return null;
        return window.PhysicalExamTable?.mount(container, {
            onChange: () => {
                const values = window.PhysicalExamTable?.getInstance(container)?.getValues() || {};
                const form = document.getElementById('appointmentDrawerWellnessForm');
                if (form) {
                    Object.entries(values).forEach(([name, val]) => {
                        const input = form.elements.namedItem(name);
                        if (input) input.value = val;
                    });
                }
                onPhysicalExamTableChange();
            }
        }) || null;
    }

    function populateWellnessPhysicalExam(encounter) {
        const table = getPhysicalExamTable();
        if (!table) return;
        const pe = encounter.physical_exam || {};
        table.setValues({
            pe_general_appearance: pe.general_appearance || '',
            pe_head_fontanelles: pe.head_fontanelles || '',
            pe_eyes_red_reflex: pe.eyes_red_reflex || '',
            pe_ears_nose_throat: pe.ears_nose_throat || '',
            pe_teeth_and_gums: pe.teeth_and_gums || '',
            pe_cardiovascular: pe.cardiovascular || '',
            pe_respiratory_lungs: pe.respiratory_lungs || '',
            pe_abdomen_and_umbilicus: pe.abdomen_and_umbilicus || '',
            pe_genitourinary: pe.genitourinary || '',
            pe_musculoskeletal_hips: pe.musculoskeletal_hips || '',
            pe_spine_and_back: pe.spine_and_back || '',
            pe_skin_and_integument: pe.skin_and_integument || '',
            pe_neurological_reflexes: pe.neurological_reflexes || ''
        });
    }

    let onDevelopmentalDomainTableChange = () => {};

    function getDevelopmentalDomainTable() {
        const container = document.getElementById('wellnessDevelopmentalDomainRows');
        if (!container) return null;
        return window.DevelopmentalDomainTable?.mount(container, {
            onChange: () => {
                const values = window.DevelopmentalDomainTable?.getInstance(container)?.getValues() || {};
                const form = document.getElementById('appointmentDrawerWellnessForm');
                if (form) {
                    Object.entries(values).forEach(([name, val]) => {
                        const input = form.elements.namedItem(name);
                        if (input) input.value = val;
                    });
                }
                computeAndSyncOverallDevelopmentResult();
                onDevelopmentalDomainTableChange();
            }
        }) || null;
    }

    function populateWellnessDevelopmentalDomains(encounter) {
        const table = getDevelopmentalDomainTable();
        if (!table) return;
        const sc = encounter.screenings || {};
        table.setValues({
            sc_gross_motor_status: sc.gross_motor_status || '',
            sc_gross_motor_notes: sc.gross_motor_notes || '',
            sc_fine_motor_status: sc.fine_motor_status || '',
            sc_fine_motor_notes: sc.fine_motor_notes || '',
            sc_language_status: sc.language_status || '',
            sc_language_notes: sc.language_notes || '',
            sc_social_emotional_status: sc.social_emotional_status || '',
            sc_social_emotional_notes: sc.social_emotional_notes || ''
        });
        computeAndSyncOverallDevelopmentResult();
    }

    let onClinicalScreeningTableChange = () => {};

    function getClinicalScreeningTable() {
        const container = document.getElementById('wellnessClinicalScreeningRows');
        if (!container) return null;
        return window.ClinicalScreeningTable?.mount(container, {
            onChange: () => {
                const values = window.ClinicalScreeningTable?.getInstance(container)?.getValues() || {};
                const form = document.getElementById('appointmentDrawerWellnessForm');
                if (form) {
                    Object.entries(values).forEach(([name, val]) => {
                        const input = form.elements.namedItem(name);
                        if (input) input.value = val;
                    });
                }
                computeAndSyncOverallDevelopmentResult();
                onClinicalScreeningTableChange();
            }
        }) || null;
    }

    function populateWellnessClinicalScreenings(encounter) {
        const table = getClinicalScreeningTable();
        if (!table) return;
        const sc = encounter.screenings || {};
        table.setValues({
            sc_mchat_autism_result: sc.mchat_autism_result || '',
            sc_vision_screening_result: sc.vision_screening_result || '',
            sc_hearing_screening_result: sc.hearing_screening_result || '',
            sc_anemia_risk_level: sc.anemia_risk_level || '',
            sc_lead_risk_level: sc.lead_risk_level || ''
        });
        computeAndSyncOverallDevelopmentResult();
    }

    function getImmunizationTable() {
        const container = document.getElementById('wellnessImmunizationRows');
        if (!container) return null;
        return window.ImmunizationTable?.mount(container, {
            onChange: () => {
                updateImmunizationCountBadge();
                scheduleImmunizationRowsSave();
                onImmunizationTableChange();
            }
        }) || null;
    }

    function updateImmunizationCountBadge() {
        const count = getImmunizationTable()?.count() || 0;
    }

    window.updateImmunizationCountBadge = updateImmunizationCountBadge;

    function populateWellnessImmunizations(encounter) {
        const table = getImmunizationTable();
        if (!table) return;

        let imms = encounter.immunizations || [];
        if (imms.length === 0 && encounter.immunization && encounter.immunization.vaccine_name) {
            imms = [encounter.immunization];
        }
        if (imms.length === 0) imms = readImmunizationRows();
        else clearImmunizationRows();

        table.setData(imms);

        const toggle = document.getElementById('wellness_has_immunization');
        const fields = document.getElementById('wellnessImmunizationFields');
        if (toggle) toggle.checked = imms.length > 0;
        if (fields) fields.hidden = imms.length === 0;
        if (imms.length > 0) {
            try {
                table.refreshLayout();
            } catch (e) {
                console.warn('Failed to refresh Immunization table layout:', e);
            }
        }

        updateImmunizationCountBadge();
    }

    // Tabulator paints its own cells, so restoring the hidden fields a table mirrors into leaves the
    // panel showing the saved record. Re-read each mounted table from those fields, then refresh the
    // displays that the vitals inputs would have driven had the user typed them.
    function resyncWellnessTables() {
        const form = document.getElementById('appointmentDrawerWellnessForm');
        if (!form) return;

        let painted = false;
        [
            [window.VitalSignsTable, 'wellnessVitalSignsRows'],
            [window.PhysicalExamTable, 'wellnessPhysicalExamRows'],
            [window.DevelopmentalDomainTable, 'wellnessDevelopmentalDomainRows'],
            [window.ClinicalScreeningTable, 'wellnessClinicalScreeningRows'],
            [window.EncounterHistoryTable, 'wellnessEncounterHistoryRows']
        ].forEach(([module, containerId]) => {
            const instance = module?.getInstance?.(document.getElementById(containerId));
            if (!instance) return;
            painted = true;
            const draft = instance.getValues();
            Object.keys(draft).forEach((name) => {
                draft[name] = form.elements.namedItem(name)?.value ?? '';
            });
            instance.setValues(draft);
        });
        if (!painted) return;

        updateActiveWeightDisplay();
        window.RxTable?.getInstance(document.getElementById('wellnessPrescriptionRows'))?.recalcAll();
        renderWhoGrowthChart('form', currentGrowthMetricForm, currentEncounterData || {});
    }

    let currentEncounterData = null;
    let currentGrowthMetricDisp = 'weight';
    let currentGrowthMetricForm = 'weight';
    let dispGrowthChartInstance = null;
    let formGrowthChartInstance = null;

    const WHO_GROWTH_STANDARDS = {
        months: [0, 1, 2, 3, 4, 6, 8, 10, 12, 18, 24, 30, 36, 42, 48, 54, 60],
        boys: {
            weight: {
                p3:  [2.5, 3.4, 4.3, 5.0, 5.6, 6.4, 7.0, 7.5, 7.8, 8.8,  9.7, 10.5, 11.3, 12.0, 12.7, 13.4, 14.1],
                p15: [2.9, 3.9, 4.9, 5.7, 6.3, 7.2, 7.9, 8.4, 8.8, 9.9, 10.9, 11.8, 12.7, 13.5, 14.3, 15.1, 15.9],
                p50: [3.3, 4.5, 5.6, 6.4, 7.0, 7.9, 8.6, 9.2, 9.6, 10.9, 12.2, 13.3, 14.3, 15.3, 16.3, 17.3, 18.3],
                p85: [3.9, 5.1, 6.3, 7.2, 7.9, 8.8, 9.6, 10.2, 10.8, 12.2, 13.7, 15.0, 16.2, 17.4, 18.6, 19.8, 21.0],
                p97: [4.3, 5.7, 7.0, 7.9, 8.7, 9.7, 10.5, 11.2, 11.8, 13.3, 15.0, 16.5, 17.9, 19.3, 20.7, 22.0, 23.4]
            },
            height: {
                p3:  [46.3, 51.1, 54.7, 57.6, 60.0, 63.6, 66.5, 69.0, 71.3, 76.9,  81.7,  86.0,  89.8,  93.4,  96.7,  99.9, 102.9],
                p15: [47.9, 52.8, 56.4, 59.4, 61.8, 65.5, 68.5, 71.0, 73.4, 79.2,  84.1,  88.5,  92.4,  96.1,  99.6, 102.8, 105.9],
                p50: [49.9, 54.7, 58.4, 61.4, 63.9, 67.6, 70.6, 73.3, 75.7, 82.3,  87.8,  92.4,  96.5, 100.4, 103.9, 107.2, 110.3],
                p85: [51.8, 56.7, 60.5, 63.5, 66.0, 69.8, 72.8, 75.6, 78.1, 85.0,  90.9,  95.7,  99.9, 103.9, 107.5, 110.9, 114.1],
                p97: [53.4, 58.4, 62.2, 65.3, 67.8, 71.6, 74.7, 77.5, 80.2, 87.2,  93.2,  98.1, 102.5, 106.6, 110.3, 113.8, 117.1]
            },
            hc: {
                p3:  [32.1, 35.1, 37.0, 38.3, 39.4, 41.0, 42.2, 43.1, 43.8, 45.4,  46.4,  47.2,  47.8,  48.3,  48.8,  49.2,  49.5],
                p15: [33.1, 36.1, 38.0, 39.4, 40.5, 42.1, 43.3, 44.2, 44.9, 46.5,  47.5,  48.3,  49.0,  49.5,  50.0,  50.4,  50.8],
                p50: [34.5, 37.3, 39.1, 40.5, 41.6, 43.3, 44.5, 45.4, 46.1, 47.8,  48.8,  49.6,  50.3,  50.8,  51.3,  51.7,  52.1],
                p85: [35.8, 38.6, 40.4, 41.8, 42.9, 44.6, 45.8, 46.7, 47.4, 49.1,  50.2,  51.0,  51.7,  52.2,  52.7,  53.2,  53.5],
                p97: [36.9, 39.6, 41.5, 42.9, 44.0, 45.7, 46.9, 47.8, 48.6, 50.3,  51.4,  52.2,  52.9,  53.4,  53.9,  54.4,  54.8]
            }
        },
        girls: {
            weight: {
                p3:  [2.4, 3.2, 3.9, 4.5, 5.0, 5.7, 6.3, 6.7, 7.0, 8.1,  9.0,  9.8, 10.6, 11.3, 12.0, 12.7, 13.4],
                p15: [2.8, 3.6, 4.5, 5.2, 5.7, 6.5, 7.1, 7.6, 8.0, 9.1, 10.1, 11.0, 11.9, 12.7, 13.5, 14.3, 15.1],
                p50: [3.2, 4.2, 5.1, 5.8, 6.4, 7.3, 7.9, 8.5, 8.9, 10.2, 11.5, 12.6, 13.6, 14.6, 15.6, 16.6, 17.6],
                p85: [3.7, 4.8, 5.8, 6.6, 7.3, 8.2, 9.0, 9.6, 10.2, 11.6, 13.1, 14.4, 15.6, 16.8, 18.0, 19.2, 20.4],
                p97: [4.2, 5.4, 6.5, 7.5, 8.2, 9.3, 10.2, 10.9, 11.5, 13.0, 14.8, 16.3, 17.7, 19.1, 20.5, 21.9, 23.3]
            },
            height: {
                p3:  [45.4, 49.8, 53.0, 55.6, 57.8, 61.2, 64.0, 66.4, 68.6, 74.0,  79.3,  84.0,  88.0,  91.7,  95.2,  98.4, 101.4],
                p15: [47.1, 51.5, 54.8, 57.5, 59.8, 63.3, 66.2, 68.6, 70.8, 76.5,  81.9,  86.6,  90.8,  94.6,  98.1, 101.4, 104.5],
                p50: [49.1, 53.7, 57.1, 59.8, 62.1, 65.7, 68.7, 71.2, 73.5, 79.5,  85.2,  90.0,  94.3,  98.2, 101.8, 105.1, 108.3],
                p85: [51.2, 55.8, 59.4, 62.1, 64.5, 68.2, 71.3, 73.9, 76.3, 82.5,  88.6,  93.5,  97.9, 101.9, 105.6, 109.0, 112.2],
                p97: [52.9, 57.6, 61.1, 63.9, 66.3, 70.1, 73.2, 75.9, 78.4, 84.8,  91.1,  96.0, 100.5, 104.7, 108.4, 111.9, 115.1]
            },
            hc: {
                p3:  [31.5, 34.2, 35.8, 37.1, 38.1, 39.7, 40.9, 41.8, 42.5, 44.1,  45.1,  45.9,  46.6,  47.1,  47.6,  48.0,  48.4],
                p15: [32.5, 35.2, 36.9, 38.2, 39.2, 40.8, 42.0, 42.9, 43.6, 45.2,  46.2,  47.0,  47.7,  48.3,  48.8,  49.2,  49.6],
                p50: [33.9, 36.5, 38.3, 39.5, 40.6, 42.2, 43.4, 44.3, 45.0, 46.6,  47.6,  48.4,  49.1,  49.7,  50.2,  50.6,  51.0],
                p85: [35.3, 37.8, 39.6, 40.9, 41.9, 43.6, 44.8, 45.7, 46.4, 48.0,  49.1,  49.9,  50.6,  51.1,  51.6,  52.1,  52.4],
                p97: [36.2, 38.9, 40.7, 42.0, 43.0, 44.7, 45.9, 46.8, 47.6, 49.2,  50.3,  51.1,  51.8,  52.3,  52.8,  53.2,  53.6]
            }
        }
    };

    const WHO_SCHOOL_AGE_REFERENCE = window.PEDIA_WHO_GROWTH_REFERENCE_5_12;

    function getWhoSchoolAgeLms(sex, metric, ageMonths) {
        const sexKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        const rows = WHO_SCHOOL_AGE_REFERENCE?.[sexKey]?.[metric];
        if (!rows || ageMonths < WHO_SCHOOL_AGE_REFERENCE.startMonth || ageMonths > WHO_SCHOOL_AGE_REFERENCE.endMonth) return null;

        const lowerIndex = Math.max(0, Math.floor(ageMonths - WHO_SCHOOL_AGE_REFERENCE.startMonth));
        const upperIndex = Math.min(lowerIndex + 1, rows.length - 1);
        const fraction = ageMonths - rows[lowerIndex][0];
        return [1, 2, 3].map((column) => rows[lowerIndex][column] + (rows[upperIndex][column] - rows[lowerIndex][column]) * fraction);
    }

    function whoLmsValue(lms, zScore) {
        const [lambda, median, coefficient] = lms;
        if (Math.abs(lambda) < 0.000001) return median * Math.exp(coefficient * zScore);
        return median * Math.pow(1 + lambda * coefficient * zScore, 1 / lambda);
    }

    function computePredicted12YearValue(sex, metric, zScoreNum) {
        const sexKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        if (!WHO_SCHOOL_AGE_REFERENCE?.[sexKey]) return '—';

        const heightRows = WHO_SCHOOL_AGE_REFERENCE[sexKey].height || [];
        const bmiRows = WHO_SCHOOL_AGE_REFERENCE[sexKey].bmi || [];
        const hRow144 = heightRows.find((r) => r[0] === 144);
        const bmiRow144 = bmiRows.find((r) => r[0] === 144);
        if (!hRow144) return '—';

        const z = Number.isFinite(zScoreNum) ? Math.max(-3, Math.min(3, zScoreNum)) : 0;
        const predHeightCm = whoLmsValue(hRow144.slice(1), z);

        if (metric === 'height') {
            return `${predHeightCm.toFixed(1)} cm`;
        }

        if (metric === 'weight') {
            if (!bmiRow144) return '—';
            const predBmi = whoLmsValue(bmiRow144.slice(1), z);
            const heightM = predHeightCm / 100;
            const predWeightKg = predBmi * (heightM * heightM);
            return `${predWeightKg.toFixed(1)} kg`;
        }

        return '—';
    }

    function computeWhoSchoolAgeStats(sex, metric, ageMonths, value) {
        if (!Number.isFinite(value) || value <= 0) return { zScore: '—', rawZ: 0, interpretation: 'Not available' };
        const lms = getWhoSchoolAgeLms(sex, metric, ageMonths);
        if (!lms) return { zScore: '—', rawZ: 0, interpretation: 'Not available' };

        const [lambda, median, coefficient] = lms;
        const zScore = Math.abs(lambda) < 0.000001
            ? Math.log(value / median) / coefficient
            : (Math.pow(value / median, lambda) - 1) / (lambda * coefficient);
        if (!Number.isFinite(zScore)) return { zScore: '—', rawZ: 0, interpretation: 'Not available' };

        let interpretation = 'Within expected range';
        if (metric === 'bmi') {
            if (zScore < -3) interpretation = 'Severe thinness';
            else if (zScore < -2) interpretation = 'Thinness';
            else if (zScore <= 1) interpretation = 'Within expected range';
            else if (zScore <= 2) interpretation = 'Overweight';
            else if (zScore <= 3) interpretation = 'Obesity';
            else interpretation = 'Severe obesity';
        } else if (zScore < -3) {
            interpretation = 'Severe short stature';
        } else if (zScore < -2) {
            interpretation = 'Short stature';
        } else if (zScore > 2) {
            interpretation = 'Above expected range';
        }

        return { zScore: `${zScore >= 0 ? '+' : ''}${zScore.toFixed(2)}`, rawZ: zScore, interpretation };
    }

    function getGrowthMetricValue(metric, measurements) {
        if (metric === 'bmi') {
            const weightKg = parseFloat(measurements.weight_kg);
            const heightCm = parseFloat(measurements.height_cm);
            if (!Number.isFinite(weightKg) || !Number.isFinite(heightCm) || weightKg <= 0 || heightCm <= 0) return null;
            return weightKg / ((heightCm / 100) ** 2);
        }
        const field = metric === 'weight' ? 'weight_kg' : 'height_cm';
        const value = parseFloat(measurements[field]);
        return Number.isFinite(value) && value > 0 ? value : null;
    }

    function computeWhoGrowthStats(sex, metric, ageMonths, val) {
        if (val === null || val === undefined || isNaN(val) || val <= 0) {
            return { percentile: '—', zScore: '—', rawZ: 0, interp: '' };
        }
        const sKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        const std = WHO_GROWTH_STANDARDS[sKey]?.[metric];
        if (!std) return { percentile: '—', zScore: '—', rawZ: 0, interp: '' };
        if (!Number.isFinite(ageMonths) || ageMonths < 0 || ageMonths > 60) {
            return { percentile: 'Not available', zScore: 'Not available', rawZ: 0, interp: '' };
        }

        const monthsArr = WHO_GROWTH_STANDARDS.months;
        const clampedAge = ageMonths;

        let idx = 0;
        while (idx < monthsArr.length - 1 && monthsArr[idx + 1] < clampedAge) {
            idx++;
        }
        const m0 = monthsArr[idx];
        const m1 = monthsArr[Math.min(idx + 1, monthsArr.length - 1)];
        const fraction = m1 > m0 ? (clampedAge - m0) / (m1 - m0) : 0;

        const lerp = (arr) => arr[idx] + (arr[Math.min(idx + 1, arr.length - 1)] - arr[idx]) * fraction;
        const p3 = lerp(std.p3);
        const p15 = lerp(std.p15);
        const p50 = lerp(std.p50);
        const p85 = lerp(std.p85);
        const p97 = lerp(std.p97);

        const stdDev = (p97 - p3) / 3.76 || 1;
        const z = (val - p50) / stdDev;
        const zFormatted = (z >= 0 ? '+' : '') + z.toFixed(2);

        let percentileStr = '';
        let interp = '';
        if (val < p3) {
            percentileStr = '< 3rd %ile';
            interp = metric === 'weight' ? 'Extremely Underweight' : 'Very Short';
        } else if (val < p15) {
            percentileStr = '3rd - 15th %ile';
            interp = metric === 'weight' ? 'Underweight' : 'Short';
        } else if (val <= p85) {
            percentileStr = '15th - 85th %ile (Healthy)';
            interp = 'Normal (Healthy)';
        } else if (val <= p97) {
            percentileStr = '85th - 97th %ile';
            interp = metric === 'weight' ? 'Overweight' : 'Above Average';
        } else {
            percentileStr = '> 97th %ile';
            interp = metric === 'weight' ? 'Obese' : 'Tall';
        }

        return {
            percentile: percentileStr,
            zScore: zFormatted,
            rawZ: z,
            interp
        };
    }

    function renderWhoGrowthChart(targetMode = 'disp', metricType = 'weight', encounter = {}) {
        const isDisp = targetMode === 'disp';
        const canvasId = isDisp ? 'dispWhoGrowthCanvas' : 'formWhoGrowthCanvas';
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        if (typeof window.Chart === 'undefined') {
            console.warn('Chart.js library is not loaded. Cannot render growth chart.');
            return;
        }

        const sex = activeAppointmentRecord?.sex || 'Male';
        const birthDate = activeAppointmentRecord?.birth_date || '';
        const currentAgeMonths = computeChildAgeInMonths(birthDate);
        const completedAgeMonths = Number.isFinite(currentAgeMonths) ? Math.floor(currentAgeMonths) : null;
        const isUnderFive = completedAgeMonths !== null && completedAgeMonths <= 60;
        const ageSupported = isUnderFive;

        const sexLabel = document.getElementById(isDisp ? 'dispGrowthSexLabel' : 'formGrowthSexLabel');
        const ageLabel = document.getElementById(isDisp ? 'dispGrowthAgeLabel' : 'formGrowthAgeLabel');
        const pctLabel = document.getElementById(isDisp ? 'dispGrowthPercentileLabel' : 'formGrowthPercentileLabel');
        const zLabel = document.getElementById(isDisp ? 'dispGrowthZScoreLabel' : 'formGrowthZScoreLabel');
        const chartCard = canvas.closest('.pediatrician-wellness-growth-chart-card');
        const chartControls = chartCard?.querySelector('.pediatrician-wellness-growth-chart-controls');
        const chartWrap = canvas.closest('.pediatrician-wellness-growth-canvas-wrap');
        const rangeNotice = document.getElementById(isDisp ? 'dispWhoGrowthRangeNotice' : 'formWhoGrowthRangeNotice');
        const chartSubtitle = document.getElementById(isDisp ? 'dispWhoGrowthChartSubtitle' : 'formWhoGrowthChartSubtitle');
        const availableMetrics = new Set(['weight', 'height']);
        const metricLabels = { weight: 'Weight', height: 'Length / Height' };
        chartControls?.querySelectorAll('.pediatrician-growth-metric-btn').forEach((button) => {
            const isAvailable = ageSupported && availableMetrics.has(button.dataset.metric);
            button.hidden = !isAvailable;
            button.textContent = metricLabels[button.dataset.metric] || button.textContent;
        });
        if (chartControls) chartControls.hidden = !ageSupported;
        if (chartWrap) chartWrap.hidden = !ageSupported;
        if (rangeNotice) {
            rangeNotice.hidden = ageSupported;
            const ageDescription = Number.isFinite(currentAgeMonths)
                ? `The patient's age is ${formatAgeText(currentAgeMonths)}. `
                : 'The patient age is unavailable. ';
            rangeNotice.textContent = `${ageDescription}This standard WHO growth chart supports birth through 5 years (0–60 months).`;
        }
        if (chartSubtitle) {
            chartSubtitle.innerHTML = 'WHO Child Growth Standards (0–5 years / 0–60 months) • Latest official international reference standard (WHO MGRS). <a href="https://www.who.int/tools/child-growth-standards" target="_blank" rel="noopener noreferrer" class="pediatrician-growth-reference-link"><span>View official WHO Growth Reference</span> <i class="bi bi-box-arrow-up-right"></i></a>';
        }

        if (!availableMetrics.has(metricType)) {
            metricType = 'weight';
        }
        chartControls?.querySelectorAll('.pediatrician-growth-metric-btn').forEach((button) => {
            button.classList.toggle('active', button.dataset.metric === metricType);
        });
        if (isDisp) currentGrowthMetricDisp = metricType;
        else currentGrowthMetricForm = metricType;

        if (sexLabel) sexLabel.textContent = `Sex: ${sex}`;
        if (ageLabel) ageLabel.textContent = `Age: ${currentAgeMonths !== null ? formatAgeText(currentAgeMonths) : '—'}`;

        let activeMeasurements = {};
        if (isDisp) {
            activeMeasurements = encounter.vital_signs || {};
        } else {
            const form = document.getElementById('appointmentDrawerWellnessForm');
            if (form) {
                activeMeasurements = {
                    weight_kg: form.elements.namedItem('vt_weight_kg')?.value,
                    height_cm: form.elements.namedItem('vt_height_cm')?.value
                };
            }
        }
        const activeVal = getGrowthMetricValue(metricType, activeMeasurements);

        if (!ageSupported) {
            if (pctLabel) pctLabel.textContent = 'Assessment: Not available';
            if (zLabel) zLabel.textContent = 'Z-Score: Not available';
            if (isDisp && dispGrowthChartInstance) {
                dispGrowthChartInstance.destroy();
                dispGrowthChartInstance = null;
            } else if (!isDisp && formGrowthChartInstance) {
                formGrowthChartInstance.destroy();
                formGrowthChartInstance = null;
            }
            return;
        }

        const referenceAgeMonths = Math.min(currentAgeMonths ?? 0, 60);
        const stats = computeWhoGrowthStats(sex, metricType, referenceAgeMonths, activeVal);
        if (pctLabel) pctLabel.textContent = `Status: ${stats.interp || 'Not available'}`;
        if (zLabel) {
            let comparisonText = 'Average';
            if (stats.rawZ <= -3) comparisonText = 'Much lower than average';
            else if (stats.rawZ <= -2) comparisonText = 'Lower than average';
            else if (stats.rawZ <= -1) comparisonText = 'Slightly below average';
            else if (stats.rawZ <= 1) comparisonText = 'Within average range';
            else if (stats.rawZ <= 2) comparisonText = 'Higher than average';
            else if (stats.rawZ > 2) comparisonText = 'Much higher than average';
            zLabel.textContent = `Comparison: ${activeVal ? comparisonText : '—'}`;
        }

        const sKey = (sex || '').toLowerCase().startsWith('m') ? 'boys' : 'girls';
        const std = WHO_GROWTH_STANDARDS[sKey]?.[metricType] || WHO_GROWTH_STANDARDS.boys.weight;
        const xMonths = WHO_GROWTH_STANDARDS.months;

        const metricConfigs = {
            weight: { unit: 'kg', label: 'Weight (kg)', yMin: 0, yMax: 26 },
            height: { unit: 'cm', label: 'Length / Height (cm)', yMin: 40, yMax: 125 }
        };
        const cfg = metricConfigs[metricType] || metricConfigs.weight;

        const patientPoints = [];
        const vitalsHistory = encounter.vitals_history || [];

        vitalsHistory.forEach((item) => {
            if (!item.measured_at && !item.created_at) return;
            const dateStr = item.measured_at || item.created_at;
            const histVal = getGrowthMetricValue(metricType, item);

            if (histVal && birthDate) {
                const bParts = String(birthDate).slice(0, 10).split('-').map(Number);
                const mParts = String(dateStr).slice(0, 10).split('-').map(Number);
                if (bParts.length === 3 && mParts.length === 3) {
                    const bDate = new Date(bParts[0], bParts[1] - 1, bParts[2]);
                    const mDate = new Date(mParts[0], mParts[1] - 1, mParts[2]);
                    const ageM = Math.max(0, (mDate - bDate) / (1000 * 60 * 60 * 24 * 30.4375));
                    if (ageM <= 60) {
                        const point = { x: parseFloat(ageM.toFixed(1)), y: histVal, date: dateStr.slice(0, 10) };
                        const duplicateIdx = patientPoints.findIndex((existing) => Math.abs(existing.x - point.x) < 0.1);
                        if (duplicateIdx >= 0) patientPoints[duplicateIdx] = point;
                        else patientPoints.push(point);
                    }
                }
            }
        });

        if (activeVal && currentAgeMonths !== null && Number.isFinite(currentAgeMonths)) {
            const activeAgeM = parseFloat(Math.min(currentAgeMonths, 60).toFixed(1));
            const existingIdx = patientPoints.findIndex((p) => Math.abs(p.x - activeAgeM) < 0.1);
            if (existingIdx >= 0) {
                patientPoints[existingIdx].y = activeVal;
            } else {
                patientPoints.push({ x: activeAgeM, y: activeVal, date: 'Today (Active Encounter)' });
            }
        }

        patientPoints.sort((a, b) => a.x - b.x);

        const isWeight = metricType === 'weight';
        const under5CurveSpecs = [
            {
                label: isWeight ? 'Extremely Obese' : 'Very Tall',
                values: std.p97.map((v, i) => v + (v - std.p85[i]) * 0.9),
                color: '#ef4444',
                dash: [4, 4],
                width: 1.2
            },
            {
                label: isWeight ? 'Obese' : 'Tall',
                values: std.p97,
                color: '#f97316',
                dash: [4, 4],
                width: 1.3
            },
            {
                label: isWeight ? 'Overweight' : 'Above Average',
                values: std.p85,
                color: '#eab308',
                width: 1.2
            },
            {
                label: 'Average (Healthy)',
                values: std.p50,
                color: '#10b981',
                width: 2.4
            },
            {
                label: isWeight ? 'Mildly Underweight' : 'Below Average',
                values: std.p15,
                color: '#38bdf8',
                width: 1.2
            },
            {
                label: isWeight ? 'Underweight' : 'Short',
                values: std.p3,
                color: '#f97316',
                dash: [4, 4],
                width: 1.3
            },
            {
                label: isWeight ? 'Extremely Underweight' : 'Very Short',
                values: std.p3.map((v, i) => Math.max(0.5, v - (std.p15[i] - v) * 0.9)),
                color: '#ef4444',
                dash: [4, 4],
                width: 1.2
            }
        ];

        const datasets = under5CurveSpecs.map((curve) => ({
            label: curve.label,
            data: xMonths.map((month, index) => ({ x: month, y: curve.values[index] })),
            borderColor: curve.color,
            borderWidth: curve.width || 1.3,
            borderDash: curve.dash || [],
            fill: false,
            tension: 0.32,
            pointRadius: 0,
            pointHitRadius: 6
        }));

        if (patientPoints.length > 0) {
            datasets.push({
                label: 'Patient Trajectory',
                data: patientPoints,
                borderColor: '#0284c7',
                backgroundColor: '#0284c7',
                borderWidth: 2.8,
                tension: 0.25,
                pointRadius: 6,
                pointHoverRadius: 9,
                pointBackgroundColor: '#0284c7',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2.5,
                fill: false,
                order: -1
            });
        }

        if (isDisp && dispGrowthChartInstance) {
            dispGrowthChartInstance.destroy();
            dispGrowthChartInstance = null;
        } else if (!isDisp && formGrowthChartInstance) {
            formGrowthChartInstance.destroy();
            formGrowthChartInstance = null;
        }

        const ctx = canvas.getContext('2d');
        const newChart = new window.Chart(ctx, {
            type: 'line',
            data: { datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 500,
                    easing: 'easeOutQuart'
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                },
                scales: {
                    x: {
                        type: 'linear',
                        min: 0,
                        max: 60,
                        title: {
                            display: true,
                            text: 'Age (Completed Months, 0–5 Years)',
                            font: { size: 11.5, weight: '600', family: 'Inter, system-ui, sans-serif' },
                            color: '#64748b',
                            padding: { top: 8 }
                        },
                        ticks: {
                            stepSize: 6,
                            callback: (v) => `${v}m`,
                            color: '#64748b',
                            font: { size: 11, family: 'Inter, system-ui, sans-serif' }
                        },
                        grid: {
                            color: '#f1f5f9',
                            drawBorder: false
                        },
                        border: {
                            color: '#e2e8f0'
                        }
                    },
                    y: {
                        min: cfg.yMin,
                        max: cfg.yMax,
                        title: {
                            display: true,
                            text: `${cfg.label} (${sex})`,
                            font: { size: 11.5, weight: '600', family: 'Inter, system-ui, sans-serif' },
                            color: '#64748b',
                            padding: { bottom: 8 }
                        },
                        ticks: {
                            color: '#64748b',
                            font: { size: 11, family: 'Inter, system-ui, sans-serif' },
                            callback: (v) => `${v} ${cfg.unit}`
                        },
                        grid: {
                            color: '#f1f5f9',
                            drawBorder: false
                        },
                        border: {
                            color: '#e2e8f0'
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 14,
                            boxHeight: 3,
                            usePointStyle: false,
                            font: { size: 10.5, weight: '500', family: 'Inter, system-ui, sans-serif' },
                            color: '#475569',
                            padding: 10,
                            filter: (legendItem) => {
                                const t = legendItem.text || '';
                                return t.includes('Average') || t.includes('Overweight') || t.includes('Obese') || t.includes('Patient');
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.96)',
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        borderColor: '#334155',
                        borderWidth: 1,
                        titleFont: { size: 12, weight: '700', family: 'Inter, system-ui, sans-serif' },
                        bodyFont: { size: 11, family: 'Inter, system-ui, sans-serif' },
                        padding: { top: 9, bottom: 9, left: 12, right: 12 },
                        cornerRadius: 8,
                        boxPadding: 4,
                        callbacks: {
                            title: (items) => {
                                if (!items || items.length === 0) return '';
                                const xVal = items[0].parsed.x;
                                return `Age: ${xVal.toFixed(1)} Months (${formatAgeText(xVal)})`;
                            },
                            afterTitle: (items) => {
                                if (!items || items.length === 0) return [];
                                const xVal = items[0].parsed.x;
                                const pt = patientPoints.find((p) => Math.abs(p.x - xVal) < 0.2)
                                    || (activeVal && currentAgeMonths !== null && Math.abs(currentAgeMonths - xVal) < 1.0 ? { y: activeVal } : null);
                                if (!pt) return [];
                                return [
                                    `● Patient Value: ${pt.y.toFixed(2)} ${cfg.unit}`
                                ];
                            },
                            label: () => null,
                            afterBody: (items) => {
                                if (!items || items.length === 0) return [];
                                const xVal = items[0].parsed.x;
                                const clampedAge = Math.max(0, Math.min(xVal, 60));
                                const monthsArr = WHO_GROWTH_STANDARDS.months;
                                let idx = 0;
                                while (idx < monthsArr.length - 1 && monthsArr[idx + 1] < clampedAge) idx++;
                                const m0 = monthsArr[idx];
                                const m1 = monthsArr[Math.min(idx + 1, monthsArr.length - 1)];
                                const frac = m1 > m0 ? (clampedAge - m0) / (m1 - m0) : 0;
                                const getLerp = (arr) => arr[idx] + (arr[Math.min(idx + 1, arr.length - 1)] - arr[idx]) * frac;

                                const p50 = getLerp(std.p50);
                                const p85 = getLerp(std.p85);
                                const p97 = getLerp(std.p97);
                                const p15 = getLerp(std.p15);
                                const p3 = getLerp(std.p3);
                                const extTop = p97 + (p97 - p85) * 0.9;
                                const extBtm = Math.max(0.5, p3 - (p15 - p3) * 0.9);

                                const pt = patientPoints.find((p) => Math.abs(p.x - xVal) < 0.2)
                                    || (activeVal && currentAgeMonths !== null && Math.abs(currentAgeMonths - xVal) < 1.0 ? { y: activeVal } : null);
                                const patientY = pt?.y ?? null;
                                const isWt = metricType === 'weight';

                                const tiers = [
                                    {
                                        key: 'ext_top',
                                        badge: '🔴',
                                        color: '#ef4444',
                                        name: isWt ? 'Extremely Obese' : 'Very Tall',
                                        val: extTop,
                                        isCurrent: patientY !== null && patientY > p97
                                    },
                                    {
                                        key: 'obese',
                                        badge: '🟠',
                                        color: '#f97316',
                                        name: isWt ? 'Obese' : 'Tall',
                                        val: p97,
                                        isCurrent: patientY !== null && patientY > p85 && patientY <= p97
                                    },
                                    {
                                        key: 'overweight',
                                        badge: '🟡',
                                        color: '#eab308',
                                        name: isWt ? 'Overweight' : 'Above Average',
                                        val: p85,
                                        isCurrent: patientY !== null && patientY > p50 && patientY <= p85
                                    },
                                    {
                                        key: 'average',
                                        badge: '🟢',
                                        color: '#10b981',
                                        name: 'Average (Healthy)',
                                        val: p50,
                                        isCurrent: patientY !== null && patientY >= p15 && patientY <= p50
                                    },
                                    {
                                        key: 'mild_under',
                                        badge: '🔵',
                                        color: '#38bdf8',
                                        name: isWt ? 'Mildly Underweight' : 'Below Average',
                                        val: p15,
                                        isCurrent: patientY !== null && patientY >= p3 && patientY < p15
                                    },
                                    {
                                        key: 'under',
                                        badge: '🟠',
                                        color: '#f97316',
                                        name: isWt ? 'Underweight' : 'Short',
                                        val: p3,
                                        isCurrent: patientY !== null && patientY < p3 && patientY >= extBtm
                                    },
                                    {
                                        key: 'ext_under',
                                        badge: '🔴',
                                        color: '#ef4444',
                                        name: isWt ? 'Extremely Underweight' : 'Very Short',
                                        val: extBtm,
                                        isCurrent: patientY !== null && patientY < extBtm
                                    }
                                ];

                                return tiers.map((tier) => {
                                    const indicator = tier.isCurrent ? '  ◄ CURRENT PATIENT STATE' : '';
                                    const arrow = tier.isCurrent ? '▶ ' : '   ';
                                    return `${arrow}${tier.badge} ${tier.name}: ${tier.val.toFixed(1)} ${cfg.unit}${indicator}`;
                                });
                            }
                        }
                    }
                }
            }
        });

        if (isDisp) {
            dispGrowthChartInstance = newChart;
        } else {
            formGrowthChartInstance = newChart;
        }
    }

    function openDrawer(record, button) {
        const previousState = window.DrawerStateManager?.getData(drawerId);
        const sameAppointment = Number(previousState?.appointment_id) === Number(record.appointment_id);
        renderPatientIdCard(record, button);
        renderWellnessCard(record, sameAppointment);
        // window. is required here: the local openDrawer shadows the shared global one.
        window.openDrawer(drawerId, {
            ...record,
            editing: sameAppointment && Boolean(previousState?.editing)
        });
        drawer.focus();
    }

    function closeDrawer() {
        if (!drawer.classList.contains('open')) return;
        window.closeDrawer(drawerId);
        if (opener) opener.focus();
        opener = null;
    }

    document.addEventListener('click', (event) => {

        const tabBtn = event.target.closest('.pediatrician-wellness-tab');
        if (tabBtn) {
            const restrictedTabs = ['exam', 'screening', 'immunization', 'encounter', 'prescriptions'];
            if (tabBtn.disabled || tabBtn.classList.contains('is-disabled') || (queueProgressReadOnly && restrictedTabs.includes(tabBtn.dataset.wellnessTab))) {
                event.preventDefault();
                event.stopPropagation();
                return;
            }

            const targetTab = tabBtn.dataset.wellnessTab;
            const card = tabBtn.closest('.pediatrician-wellness-card');
            if (card && targetTab) {
                window.DrawerStateManager?.setUi(drawerId, { activeTab: targetTab });
                card.querySelectorAll('.pediatrician-wellness-tab').forEach((t) => {
                    const isActive = t === tabBtn;
                    t.classList.toggle('active', isActive);
                    t.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                card.querySelectorAll('.pediatrician-wellness-pane').forEach((p) => {
                    const isTarget = p.id === `pane-${targetTab}` || p.id === `disp-pane-${targetTab}`;
                    p.classList.toggle('active', isTarget);
                    p.hidden = !isTarget;
                });

                if (targetTab === 'vitals') {
                    setTimeout(() => {
                        if (dispGrowthChartInstance) dispGrowthChartInstance.resize();
                        if (formGrowthChartInstance) formGrowthChartInstance.resize();
                        renderWhoGrowthChart('disp', currentGrowthMetricDisp, currentEncounterData || {});
                        renderWhoGrowthChart('form', currentGrowthMetricForm, currentEncounterData || {});
                        getVitalSignsTable()?.refreshLayout();
                    }, 50);
                } else if (targetTab === 'encounter') {
                    setTimeout(() => {
                        getEncounterHistoryTable()?.refreshLayout();
                    }, 120);
                } else if (targetTab === 'exam') {
                    setTimeout(() => {
                        getPhysicalExamTable()?.refreshLayout();
                    }, 120);
                } else if (targetTab === 'screening') {
                    renderMilestoneChecklist(currentEncounterData || {});
                    renderAsqChecklist(currentEncounterData || {});
                    renderMchatChecklist(currentEncounterData || {});
                    renderVisionChecklist(currentEncounterData || {});
                    renderHearingChecklist(currentEncounterData || {});
                    renderAnemiaChecklist(currentEncounterData || {});
                    renderLeadChecklist(currentEncounterData || {});
                    setTimeout(() => {
                        getDevelopmentalDomainTable()?.refreshLayout();
                        getClinicalScreeningTable()?.refreshLayout();
                        const dispDevDomainContainer = document.getElementById('dispWellnessDevelopmentalDomainRows');
                        if (dispDevDomainContainer) {
                            window.DevelopmentalDomainTable?.getInstance(dispDevDomainContainer)?.refreshLayout();
                        }
                        const dispClinicalContainer = document.getElementById('dispWellnessClinicalScreeningRows');
                        if (dispClinicalContainer) {
                            window.ClinicalScreeningTable?.getInstance(dispClinicalContainer)?.refreshLayout();
                        }
                    }, 120);
                } else if (targetTab === 'prescriptions') {
                    setTimeout(() => {
                        try {
                            getRxTable()?.refreshLayout();
                        } catch (e) {
                            console.warn('Failed to refresh Rx table layout on tab switch:', e);
                        }
                    }, 120);
                } else if (targetTab === 'immunization') {
                    setTimeout(() => {
                        try {
                            getImmunizationTable()?.refreshLayout();
                        } catch (e) {
                            console.warn('Failed to refresh Immunization table layout on tab switch:', e);
                        }
                    }, 120);
                }
            }
            return;
        }

        const metricBtn = event.target.closest('.pediatrician-growth-metric-btn');
        if (metricBtn) {
            const targetMode = metricBtn.dataset.target || 'disp';
            const metric = metricBtn.dataset.metric || 'weight';
            const group = metricBtn.closest('.pediatrician-growth-metric-toggles');
            if (group) {
                group.querySelectorAll('.pediatrician-growth-metric-btn').forEach((b) => b.classList.remove('active'));
            }
            metricBtn.classList.add('active');

            if (targetMode === 'disp') {
                currentGrowthMetricDisp = metric;
                renderWhoGrowthChart('disp', metric, currentEncounterData || {});
            } else {
                currentGrowthMetricForm = metric;
                renderWhoGrowthChart('form', metric, currentEncounterData || {});
            }
            return;
        }

        const editBtn = event.target.closest('#appointmentDrawerWellnessEditBtn');
        if (editBtn) {
            if (isDoneEditing) {
                saveWellnessEdits();
            } else {
                setWellnessEditMode(true);
            }
            return;
        }

        const cancelBtn = event.target.closest('#appointmentDrawerWellnessCancelBtn');
        if (cancelBtn) {
            if (currentEncounterData) {
                populateWellnessForm(currentEncounterData);
            }
            setWellnessEditMode(false);
            return;
        }

        const inProgressSaveBtn = event.target.closest('#appointmentDrawerWellnessSaveBtn');
        if (inProgressSaveBtn) {
            saveInProgressWellnessData();
            return;
        }

        const inProgressClearBtn = event.target.closest('#appointmentDrawerWellnessClearBtn');
        if (inProgressClearBtn) {
            clearInProgressWellnessData();
            return;
        }

        const togglePrescriptions = event.target.closest('#wellness_has_prescriptions');
        if (togglePrescriptions) {
            const fields = document.getElementById('wellnessPrescriptionFields');
            const table = getRxTable();
            if (fields) fields.hidden = !togglePrescriptions.checked;
            if (togglePrescriptions.checked && table) {
                if (!table.hasRows()) {
                    table.addBlank();
                }
                requestAnimationFrame(() => {
                    table.refreshLayout();
                });
            }
            return;
        }

        const toggleImmunization = event.target.closest('#wellness_has_immunization');
        if (toggleImmunization) {
            const fields = document.getElementById('wellnessImmunizationFields');
            const table = getImmunizationTable();
            if (fields) fields.hidden = !toggleImmunization.checked;
            if (toggleImmunization.checked && table) {
                if (!table.hasRows()) {
                    table.addBlank();
                }
                requestAnimationFrame(() => {
                    table.refreshLayout();
                });
            }
            return;
        }

        const addRxBtn = event.target.closest('#wellnessAddPrescriptionButton');
        if (addRxBtn) {
            getRxTable()?.addBlank();
            updatePrescriptionCountBadge();
            return;
        }

        const addImmBtn = event.target.closest('#wellnessAddImmunizationButton');
        if (addImmBtn) {
            getImmunizationTable()?.addBlank();
            updateImmunizationCountBadge();
            return;
        }

        if (queueProgressReadOnly) {
            const button = event.target.closest('.pediatrician-appointment-view-details');
            if (!button) return;
            try {
                openDrawer(decodeJSON(button.dataset.appointment || '{}'), button);
            } catch (error) {
                console.error('Could not open patient ID card.', error);
            }
            return;
        }

        const stageButton = event.target.closest('.pediatrician-appointment-queue-progress-steps [data-queue-status]');
        if (stageButton) {
            const status = stageButton.dataset.queueStatus;
            if (status === activeAppointmentRecord?.queue_status || queueUpdateInProgress) return;
            confirmQueueStatusChange(status, activeAppointmentRecord)
                .then((confirmed) => {
                    if (confirmed) updateQueueStatus(status);
                })
                .catch((error) => {
                    console.error('Could not confirm appointment queue status change.', error);
                    showQueueStatusToast('error', 'Queue status change could not be confirmed.');
                });
            return;
        }

        const button = event.target.closest('.pediatrician-appointment-view-details');
        if (!button) return;

        try {
            openDrawer(decodeJSON(button.dataset.appointment || '{}'), button);
        } catch (error) {
            console.error('Could not open patient ID card.', error);
        }
    });

    document.getElementById('appointmentDrawerWellnessForm')
        ?.elements.namedItem('vt_weight_kg')
        ?.addEventListener('input', () => {
            updateActiveWeightDisplay();

            getRxTable()?.recalcAll();

            if (currentGrowthMetricForm === 'weight') {
                renderWhoGrowthChart('form', 'weight', currentEncounterData || {});
            }
        });

    document.getElementById('appointmentDrawerWellnessForm')
        ?.elements.namedItem('vt_height_cm')
        ?.addEventListener('input', () => {
            if (currentGrowthMetricForm === 'height') {
                renderWhoGrowthChart('form', 'height', currentEncounterData || {});
            }
        });

    document.getElementById('milestoneBracketSelect')
        ?.addEventListener('change', () => {
            renderMilestoneChecklist({});
        });

    overlay.addEventListener('click', closeDrawer);
    drawer.addEventListener('click', (event) => {
        if (event.target.closest('[data-drawer-close]')) closeDrawer();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || !drawer.classList.contains('open')) return;

        const closeButton = drawer.querySelector('[data-drawer-close]');
        if (event.shiftKey && document.activeElement === closeButton) {
            event.preventDefault();
            drawer.focus();
        } else if (!event.shiftKey && document.activeElement === drawer) {
            event.preventDefault();
            closeButton.focus();
        }
    });

    // Registered before the restore below, which can fire the event on the very first pass.
    document.addEventListener('pcDrawerFieldsRestored', (event) => {
        if (event.detail?.drawerId === drawerId) resyncWellnessTables();
    });

    if (window.DrawerStateManager?.initialize(drawerId)) {
        const savedData = window.DrawerStateManager.getData(drawerId);
        if (savedData) {
            renderPatientIdCard(savedData, null);
            renderWellnessCard(savedData, true);
        }
    }

    // A refresh restores the milestone or screener modal with the same checklist it was showing.
    document.addEventListener('pcModalRestore', (event) => {
        if (event.detail?.modalId !== 'developmentalDomainModal') return;
        if (!activeAppointmentRecord || String(activeAppointmentRecord.queue_status || '') === 'Done') return;
        const data = event.detail.data || {};
        if (data.view === 'milestone' && data.domainKey) {
            event.detail.claimed = true;
            renderModalMilestoneChecklist(data.domainKey);
        } else if (data.view === 'screener' && data.screenerId) {
            event.detail.claimed = true;
            renderModalClinicalScreenerChecklist(data.screenerId);
        }
    });

    const wellnessForm = document.getElementById('appointmentDrawerWellnessForm');
    if (wellnessForm) {
        let changeCheckDebounceTimer = null;

        const scheduleChangeCheck = () => {
            if (changeCheckDebounceTimer) clearTimeout(changeCheckDebounceTimer);
            changeCheckDebounceTimer = setTimeout(() => {
                updateInProgressButtons();
            }, 300);
        };

        onRxTableChange = scheduleChangeCheck;
        onImmunizationTableChange = scheduleChangeCheck;
        onVitalSignsTableChange = scheduleChangeCheck;
        onEncounterHistoryTableChange = scheduleChangeCheck;
        onPhysicalExamTableChange = scheduleChangeCheck;
        onDevelopmentalDomainTableChange = scheduleChangeCheck;
        onClinicalScreeningTableChange = scheduleChangeCheck;

        wellnessForm.addEventListener('input', (event) => {
            const target = event.target;
            if (!target || !activeAppointmentRecord) return;

            const queueStatus = String(activeAppointmentRecord.queue_status || '');
            if (queueStatus !== 'In Progress') return;

            const name = target.name || '';
            const className = target.className || '';

            const isTrackedField = name.startsWith('pe_') ||
                                   name.startsWith('sc_') ||
                                   name.startsWith('im_') ||
                                   name.startsWith('vt_') ||
                                   className.includes('rx-') ||
                                   className.includes('imm-');

            if (isTrackedField) {
                scheduleChangeCheck();
            }
        });

        wellnessForm.addEventListener('change', (event) => {
            const target = event.target;
            if (!target || !activeAppointmentRecord) return;

            const queueStatus = String(activeAppointmentRecord.queue_status || '');
            if (queueStatus !== 'In Progress') return;

            const name = target.name || '';
            const id = target.id || '';
            const className = target.className || '';

            const isTrackedField = name.startsWith('pe_') ||
                                   name.startsWith('sc_') ||
                                   name.startsWith('im_') ||
                                   name.startsWith('vt_') ||
                                   className.includes('rx-') ||
                                   className.includes('imm-') ||
                                   id === 'wellness_has_prescriptions' ||
                                   id === 'wellness_has_immunization';

            if (isTrackedField) {
                scheduleChangeCheck();
            }
        });

        const observer = new MutationObserver((mutations) => {
            if (!activeAppointmentRecord) return;
            const queueStatus = String(activeAppointmentRecord.queue_status || '');
            if (queueStatus !== 'In Progress') return;

            for (const mutation of mutations) {
                if (mutation.type === 'childList') {
                    const target = mutation.target;
                    const id = target.id || '';
                    if (id === 'wellnessPrescriptionRows' || id === 'wellnessImmunizationRows' || id === 'wellnessPhysicalExamRows' || id === 'wellnessEncounterHistoryRows' || id === 'wellnessVitalSignsRows' || id === 'wellnessDevelopmentalDomainRows' || id === 'wellnessClinicalScreeningRows') {
                        scheduleChangeCheck();
                        break;
                    }
                }
            }
        });

        const prescriptionRows = document.getElementById('wellnessPrescriptionRows');
        const immunizationRows = document.getElementById('wellnessImmunizationRows');
        const physicalExamRows = document.getElementById('wellnessPhysicalExamRows');
        const encounterHistoryRows = document.getElementById('wellnessEncounterHistoryRows');
        const vitalSignsRows = document.getElementById('wellnessVitalSignsRows');
        const developmentalRows = document.getElementById('wellnessDevelopmentalDomainRows');
        const clinicalScreeningRows = document.getElementById('wellnessClinicalScreeningRows');

        if (prescriptionRows) observer.observe(prescriptionRows, { childList: true });
        if (immunizationRows) observer.observe(immunizationRows, { childList: true });
        if (physicalExamRows) observer.observe(physicalExamRows, { childList: true });
        if (encounterHistoryRows) observer.observe(encounterHistoryRows, { childList: true });
        if (vitalSignsRows) observer.observe(vitalSignsRows, { childList: true });
        if (developmentalRows) observer.observe(developmentalRows, { childList: true });
        if (clinicalScreeningRows) observer.observe(clinicalScreeningRows, { childList: true });

        updatePrescriptionCountBadge();
        updateImmunizationCountBadge();
    }
})();
