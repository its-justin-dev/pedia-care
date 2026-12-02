<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class WellChildPhysicalExamsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findByEncounterId(int $encounterId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM well_child_physical_exams WHERE well_child_encounter_id = ? LIMIT 1');
            $stmt->execute([$encounterId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find physical exam: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function upsert(int $encounterId, array $data): int
    {
        $existing = $this->findByEncounterId($encounterId);
        if ($existing) {
            $this->update((int) $existing['physical_exam_id'], $data);
            return (int) $existing['physical_exam_id'];
        }

        $data['well_child_encounter_id'] = $encounterId;
        return $this->create($data);
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare('
                INSERT INTO well_child_physical_exams (
                    well_child_encounter_id, general_appearance, head_fontanelles, eyes_red_reflex,
                    ears_nose_throat, teeth_and_gums, cardiovascular, respiratory_lungs,
                    abdomen_and_umbilicus, genitourinary, musculoskeletal_hips, spine_and_back,
                    skin_and_integument, neurological_reflexes, exam_abnormal_notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $data['well_child_encounter_id'],
                $data['general_appearance'] ?? 'Normal',
                $data['head_fontanelles'] ?? 'Normal / Open Flat',
                $data['eyes_red_reflex'] ?? 'Normal / Symmetric',
                $data['ears_nose_throat'] ?? 'Normal',
                $data['teeth_and_gums'] ?? 'Normal',
                $data['cardiovascular'] ?? 'Normal',
                $data['respiratory_lungs'] ?? 'Normal Clear',
                $data['abdomen_and_umbilicus'] ?? 'Normal Soft',
                $data['genitourinary'] ?? 'Normal Male',
                $data['musculoskeletal_hips'] ?? 'Normal / Stable',
                $data['spine_and_back'] ?? 'Normal Straight',
                $data['skin_and_integument'] ?? 'Clear / Normal',
                $data['neurological_reflexes'] ?? 'Normal for Age',
                $data['exam_abnormal_notes'] ?? null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create physical exam record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $examId, array $data): bool
    {
        $fields = [
            'general_appearance', 'head_fontanelles', 'eyes_red_reflex',
            'ears_nose_throat', 'teeth_and_gums', 'cardiovascular',
            'respiratory_lungs', 'abdomen_and_umbilicus', 'genitourinary',
            'musculoskeletal_hips', 'spine_and_back', 'skin_and_integument',
            'neurological_reflexes', 'exam_abnormal_notes'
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
            $values[] = $examId;
            $stmt = $this->db->prepare(
                'UPDATE well_child_physical_exams SET ' . implode(', ', $updates) . ' WHERE physical_exam_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update physical exam record: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
