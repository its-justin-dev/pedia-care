<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class WellChildImmunizationsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findById(int $immunizationId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM well_child_immunizations WHERE immunization_id = ?');
            $stmt->execute([$immunizationId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find immunization record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByEncounterId(int $encounterId): array
    {
        try {
            $stmt = $this->db->prepare('
                SELECT * FROM well_child_immunizations
                WHERE well_child_encounter_id = ?
                ORDER BY administered_date ASC, immunization_id ASC
            ');
            $stmt->execute([$encounterId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve encounter immunizations: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getByPatientId(int $patientId): array
    {
        try {
            $stmt = $this->db->prepare('
                SELECT i.*, a.appointment_id, c.calendar_date
                FROM well_child_immunizations i
                JOIN well_child_encounters e ON e.well_child_encounter_id = i.well_child_encounter_id
                JOIN appointments a ON a.appointment_id = e.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                WHERE a.patient_id = ?
                ORDER BY i.administered_date ASC, i.immunization_id ASC
            ');
            $stmt->execute([$patientId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient immunization history: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare('
                INSERT INTO well_child_immunizations (
                    well_child_encounter_id, vaccine_name, dose_number, lot_number,
                    expiration_date, injection_site, reaction_notes, administered_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $data['well_child_encounter_id'],
                $data['vaccine_name'],
                $data['dose_number'],
                $data['lot_number'] ?? null,
                $data['expiration_date'] ?? null,
                $data['injection_site'] ?? null,
                $data['reaction_notes'] ?? null,
                $data['administered_date'] ?? date('Y-m-d'),
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to record immunization: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $immunizationId, array $data): bool
    {
        $fields = [
            'vaccine_name', 'dose_number', 'lot_number',
            'expiration_date', 'injection_site', 'reaction_notes', 'administered_date'
        ];
        $updates = [];
        $values = [];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updates[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }

        if ($updates === []) {
            return false;
        }

        try {
            $values[] = $immunizationId;
            $stmt = $this->db->prepare('UPDATE well_child_immunizations SET ' . implode(', ', $updates) . ' WHERE immunization_id = ?');
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update immunization: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function upsertFirstEncounterImmunization(int $encounterId, array $data): int
    {
        $existing = $this->getByEncounterId($encounterId);
        if (!empty($existing[0])) {
            $id = (int) $existing[0]['immunization_id'];
            $this->update($id, $data);
            return $id;
        }

        $data['well_child_encounter_id'] = $encounterId;
        return $this->create($data);
    }

    public function syncForEncounter(int $encounterId, array $immunizations): void
    {
        try {
            $stmtDel = $this->db->prepare('DELETE FROM well_child_immunizations WHERE well_child_encounter_id = ?');
            $stmtDel->execute([$encounterId]);

            if (empty($immunizations)) {
                return;
            }

            foreach ($immunizations as $imm) {
                if (empty(trim((string) ($imm['vaccine_name'] ?? '')))) {
                    continue;
                }
                $imm['well_child_encounter_id'] = $encounterId;
                $this->create($imm);
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to synchronize immunizations: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $immunizationId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM well_child_immunizations WHERE immunization_id = ?');
            return $stmt->execute([$immunizationId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete immunization: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
