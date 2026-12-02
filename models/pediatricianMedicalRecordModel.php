<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class PediatricianMedicalRecordModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function getKpiSummary(int $doctorId): array
    {
        if ($doctorId <= 0) {
            return [
                'totalPatients' => 0,
                'totalEncounters' => 0,
                'completedCheckups' => 0,
                'activePrescriptions' => 0,
            ];
        }

        try {

            $patientStmt = $this->db->prepare("
                SELECT COUNT(DISTINCT a.patient_id)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE s.pediatrician_id = ?
            ");
            $patientStmt->execute([$doctorId]);
            $totalPatients = (int) $patientStmt->fetchColumn();

            $encounterStmt = $this->db->prepare("
                SELECT COUNT(DISTINCT wce.well_child_encounter_id)
                FROM well_child_encounters wce
                JOIN appointments a ON a.appointment_id = wce.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE s.pediatrician_id = ?
            ");
            $encounterStmt->execute([$doctorId]);
            $totalEncounters = (int) $encounterStmt->fetchColumn();

            $completedStmt = $this->db->prepare("
                SELECT COUNT(DISTINCT a.appointment_id)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE s.pediatrician_id = ?
                  AND a.status = 'Completed'
            ");
            $completedStmt->execute([$doctorId]);
            $completedCheckups = (int) $completedStmt->fetchColumn();

            $prescriptionStmt = $this->db->prepare("
                SELECT COUNT(DISTINCT pp.prescription_id)
                FROM patient_prescriptions pp
                JOIN appointments a ON a.appointment_id = pp.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE s.pediatrician_id = ?
            ");
            $prescriptionStmt->execute([$doctorId]);
            $activePrescriptions = (int) $prescriptionStmt->fetchColumn();

            return [
                'totalPatients' => $totalPatients,
                'totalEncounters' => $totalEncounters,
                'completedCheckups' => $completedCheckups,
                'activePrescriptions' => $activePrescriptions,
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician medical record KPI summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicKpiSummary(): array
    {
        try {

            $patientStmt = $this->db->query("SELECT COUNT(*) FROM patients");
            $totalPatients = (int) $patientStmt->fetchColumn();

            $encounterStmt = $this->db->query("SELECT COUNT(*) FROM well_child_encounters");
            $totalEncounters = (int) $encounterStmt->fetchColumn();

            $completedStmt = $this->db->query("
                SELECT COUNT(*)
                FROM appointments
                WHERE status = 'Completed'
            ");
            $completedCheckups = (int) $completedStmt->fetchColumn();

            $prescriptionStmt = $this->db->query("SELECT COUNT(*) FROM patient_prescriptions");
            $activePrescriptions = (int) $prescriptionStmt->fetchColumn();

            return [
                'totalPatients' => $totalPatients,
                'totalEncounters' => $totalEncounters,
                'completedCheckups' => $completedCheckups,
                'activePrescriptions' => $activePrescriptions,
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinic medical record KPI summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicClinicalCounts(): array
    {
        try {
            return [
                'vitalSigns' => (int) $this->db->query("SELECT COUNT(*) FROM patient_vital_signs")->fetchColumn(),
                'immunizations' => (int) $this->db->query("SELECT COUNT(*) FROM well_child_immunizations")->fetchColumn(),
                'screenings' => (int) $this->db->query("SELECT COUNT(*) FROM well_child_screenings")->fetchColumn(),
                'upcomingNextVisits' => (int) $this->db->query("
                    SELECT COUNT(*)
                    FROM well_child_encounters
                    WHERE next_visit_target_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                ")->fetchColumn(),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinic clinical counts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getUpcomingNextVisits(int $days = 30, int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT w.next_visit_target_date,
                       w.milestone_stage,
                       CONCAT(p.first_name, ' ', COALESCE(CONCAT(p.middle_name, ' '), ''), p.last_name) AS patient_name
                FROM well_child_encounters w
                JOIN appointments a ON a.appointment_id = w.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                WHERE w.next_visit_target_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                ORDER BY w.next_visit_target_date ASC, patient_name ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $days), PDO::PARAM_INT);
            $stmt->bindValue(2, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load upcoming next-visit targets: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientKpiSummary(int $patientId): array
    {
        if ($patientId <= 0) {
            return [
                'totalPatients' => 1,
                'totalEncounters' => 0,
                'completedCheckups' => 0,
                'activePrescriptions' => 0,
            ];
        }

        try {
            $encStmt = $this->db->prepare("
                SELECT COUNT(DISTINCT wce.well_child_encounter_id)
                FROM well_child_encounters wce
                JOIN appointments a ON a.appointment_id = wce.appointment_id
                WHERE a.patient_id = ?
            ");
            $encStmt->execute([$patientId]);
            $totalEncounters = (int) $encStmt->fetchColumn();

            $compStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM appointments
                WHERE patient_id = ? AND status = 'Completed'
            ");
            $compStmt->execute([$patientId]);
            $completedCheckups = (int) $compStmt->fetchColumn();

            $rxStmt = $this->db->prepare("
                SELECT COUNT(DISTINCT pp.prescription_id)
                FROM patient_prescriptions pp
                JOIN appointments a ON a.appointment_id = pp.appointment_id
                WHERE a.patient_id = ?
            ");
            $rxStmt->execute([$patientId]);
            $activePrescriptions = (int) $rxStmt->fetchColumn();

            return [
                'totalPatients' => 1,
                'totalEncounters' => $totalEncounters,
                'completedCheckups' => $completedCheckups,
                'activePrescriptions' => $activePrescriptions,
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient medical record KPI summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientRecords(int $doctorId, string $search = '', string $filterSex = ''): array
    {
        if ($doctorId <= 0) {
            return [];
        }

        try {

            $sql = "
                SELECT
                    p.patient_id,
                    p.first_name,
                    p.middle_name,
                    p.last_name,
                    p.birth_date,
                    p.sex,
                    p.blood_type,
                    p.photo,

                    g.first_name     AS guardian_first_name,
                    g.last_name      AS guardian_last_name,
                    g.contact_number AS guardian_contact,

                    COUNT(DISTINCT a.appointment_id)                         AS total_appointments,
                    SUM(CASE WHEN a.status = 'Completed' THEN 1 ELSE 0 END) AS completed_appointments,
                    MAX(cal.calendar_date)                                   AS last_visit_date,

                    (
                        SELECT a2.status
                        FROM appointments a2
                        JOIN slots s2 ON s2.slot_id = a2.slot_id
                        JOIN calendar cal2 ON cal2.calendar_id = s2.calendar_id
                        WHERE a2.patient_id = p.patient_id AND s2.pediatrician_id = ?
                        ORDER BY cal2.calendar_date DESC, s2.start_time DESC LIMIT 1
                    ) AS last_appointment_status,

                    (
                        SELECT sv.service_name
                        FROM appointments a3
                        JOIN slots s3 ON s3.slot_id = a3.slot_id
                        JOIN calendar cal3 ON cal3.calendar_id = s3.calendar_id
                        LEFT JOIN service sv ON sv.service_id = a3.service_id
                        WHERE a3.patient_id = p.patient_id AND s3.pediatrician_id = ?
                        ORDER BY cal3.calendar_date DESC, s3.start_time DESC LIMIT 1
                    ) AS last_service_name,

                    pv.weight_kg,
                    pv.height_cm,
                    pv.head_circumference_cm,
                    pv.temperature_c,
                    pv.measured_at AS vitals_measured_at,

                    wce.well_child_encounter_id,
                    wce.milestone_stage,
                    wce.clinical_assessment,
                    wce.status     AS encounter_status,
                    wce.updated_at AS encounter_updated_at,

                    (
                        SELECT COUNT(DISTINCT pp.prescription_id)
                        FROM patient_prescriptions pp
                        JOIN appointments ap ON ap.appointment_id = pp.appointment_id
                        JOIN slots sp ON sp.slot_id = ap.slot_id
                        WHERE ap.patient_id = p.patient_id AND sp.pediatrician_id = ?
                    ) AS prescription_count

                FROM patients p
                JOIN guardians g   ON g.guardian_id   = p.guardian_id
                JOIN appointments a ON a.patient_id   = p.patient_id
                JOIN slots s        ON s.slot_id       = a.slot_id
                JOIN calendar cal   ON cal.calendar_id = s.calendar_id

                LEFT JOIN patient_vital_signs pv ON pv.vital_sign_id = (
                    SELECT pvs.vital_sign_id FROM patient_vital_signs pvs
                    JOIN well_child_encounters pvs_w ON pvs_w.well_child_encounter_id = pvs.well_child_encounter_id
                    JOIN appointments pvs_a ON pvs_a.appointment_id = pvs_w.appointment_id
                    WHERE pvs_a.patient_id = p.patient_id
                    ORDER BY COALESCE(pvs.measured_at, pvs.created_at) DESC, pvs.vital_sign_id DESC
                    LIMIT 1
                )

                LEFT JOIN well_child_encounters wce ON wce.well_child_encounter_id = (
                    SELECT wce2.well_child_encounter_id
                    FROM well_child_encounters wce2
                    JOIN appointments a4 ON a4.appointment_id = wce2.appointment_id
                    JOIN slots s4 ON s4.slot_id = a4.slot_id
                    WHERE a4.patient_id = p.patient_id AND s4.pediatrician_id = ?
                    ORDER BY wce2.updated_at DESC, wce2.well_child_encounter_id DESC LIMIT 1
                )

                WHERE s.pediatrician_id = ?
            ";

            $params = [$doctorId, $doctorId, $doctorId, $doctorId, $doctorId];

            if ($search !== '') {
                $searchTerm = trim($search);
                $searchWords = preg_split('/\s+/', $searchTerm);

                $searchConditions = [];
                foreach ($searchWords as $word) {
                    if ($word === '') continue;
                    $pattern = '%' . $word . '%';

                    $conditions = [
                        'p.patient_id LIKE ?',
                        'p.first_name LIKE ?',
                        'p.middle_name LIKE ?',
                        'p.last_name LIKE ?',
                        'p.contact_number LIKE ?',
                        'g.first_name LIKE ?',
                        'g.last_name LIKE ?',
                        'g.contact_number LIKE ?',
                    ];

                    $searchConditions[] = '(' . implode(' OR ', $conditions) . ')';
                    $params = array_merge($params, array_fill(0, count($conditions), $pattern));
                }

                if (!empty($searchConditions)) {
                    $sql .= ' AND (' . implode(' AND ', $searchConditions) . ')';
                }
            }

            if ($filterSex !== '') {
                $sql .= " AND p.sex = ?";
                $params[] = $filterSex;
            }

            $sql .= "
                GROUP BY
                    p.patient_id, p.first_name, p.middle_name, p.last_name,
                    p.birth_date, p.sex, p.blood_type, p.photo,
                    g.first_name, g.last_name, g.contact_number,
                    pv.vital_sign_id, pv.weight_kg, pv.height_cm,
                    pv.head_circumference_cm, pv.temperature_c, pv.measured_at,
                    wce.well_child_encounter_id, wce.milestone_stage,
                    wce.clinical_assessment, wce.status, wce.updated_at
                ORDER BY last_visit_date DESC, p.last_name ASC, p.first_name ASC
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician patient medical records: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTotalPatientCount(int $doctorId): int
    {
        if ($doctorId <= 0) {
            return 0;
        }
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT a.patient_id)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE s.pediatrician_id = ?
            ");
            $stmt->execute([$doctorId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function getPatientDetail(int $doctorId, int $patientId): ?array
    {
        if ($doctorId <= 0 || $patientId <= 0) {
            return null;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT
                    p.patient_id,
                    p.first_name,
                    p.middle_name,
                    p.last_name,
                    p.birth_date,
                    p.birth_time,
                    p.sex,
                    p.blood_type,
                    p.photo,
                    p.address,
                    p.contact_number,
                    p.philhealth_no,
                    p.created_at,

                    g.guardian_id,
                    g.first_name     AS guardian_first_name,
                    g.middle_name    AS guardian_middle_name,
                    g.last_name      AS guardian_last_name,
                    g.relationship   AS guardian_relationship,
                    g.contact_number AS guardian_contact,
                    g.address        AS guardian_address,

                    (
                        SELECT a.appointment_id
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_id,

                    (
                        SELECT cal.calendar_date
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_date,

                    (
                        SELECT s.start_time
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_start_time,

                    (
                        SELECT s.end_time
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_end_time,

                    (
                        SELECT sv.service_name
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        LEFT JOIN service sv ON sv.service_id = a.service_id
                        WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_service_name,

                    (
                        SELECT a.remarks
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_remarks,

                    (
                        SELECT wce.well_child_encounter_id
                        FROM well_child_encounters wce
                        JOIN appointments a ON a.appointment_id = wce.appointment_id
                        JOIN slots s ON s.slot_id = a.slot_id
                        WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                        ORDER BY wce.updated_at DESC, wce.well_child_encounter_id DESC LIMIT 1
                    ) AS latest_encounter_id

                FROM patients p
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                WHERE p.patient_id = ?
                  AND EXISTS (
                      SELECT 1 FROM appointments a
                      JOIN slots s ON s.slot_id = a.slot_id
                      WHERE a.patient_id = p.patient_id AND s.pediatrician_id = ?
                  )
                LIMIT 1
            ");

            $stmt->execute([
                $doctorId, $doctorId, $doctorId, $doctorId,
                $doctorId, $doctorId, $doctorId,
                $patientId, $doctorId
            ]);

            $patient = $stmt->fetch(PDO::FETCH_ASSOC);
            return $patient ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to fetch patient detail: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientDetailForPatient(int $patientId): ?array
    {
        if ($patientId <= 0) {
            return null;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT
                    p.patient_id,
                    p.first_name,
                    p.middle_name,
                    p.last_name,
                    p.birth_date,
                    p.birth_time,
                    p.sex,
                    p.blood_type,
                    p.photo,
                    p.address,
                    p.contact_number,
                    p.philhealth_no,
                    p.created_at,

                    g.guardian_id,
                    g.first_name     AS guardian_first_name,
                    g.middle_name    AS guardian_middle_name,
                    g.last_name      AS guardian_last_name,
                    g.relationship   AS guardian_relationship,
                    g.contact_number AS guardian_contact,
                    g.address        AS guardian_address,

                    (
                        SELECT a.appointment_id
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_id,

                    (
                        SELECT cal.calendar_date
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_date,

                    (
                        SELECT s.start_time
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_start_time,

                    (
                        SELECT s.end_time
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_end_time,

                    (
                        SELECT sv.service_name
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        LEFT JOIN service sv ON sv.service_id = a.service_id
                        WHERE a.patient_id = p.patient_id
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_service_name,

                    (
                        SELECT a.remarks
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        JOIN calendar cal ON cal.calendar_id = s.calendar_id
                        WHERE a.patient_id = p.patient_id
                        ORDER BY cal.calendar_date DESC, s.start_time DESC LIMIT 1
                    ) AS latest_appointment_remarks,

                    (
                        SELECT wce.well_child_encounter_id
                        FROM well_child_encounters wce
                        JOIN appointments a ON a.appointment_id = wce.appointment_id
                        WHERE a.patient_id = p.patient_id
                        ORDER BY wce.updated_at DESC, wce.well_child_encounter_id DESC LIMIT 1
                    ) AS latest_encounter_id

                FROM patients p
                LEFT JOIN guardians g ON g.guardian_id = p.guardian_id
                WHERE p.patient_id = ?
                LIMIT 1
            ");

            $stmt->execute([$patientId]);
            $patient = $stmt->fetch(PDO::FETCH_ASSOC);
            return $patient ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to fetch patient detail for patient: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientAppointmentsForRecord(int $patientId, ?int $doctorId = null): array
    {
        if ($patientId <= 0 || ($doctorId !== null && $doctorId <= 0)) {
            return [];
        }

        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $params = [$patientId];
            if ($doctorId !== null) {
                $params[] = $doctorId;
            }

            $stmt = $this->db->prepare("
                SELECT
                    a.appointment_id,
                    a.status AS appointment_status,
                    a.booking_type,
                    a.remarks,
                    c.calendar_date AS appointment_date,
                    s.start_time,
                    s.end_time,
                    COALESCE(sv.service_name, 'Consultation') AS service_name
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar c ON c.calendar_id = s.calendar_id
                LEFT JOIN service sv ON sv.service_id = a.service_id
                WHERE a.patient_id = ?{$doctorFilter}
                ORDER BY c.calendar_date DESC, s.start_time DESC, a.appointment_id DESC
            ");
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to fetch patient appointment history: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRecordForPatientSelf(int $patientId, string $search = '', string $filterSex = ''): array
    {
        if ($patientId <= 0) {
            return [];
        }

        try {
            $sql = "
                SELECT
                    p.patient_id,
                    p.first_name,
                    p.middle_name,
                    p.last_name,
                    p.birth_date,
                    p.sex,
                    p.blood_type,
                    p.photo,

                    g.first_name     AS guardian_first_name,
                    g.last_name      AS guardian_last_name,
                    g.contact_number AS guardian_contact,

                    COUNT(DISTINCT a.appointment_id)                         AS total_appointments,
                    SUM(CASE WHEN a.status = 'Completed' THEN 1 ELSE 0 END) AS completed_appointments,
                    MAX(cal.calendar_date)                                   AS last_visit_date,

                    (
                        SELECT a2.status
                        FROM appointments a2
                        JOIN slots s2 ON s2.slot_id = a2.slot_id
                        JOIN calendar cal2 ON cal2.calendar_id = s2.calendar_id
                        WHERE a2.patient_id = p.patient_id
                        ORDER BY cal2.calendar_date DESC, s2.start_time DESC LIMIT 1
                    ) AS last_appointment_status,

                    (
                        SELECT sv.service_name
                        FROM appointments a3
                        JOIN slots s3 ON s3.slot_id = a3.slot_id
                        JOIN calendar cal3 ON cal3.calendar_id = s3.calendar_id
                        LEFT JOIN service sv ON sv.service_id = a3.service_id
                        WHERE a3.patient_id = p.patient_id
                        ORDER BY cal3.calendar_date DESC, s3.start_time DESC LIMIT 1
                    ) AS last_service_name,

                    pv.weight_kg,
                    pv.height_cm,
                    pv.head_circumference_cm,
                    pv.temperature_c,
                    pv.measured_at AS vitals_measured_at,

                    wce.well_child_encounter_id,
                    wce.milestone_stage,
                    wce.clinical_assessment,
                    wce.status     AS encounter_status,
                    wce.updated_at AS encounter_updated_at,

                    (
                        SELECT COUNT(DISTINCT pp.prescription_id)
                        FROM patient_prescriptions pp
                        JOIN appointments ap ON ap.appointment_id = pp.appointment_id
                        WHERE ap.patient_id = p.patient_id
                    ) AS prescription_count

                FROM patients p
                LEFT JOIN guardians g   ON g.guardian_id   = p.guardian_id
                LEFT JOIN appointments a ON a.patient_id   = p.patient_id
                LEFT JOIN slots s        ON s.slot_id       = a.slot_id
                LEFT JOIN calendar cal   ON cal.calendar_id = s.calendar_id

                LEFT JOIN patient_vital_signs pv ON pv.vital_sign_id = (
                    SELECT pvs.vital_sign_id FROM patient_vital_signs pvs
                    JOIN well_child_encounters pvs_w ON pvs_w.well_child_encounter_id = pvs.well_child_encounter_id
                    JOIN appointments pvs_a ON pvs_a.appointment_id = pvs_w.appointment_id
                    WHERE pvs_a.patient_id = p.patient_id
                    ORDER BY COALESCE(pvs.measured_at, pvs.created_at) DESC, pvs.vital_sign_id DESC
                    LIMIT 1
                )

                LEFT JOIN well_child_encounters wce ON wce.well_child_encounter_id = (
                    SELECT wce2.well_child_encounter_id
                    FROM well_child_encounters wce2
                    JOIN appointments a4 ON a4.appointment_id = wce2.appointment_id
                    WHERE a4.patient_id = p.patient_id
                    ORDER BY wce2.updated_at DESC, wce2.well_child_encounter_id DESC LIMIT 1
                )

                WHERE p.patient_id = ?
            ";

            $params = [$patientId];

            if ($search !== '') {
                $searchTerm = trim($search);
                $searchWords = preg_split('/\s+/', $searchTerm);

                $searchConditions = [];
                foreach ($searchWords as $word) {
                    if ($word === '') continue;
                    $pattern = '%' . $word . '%';

                    $conditions = [
                        'p.patient_id LIKE ?',
                        'p.first_name LIKE ?',
                        'p.middle_name LIKE ?',
                        'p.last_name LIKE ?',
                        'p.contact_number LIKE ?',
                        'g.first_name LIKE ?',
                        'g.last_name LIKE ?',
                        'g.contact_number LIKE ?',
                    ];

                    $searchConditions[] = '(' . implode(' OR ', $conditions) . ')';
                    $params = array_merge($params, array_fill(0, count($conditions), $pattern));
                }

                if (!empty($searchConditions)) {
                    $sql .= ' AND (' . implode(' AND ', $searchConditions) . ')';
                }
            }

            if ($filterSex !== '') {
                $sql .= " AND p.sex = ?";
                $params[] = $filterSex;
            }

            $sql .= "
                GROUP BY
                    p.patient_id, p.first_name, p.middle_name, p.last_name,
                    p.birth_date, p.sex, p.blood_type, p.photo,
                    g.first_name, g.last_name, g.contact_number,
                    pv.vital_sign_id, pv.weight_kg, pv.height_cm,
                    pv.head_circumference_cm, pv.temperature_c, pv.measured_at,
                    wce.well_child_encounter_id, wce.milestone_stage,
                    wce.clinical_assessment, wce.status, wce.updated_at
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient record self: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAllPatientRecords(string $search = '', string $filterSex = ''): array
    {
        try {
            $sql = "
                SELECT
                    p.patient_id,
                    p.first_name,
                    p.middle_name,
                    p.last_name,
                    p.birth_date,
                    p.sex,
                    p.blood_type,
                    p.photo,

                    g.first_name     AS guardian_first_name,
                    g.last_name      AS guardian_last_name,
                    g.contact_number AS guardian_contact,

                    COUNT(DISTINCT a.appointment_id)                         AS total_appointments,
                    SUM(CASE WHEN a.status = 'Completed' THEN 1 ELSE 0 END) AS completed_appointments,
                    MAX(cal.calendar_date)                                   AS last_visit_date,

                    (
                        SELECT a2.status
                        FROM appointments a2
                        JOIN slots s2 ON s2.slot_id = a2.slot_id
                        JOIN calendar cal2 ON cal2.calendar_id = s2.calendar_id
                        WHERE a2.patient_id = p.patient_id
                        ORDER BY cal2.calendar_date DESC, s2.start_time DESC LIMIT 1
                    ) AS last_appointment_status,

                    (
                        SELECT sv.service_name
                        FROM appointments a3
                        JOIN slots s3 ON s3.slot_id = a3.slot_id
                        JOIN calendar cal3 ON cal3.calendar_id = s3.calendar_id
                        LEFT JOIN service sv ON sv.service_id = a3.service_id
                        WHERE a3.patient_id = p.patient_id
                        ORDER BY cal3.calendar_date DESC, s3.start_time DESC LIMIT 1
                    ) AS last_service_name,

                    pv.weight_kg,
                    pv.height_cm,
                    pv.head_circumference_cm,
                    pv.temperature_c,
                    pv.measured_at AS vitals_measured_at,

                    wce.well_child_encounter_id,
                    wce.milestone_stage,
                    wce.clinical_assessment,
                    wce.status     AS encounter_status,
                    wce.updated_at AS encounter_updated_at,

                    (
                        SELECT COUNT(DISTINCT pp.prescription_id)
                        FROM patient_prescriptions pp
                        JOIN appointments ap ON ap.appointment_id = pp.appointment_id
                        WHERE ap.patient_id = p.patient_id
                    ) AS prescription_count

                FROM patients p
                LEFT JOIN guardians g   ON g.guardian_id   = p.guardian_id
                LEFT JOIN appointments a ON a.patient_id   = p.patient_id
                LEFT JOIN slots s        ON s.slot_id       = a.slot_id
                LEFT JOIN calendar cal   ON cal.calendar_id = s.calendar_id

                LEFT JOIN patient_vital_signs pv ON pv.vital_sign_id = (
                    SELECT pvs.vital_sign_id FROM patient_vital_signs pvs
                    JOIN well_child_encounters pvs_w ON pvs_w.well_child_encounter_id = pvs.well_child_encounter_id
                    JOIN appointments pvs_a ON pvs_a.appointment_id = pvs_w.appointment_id
                    WHERE pvs_a.patient_id = p.patient_id
                    ORDER BY COALESCE(pvs.measured_at, pvs.created_at) DESC, pvs.vital_sign_id DESC
                    LIMIT 1
                )

                LEFT JOIN well_child_encounters wce ON wce.well_child_encounter_id = (
                    SELECT wce2.well_child_encounter_id
                    FROM well_child_encounters wce2
                    JOIN appointments a4 ON a4.appointment_id = wce2.appointment_id
                    WHERE a4.patient_id = p.patient_id
                    ORDER BY wce2.updated_at DESC, wce2.well_child_encounter_id DESC LIMIT 1
                )

                WHERE 1=1
            ";

            $params = [];

            if ($search !== '') {
                $searchTerm = trim($search);
                $searchWords = preg_split('/\s+/', $searchTerm);

                $searchConditions = [];
                foreach ($searchWords as $word) {
                    if ($word === '') continue;
                    $pattern = '%' . $word . '%';

                    $conditions = [
                        'p.patient_id LIKE ?',
                        'p.first_name LIKE ?',
                        'p.middle_name LIKE ?',
                        'p.last_name LIKE ?',
                        'p.contact_number LIKE ?',
                        'g.first_name LIKE ?',
                        'g.last_name LIKE ?',
                        'g.contact_number LIKE ?',
                    ];

                    $searchConditions[] = '(' . implode(' OR ', $conditions) . ')';
                    $params = array_merge($params, array_fill(0, count($conditions), $pattern));
                }

                if (!empty($searchConditions)) {
                    $sql .= ' AND (' . implode(' AND ', $searchConditions) . ')';
                }
            }

            if ($filterSex !== '') {
                $sql .= " AND p.sex = ?";
                $params[] = $filterSex;
            }

            $sql .= "
                GROUP BY
                    p.patient_id, p.first_name, p.middle_name, p.last_name,
                    p.birth_date, p.sex, p.blood_type, p.photo,
                    g.first_name, g.last_name, g.contact_number,
                    pv.vital_sign_id, pv.weight_kg, pv.height_cm,
                    pv.head_circumference_cm, pv.temperature_c, pv.measured_at,
                    wce.well_child_encounter_id, wce.milestone_stage,
                    wce.clinical_assessment, wce.status, wce.updated_at
                ORDER BY last_visit_date DESC, p.last_name ASC, p.first_name ASC
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinic patient records: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTotalClinicPatientCount(): int
    {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) FROM patients");
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}
