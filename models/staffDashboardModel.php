<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use DateTimeImmutable;
use PediaCare\Database\DatabaseConnection;

class StaffDashboardModel
{
    private const ABNORMAL_VITALS_CONDITION = '(temperature_c >= 38 OR (oxygen_saturation_pct IS NOT NULL AND oxygen_saturation_pct < 95) OR (pulse_rate_bpm IS NOT NULL AND (pulse_rate_bpm >= 140 OR pulse_rate_bpm <= 55)))';

    private const SCREENING_FLAG_CONDITION = "(
        (asq_developmental_result IS NOT NULL AND (asq_developmental_result LIKE '%Concern%' OR asq_developmental_result LIKE '%Priority%' OR asq_developmental_result LIKE '%Delay%'))
        OR (mchat_autism_result IS NOT NULL AND (mchat_autism_result LIKE '%Borderline%' OR mchat_autism_result LIKE '%Moderate%' OR mchat_autism_result LIKE '%High%' OR mchat_autism_result LIKE '%Delay%'))
        OR (vision_screening_result IS NOT NULL AND (vision_screening_result LIKE '%Borderline%' OR vision_screening_result LIKE '%Concern%' OR vision_screening_result LIKE '%Urgent%' OR vision_screening_result LIKE '%Delay%'))
        OR (hearing_screening_result IS NOT NULL AND (hearing_screening_result LIKE '%Borderline%' OR hearing_screening_result LIKE '%Concern%' OR hearing_screening_result LIKE '%Urgent%' OR hearing_screening_result LIKE '%Delay%'))
        OR (anemia_risk_level IS NOT NULL AND (anemia_risk_level LIKE '%Mild%' OR anemia_risk_level LIKE '%Moderate%' OR anemia_risk_level LIKE '%High%' OR anemia_risk_level LIKE '%Delay%'))
        OR (lead_risk_level IS NOT NULL AND (lead_risk_level LIKE '%Possible%' OR lead_risk_level LIKE '%Elevated%' OR lead_risk_level LIKE '%High%' OR lead_risk_level LIKE '%Delay%'))
        OR (gross_motor_status IS NOT NULL AND (gross_motor_status LIKE '%Needs Practice%' OR gross_motor_status LIKE '%Behind%' OR gross_motor_status LIKE '%Delay%'))
        OR (fine_motor_status IS NOT NULL AND (fine_motor_status LIKE '%Needs Practice%' OR fine_motor_status LIKE '%Behind%' OR fine_motor_status LIKE '%Delay%'))
        OR (language_status IS NOT NULL AND (language_status LIKE '%Needs Practice%' OR language_status LIKE '%Behind%' OR language_status LIKE '%Delay%'))
        OR (social_emotional_status IS NOT NULL AND (social_emotional_status LIKE '%Needs Practice%' OR social_emotional_status LIKE '%Behind%' OR social_emotional_status LIKE '%Delay%'))
    )";

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function getSummary(): array
    {
        try {
            $today = $this->row("
                SELECT
                    COUNT(*) AS total_appointments,
                    COALESCE(SUM(a.status = 'Scheduled'), 0) AS scheduled_today,
                    COALESCE(SUM(a.status = 'Arrived'), 0) AS arrived_today,
                    COALESCE(SUM(a.status = 'Completed'), 0) AS completed_today,
                    COALESCE(SUM(a.status = 'Cancelled'), 0) AS cancelled_today,
                    COALESCE(SUM(a.status = 'Missed'), 0) AS missed_today,
                    COALESCE(SUM(a.booking_type = 'Walk-in'), 0) AS walk_ins_today,
                    COALESCE(SUM(a.booking_type = 'Online'), 0) AS online_today
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date = CURDATE()
            ");

            $queue = $this->row("
                SELECT
                    COUNT(*) AS queued_today,
                    COALESCE(SUM(q.queue_status = 'Waiting'), 0) AS waiting_now,
                    COALESCE(SUM(q.queue_status = 'In Progress'), 0) AS in_consultation,
                    COALESCE(SUM(q.queue_status = 'Done'), 0) AS served_today,
                    COALESCE(SUM(q.queue_status = 'Skipped'), 0) AS skipped_today,
                    COALESCE(MAX(q.queue_number), 0) AS last_queue_number
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date = CURDATE()
            ");

            $awaitingCheckIn = $this->scalar("
                SELECT COUNT(*)
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE cal.calendar_date = CURDATE()
                  AND a.status = 'Scheduled'
                  AND q.queue_id IS NULL
            ");

            $slotsToday = $this->row("
                SELECT
                    COALESCE(SUM(s.status = 'Available'), 0) AS available_slots_today,
                    COALESCE(SUM(s.status IN ('Booked_Online', 'Booked_WalkIn')), 0) AS booked_slots_today,
                    COUNT(*) AS total_slots_today
                FROM slots s
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date = CURDATE()
                  AND cal.is_open = 1
            ");

            $registry = $this->row("
                SELECT
                    COUNT(*) AS total_patients,
                    COALESCE(SUM(created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')), 0) AS new_patients_this_month,
                    COALESCE(SUM(created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)), 0) AS new_patients_this_week,
                    COALESCE(SUM(photo IS NOT NULL AND photo <> ''), 0) AS patients_with_photo
                FROM patients
            ");

            $clinical = $this->row("
                SELECT
                    (SELECT COUNT(*) FROM guardians) AS total_guardians,
                    (SELECT COUNT(*) FROM well_child_encounters) AS total_encounters,
                    (SELECT COUNT(*) FROM well_child_encounters WHERE status = 'Completed') AS completed_encounters,
                    (SELECT COUNT(*) FROM well_child_encounters WHERE status = 'Draft') AS draft_encounters,
                    (SELECT COUNT(*) FROM well_child_encounters
                      WHERE status = 'Completed' AND DATE(created_at) = CURDATE()) AS encounters_today,
                    (SELECT COUNT(*) FROM patient_vital_signs) AS vitals_recorded,
                    (SELECT COUNT(*) FROM patient_vital_signs WHERE DATE(measured_at) = CURDATE()) AS vitals_today
            ");

            $payments = $this->row("
                SELECT
                    COALESCE(SUM(CASE WHEN status = 'Completed' AND DATE_FORMAT(paid_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN amount ELSE 0 END), 0) AS collected_this_month,
                    COALESCE(SUM(CASE WHEN status = 'Completed' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN amount ELSE 0 END), 0) AS collected_this_week,
                    COALESCE(SUM(CASE WHEN status = 'Completed' THEN amount ELSE 0 END), 0) AS collected_all_time,
                    COALESCE(SUM(CASE WHEN status = 'Completed' AND payment_method <> 'Cash' THEN amount ELSE 0 END), 0) AS non_cash_all_time,
                    COALESCE(SUM(status = 'Pending'), 0) AS pending_payments,
                    COUNT(*) AS payment_count
                FROM payments
            ");

            $people = $this->row("
                SELECT
                    (SELECT COUNT(*) FROM pediatricians) AS total_pediatricians,
                    (SELECT COUNT(*) FROM pediatricians WHERE status = 'Active') AS active_pediatricians,
                    (SELECT COUNT(*) FROM pediatricians WHERE status = 'On Leave') AS pediatricians_on_leave,
                    (SELECT COUNT(*) FROM staff WHERE status = 'Active') AS active_staff,
                    (SELECT COUNT(*) FROM service) AS total_services,
                    (SELECT COUNT(*) FROM users WHERE role = 'Patient' AND status = 'Active') AS active_patient_accounts
            ");

            return [
                'totalAppointmentsToday' => (int) ($today['total_appointments'] ?? 0),
                'scheduledToday' => (int) ($today['scheduled_today'] ?? 0),
                'arrivedToday' => (int) ($today['arrived_today'] ?? 0),
                'completedToday' => (int) ($today['completed_today'] ?? 0),
                'cancelledToday' => (int) ($today['cancelled_today'] ?? 0),
                'missedToday' => (int) ($today['missed_today'] ?? 0),
                'walkInsToday' => (int) ($today['walk_ins_today'] ?? 0),
                'onlineToday' => (int) ($today['online_today'] ?? 0),
                'queuedToday' => (int) ($queue['queued_today'] ?? 0),
                'waitingNow' => (int) ($queue['waiting_now'] ?? 0),
                'inConsultation' => (int) ($queue['in_consultation'] ?? 0),
                'activeQueue' => (int) ($queue['waiting_now'] ?? 0) + (int) ($queue['in_consultation'] ?? 0),
                'servedToday' => (int) ($queue['served_today'] ?? 0),
                'skippedToday' => (int) ($queue['skipped_today'] ?? 0),
                'lastQueueNumber' => (int) ($queue['last_queue_number'] ?? 0),
                'awaitingCheckIn' => $awaitingCheckIn,
                'availableSlotsToday' => (int) ($slotsToday['available_slots_today'] ?? 0),
                'bookedSlotsToday' => (int) ($slotsToday['booked_slots_today'] ?? 0),
                'totalPatients' => (int) ($registry['total_patients'] ?? 0),
                'newPatientsThisMonth' => (int) ($registry['new_patients_this_month'] ?? 0),
                'newPatientsThisWeek' => (int) ($registry['new_patients_this_week'] ?? 0),
                'patientsWithPhoto' => (int) ($registry['patients_with_photo'] ?? 0),
                'totalGuardians' => (int) ($clinical['total_guardians'] ?? 0),
                'totalEncounters' => (int) ($clinical['total_encounters'] ?? 0),
                'completedEncounters' => (int) ($clinical['completed_encounters'] ?? 0),
                'draftEncounters' => (int) ($clinical['draft_encounters'] ?? 0),
                'encountersToday' => (int) ($clinical['encounters_today'] ?? 0),
                'vitalsRecorded' => (int) ($clinical['vitals_recorded'] ?? 0),
                'vitalsToday' => (int) ($clinical['vitals_today'] ?? 0),
                'totalPediatricians' => (int) ($people['total_pediatricians'] ?? 0),
                'activePediatricians' => (int) ($people['active_pediatricians'] ?? 0),
                'pediatriciansOnLeave' => (int) ($people['pediatricians_on_leave'] ?? 0),
                'activeStaff' => (int) ($people['active_staff'] ?? 0),
                'totalServices' => (int) ($people['total_services'] ?? 0),
                'activePatientAccounts' => (int) ($people['active_patient_accounts'] ?? 0),
                'collectedThisMonth' => (float) ($payments['collected_this_month'] ?? 0),
                'collectedThisWeek' => (float) ($payments['collected_this_week'] ?? 0),
                'totalCollected' => (float) ($payments['collected_all_time'] ?? 0),
                'nonCashCollected' => (float) ($payments['non_cash_all_time'] ?? 0),
                'totalPayments' => (int) ($payments['payment_count'] ?? 0),
                'upcomingAppointments' => $this->scalar("
                    SELECT COUNT(*)
                    FROM appointments a
                    JOIN slots s ON s.slot_id = a.slot_id
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    WHERE cal.calendar_date >= CURDATE()
                      AND a.status = 'Scheduled'
                      AND TIMESTAMP(cal.calendar_date, s.end_time) >= NOW()
                "),
                'lifetimeCompleted' => $this->scalar("SELECT COUNT(*) FROM appointments WHERE status = 'Completed'"),
                'lifetimeAppointments' => $this->scalar("SELECT COUNT(*) FROM appointments"),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load staff dashboard summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getMonthlyActivity(int $months = 6): array
    {
        try {
            $monthCount = max(1, min(12, $months));
            $windowStart = "DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL " . ($monthCount - 1) . ' MONTH)';

            $appointments = $this->keyedByMonth("
                SELECT DATE_FORMAT(cal.calendar_date, '%Y-%m') AS month_key, COUNT(*) AS total
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date >= {$windowStart}
                GROUP BY month_key
            ");

            $encounters = $this->keyedByMonth("
                SELECT DATE_FORMAT(c.created_at, '%Y-%m') AS month_key, COUNT(*) AS total
                FROM well_child_encounters c
                WHERE c.status = 'Completed' AND DATE(c.created_at) >= {$windowStart}
                GROUP BY month_key
            ");

            $income = $this->keyedByMonth("
                SELECT DATE_FORMAT(p.paid_at, '%Y-%m') AS month_key, COALESCE(SUM(p.amount), 0) AS total
                FROM payments p
                WHERE p.status = 'Completed' AND DATE(p.paid_at) >= {$windowStart}
                GROUP BY month_key
            ");

            $newPatients = $this->keyedByMonth("
                SELECT DATE_FORMAT(pa.created_at, '%Y-%m') AS month_key, COUNT(*) AS total
                FROM patients pa
                WHERE pa.created_at >= {$windowStart}
                GROUP BY month_key
            ");

            $labels = [];
            $keys = [];
            $firstMonth = new DateTimeImmutable('first day of this month');
            for ($offset = $monthCount - 1; $offset >= 0; $offset--) {
                $month = $firstMonth->modify("-{$offset} months");
                $keys[] = $month->format('Y-m');
                $labels[] = $month->format('M Y');
            }

            $zeroFill = static fn (array $source): array => array_map(
                static fn (string $key) => $source[$key] ?? 0,
                $keys
            );

            return [
                'labels' => $labels,
                'appointments' => $zeroFill($appointments),
                'encounters' => $zeroFill($encounters),
                'income' => $zeroFill($income),
                'newPatients' => $zeroFill($newPatients),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load staff monthly activity: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getQueueStatusBreakdown(): array
    {
        try {
            $rows = $this->db->query("
                SELECT q.queue_status AS status, COUNT(*) AS total
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date = CURDATE()
                GROUP BY status
            ")->fetchAll(PDO::FETCH_ASSOC);

            $counts = ['Waiting' => 0, 'In Progress' => 0, 'Done' => 0, 'Skipped' => 0];
            foreach ($rows as $row) {
                $status = (string) ($row['status'] ?? '');
                if (isset($counts[$status])) {
                    $counts[$status] = (int) $row['total'];
                }
            }

            return [
                'labels' => array_keys($counts),
                'series' => array_values($counts),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load queue status breakdown: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAppointmentStatusBreakdown(): array
    {
        try {
            $rows = $this->db->query("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);

            $counts = ['Scheduled' => 0, 'Arrived' => 0, 'Completed' => 0, 'Cancelled' => 0, 'Missed' => 0];
            foreach ($rows as $row) {
                $status = (string) ($row['status'] ?? '');
                if (isset($counts[$status])) {
                    $counts[$status] = (int) $row['total'];
                }
            }

            return [
                'labels' => array_keys($counts),
                'series' => array_values($counts),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load appointment status breakdown: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPaymentMethodBreakdown(int $months = 6): array
    {
        try {
            $monthCount = max(1, min(24, $months));
            $stmt = $this->db->prepare("
                SELECT COALESCE(NULLIF(p.payment_method, ''), 'Other') AS method,
                       COUNT(*) AS receipt_count,
                       COALESCE(SUM(p.amount), 0) AS total_amount
                FROM payments p
                WHERE p.status = 'Completed'
                  AND DATE(p.paid_at) >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL ? MONTH)
                GROUP BY method
                ORDER BY total_amount DESC
            ");
            $stmt->bindValue(1, $monthCount - 1, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'labels' => array_map(static fn (array $row): string => (string) $row['method'], $rows),
                'series' => array_map(static fn (array $row): float => (float) $row['total_amount'], $rows),
                'counts' => array_map(static fn (array $row): int => (int) $row['receipt_count'], $rows),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load payment method analytics: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getServiceMix(int $months = 6): array
    {
        try {
            $monthCount = max(1, min(24, $months));
            $stmt = $this->db->prepare("
                SELECT COALESCE(sv.service_name, 'General Consultation') AS service_name,
                       COUNT(*) AS appointment_count
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                LEFT JOIN service sv ON sv.service_id = a.service_id
                WHERE cal.calendar_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL ? MONTH)
                GROUP BY service_name
                ORDER BY appointment_count DESC, service_name ASC
                LIMIT 6
            ");
            $stmt->bindValue(1, $monthCount - 1, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'labels' => array_map(static fn (array $row): string => (string) $row['service_name'], $rows),
                'series' => array_map(static fn (array $row): int => (int) $row['appointment_count'], $rows),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load service mix analytics: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientRegistryAnalytics(): array
    {
        try {
            $sexRows = $this->db->query("
                SELECT sex, COUNT(*) AS total
                FROM patients
                GROUP BY sex
                ORDER BY total DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $ageRows = $this->db->query("
                SELECT age_group, COUNT(*) AS total
                FROM (
                    SELECT CASE
                        WHEN TIMESTAMPDIFF(MONTH, birth_date, CURDATE()) < 12 THEN 'Under 1 year'
                        WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) <= 5 THEN '1 - 5 years'
                        WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) <= 12 THEN '6 - 12 years'
                        ELSE '13 - 18 years'
                    END AS age_group
                    FROM patients
                ) grouped
                GROUP BY age_group
                ORDER BY FIELD(age_group, 'Under 1 year', '1 - 5 years', '6 - 12 years', '13 - 18 years')
            ")->fetchAll(PDO::FETCH_ASSOC);

            return [
                'sex' => [
                    'labels' => array_map(static fn (array $row): string => (string) $row['sex'], $sexRows),
                    'series' => array_map(static fn (array $row): int => (int) $row['total'], $sexRows),
                ],
                'ages' => [
                    'labels' => array_map(static fn (array $row): string => (string) $row['age_group'], $ageRows),
                    'series' => array_map(static fn (array $row): int => (int) $row['total'], $ageRows),
                ],
                'chartCoverage' => (int) $this->db->query("
                    SELECT COUNT(*) FROM patients pa
                    WHERE EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id = pa.patient_id)
                ")->fetchColumn(),
                'recordedGuardians' => (int) $this->db->query("
                    SELECT COUNT(*) FROM guardians g
                    WHERE EXISTS (SELECT 1 FROM patients pa WHERE pa.guardian_id = g.guardian_id)
                ")->fetchColumn(),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient registry analytics: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRecentReceipts(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT p.payment_id,
                       p.receipt_number,
                       p.amount,
                       p.payment_method,
                       p.paid_at,
                       p.status,
                       i.invoice_number,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name
                FROM payments p
                JOIN patient_invoices i ON i.invoice_id = p.invoice_id
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                WHERE p.status = 'Completed'
                ORDER BY p.paid_at DESC, p.payment_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load recent receipts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getOutstandingInvoices(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT i.invoice_id,
                       i.invoice_number,
                       i.status,
                       i.created_at,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                       COALESCE(items.total_amount, 0) AS billed_amount,
                       COALESCE(paid.total_amount, 0) AS paid_amount,
                       GREATEST(COALESCE(items.total_amount, 0) - COALESCE(paid.total_amount, 0), 0) AS balance
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(quantity * unit_price) AS total_amount
                    FROM invoice_items
                    GROUP BY invoice_id
                ) items ON items.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS total_amount
                    FROM payments
                    WHERE status = 'Completed'
                    GROUP BY invoice_id
                ) paid ON paid.invoice_id = i.invoice_id
                WHERE i.status = 'Issued'
                  AND COALESCE(items.total_amount, 0) > COALESCE(paid.total_amount, 0)
                ORDER BY balance DESC, i.invoice_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load outstanding invoices: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getUpcomingAppointments(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.appointment_id,
                       a.booking_type,
                       cal.calendar_date AS appointment_date,
                       s.start_time,
                       sv.service_name,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                       CONCAT_WS(' ', NULLIF(d.first_name, ''), NULLIF(d.last_name, '')) AS doctor_name
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                LEFT JOIN service sv ON sv.service_id = a.service_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                WHERE a.status = 'Scheduled'
                  AND TIMESTAMP(cal.calendar_date, s.end_time) >= NOW()
                ORDER BY cal.calendar_date ASC, s.start_time ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load upcoming appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPendingEncounters(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT c.well_child_encounter_id AS encounter_id,
                       c.milestone_stage,
                       c.status,
                       c.created_at,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                       COALESCE(sv.service_name, 'Well-Child Visit') AS service_name
                FROM well_child_encounters c
                JOIN appointments a ON a.appointment_id = c.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                LEFT JOIN service sv ON sv.service_id = a.service_id
                ORDER BY c.updated_at DESC, c.well_child_encounter_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load recent encounters: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicalSafetyKpi(): array
    {
        try {
            $vitals = $this->row("
                SELECT
                    COALESCE(SUM(abnormal_flag), 0) AS abnormal_total,
                    COALESCE(SUM(measured_today AND abnormal_flag), 0) AS abnormal_today,
                    COALESCE(SUM(growth_is_null), 0) AS growth_missing,
                    COUNT(*) AS total_entries
                FROM (
                    SELECT DATE(measured_at) = CURDATE() AS measured_today,
                           CASE WHEN " . self::ABNORMAL_VITALS_CONDITION . " THEN 1 ELSE 0 END AS abnormal_flag,
                           CASE WHEN weight_kg IS NULL AND height_cm IS NULL THEN 1 ELSE 0 END AS growth_is_null
                    FROM patient_vital_signs
                ) flagged
            ");

            $immunizations = $this->row("
                SELECT
                    COUNT(*) AS doses_administered,
                    COUNT(DISTINCT e.appointment_id) AS vaccinated_encounters,
                    COALESCE(SUM(expiration_date IS NOT NULL AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)), 0) AS lots_expiring_90,
                    COALESCE(SUM(expiration_date IS NULL), 0) AS lots_missing_expiry
                FROM well_child_immunizations i
                LEFT JOIN well_child_encounters e ON e.well_child_encounter_id = i.well_child_encounter_id
            ");

            $screenings = $this->row("
                SELECT
                    COUNT(*) AS screenings_done,
                    COALESCE(SUM(" . self::SCREENING_FLAG_CONDITION . "), 0) AS flagged
                FROM well_child_screenings
            ");

            $prescriptions = $this->row("
                SELECT
                    COUNT(*) AS total_prescriptions,
                    COALESCE(SUM(status = 'Active'), 0) AS active_prescriptions,
                    COALESCE(SUM(DATE(prescribed_at) = CURDATE()), 0) AS prescribed_today
                FROM patient_prescriptions
            ");

            return [
                'abnormalVitalsTotal' => (int) ($vitals['abnormal_total'] ?? 0),
                'abnormalVitalsToday' => (int) ($vitals['abnormal_today'] ?? 0),
                'growthMissing' => (int) ($vitals['growth_missing'] ?? 0),
                'dosesAdministered' => (int) ($immunizations['doses_administered'] ?? 0),
                'vaccinatedEncounters' => (int) ($immunizations['vaccinated_encounters'] ?? 0),
                'immunizationLotsExpiring' => (int) ($immunizations['lots_expiring_90'] ?? 0),
                'immunizationLotsMissingExpiry' => (int) ($immunizations['lots_missing_expiry'] ?? 0),
                'developmentalScreenings' => (int) ($screenings['screenings_done'] ?? 0),
                'screeningFollowUps' => (int) ($screenings['flagged'] ?? 0),
                'totalPrescriptions' => (int) ($prescriptions['total_prescriptions'] ?? 0),
                'activePrescriptions' => (int) ($prescriptions['active_prescriptions'] ?? 0),
                'prescriptionsToday' => (int) ($prescriptions['prescribed_today'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinical safety KPIs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAbnormalVitalsAlerts(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.patient_id,
                       wce.appointment_id,
                       v.measured_at,
                       v.temperature_c,
                       v.pulse_rate_bpm,
                       v.respiratory_rate_per_min,
                       v.oxygen_saturation_pct,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                       CONCAT_WS(' ', 'Dr.', NULLIF(d.first_name, ''), NULLIF(d.last_name, '')) AS doctor_name
                FROM patient_vital_signs v
                JOIN well_child_encounters wce ON wce.well_child_encounter_id = v.well_child_encounter_id
                JOIN appointments a ON a.appointment_id = wce.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                LEFT JOIN slots s ON s.slot_id = a.slot_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = s.pediatrician_id
                WHERE " . self::ABNORMAL_VITALS_CONDITION . "
                ORDER BY v.measured_at DESC, v.vital_sign_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load abnormal vitals alerts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getScreeningFollowUps(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT sc.screening_id,
                       sc.asq_developmental_result,
                       sc.mchat_autism_result,
                       sc.anemia_risk_level,
                       sc.lead_risk_level,
                       sc.vision_screening_result,
                       sc.hearing_screening_result,
                       sc.gross_motor_status,
                       sc.fine_motor_status,
                       sc.language_status,
                       sc.social_emotional_status,
                       sc.screening_recommendations,
                       e.milestone_stage,
                       e.updated_at,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name
                FROM well_child_screenings sc
                JOIN well_child_encounters e ON e.well_child_encounter_id = sc.well_child_encounter_id
                JOIN appointments a ON a.appointment_id = e.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                WHERE " . self::SCREENING_FLAG_CONDITION . "
                ORDER BY e.updated_at DESC, sc.screening_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load screening follow-ups: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getImmunizationRecords(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT i.immunization_id,
                       i.vaccine_name,
                       i.dose_number,
                       i.lot_number,
                       i.expiration_date,
                       i.administered_date,
                       i.injection_site,
                       e.milestone_stage,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                       DATEDIFF(i.expiration_date, CURDATE()) AS days_to_expiry
                FROM well_child_immunizations i
                JOIN well_child_encounters e ON e.well_child_encounter_id = i.well_child_encounter_id
                JOIN appointments a ON a.appointment_id = e.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                WHERE i.vaccine_name IS NOT NULL
                ORDER BY (i.expiration_date IS NULL), i.expiration_date ASC, i.administered_date DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load immunization records: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getActivePrescriptions(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT pr.prescription_id,
                       pr.medication_name,
                       pr.preparation_type,
                       pr.indication,
                       pr.calculated_dose_ml,
                       pr.status,
                       pr.prescribed_at,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name
                FROM patient_prescriptions pr
                JOIN appointments a ON a.appointment_id = pr.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                ORDER BY pr.prescribed_at DESC, pr.prescription_id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load active prescriptions: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getFlowKpi(): array
    {
        try {
            $today = $this->row("
                SELECT
                    COUNT(*) AS slots_today,
                    COALESCE(SUM(s.status IN ('Booked_Online', 'Booked_WalkIn')), 0) AS booked_today,
                    MIN(s.start_time) AS first_slot,
                    MAX(s.end_time) AS last_slot
                FROM slots s
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date = CURDATE() AND cal.is_open = 1
            ");

            $lifetime = $this->row("
                SELECT
                    COUNT(*) AS total_appointments,
                    COALESCE(SUM(status = 'Completed'), 0) AS completed,
                    COALESCE(SUM(status = 'Missed'), 0) AS missed,
                    COALESCE(SUM(status = 'Cancelled'), 0) AS cancelled,
                    COALESCE(SUM(status IN ('Scheduled', 'Arrived')), 0) AS upcoming
                FROM appointments
            ");

            $timings = $this->row("
                SELECT
                    COALESCE(AVG(CASE WHEN q.called_time IS NOT NULL
                        AND TIMEDIFF(q.called_time, TIME(q.created_at)) >= '00:00'
                        THEN TIME_TO_SEC(TIMEDIFF(q.called_time, TIME(q.created_at))) / 60
                        ELSE NULL END), 0) AS avg_wait_minutes,
                    COALESCE(MAX(CASE WHEN q.called_time IS NOT NULL
                        AND TIMEDIFF(q.called_time, TIME(q.created_at)) >= '00:00'
                        THEN TIME_TO_SEC(TIMEDIFF(q.called_time, TIME(q.created_at))) / 60
                        ELSE NULL END), 0) AS longest_wait_minutes,
                    COALESCE(AVG(CASE WHEN q.completed_time IS NOT NULL AND q.called_time IS NOT NULL
                        AND TIMEDIFF(q.completed_time, q.called_time) >= '00:00'
                        THEN TIME_TO_SEC(TIMEDIFF(q.completed_time, q.called_time)) / 60
                        ELSE NULL END), 0) AS avg_consult_minutes,
                    COUNT(q.queue_id) AS tracked_tickets
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date = CURDATE()
            ");

            $total = max(1, (int) ($lifetime['total_appointments'] ?? 0));

            return [
                'slotsToday' => (int) ($today['slots_today'] ?? 0),
                'bookedSlotsToday' => (int) ($today['booked_today'] ?? 0),
                'slotUtilizationPct' => ($today['slots_today'] ?? 0) > 0
                    ? round(((int) $today['booked_today'] / (int) $today['slots_today']) * 100, 1)
                    : 0.0,
                'clinicFirstSlot' => (string) ($today['first_slot'] ?? ''),
                'clinicLastSlot' => (string) ($today['last_slot'] ?? ''),
                'completionRatePct' => round(((int) ($lifetime['completed'] ?? 0) / $total) * 100, 1),
                'noShowRatePct' => round(((int) ($lifetime['missed'] ?? 0) / $total) * 100, 1),
                'cancellationRatePct' => round(((int) ($lifetime['cancelled'] ?? 0) / $total) * 100, 1),
                'upcomingRatePct' => round(((int) ($lifetime['upcoming'] ?? 0) / $total) * 100, 1),
                'avgWaitMinutes' => round((float) ($timings['avg_wait_minutes'] ?? 0), 1),
                'longestWaitMinutes' => round((float) ($timings['longest_wait_minutes'] ?? 0), 1),
                'avgConsultMinutes' => round((float) ($timings['avg_consult_minutes'] ?? 0), 1),
                'trackedTickets' => (int) ($timings['tracked_tickets'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinic flow KPIs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getHourlyBookings(): array
    {
        try {
            $rows = $this->db->query("
                SELECT HOUR(s.start_time) AS hour_of_day, COUNT(a.appointment_id) AS total
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date = CURDATE()
                GROUP BY hour_of_day
            ")->fetchAll(PDO::FETCH_ASSOC);

            $counts = [];
            foreach ($rows as $row) {
                $counts[(int) $row['hour_of_day']] = (int) $row['total'];
            }

            $labels = [];
            $series = [];
            foreach (range(8, 17) as $hour) {
                $labels[] = $hour < 12 ? $hour . ' AM' : ($hour === 12 ? '12 PM' : ($hour - 12) . ' PM');
                $series[] = $counts[$hour] ?? 0;
            }

            return ['labels' => $labels, 'series' => $series];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load hourly bookings: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAttendanceBreakdown(): array
    {
        $status = $this->getAppointmentStatusBreakdown();
        $counts = array_combine($status['labels'], $status['series']) ?: [];

        return [
            'labels' => ['Kept visit', 'Still scheduled', 'No-show', 'Cancelled'],
            'series' => [
                (int) ($counts['Completed'] ?? 0),
                (int) ($counts['Scheduled'] ?? 0) + (int) ($counts['Arrived'] ?? 0),
                (int) ($counts['Missed'] ?? 0),
                (int) ($counts['Cancelled'] ?? 0),
            ],
        ];
    }

    public function getDoctorThroughput(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT CONCAT_WS(' ', 'Dr.', NULLIF(d.first_name, ''), NULLIF(d.last_name, '')) AS doctor_name,
                       d.specialty,
                       d.status,
                       COUNT(q.queue_id) AS tickets_today,
                       COALESCE(SUM(q.queue_status = 'Done'), 0) AS served,
                       COALESCE(SUM(q.queue_status = 'Waiting'), 0) AS waiting,
                       COALESCE(SUM(q.queue_status = 'In Progress'), 0) AS in_consultation,
                       COALESCE(MAX(q.queue_number), 0) AS last_number,
                       (SELECT COUNT(*) FROM slots s2
                          JOIN calendar c2 ON c2.calendar_id = s2.calendar_id
                         WHERE s2.pediatrician_id = d.pediatrician_id AND c2.calendar_date = CURDATE()
                           AND s2.status IN ('Booked_Online', 'Booked_WalkIn')) AS booked_today,
                       (SELECT COUNT(*) FROM slots s3
                          JOIN calendar c3 ON c3.calendar_id = s3.calendar_id
                         WHERE s3.pediatrician_id = d.pediatrician_id AND c3.calendar_date = CURDATE()
                           AND s3.status = 'Available') AS open_today
                FROM pediatricians d
                LEFT JOIN slots s ON s.pediatrician_id = d.pediatrician_id
                LEFT JOIN calendar cal ON cal.calendar_id = s.calendar_id AND cal.calendar_date = CURDATE()
                LEFT JOIN appointments a ON a.slot_id = s.slot_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                GROUP BY d.pediatrician_id, doctor_name, d.specialty, d.status
                ORDER BY tickets_today DESC, booked_today DESC, doctor_name ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load doctor throughput: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRegistryUpkeepKpi(): array
    {
        try {
            $row = $this->row("
                SELECT
                    COUNT(*) AS total_patients,
                    COALESCE(SUM(user_id IS NULL), 0) AS patients_without_account,
                    COALESCE(SUM(guardian_id IS NULL), 0) AS patients_without_guardian,
                    COALESCE(SUM(philhealth_no IS NULL OR philhealth_no = ''), 0) AS missing_philhealth,
                    COALESCE(SUM(contact_number IS NULL OR contact_number = ''), 0) AS missing_contact,
                    COALESCE(SUM(address IS NULL OR address = ''), 0) AS missing_address,
                    COALESCE(SUM(blood_type IS NULL OR blood_type = '' OR blood_type = 'Unknown'), 0) AS blood_type_unknown,
                    COALESCE(SUM(photo IS NULL OR photo = ''), 0) AS missing_photo,
                    COALESCE(SUM(user_id IS NOT NULL
                        AND philhealth_no IS NOT NULL AND philhealth_no <> ''
                        AND contact_number IS NOT NULL AND contact_number <> ''
                        AND blood_type IS NOT NULL AND blood_type NOT IN ('', 'Unknown')
                        AND photo IS NOT NULL AND photo <> ''), 0) AS complete_records
                FROM patients
            ");

            $guardians = $this->row("
                SELECT
                    COUNT(*) AS guardians_with_wards,
                    COALESCE(SUM(ward_count > 1), 0) AS multi_ward_guardians
                FROM (
                    SELECT guardian_id, COUNT(*) AS ward_count
                    FROM patients
                    WHERE guardian_id IS NOT NULL
                    GROUP BY guardian_id
                ) grouped
            ");

            $birthdays = $this->row("
                SELECT
                    COALESCE(SUM(days_until BETWEEN 0 AND 30), 0) AS birthdays_30,
                    COALESCE(SUM(days_until BETWEEN 0 AND 7), 0) AS birthdays_7
                FROM (
                    SELECT DATEDIFF(IF(this_year < CURDATE(), DATE_ADD(this_year, INTERVAL 1 YEAR), this_year), CURDATE()) AS days_until
                    FROM (
                        SELECT DATE_ADD(birth_date, INTERVAL TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) YEAR) AS this_year
                        FROM patients
                        WHERE birth_date IS NOT NULL
                    ) computed
                ) dated
            ");

            $reminders = $this->row("
                SELECT
                    COALESCE(SUM(next_visit_target_date <= DATE_ADD(CURDATE(), INTERVAL 45 DAY)), 0) AS due_45,
                    COALESCE(SUM(next_visit_target_date < CURDATE()), 0) AS overdue
                FROM well_child_encounters
                WHERE next_visit_target_date IS NOT NULL
            ");

            return [
                'patientsWithoutAccount' => (int) ($row['patients_without_account'] ?? 0),
                'patientsWithoutGuardian' => (int) ($row['patients_without_guardian'] ?? 0),
                'missingPhilhealthNo' => (int) ($row['missing_philhealth'] ?? 0),
                'missingPatientContact' => (int) ($row['missing_contact'] ?? 0),
                'missingPatientAddress' => (int) ($row['missing_address'] ?? 0),
                'bloodTypeUnknown' => (int) ($row['blood_type_unknown'] ?? 0),
                'missingPatientPhoto' => (int) ($row['missing_photo'] ?? 0),
                'guardiansWithWards' => (int) ($guardians['guardians_with_wards'] ?? 0),
                'multiWardGuardians' => (int) ($guardians['multi_ward_guardians'] ?? 0),
                'upcomingBirthdays30' => (int) ($birthdays['birthdays_30'] ?? 0),
                'upcomingBirthdays7' => (int) ($birthdays['birthdays_7'] ?? 0),
                'nextVisitsDue45' => (int) ($reminders['due_45'] ?? 0),
                'nextVisitsOverdue' => (int) ($reminders['overdue'] ?? 0),
                'completePatientRecords' => (int) ($row['complete_records'] ?? 0),
                'registryCompletenessPct' => ($row['total_patients'] ?? 0) > 0
                    ? round(((int) $row['complete_records'] / (int) $row['total_patients']) * 100, 1)
                    : 0.0,
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load registry upkeep KPIs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getUpcomingBirthdays(int $days = 30, int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT patient_id, patient_name, birth_date, age_years, next_birthday,
                       DATEDIFF(next_birthday, CURDATE()) AS days_until
                FROM (
                    SELECT pa.patient_id,
                           CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                           pa.birth_date,
                           TIMESTAMPDIFF(YEAR, pa.birth_date, CURDATE()) AS age_years,
                           IF(this_year < CURDATE(), DATE_ADD(this_year, INTERVAL 1 YEAR), this_year) AS next_birthday
                    FROM (
                        SELECT patient_id, first_name, last_name, birth_date,
                               DATE_ADD(birth_date, INTERVAL TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) YEAR) AS this_year
                        FROM patients
                        WHERE birth_date IS NOT NULL
                    ) pa
                ) dated
                WHERE DATEDIFF(next_birthday, CURDATE()) BETWEEN 0 AND ?
                ORDER BY days_until ASC, patient_name ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $days), PDO::PARAM_INT);
            $stmt->bindValue(2, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load upcoming birthdays: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getNextVisitReminders(int $days = 45, int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT e.well_child_encounter_id AS encounter_id,
                       e.milestone_stage,
                       e.next_visit_target_date,
                       e.next_visit_target_date <= CURDATE() AS is_overdue,
                       DATEDIFF(e.next_visit_target_date, CURDATE()) AS days_remaining,
                       pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                       CONCAT_WS(' ', NULLIF(g.first_name, ''), NULLIF(g.last_name, '')) AS guardian_name,
                       g.contact_number
                FROM well_child_encounters e
                JOIN appointments a ON a.appointment_id = e.appointment_id
                JOIN patients pa ON pa.patient_id = a.patient_id
                LEFT JOIN guardians g ON g.guardian_id = pa.guardian_id
                WHERE e.next_visit_target_date IS NOT NULL
                  AND e.next_visit_target_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                ORDER BY e.next_visit_target_date ASC, patient_name ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $days), PDO::PARAM_INT);
            $stmt->bindValue(2, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load next-visit reminders: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRegistryUpkeepLists(int $limit = 6): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT pa.patient_id,
                       CONCAT_WS(' ', NULLIF(pa.first_name, ''), NULLIF(pa.last_name, '')) AS patient_name,
                       DATE_FORMAT(pa.birth_date, '%M %e, %Y') AS birth_date,
                       pa.philhealth_no,
                       pa.contact_number,
                       pa.blood_type,
                       pa.photo,
                       TRIM(CONCAT_WS(', ',
                           CASE WHEN u.user_id IS NULL THEN 'no online account' END,
                           CASE WHEN pa.philhealth_no IS NULL OR pa.philhealth_no = '' THEN 'PhilHealth number' END,
                           CASE WHEN pa.contact_number IS NULL OR pa.contact_number = '' THEN 'contact number' END,
                           CASE WHEN pa.blood_type IS NULL OR pa.blood_type = '' OR pa.blood_type = 'Unknown' THEN 'blood type' END,
                           CASE WHEN pa.photo IS NULL OR pa.photo = '' THEN 'chart photo' END
                       )) AS record_gaps
                FROM patients pa
                LEFT JOIN users u ON u.user_id = pa.user_id AND u.role = 'Patient' AND u.status = 'Active'
                WHERE u.user_id IS NULL
                   OR pa.philhealth_no IS NULL OR pa.philhealth_no = ''
                   OR pa.contact_number IS NULL OR pa.contact_number = ''
                   OR pa.blood_type IS NULL OR pa.blood_type = '' OR pa.blood_type = 'Unknown'
                   OR pa.photo IS NULL OR pa.photo = ''
                ORDER BY (u.user_id IS NULL) DESC, patient_name ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            $gaps = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $multiWard = $this->db->query("
                SELECT CONCAT_WS(' ', NULLIF(g.first_name, ''), NULLIF(g.last_name, '')) AS guardian_name,
                       g.relationship,
                       g.contact_number,
                       COUNT(pa.patient_id) AS ward_count
                FROM guardians g
                JOIN patients pa ON pa.guardian_id = g.guardian_id
                GROUP BY g.guardian_id, guardian_name, g.relationship, g.contact_number
                HAVING ward_count > 1
                ORDER BY ward_count DESC, guardian_name ASC
                LIMIT 6
            ")->fetchAll(PDO::FETCH_ASSOC);

            return ['recordGaps' => $gaps, 'multiWardGuardians' => $multiWard];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load registry upkeep lists: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getOperationsKpi(): array
    {
        try {
            $today = $this->row("
                SELECT
                    COALESCE(SUM(is_open = 1), 0) AS open_today,
                    MAX(opening_time) AS opening_time,
                    MAX(closing_time) AS closing_time,
                    MAX(max_appointments) AS max_appointments,
                    MAX(slot_duration_mins) AS slot_duration_mins,
                    MAX(day_of_week) AS day_of_week,
                    MAX(holiday_title) AS holiday_title,
                    MAX(total_hours) AS total_hours
                FROM calendar
                WHERE calendar_date = CURDATE()
            ");

            $week = $this->row("
                SELECT
                    COUNT(*) AS configured_days,
                    COALESCE(SUM(is_open = 1), 0) AS open_days_next_7,
                    COALESCE(SUM(is_open = 0), 0) AS closed_days_next_7,
                    COALESCE(SUM(max_appointments), 0) AS capacity_next_7
                FROM calendar
                WHERE calendar_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY)
            ");

            $licenses = $this->row("
                SELECT
                    COALESCE(SUM(prc_license_expiry IS NOT NULL AND prc_license_expiry < CURDATE()), 0) AS licenses_expired,
                    COALESCE(SUM(prc_license_expiry IS NOT NULL AND prc_license_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)), 0) AS licenses_expiring_90
                FROM pediatricians
                WHERE status = 'Active'
            ");

            $catalog = $this->row("
                SELECT
                    (SELECT COUNT(*) FROM service) AS total_services,
                    (SELECT COUNT(*) FROM invoice_item_categories WHERE is_active = 1) AS active_item_categories,
                    (SELECT COUNT(*) FROM invoice_item_categories WHERE is_active = 0) AS inactive_item_categories,
                    (SELECT COUNT(DISTINCT a.service_id) FROM appointments a WHERE a.service_id IS NOT NULL) AS services_booked
            ");

            $queueBoards = $this->row("
                SELECT
                    (SELECT COUNT(*) FROM daily_queue_board WHERE queue_date = CURDATE()) AS board_entries_today,
                    (SELECT COUNT(*) FROM daily_queue_board WHERE queue_date = CURDATE() AND queue_status <> 'Done') AS board_pending,
                    (SELECT COUNT(*) FROM doctor_queue) AS active_doctor_queues
            ");

            return [
                'clinicOpenToday' => (int) ($today['open_today'] ?? 0) > 0,
                'clinicDayLabel' => (string) ($today['day_of_week'] ?? ''),
                'clinicOpeningTime' => (string) ($today['opening_time'] ?? ''),
                'clinicClosingTime' => (string) ($today['closing_time'] ?? ''),
                'clinicTotalHours' => (float) ($today['total_hours'] ?? 0),
                'clinicCapacityToday' => (int) ($today['max_appointments'] ?? 0),
                'slotDurationMins' => (int) ($today['slot_duration_mins'] ?? 0),
                'holidayTitle' => (string) ($today['holiday_title'] ?? ''),
                'openDaysNext7' => (int) ($week['open_days_next_7'] ?? 0),
                'clinicDaysConfigured' => (int) ($week['configured_days'] ?? 0),
                'closedDaysNext7' => (int) ($week['closed_days_next_7'] ?? 0),
                'capacityNext7' => (int) ($week['capacity_next_7'] ?? 0),
                'licensesExpired' => (int) ($licenses['licenses_expired'] ?? 0),
                'licensesExpiringSoon' => (int) ($licenses['licenses_expiring_90'] ?? 0),
                'totalServices' => (int) ($catalog['total_services'] ?? 0),
                'bookedServices' => (int) ($catalog['services_booked'] ?? 0),
                'activeItemCategories' => (int) ($catalog['active_item_categories'] ?? 0),
                'boardEntriesToday' => (int) ($queueBoards['board_entries_today'] ?? 0),
                'boardPending' => (int) ($queueBoards['board_pending'] ?? 0),
                'activeDoctorQueues' => (int) ($queueBoards['active_doctor_queues'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinic operations KPIs: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicWeek(int $days = 7): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT calendar_date, day_of_week, availability_status, is_open,
                       opening_time, closing_time, max_appointments, holiday_title,
                       (SELECT COUNT(*) FROM slots s WHERE s.calendar_id = cal.calendar_id) AS slots_generated,
                       (SELECT COUNT(*) FROM slots s WHERE s.calendar_id = cal.calendar_id AND s.status IN ('Booked_Online', 'Booked_WalkIn')) AS slots_booked
                FROM calendar cal
                WHERE calendar_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                ORDER BY calendar_date ASC
            ");
            $stmt->bindValue(1, max(1, $days) - 1, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinic calendar week: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getProviderAlerts(int $days = 120): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT 'Pediatrician' AS roster_type,
                       CONCAT_WS(' ', 'Dr.', NULLIF(first_name, ''), NULLIF(last_name, '')) AS full_name,
                       COALESCE(NULLIF(subspecialty, ''), NULLIF(specialty, ''), 'General Pediatrics') AS role_detail,
                       status,
                       prc_license_expiry AS expires_on,
                       DATEDIFF(prc_license_expiry, CURDATE()) AS days_remaining,
                       contact_number,
                       email
                FROM pediatricians
                WHERE prc_license_expiry IS NOT NULL
                  AND prc_license_expiry <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                UNION ALL
                SELECT 'Staff' AS roster_type,
                       CONCAT_WS(' ', NULLIF(first_name, ''), NULLIF(last_name, '')) AS full_name,
                       COALESCE(NULLIF(job_title, ''), NULLIF(department, ''), 'Clinic Staff') AS role_detail,
                       status,
                       NULL AS expires_on,
                       NULL AS days_remaining,
                       contact_number,
                       email
                FROM staff
                WHERE status <> 'Active'
                ORDER BY days_remaining ASC, full_name ASC
            ");
            $stmt->bindValue(1, max(1, $days), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load provider alerts: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicRoster(): array
    {
        try {
            return $this->db->query("
                SELECT 'Pediatrician' AS roster_type,
                       CONCAT_WS(' ', 'Dr.', NULLIF(first_name, ''), NULLIF(last_name, '')) AS full_name,
                       COALESCE(NULLIF(specialty, ''), 'Pediatrics') AS role_detail,
                       status,
                       DATE_FORMAT(prc_license_expiry, '%M %e, %Y') AS valid_until,
                       consultation_fee
                FROM pediatricians
                UNION ALL
                SELECT 'Staff' AS roster_type,
                       CONCAT_WS(' ', NULLIF(first_name, ''), NULLIF(last_name, '')) AS full_name,
                       COALESCE(NULLIF(job_title, ''), NULLIF(department, ''), 'Clinic Staff') AS role_detail,
                       status,
                       DATE_FORMAT(hire_date, '%M %e, %Y') AS valid_until,
                       NULL AS consultation_fee
                FROM staff
                ORDER BY roster_type ASC, full_name ASC
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load clinic roster: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getMilestoneCoverage(): array
    {
        try {
            $encounters = $this->db->query("
                SELECT COALESCE(NULLIF(milestone_stage, ''), 'Unspecified') AS stage, COUNT(*) AS total
                FROM well_child_encounters
                GROUP BY stage
            ")->fetchAll(PDO::FETCH_ASSOC);

            $vaccinated = $this->db->query("
                SELECT COALESCE(NULLIF(e.milestone_stage, ''), 'Unspecified') AS stage,
                       COUNT(i.immunization_id) AS doses,
                       COUNT(DISTINCT a.patient_id) AS patients
                FROM well_child_immunizations i
                JOIN well_child_encounters e ON e.well_child_encounter_id = i.well_child_encounter_id
                JOIN appointments a ON a.appointment_id = e.appointment_id
                GROUP BY stage
            ")->fetchAll(PDO::FETCH_ASSOC);

            $stages = [];
            foreach ($encounters as $row) {
                $stages[(string) $row['stage']] = ['encounters' => (int) $row['total'], 'doses' => 0];
            }
            foreach ($vaccinated as $row) {
                $stage = (string) $row['stage'];
                $stages[$stage] = $stages[$stage] ?? ['encounters' => 0, 'doses' => 0];
                $stages[$stage]['doses'] = (int) $row['doses'];
            }

            ksort($stages);

            return [
                'labels' => array_keys($stages),
                'encounters' => array_values(array_map(static fn (array $v): int => $v['encounters'], $stages)),
                'doses' => array_values(array_map(static fn (array $v): int => $v['doses'], $stages)),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load milestone coverage: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getServiceCatalog(int $months = 12): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT sv.service_name,
                       COALESCE(sv.service_code, '—') AS service_code,
                       COUNT(a.appointment_id) AS bookings,
                       MAX(COALESCE(d.consultation_fee, 0)) AS consultation_fee,
                       COUNT(DISTINCT s.pediatrician_id) AS providers
                FROM service sv
                LEFT JOIN slots s ON s.pediatrician_id = sv.pediatrician_id
                LEFT JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    AND cal.calendar_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL ? MONTH)
                LEFT JOIN appointments a ON a.slot_id = s.slot_id AND a.service_id = sv.service_id
                LEFT JOIN pediatricians d ON d.pediatrician_id = sv.pediatrician_id
                GROUP BY sv.service_id, sv.service_name, sv.service_code
                ORDER BY bookings DESC, sv.service_name ASC
            ");
            $stmt->bindValue(1, max(1, min(24, $months)) - 1, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load service catalog: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function keyedByMonth(string $sql): array
    {
        $series = [];
        foreach ($this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $series[(string) $row['month_key']] = (float) $row['total'];
        }
        return $series;
    }

    private function row(string $sql): array
    {
        return (array) ($this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: []);
    }

    private function scalar(string $sql): int
    {
        return (int) $this->db->query($sql)->fetchColumn();
    }
}
