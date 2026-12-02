<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class WellChildScreeningsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findByEncounterId(int $encounterId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM well_child_screenings WHERE well_child_encounter_id = ? LIMIT 1');
            $stmt->execute([$encounterId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find screening record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function upsert(int $encounterId, array $data): int
    {
        $existing = $this->findByEncounterId($encounterId);
        if ($existing) {
            $this->update((int) $existing['screening_id'], $data);
            return (int) $existing['screening_id'];
        }

        $data['well_child_encounter_id'] = $encounterId;
        return $this->create($data);
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare('
                INSERT INTO well_child_screenings (
                    well_child_encounter_id, gross_motor_status, gross_motor_notes,
                    fine_motor_status, fine_motor_notes, language_status, language_notes,
                    social_emotional_status, social_emotional_notes, asq_developmental_result,
                    mchat_autism_result, vision_screening_result, hearing_screening_result,
                    anemia_risk_level, lead_risk_level, screening_recommendations
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $data['well_child_encounter_id'],
                $data['gross_motor_status'] ?? 'On Track for Age',
                $data['gross_motor_notes'] ?? null,
                $data['fine_motor_status'] ?? 'On Track for Age',
                $data['fine_motor_notes'] ?? null,
                $data['language_status'] ?? 'On Track for Age',
                $data['language_notes'] ?? null,
                $data['social_emotional_status'] ?? 'On Track for Age',
                $data['social_emotional_notes'] ?? null,
                $data['asq_developmental_result'] ?? 'Healthy & On Track for Age',
                $data['mchat_autism_result'] ?? 'Typical Social Response (Pass)',
                $data['vision_screening_result'] ?? 'Normal Vision for Age (Pass)',
                $data['hearing_screening_result'] ?? 'Normal Hearing for Age (Pass)',
                $data['anemia_risk_level'] ?? 'Normal Iron Risk for Age',
                $data['lead_risk_level'] ?? 'Normal / Safe Lead Check',
                $data['screening_recommendations'] ?? null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create screening record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $screeningId, array $data): bool
    {
        $fields = [
            'gross_motor_status', 'gross_motor_notes',
            'fine_motor_status', 'fine_motor_notes',
            'language_status', 'language_notes',
            'social_emotional_status', 'social_emotional_notes',
            'asq_developmental_result', 'mchat_autism_result',
            'vision_screening_result', 'hearing_screening_result',
            'anemia_risk_level', 'lead_risk_level', 'screening_recommendations',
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
            $values[] = $screeningId;
            $stmt = $this->db->prepare(
                'UPDATE well_child_screenings SET ' . implode(', ', $updates) . ' WHERE screening_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update screening record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
