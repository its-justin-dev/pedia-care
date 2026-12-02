<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\PediatricianMedicalRecordModel;
use InvalidArgumentException;

class MedicalRecordService
{
    private PediatricianMedicalRecordModel $model;

    public function __construct(?PediatricianMedicalRecordModel $model = null)
    {
        $this->model = $model ?? new PediatricianMedicalRecordModel();
    }

    public function getPediatricianKpiSummary(int $doctorId): array
    {
        if ($doctorId <= 0) {
            throw new InvalidArgumentException('Invalid doctor ID provided.');
        }
        return $this->model->getKpiSummary($doctorId);
    }

    public function getClinicKpiSummary(): array
    {
        return $this->model->getClinicKpiSummary();
    }

    public function getPatientKpiSummary(int $patientId): array
    {
        if ($patientId <= 0) {
            throw new InvalidArgumentException('Invalid patient ID provided.');
        }
        return $this->model->getPatientKpiSummary($patientId);
    }

    public function getPatientRecords(int $doctorId, string $search = '', string $filterSex = ''): array
    {
        if ($doctorId <= 0) {
            throw new InvalidArgumentException('Invalid doctor ID provided.');
        }
        if ($filterSex !== '' && !in_array($filterSex, ['Male', 'Female'], true)) {
            throw new InvalidArgumentException('Invalid sex filter value.');
        }
        return $this->model->getPatientRecords($doctorId, $search, $filterSex);
    }

    public function getTotalPatientCount(int $doctorId): int
    {
        if ($doctorId <= 0) {
            throw new InvalidArgumentException('Invalid doctor ID provided.');
        }
        return $this->model->getTotalPatientCount($doctorId);
    }

    public function formatPatientRecordsForApi(array $records): array
    {
        $formatted = [];

        foreach ($records as $rec) {
            $age      = '';
            $birthDate = (string) ($rec['birth_date'] ?? '');
            if ($birthDate !== '') {
                try {
                    $bd   = new \DateTimeImmutable($birthDate);
                    $now  = new \DateTimeImmutable();
                    $diff = $bd->diff($now);
                    if ($diff->y >= 1) {
                        $age = $diff->y . 'y';
                        if ($diff->m > 0) $age .= ' ' . $diff->m . 'mo';
                    } else {
                        $age = $diff->m . ' mo';
                    }
                } catch (\Throwable) {
                    $age = '';
                }
            }

            $vitals = [
                'weight'           => $rec['weight_kg']            !== null ? number_format((float) $rec['weight_kg'], 2) . ' kg'  : null,
                'height'           => $rec['height_cm']            !== null ? number_format((float) $rec['height_cm'], 1) . ' cm'  : null,
                'headCircumference'=> $rec['head_circumference_cm'] !== null ? number_format((float) $rec['head_circumference_cm'], 1) . ' cm' : null,
                'temperature'      => $rec['temperature_c']         !== null ? number_format((float) $rec['temperature_c'], 1) . ' °C' : null,
            ];

            $lastVisitRaw = (string) ($rec['last_visit_date'] ?? '');
            $lastVisitTs  = $lastVisitRaw !== '' ? strtotime($lastVisitRaw) : false;
            $lastVisitFmt = $lastVisitTs ? date('M j, Y', $lastVisitTs) : null;

            $formatted[] = [
                'patient_id'  => (int) ($rec['patient_id'] ?? 0),
                'first_name'  => (string) ($rec['first_name'] ?? ''),
                'middle_name' => (string) ($rec['middle_name'] ?? ''),
                'last_name'   => (string) ($rec['last_name'] ?? ''),
                'birth_date'  => $birthDate,
                'age'         => $age,
                'sex'         => (string) ($rec['sex'] ?? ''),
                'blood_type'  => (string) ($rec['blood_type'] ?? ''),
                'photo'       => (string) ($rec['photo'] ?? ''),
                'guardian'    => [
                    'first_name' => (string) ($rec['guardian_first_name'] ?? ''),
                    'last_name'  => (string) ($rec['guardian_last_name'] ?? ''),
                    'contact'    => (string) ($rec['guardian_contact'] ?? ''),
                ],
                'appointments' => [
                    'total'     => (int) ($rec['total_appointments'] ?? 0),
                    'completed' => (int) ($rec['completed_appointments'] ?? 0),
                ],
                'last_visit' => [
                    'date'     => $lastVisitFmt,
                    'date_raw' => $lastVisitRaw,
                    'service'  => (string) ($rec['last_service_name'] ?? ''),
                    'status'   => (string) ($rec['last_appointment_status'] ?? ''),
                ],
                'vitals'   => $vitals,
                'encounter' => [
                    'id'                 => (int) ($rec['well_child_encounter_id'] ?? 0),
                    'milestone_stage'    => (string) ($rec['milestone_stage'] ?? ''),
                    'clinical_assessment'=> (string) ($rec['clinical_assessment'] ?? ''),
                    'status'             => (string) ($rec['encounter_status'] ?? ''),
                ],
                'prescriptions' => ['count' => (int) ($rec['prescription_count'] ?? 0)],
            ];
        }

        return $formatted;
    }

    public function getPatientDetail(int $doctorId, int $patientId): ?array
    {
        if ($doctorId <= 0) {
            throw new InvalidArgumentException('Invalid doctor ID provided.');
        }
        if ($patientId <= 0) {
            throw new InvalidArgumentException('Invalid patient ID provided.');
        }
        return $this->model->getPatientDetail($doctorId, $patientId);
    }

    public function getPatientDetailForPatient(int $patientId): ?array
    {
        if ($patientId <= 0) {
            throw new InvalidArgumentException('Invalid patient ID provided.');
        }
        return $this->model->getPatientDetailForPatient($patientId);
    }

    public function getPatientAppointmentsForRecord(int $patientId, ?int $doctorId = null): array
    {
        if ($patientId <= 0 || ($doctorId !== null && $doctorId <= 0)) {
            throw new InvalidArgumentException('Invalid patient or doctor ID provided.');
        }
        return $this->model->getPatientAppointmentsForRecord($patientId, $doctorId);
    }

    public function getRecordForPatientSelf(int $patientId, string $search = '', string $filterSex = ''): array
    {
        if ($patientId <= 0) {
            throw new InvalidArgumentException('Invalid patient ID provided.');
        }
        return $this->model->getRecordForPatientSelf($patientId, $search, $filterSex);
    }

    public function getAllPatientRecords(string $search = '', string $filterSex = ''): array
    {
        if ($filterSex !== '' && !in_array($filterSex, ['Male', 'Female'], true)) {
            throw new InvalidArgumentException('Invalid sex filter value.');
        }
        return $this->model->getAllPatientRecords($search, $filterSex);
    }

    public function getTotalClinicPatientCount(): int
    {
        return $this->model->getTotalClinicPatientCount();
    }
}
