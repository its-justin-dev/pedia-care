<?php
declare(strict_types=1);

namespace PediaCare\Services;

use InvalidArgumentException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;
use PediaCare\Models\WellChildEncounterModel;
use PediaCare\Models\WellChildPhysicalExamsModel;
use PediaCare\Models\WellChildScreeningsModel;
use PediaCare\Models\WellChildImmunizationsModel;
use PediaCare\Models\PatientVitalSignsModel;
use PediaCare\Models\PatientPrescriptionsModel;

class WellChildEncounterService
{
    private WellChildEncounterModel $encounterModel;
    private WellChildPhysicalExamsModel $examModel;
    private WellChildScreeningsModel $screeningsModel;
    private WellChildImmunizationsModel $immunizationsModel;
    private PatientVitalSignsModel $vitalSignsModel;
    private PatientPrescriptionsModel $prescriptionsModel;

    public function __construct(
        ?WellChildEncounterModel $encounterModel = null,
        ?WellChildPhysicalExamsModel $examModel = null,
        ?WellChildScreeningsModel $screeningsModel = null,
        ?WellChildImmunizationsModel $immunizationsModel = null,
        ?PatientVitalSignsModel $vitalSignsModel = null,
        ?PatientPrescriptionsModel $prescriptionsModel = null
    ) {
        $this->encounterModel = $encounterModel ?? new WellChildEncounterModel();
        $this->examModel = $examModel ?? new WellChildPhysicalExamsModel();
        $this->screeningsModel = $screeningsModel ?? new WellChildScreeningsModel();
        $this->immunizationsModel = $immunizationsModel ?? new WellChildImmunizationsModel();
        $this->vitalSignsModel = $vitalSignsModel ?? new PatientVitalSignsModel();
        $this->prescriptionsModel = $prescriptionsModel ?? new PatientPrescriptionsModel();
    }

    public function getEncounter(int $encounterId): ?array
    {
        if ($encounterId <= 0) {
            throw new InvalidArgumentException('A valid encounter ID is required.');
        }
        return $this->encounterModel->getFullEncounter($encounterId);
    }

    public function getEncounterByAppointment(int $appointmentId): ?array
    {
        if ($appointmentId <= 0) {
            throw new InvalidArgumentException('A valid appointment ID is required.');
        }

        $basic = $this->encounterModel->findByAppointmentId($appointmentId);
        if (!$basic) {
            return null;
        }

        return $this->encounterModel->getFullEncounter((int) $basic['well_child_encounter_id']);
    }

    public function getPatientHistory(int $patientId): array
    {
        if ($patientId <= 0) {
            throw new InvalidArgumentException('A valid patient ID is required.');
        }
        return $this->encounterModel->getPatientHistory($patientId);
    }

    public function getPatientImmunizations(int $patientId): array
    {
        if ($patientId <= 0) {
            throw new InvalidArgumentException('A valid patient ID is required.');
        }
        return $this->immunizationsModel->getByPatientId($patientId);
    }

    public function saveVisit(array $payload): int
    {
        $appointmentId = (int) ($payload['appointment_id'] ?? 0);
        if ($appointmentId <= 0) {
            throw new InvalidArgumentException('A valid appointment ID is required.');
        }

        $existing = $this->encounterModel->findByAppointmentId($appointmentId);

        $encounterData = [
            'appointment_id' => $appointmentId,
            'milestone_stage' => trim((string) ($payload['milestone_stage'] ?? 'Annual')),
            'feeding_modality' => $payload['feeding_modality'] ?? null,
            'feeding_details' => $payload['feeding_details'] ?? null,
            'sleep_pattern' => $payload['sleep_pattern'] ?? null,
            'elimination_pattern' => $payload['elimination_pattern'] ?? null,
            'anticipatory_guidance' => $payload['anticipatory_guidance'] ?? null,
            'clinical_assessment' => $payload['clinical_assessment'] ?? null,
            'treatment_plan' => $payload['treatment_plan'] ?? null,
            'next_visit_target_date' => $payload['next_visit_target_date'] ?? null,
            'status' => in_array($payload['status'] ?? '', ['Draft', 'Completed'], true) ? $payload['status'] : 'Draft',
        ];

        if ($existing) {
            $encounterId = (int) $existing['well_child_encounter_id'];
            $this->encounterModel->update($encounterId, $encounterData);
        } else {
            $encounterId = $this->encounterModel->create($encounterData);
        }

        if (isset($payload['physical_exam']) && is_array($payload['physical_exam']) && $this->hasFilledValues($payload['physical_exam'])) {
            $this->examModel->upsert($encounterId, $payload['physical_exam']);
        }

        if (isset($payload['screenings']) && is_array($payload['screenings']) && $this->hasFilledValues($payload['screenings'])) {
            $this->screeningsModel->upsert($encounterId, $payload['screenings']);
        }

        if (isset($payload['vital_signs']) && is_array($payload['vital_signs'])) {
            $existingVitals = $this->vitalSignsModel->findByEncounterId($encounterId);
            if ($existingVitals) {
                $this->vitalSignsModel->update((int) $existingVitals['vital_sign_id'], $payload['vital_signs']);
            } elseif ($this->hasFilledValues($payload['vital_signs'])) {
                $this->vitalSignsModel->create(['well_child_encounter_id' => $encounterId] + $payload['vital_signs']);
            }
        }

        if (isset($payload['immunizations']) && is_array($payload['immunizations'])) {
            $this->immunizationsModel->syncForEncounter($encounterId, $payload['immunizations']);
        } elseif (!empty($payload['immunization']) && is_array($payload['immunization'])) {
            $this->immunizationsModel->upsertFirstEncounterImmunization($encounterId, $payload['immunization']);
        } elseif (!empty($payload['new_immunizations']) && is_array($payload['new_immunizations'])) {
            foreach ($payload['new_immunizations'] as $imm) {
                if (!empty($imm['vaccine_name']) || !empty($imm['dose_number'])) {
                    $imm['well_child_encounter_id'] = $encounterId;
                    $this->immunizationsModel->create($imm);
                }
            }
        }

        if (isset($payload['prescriptions']) && is_array($payload['prescriptions'])) {
            $this->prescriptionsModel->syncForAppointment($appointmentId, $payload['prescriptions']);
        }

        return $encounterId;
    }

    public function ensureDraftEncounter(int $appointmentId): int
    {
        if ($appointmentId <= 0) {
            throw new InvalidArgumentException('A valid appointment ID is required.');
        }

        $db = DatabaseConnection::getConnection();

        $check = $db->prepare("
            SELECT well_child_encounter_id
            FROM well_child_encounters
            WHERE appointment_id = ?
            FOR UPDATE
        ");
        $check->execute([$appointmentId]);
        $existingId = $check->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $insertEncounter = $db->prepare("
            INSERT INTO well_child_encounters (
                appointment_id, milestone_stage, feeding_modality,
                feeding_details, sleep_pattern, elimination_pattern,
                anticipatory_guidance, clinical_assessment, treatment_plan,
                next_visit_target_date, status, created_at, updated_at
            )
            VALUES (?, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Draft', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $insertEncounter->execute([$appointmentId]);
        $encounterId = (int) $db->lastInsertId();

        $insertExam = $db->prepare("
            INSERT INTO well_child_physical_exams (
                well_child_encounter_id, general_appearance, head_fontanelles,
                eyes_red_reflex, ears_nose_throat, teeth_and_gums,
                cardiovascular, respiratory_lungs, abdomen_and_umbilicus,
                genitourinary, musculoskeletal_hips, spine_and_back,
                skin_and_integument, neurological_reflexes, exam_abnormal_notes,
                created_at, updated_at
            )
            VALUES (?, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $insertExam->execute([$encounterId]);

        $insertScreening = $db->prepare("
            INSERT INTO well_child_screenings (
                well_child_encounter_id, gross_motor_status, gross_motor_notes,
                fine_motor_status, fine_motor_notes, language_status,
                language_notes, social_emotional_status, social_emotional_notes,
                asq_developmental_result, mchat_autism_result,
                vision_screening_result, hearing_screening_result,
                anemia_risk_level, lead_risk_level, screening_recommendations,
                created_at, updated_at
            )
            VALUES (?, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $insertScreening->execute([$encounterId]);

        $insertImmunization = $db->prepare("
            INSERT INTO well_child_immunizations (
                well_child_encounter_id, vaccine_name, dose_number,
                lot_number, expiration_date, injection_site,
                reaction_notes, administered_date, created_at
            )
            VALUES (?, NULL, NULL, NULL, NULL, NULL, NULL, NULL, CURRENT_TIMESTAMP)
        ");
        $insertImmunization->execute([$encounterId]);

        return $encounterId;
    }

    public function getPrescriptions(int $appointmentId): array
    {
        return $this->prescriptionsModel->getByAppointmentId($appointmentId);
    }

    public function getPatientPrescriptionHistory(int $patientId): array
    {
        return $this->prescriptionsModel->getByPatientId($patientId);
    }

    private function hasFilledValues(array $data): bool
    {
        foreach ($data as $value) {
            if (is_array($value)) {
                if ($this->hasFilledValues($value)) {
                    return true;
                }
                continue;
            }
            if ($value !== null && trim((string) $value) !== '') {
                return true;
            }
        }
        return false;
    }
}
