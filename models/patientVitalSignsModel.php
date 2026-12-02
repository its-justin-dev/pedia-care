<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class PatientVitalSignsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findById(int $vitalSignId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM patient_vital_signs WHERE vital_sign_id = ?');
            $stmt->execute([$vitalSignId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find patient vital signs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private const PATIENT_JOIN = "
        FROM patient_vital_signs pvs
        JOIN well_child_encounters wce ON wce.well_child_encounter_id = pvs.well_child_encounter_id
        JOIN appointments a ON a.appointment_id = wce.appointment_id
    ";

    public function getByPatientId(int $patientId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT pvs.*
                " . self::PATIENT_JOIN . "
                WHERE a.patient_id = ?
                ORDER BY pvs.measured_at DESC, pvs.vital_sign_id DESC
            ");
            $stmt->execute([$patientId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient vital-sign history: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getLatestByPatientId(int $patientId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT pvs.*
                " . self::PATIENT_JOIN . "
                WHERE a.patient_id = ?
                ORDER BY pvs.measured_at DESC, pvs.vital_sign_id DESC
                LIMIT 1
            ");
            $stmt->execute([$patientId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve the latest patient vital signs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByEncounterId(int $encounterId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM patient_vital_signs WHERE well_child_encounter_id = ? LIMIT 1');
            $stmt->execute([$encounterId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find vital signs by wellness encounter: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO patient_vital_signs (
                    well_child_encounter_id, temperature_c, pulse_rate_bpm,
                    respiratory_rate_per_min, systolic_bp_mmhg, diastolic_bp_mmhg,
                    oxygen_saturation_pct, weight_kg, height_cm, head_circumference_cm,
                    measured_at, notes
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['well_child_encounter_id'],
                $data['temperature_c'] ?? null,
                $data['pulse_rate_bpm'] ?? null,
                $data['respiratory_rate_per_min'] ?? null,
                $data['systolic_bp_mmhg'] ?? null,
                $data['diastolic_bp_mmhg'] ?? null,
                $data['oxygen_saturation_pct'] ?? null,
                $data['weight_kg'] ?? null,
                $data['height_cm'] ?? null,
                $data['head_circumference_cm'] ?? null,
                $data['measured_at'] ?? date('Y-m-d H:i:s'),
                $data['notes'] ?? null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to record patient vital signs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $vitalSignId, array $data): bool
    {
        $allowedFields = [
            'temperature_c', 'pulse_rate_bpm',
            'respiratory_rate_per_min', 'systolic_bp_mmhg', 'diastolic_bp_mmhg',
            'oxygen_saturation_pct', 'weight_kg', 'height_cm', 'head_circumference_cm',
            'measured_at', 'notes',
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
            $values[] = $vitalSignId;
            $stmt = $this->db->prepare(
                'UPDATE patient_vital_signs SET ' . implode(', ', $fields) . ' WHERE vital_sign_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update patient vital signs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $vitalSignId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM patient_vital_signs WHERE vital_sign_id = ?');
            return $stmt->execute([$vitalSignId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete patient vital signs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
