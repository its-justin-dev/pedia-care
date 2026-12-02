<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class PatientPrescriptionsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO patient_prescriptions (
                    appointment_id,
                    patient_weight_kg,
                    medication_name,
                    preparation_type,
                    concentration,
                    target_dosage_mg_per_kg,
                    calculated_dose_mg,
                    calculated_dose_ml,
                    instructions,
                    indication,
                    status
                ) VALUES (
                    :appointment_id,
                    :patient_weight_kg,
                    :medication_name,
                    :preparation_type,
                    :concentration,
                    :target_dosage_mg_per_kg,
                    :calculated_dose_mg,
                    :calculated_dose_ml,
                    :instructions,
                    :indication,
                    :status
                )
            ");

            $stmt->execute([
                ':appointment_id'          => $data['appointment_id'],
                ':patient_weight_kg'       => $data['patient_weight_kg'],
                ':medication_name'         => $data['medication_name'],
                ':preparation_type'        => $data['preparation_type'],
                ':concentration'           => $data['concentration'],
                ':target_dosage_mg_per_kg' => !empty($data['target_dosage_mg_per_kg']) ? $data['target_dosage_mg_per_kg'] : null,
                ':calculated_dose_mg'      => $data['calculated_dose_mg'],
                ':calculated_dose_ml'      => $data['calculated_dose_ml'] ?? 0.00,
                ':instructions'            => $data['instructions'] ?? null,
                ':indication'              => trim((string) ($data['indication'] ?? '')) !== '' ? trim((string) $data['indication']) : null,
                ':status'                  => $data['status'] ?? 'Active'
            ]);

            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create prescription: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByAppointmentId(int $appointmentId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM patient_prescriptions
                WHERE appointment_id = :appointment_id
                ORDER BY prescription_id ASC
            ");
            $stmt->execute([':appointment_id' => $appointmentId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to fetch prescriptions: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByPatientId(int $patientId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    pp.*,
                    c.calendar_date AS appointment_date,
                    s.start_time    AS appointment_time,
                    a.patient_id,
                    p.user_id AS pediatrician_user_id,
                    CONCAT_WS(
                        ' ',
                        NULLIF(p.first_name, ''),
                        NULLIF(p.middle_name, ''),
                        NULLIF(p.last_name, ''),
                        NULLIF(p.suffix, '')
                    ) AS pediatrician_name
                FROM patient_prescriptions pp
                JOIN appointments a ON pp.appointment_id = a.appointment_id
                LEFT JOIN slots s ON a.slot_id = s.slot_id
                LEFT JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN pediatricians p ON s.pediatrician_id = p.pediatrician_id
                WHERE a.patient_id = :patient_id
                ORDER BY pp.prescribed_at DESC, pp.prescription_id DESC
            ");
            $stmt->execute([':patient_id' => $patientId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to fetch patient prescription history: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $prescriptionId, array $data): bool
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE patient_prescriptions
                SET
                    patient_weight_kg = :patient_weight_kg,
                    medication_name = :medication_name,
                    preparation_type = :preparation_type,
                    concentration = :concentration,
                    target_dosage_mg_per_kg = :target_dosage_mg_per_kg,
                    calculated_dose_mg = :calculated_dose_mg,
                    calculated_dose_ml = :calculated_dose_ml,
                    instructions = :instructions,
                    indication = :indication,
                    status = :status
                WHERE prescription_id = :prescription_id
            ");

            return $stmt->execute([
                ':prescription_id'         => $prescriptionId,
                ':patient_weight_kg'       => $data['patient_weight_kg'],
                ':medication_name'         => $data['medication_name'],
                ':preparation_type'        => $data['preparation_type'],
                ':concentration'           => $data['concentration'],
                ':target_dosage_mg_per_kg' => !empty($data['target_dosage_mg_per_kg']) ? $data['target_dosage_mg_per_kg'] : null,
                ':calculated_dose_mg'      => $data['calculated_dose_mg'],
                ':calculated_dose_ml'      => $data['calculated_dose_ml'] ?? 0.00,
                ':instructions'            => $data['instructions'] ?? null,
                ':indication'              => trim((string) ($data['indication'] ?? '')) !== '' ? trim((string) $data['indication']) : null,
                ':status'                  => $data['status'] ?? 'Active'
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update prescription: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function syncForAppointment(int $appointmentId, array $prescriptions): void
    {
        try {

            $stmtDel = $this->db->prepare("DELETE FROM patient_prescriptions WHERE appointment_id = :appointment_id");
            $stmtDel->execute([':appointment_id' => $appointmentId]);

            if (empty($prescriptions)) {
                return;
            }

            foreach ($prescriptions as $rx) {
                if (empty($rx['medication_name'])) {
                    continue;
                }
                $rx['appointment_id'] = $appointmentId;
                $this->create($rx);
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to synchronize prescriptions: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $prescriptionId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM patient_prescriptions WHERE prescription_id = :prescription_id");
            return $stmt->execute([':prescription_id' => $prescriptionId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete prescription: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
