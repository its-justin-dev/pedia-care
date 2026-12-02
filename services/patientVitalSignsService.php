<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\PatientVitalSignsModel;
use RuntimeException;

class PatientVitalSignsService
{
    private PatientVitalSignsModel $model;

    public function __construct(?PatientVitalSignsModel $model = null)
    {
        $this->model = $model ?? new PatientVitalSignsModel();
    }

    public function getByPatientId(int $patientId): array
    {
        if ($patientId <= 0) {
            throw new RuntimeException('A valid patient is required to retrieve vital signs.');
        }

        return $this->model->getByPatientId($patientId);
    }

    public function record(int $wellChildEncounterId, array $data): int
    {
        if ($wellChildEncounterId <= 0) {
            throw new RuntimeException('A wellness encounter is required to record vital signs.');
        }
        $normalized = $this->normalize($data, false);
        $this->validateMeasurementSet($normalized);
        return $this->model->create(['well_child_encounter_id' => $wellChildEncounterId] + $normalized);
    }

    public function update(int $vitalSignId, array $data): bool
    {
        if ($vitalSignId <= 0) {
            throw new RuntimeException('A valid vital-sign record is required.');
        }

        $existing = $this->model->findById($vitalSignId);
        if ($existing === null) {
            throw new RuntimeException('The requested vital-sign record was not found.');
        }

        $normalized = $this->normalize($data, true);
        $updatedMeasurements = array_intersect_key($normalized, array_flip([
            'temperature_c', 'pulse_rate_bpm', 'respiratory_rate_per_min',
            'systolic_bp_mmhg', 'diastolic_bp_mmhg', 'oxygen_saturation_pct',
            'weight_kg', 'height_cm', 'head_circumference_cm',
        ]));
        $this->validateMeasurementSet(array_merge($existing, $updatedMeasurements));

        return $this->model->update($vitalSignId, $normalized);
    }

    public function delete(int $vitalSignId): bool
    {
        if ($vitalSignId <= 0) {
            throw new RuntimeException('A valid vital-sign record is required.');
        }

        return $this->model->delete($vitalSignId);
    }

    private function normalize(array $data, bool $partial): array
    {
        $fields = [
            'temperature_c' => ['min' => 25, 'max' => 45, 'scale' => 1],
            'pulse_rate_bpm' => ['min' => 1, 'max' => 300, 'scale' => 0],
            'respiratory_rate_per_min' => ['min' => 1, 'max' => 150, 'scale' => 0],
            'systolic_bp_mmhg' => ['min' => 1, 'max' => 300, 'scale' => 0],
            'diastolic_bp_mmhg' => ['min' => 1, 'max' => 200, 'scale' => 0],
            'oxygen_saturation_pct' => ['min' => 0, 'max' => 100, 'scale' => 2],
            'weight_kg' => ['min' => 0.001, 'max' => 300, 'scale' => 3],
            'height_cm' => ['min' => 0.1, 'max' => 250, 'scale' => 2],
            'head_circumference_cm' => ['min' => 10.0, 'max' => 100.0, 'scale' => 2],
        ];
        $normalized = [];

        if (array_key_exists('well_child_encounter_id', $data)) {
            $normalized['well_child_encounter_id'] = (int) $data['well_child_encounter_id'];
        }

        foreach ($fields as $field => $limits) {
            if ($partial && !array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field] ?? null;
            if ($value === null || $value === '') {
                $normalized[$field] = null;
                continue;
            }
            if (!is_numeric($value)) {
                throw new RuntimeException("{$field} must be numeric.");
            }

            $number = (float) $value;
            if (!is_finite($number) || $number < $limits['min'] || $number > $limits['max']) {
                throw new RuntimeException("{$field} is outside the supported range.");
            }
            if ($limits['scale'] === 0 && floor($number) !== $number) {
                throw new RuntimeException("{$field} must be a whole number.");
            }

            $normalized[$field] = $number;
        }

        if (!$partial) {
            $normalized['measured_at'] = $this->normalizeMeasuredAt($data['measured_at'] ?? null);
            $normalized['notes'] = $this->normalizeNotes($data['notes'] ?? null);
            return $normalized;
        }

        foreach (['measured_at', 'notes'] as $field) {
            if (array_key_exists($field, $data)) {
                $normalized[$field] = $field === 'measured_at'
                    ? $this->normalizeMeasuredAt($data[$field])
                    : $this->normalizeNotes($data[$field]);
            }
        }

        return $normalized;
    }

    private function validateMeasurementSet(array $measurements): void
    {
        $measurementFields = [
            'temperature_c', 'pulse_rate_bpm', 'respiratory_rate_per_min',
            'systolic_bp_mmhg', 'diastolic_bp_mmhg', 'oxygen_saturation_pct',
            'weight_kg', 'height_cm', 'head_circumference_cm',
        ];
        if (count(array_filter(
            $measurementFields,
            static fn(string $field): bool => isset($measurements[$field])
        )) === 0) {
            throw new RuntimeException('At least one vital-sign measurement must be provided.');
        }

        $hasSystolic = isset($measurements['systolic_bp_mmhg']);
        $hasDiastolic = isset($measurements['diastolic_bp_mmhg']);
        if ($hasSystolic !== $hasDiastolic) {
            throw new RuntimeException('Systolic and diastolic blood pressure must be provided together.');
        }
        if (
            $hasSystolic
            && (float) $measurements['diastolic_bp_mmhg'] >= (float) $measurements['systolic_bp_mmhg']
        ) {
            throw new RuntimeException('Diastolic blood pressure must be lower than systolic blood pressure.');
        }
    }

    private function normalizeMeasuredAt(mixed $value): string
    {
        if ($value === null || $value === '') {
            return date('Y-m-d H:i:s');
        }
        if (!is_string($value)) {
            throw new RuntimeException('Measurement date and time must be valid.');
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            !$date
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d H:i:s') !== $value
        ) {
            throw new RuntimeException('Measurement date and time must use YYYY-MM-DD HH:MM:SS format.');
        }
        return $value;
    }

    private function normalizeNotes(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_scalar($value)) {
            throw new RuntimeException('Vital-sign notes must be text.');
        }

        $notes = trim((string) $value);
        return $notes !== '' ? $notes : null;
    }
}
