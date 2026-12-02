<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class WellChildEncounterModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findById(int $encounterId): ?array
    {
        try {
            $stmt = $this->db->prepare('
                SELECT wce.*,
                       a.patient_id, a.slot_id, a.service_id, a.status AS appointment_status,
                       p.first_name, p.last_name, p.birth_date, p.sex
                FROM well_child_encounters wce
                JOIN appointments a ON a.appointment_id = wce.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                WHERE wce.well_child_encounter_id = ?
                LIMIT 1
            ');
            $stmt->execute([$encounterId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find well-child encounter: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByAppointmentId(int $appointmentId): ?array
    {
        try {
            $stmt = $this->db->prepare('
                SELECT wce.*,
                       a.patient_id, a.slot_id, a.service_id, a.status AS appointment_status,
                       p.first_name, p.last_name, p.birth_date, p.sex
                FROM well_child_encounters wce
                JOIN appointments a ON a.appointment_id = wce.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                WHERE wce.appointment_id = ?
                LIMIT 1
            ');
            $stmt->execute([$appointmentId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find well-child encounter by appointment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getFullEncounter(int $encounterId): ?array
    {
        $encounter = $this->findById($encounterId);
        if (!$encounter) {
            return null;
        }

        $examStmt = $this->db->prepare('SELECT * FROM well_child_physical_exams WHERE well_child_encounter_id = ? LIMIT 1');
        $examStmt->execute([$encounterId]);
        $encounter['physical_exam'] = $examStmt->fetch() ?: null;

        $screenStmt = $this->db->prepare('SELECT * FROM well_child_screenings WHERE well_child_encounter_id = ? LIMIT 1');
        $screenStmt->execute([$encounterId]);
        $encounter['screenings'] = $screenStmt->fetch() ?: null;

        $immStmt = $this->db->prepare('SELECT * FROM well_child_immunizations WHERE well_child_encounter_id = ? ORDER BY immunization_id ASC');
        $immStmt->execute([$encounterId]);
        $encounter['immunizations'] = $immStmt->fetchAll();

        $vitalStmt = $this->db->prepare('SELECT * FROM patient_vital_signs WHERE well_child_encounter_id = ? LIMIT 1');
        $vitalStmt->execute([$encounterId]);
        $encounter['vital_signs'] = $vitalStmt->fetch() ?: null;

        $patientId = (int) ($encounter['patient_id'] ?? 0);
        if ($patientId > 0) {
            $vitalsHistStmt = $this->db->prepare('
                SELECT pvs.*
                FROM patient_vital_signs pvs
                JOIN well_child_encounters pwce ON pwce.well_child_encounter_id = pvs.well_child_encounter_id
                JOIN appointments pa ON pa.appointment_id = pwce.appointment_id
                WHERE pa.patient_id = ?
                ORDER BY pvs.measured_at ASC, pvs.vital_sign_id ASC
            ');
            $vitalsHistStmt->execute([$patientId]);
            $encounter['vitals_history'] = $vitalsHistStmt->fetchAll();
        } else {
            $encounter['vitals_history'] = [];
        }

        $rxStmt = $this->db->prepare('SELECT * FROM patient_prescriptions WHERE appointment_id = ? ORDER BY prescription_id ASC');
        $rxStmt->execute([(int) $encounter['appointment_id']]);
        $encounter['prescriptions'] = $rxStmt->fetchAll();

        return $encounter;
    }

    public function getPatientHistory(int $patientId): array
    {
        try {
            $stmt = $this->db->prepare('
                SELECT wce.*,
                       a.slot_id, c.calendar_date, s.start_time, s.end_time,
                       u.username AS doctor_username,
                       CONCAT(d.first_name, " ", d.last_name) AS doctor_name,
                       u.username AS pediatrician_username,
                       CONCAT(d.first_name, " ", d.last_name) AS pediatrician_name
                FROM well_child_encounters wce
                JOIN appointments a ON a.appointment_id = wce.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                JOIN users u ON u.user_id = d.user_id
                WHERE a.patient_id = ?
                ORDER BY wce.created_at DESC, wce.well_child_encounter_id DESC
            ');
            $stmt->execute([$patientId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient well-child history: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare('
                INSERT INTO well_child_encounters (
                    appointment_id, milestone_stage, feeding_modality, feeding_details,
                    sleep_pattern, elimination_pattern, anticipatory_guidance,
                    clinical_assessment, treatment_plan, next_visit_target_date, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $data['appointment_id'],
                $data['milestone_stage'],
                $data['feeding_modality'] ?? null,
                $data['feeding_details'] ?? null,
                $data['sleep_pattern'] ?? null,
                $data['elimination_pattern'] ?? null,
                $data['anticipatory_guidance'] ?? null,
                $data['clinical_assessment'] ?? null,
                $data['treatment_plan'] ?? null,
                $data['next_visit_target_date'] ?? null,
                $data['status'] ?? 'Draft',
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create well-child encounter: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $encounterId, array $data): bool
    {
        $allowedFields = [
            'milestone_stage', 'feeding_modality', 'feeding_details',
            'sleep_pattern', 'elimination_pattern', 'anticipatory_guidance',
            'clinical_assessment', 'treatment_plan', 'next_visit_target_date', 'status',
        ];
        $fields = [];
        $values = [];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }

        if ($fields === []) {
            return false;
        }

        try {
            $values[] = $encounterId;
            $stmt = $this->db->prepare(
                'UPDATE well_child_encounters SET ' . implode(', ', $fields) . ' WHERE well_child_encounter_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update well-child encounter: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $encounterId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM well_child_encounters WHERE well_child_encounter_id = ?');
            return $stmt->execute([$encounterId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete well-child encounter: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
