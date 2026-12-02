<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Core\Router;
use PediaCare\Core\Session;
use PediaCare\Services\MedicalRecordService;
use PediaCare\Services\PediatriciansService;
use InvalidArgumentException;
use RuntimeException;

class MedicalRecordController
{
    private MedicalRecordService $medicalRecordService;
    private PediatriciansService $pediatriciansService;

    public function __construct(
        ?MedicalRecordService $medicalRecordService = null,
        ?PediatriciansService $pediatriciansService = null
    ) {
        $this->medicalRecordService = $medicalRecordService ?? new MedicalRecordService();
        $this->pediatriciansService = $pediatriciansService ?? new PediatriciansService();
    }

    public function getAuthenticatedPediatricianRecords(array $params = []): array
    {
        try {
            $userId   = (int) Session::get('user_id', 0);
            $userRole = (string) Session::get('user_role', '');

            if ($userId <= 0) {
                return ['success' => false, 'error' => 'Authentication required.', 'code' => 401];
            }

            $search    = trim((string) ($params['search'] ?? ''));
            $filterSex = trim((string) ($params['sex'] ?? ''));
            $pediatricianIdParam = isset($params['pediatrician_id']) ? (int) $params['pediatrician_id'] : null;

            if ($filterSex !== '' && !in_array($filterSex, ['Male', 'Female'], true)) {
                $filterSex = '';
            }

            if ($userRole === 'Pediatrician') {
                if ($pediatricianIdParam !== null && $pediatricianIdParam > 0) {
                    $doctorId = $pediatricianIdParam;
                } else {
                    $doctor = $this->pediatriciansService->getPediatricianByUserId($userId);
                    if (!$doctor) {
                        return ['success' => false, 'error' => 'Pediatrician profile not found.', 'code' => 404];
                    }

                    $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
                    if ($doctorId <= 0) {
                        return ['success' => false, 'error' => 'Invalid pediatrician ID.', 'code' => 400];
                    }
                }

                $records       = $this->medicalRecordService->getPatientRecords($doctorId, $search, $filterSex);
                $totalCount    = $this->medicalRecordService->getTotalPatientCount($doctorId);
            } elseif ($userRole === 'Patient') {
                $patientId = (int) Session::get('patient_id', 0);
                if ($patientId <= 0) {
                    return ['success' => false, 'error' => 'Patient profile not found in session.', 'code' => 404];
                }

                $records    = $this->medicalRecordService->getRecordForPatientSelf($patientId, $search, $filterSex);
                $totalCount = 1;
            } elseif (in_array($userRole, ['Staff', 'Receptionist', 'Administrator'], true)) {
                $records    = $this->medicalRecordService->getAllPatientRecords($search, $filterSex);
                $totalCount = $this->medicalRecordService->getTotalClinicPatientCount();
            } else {
                return ['success' => false, 'error' => 'Unauthorized access. Valid role required.', 'code' => 403];
            }

            $filteredCount    = count($records);
            $formattedRecords = $this->medicalRecordService->formatPatientRecordsForApi($records);
            foreach ($formattedRecords as &$record) {
                $record['photo_url'] = Router::uploadedFileUrl((string) ($record['photo'] ?? ''));
            }
            unset($record);

            return [
                'success' => true,
                'data' => [
                    'records' => $formattedRecords,
                    'meta' => [
                        'total_count'    => $totalCount,
                        'filtered_count' => $filteredCount,
                        'filters'        => ['search' => $search, 'sex' => $filterSex],
                    ],
                ],
            ];

        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 400];
        } catch (RuntimeException $e) {
            error_log('MedicalRecordController error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Unable to load medical records. Please try again.', 'code' => 500];
        } catch (\Throwable $e) {
            error_log('MedicalRecordController unexpected error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'An unexpected error occurred.', 'code' => 500];
        }
    }

    public function getAuthenticatedPediatricianKpi(array $params = []): array
    {
        try {
            $userId   = (int) Session::get('user_id', 0);
            $userRole = (string) Session::get('user_role', '');
            $pediatricianIdParam = isset($params['pediatrician_id']) ? (int) $params['pediatrician_id'] : null;

            if ($userRole === 'Pediatrician') {
                if ($pediatricianIdParam !== null && $pediatricianIdParam > 0) {
                    $doctorId = $pediatricianIdParam;
                } else {
                    $doctor = $this->pediatriciansService->getPediatricianByUserId($userId);
                    if (!$doctor) {
                        return ['success' => false, 'error' => 'Pediatrician profile not found.', 'code' => 404];
                    }

                    $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
                    if ($doctorId <= 0) {
                        return ['success' => false, 'error' => 'Invalid pediatrician ID.', 'code' => 400];
                    }
                }

                $kpi = $this->medicalRecordService->getPediatricianKpiSummary($doctorId);
            } elseif ($userRole === 'Patient') {
                $patientId = (int) Session::get('patient_id', 0);
                if ($patientId <= 0) {
                    return ['success' => false, 'error' => 'Patient profile not found in session.', 'code' => 404];
                }

                $kpi = $this->medicalRecordService->getPatientKpiSummary($patientId);
            } elseif (in_array($userRole, ['Staff', 'Receptionist', 'Administrator'], true)) {
                $kpi = $this->medicalRecordService->getClinicKpiSummary();
            } else {
                return ['success' => false, 'error' => 'Unauthorized access. Valid role required.', 'code' => 403];
            }

            return ['success' => true, 'data' => $kpi];

        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 400];
        } catch (RuntimeException $e) {
            error_log('MedicalRecordController KPI error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Unable to load KPI summary. Please try again.', 'code' => 500];
        } catch (\Throwable $e) {
            error_log('MedicalRecordController KPI unexpected error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'An unexpected error occurred.', 'code' => 500];
        }
    }

    public function getPatientMedicalRecord(array $params = []): array
    {
        try {
            $userId   = (int) Session::get('user_id', 0);
            $userRole = (string) Session::get('user_role', '');

            if ($userRole === 'Pediatrician') {
                $doctor = $this->pediatriciansService->getPediatricianByUserId($userId);
                if (!$doctor) {
                    return ['success' => false, 'error' => 'Pediatrician profile not found.', 'code' => 404];
                }

                $doctorId = (int) ($doctor['pediatrician_id'] ?? 0);
                if ($doctorId <= 0) {
                    return ['success' => false, 'error' => 'Invalid pediatrician ID.', 'code' => 400];
                }

                $patientId = (int) ($params['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    return ['success' => false, 'error' => 'Valid patient ID required.', 'code' => 400];
                }

                $patient = $this->medicalRecordService->getPatientDetail($doctorId, $patientId);
            } elseif ($userRole === 'Patient') {
                $sessionPatientId = (int) Session::get('patient_id', 0);
                $reqPatientId = (int) ($params['patient_id'] ?? 0);

                if ($reqPatientId > 0 && $reqPatientId !== $sessionPatientId) {
                    return ['success' => false, 'error' => 'Unauthorized access to this patient record.', 'code' => 403];
                }

                $patientId = $sessionPatientId;
                if ($patientId <= 0) {
                    return ['success' => false, 'error' => 'Valid patient ID required.', 'code' => 400];
                }

                $patient = $this->medicalRecordService->getPatientDetailForPatient($patientId);
                $doctorId = 0;
            } elseif (in_array($userRole, ['Staff', 'Receptionist', 'Administrator'], true)) {
                $patientId = (int) ($params['patient_id'] ?? 0);
                if ($patientId <= 0) {
                    return ['success' => false, 'error' => 'Valid patient ID required.', 'code' => 400];
                }

                $patient = $this->medicalRecordService->getPatientDetailForPatient($patientId);
                $doctorId = 0;
            } else {
                return ['success' => false, 'error' => 'Unauthorized access. Valid role required.', 'code' => 403];
            }

            if (!$patient) {
                return ['success' => false, 'error' => 'Patient medical record not found or inaccessible.', 'code' => 404];
            }

            $patient['patient_photo_url'] = $this->resolvePatientPhotoUrl($patient['photo'] ?? '');

            $appointments = $this->medicalRecordService->getPatientAppointmentsForRecord(
                $patientId,
                $doctorId > 0 ? $doctorId : null
            );
            $requestedAppointmentRaw = trim((string) ($params['appointment_id'] ?? ''));
            $requestedAppointmentId = 0;
            if ($requestedAppointmentRaw !== '') {
                $validatedAppointmentId = filter_var($requestedAppointmentRaw, FILTER_VALIDATE_INT);
                if ($validatedAppointmentId === false || $validatedAppointmentId <= 0) {
                    return ['success' => false, 'error' => 'Valid appointment ID required.', 'code' => 400];
                }
                $requestedAppointmentId = (int) $validatedAppointmentId;
            }

            $selectedAppointment = null;
            if ($requestedAppointmentId > 0) {
                foreach ($appointments as $appointment) {
                    if ((int) ($appointment['appointment_id'] ?? 0) === $requestedAppointmentId) {
                        $selectedAppointment = $appointment;
                        break;
                    }
                }
                if ($selectedAppointment === null) {
                    return ['success' => false, 'error' => 'Appointment not found or inaccessible.', 'code' => 404];
                }
            } else {
                $latestAppointmentId = (int) ($patient['latest_appointment_id'] ?? 0);
                foreach ($appointments as $appointment) {
                    if ((int) ($appointment['appointment_id'] ?? 0) === $latestAppointmentId) {
                        $selectedAppointment = $appointment;
                        break;
                    }
                }
                $selectedAppointment ??= $appointments[0] ?? null;
            }

            $selectedAppointmentId = (int) ($selectedAppointment['appointment_id'] ?? 0);
            $patient['appointments'] = $appointments;
            $patient['selected_appointment'] = $selectedAppointment;
            $patient['selected_appointment_id'] = $selectedAppointmentId;

            $encounter = null;
            $encounterId = (int) ($patient['latest_encounter_id'] ?? 0);
            $wellChildService = new \PediaCare\Services\WellChildEncounterService();
            if ($selectedAppointmentId > 0) {
                $encounter = $wellChildService->getEncounterByAppointment($selectedAppointmentId);
            } elseif ($encounterId > 0) {
                $encounter = $wellChildService->getEncounter($encounterId);
            }

            if (!$encounter) {
                $encounterModel = new \PediaCare\Models\WellChildEncounterModel();
                $encounter = [
                    'patient_id' => $patientId,
                    'milestone_stage' => 'Annual',
                    'physical_exam' => null,
                    'screenings' => null,
                    'immunizations' => [],
                    'vital_signs' => null,
                    'vitals_history' => [],
                    'prescriptions' => [],
                ];

                $db = \PediaCare\Database\DatabaseConnection::getConnection();
                $vitalsStmt = $db->prepare('
                    SELECT pvs.*
                    FROM patient_vital_signs pvs
                    JOIN well_child_encounters wce ON wce.well_child_encounter_id = pvs.well_child_encounter_id
                    JOIN appointments va ON va.appointment_id = wce.appointment_id
                    WHERE va.patient_id = ?' . ($selectedAppointmentId > 0 ? ' AND va.appointment_id = ?' : '') . '
                    ORDER BY pvs.measured_at DESC, pvs.vital_sign_id DESC
                    LIMIT 1
                ');
                $vitalsStmt->execute($selectedAppointmentId > 0 ? [$patientId, $selectedAppointmentId] : [$patientId]);
                $encounter['vital_signs'] = $vitalsStmt->fetch(\PDO::FETCH_ASSOC) ?: null;

                $histStmt = $db->prepare('
                    SELECT pvs.*
                    FROM patient_vital_signs pvs
                    JOIN well_child_encounters wce ON wce.well_child_encounter_id = pvs.well_child_encounter_id
                    JOIN appointments va ON va.appointment_id = wce.appointment_id
                    WHERE va.patient_id = ?
                    ORDER BY pvs.measured_at ASC, pvs.vital_sign_id ASC
                ');
                $histStmt->execute([$patientId]);
                $encounter['vitals_history'] = $histStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

                if ($selectedAppointmentId > 0) {
                    $rxStmt = $db->prepare('SELECT * FROM patient_prescriptions WHERE appointment_id = ? ORDER BY prescription_id DESC');
                    $rxStmt->execute([$selectedAppointmentId]);
                } elseif ($doctorId > 0) {
                    $rxStmt = $db->prepare('
                        SELECT pp.*
                        FROM patient_prescriptions pp
                        JOIN appointments a ON a.appointment_id = pp.appointment_id
                        JOIN slots s ON s.slot_id = a.slot_id
                        WHERE a.patient_id = ? AND s.pediatrician_id = ?
                        ORDER BY pp.prescription_id DESC
                    ');
                    $rxStmt->execute([$patientId, $doctorId]);
                } else {
                    $rxStmt = $db->prepare('
                        SELECT pp.*
                        FROM patient_prescriptions pp
                        JOIN appointments a ON a.appointment_id = pp.appointment_id
                        WHERE a.patient_id = ?
                        ORDER BY pp.prescription_id DESC
                    ');
                    $rxStmt->execute([$patientId]);
                }
                $encounter['prescriptions'] = $rxStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            }

            return [
                'success' => true,
                'data' => [
                    'patient' => $patient,
                    'encounter' => $encounter,
                ],
            ];

        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 400];
        } catch (RuntimeException $e) {
            error_log('MedicalRecordController patient detail error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Unable to load patient record. Please try again.', 'code' => 500];
        } catch (\Throwable $e) {
            error_log('MedicalRecordController unexpected error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'An unexpected error occurred.', 'code' => 500];
        }
    }

    private function resolvePatientPhotoUrl(string $photo): string
    {
        return Router::uploadedFileUrl($photo);
    }
}
