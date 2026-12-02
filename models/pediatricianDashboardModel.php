<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class PediatricianDashboardModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function getSummary(?int $doctorId): array
    {
        try {
            $appointmentFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $appointmentParams = $doctorId === null ? [] : [$doctorId];
            $checkupFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $checkupParams = $doctorId === null ? [] : [$doctorId];

            $patientsSql = "
                SELECT COUNT(DISTINCT care.patient_id)
                FROM (
                    SELECT a.patient_id
                    FROM appointments a
                    JOIN slots s ON s.slot_id = a.slot_id
                    WHERE 1 = 1{$appointmentFilter}
                    UNION
                    SELECT a.patient_id
                    FROM well_child_encounters c
                    JOIN appointments a ON a.appointment_id = c.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    WHERE 1 = 1{$checkupFilter}
                ) care
            ";

            return [
                'todayAppointments' => $this->count("
                    SELECT COUNT(*)
                    FROM appointments a
                    JOIN slots s ON s.slot_id = a.slot_id
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    WHERE cal.calendar_date = CURDATE()
                      AND a.status = 'Scheduled'{$appointmentFilter}
                ", $appointmentParams),
                'upcomingAppointments' => $this->count("
                    SELECT COUNT(*)
                    FROM appointments a
                    JOIN slots s ON s.slot_id = a.slot_id
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    WHERE cal.calendar_date >= CURDATE()
                      AND a.status = 'Scheduled'{$appointmentFilter}
                ", $appointmentParams),
                'activeQueue' => $this->count("
                    SELECT COUNT(*)
                    FROM queue q
                    JOIN appointments a ON a.appointment_id = q.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                    WHERE cal.calendar_date = CURDATE()
                      AND q.queue_status IN ('Waiting', 'In Progress')
                      AND (? IS NULL OR COALESCE(dq.doctor_id, s.pediatrician_id) = ?)
                ", [$doctorId, $doctorId]),
                'patientsInCare' => $this->count($patientsSql, [...$appointmentParams, ...$checkupParams]),
                'completedEncounters' => $this->count("
                    SELECT COUNT(*)
                    FROM well_child_encounters c
                    JOIN appointments a ON a.appointment_id = c.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    WHERE c.status = 'Completed'{$checkupFilter}
                ", $checkupParams),
                'availableSlots' => $this->count("
                    SELECT COUNT(*)
                    FROM slots s
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    WHERE cal.calendar_date >= CURDATE()
                      AND TIMESTAMP(cal.calendar_date, s.end_time) > NOW()
                      AND cal.is_open = 1
                      AND s.status = 'Available'{$appointmentFilter}
                ", $appointmentParams),
                'todayTickets' => $this->count("
                    SELECT COUNT(*)
                    FROM queue q
                    JOIN appointments a ON a.appointment_id = q.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                    WHERE cal.calendar_date = CURDATE()
                      AND (? IS NULL OR COALESCE(dq.doctor_id, s.pediatrician_id) = ?)
                ", [$doctorId, $doctorId]),
                'walkInsToday' => $this->count("
                    SELECT COUNT(*)
                    FROM appointments a
                    JOIN slots s ON s.slot_id = a.slot_id
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    WHERE cal.calendar_date = CURDATE()
                      AND a.booking_type = 'Walk-in'{$appointmentFilter}
                ", $appointmentParams),
                'completedToday' => $this->count("
                    SELECT COUNT(*)
                    FROM queue q
                    JOIN appointments a ON a.appointment_id = q.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    JOIN calendar cal ON cal.calendar_id = s.calendar_id
                    LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                    WHERE cal.calendar_date = CURDATE()
                      AND q.queue_status = 'Done'
                      AND (? IS NULL OR COALESCE(dq.doctor_id, s.pediatrician_id) = ?)
                ", [$doctorId, $doctorId]),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician dashboard summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getClinicalStats(?int $doctorId): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $params = $doctorId === null ? [] : [$doctorId];

            return [
                'patientCharts' => $this->count("
                    SELECT COUNT(*)
                    FROM well_child_encounters c
                    JOIN appointments a ON a.appointment_id = c.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    WHERE 1 = 1{$doctorFilter}
                ", $params),
                'draftCharts' => $this->count("
                    SELECT COUNT(*)
                    FROM well_child_encounters c
                    JOIN appointments a ON a.appointment_id = c.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    WHERE c.status = 'Draft'{$doctorFilter}
                ", $params),
                'prescriptions' => $this->count("
                    SELECT COUNT(*)
                    FROM patient_prescriptions pp
                    JOIN appointments a ON a.appointment_id = pp.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    WHERE 1 = 1{$doctorFilter}
                ", $params),
                'immunizations' => $this->count("
                    SELECT COUNT(*)
                    FROM well_child_immunizations w
                    JOIN well_child_encounters c ON c.well_child_encounter_id = w.well_child_encounter_id
                    JOIN appointments a ON a.appointment_id = c.appointment_id
                    JOIN slots s ON s.slot_id = a.slot_id
                    WHERE 1 = 1{$doctorFilter}
                ", $params),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician clinical stats: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getIncomeSummary(?int $doctorId): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND slot.pediatrician_id = ?';
            $params = $doctorId === null ? [] : [$doctorId];

            $invoiceStmt = $this->db->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN i.status = 'Issued' THEN COALESCE(items.total_amount, 0) ELSE 0 END), 0) AS billed_amount,
                    COALESCE(SUM(CASE WHEN i.status = 'Issued' THEN COALESCE(paid.total_paid, 0) ELSE 0 END), 0) AS collected_amount,
                    COALESCE(SUM(CASE WHEN i.status = 'Issued' THEN GREATEST(COALESCE(items.total_amount, 0) - COALESCE(paid.total_paid, 0), 0) ELSE 0 END), 0) AS outstanding_balance,
                    COALESCE(SUM(i.status = 'Issued'), 0) AS issued_invoice_count,
                    COALESCE(SUM(i.status = 'Draft'), 0) AS draft_invoice_count,
                    COALESCE(SUM(
                        CASE WHEN i.status = 'Issued' AND COALESCE(items.total_amount, 0) > COALESCE(paid.total_paid, 0)
                             THEN 1 ELSE 0 END
                    ), 0) AS open_invoice_count
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN slots slot ON slot.slot_id = a.slot_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(quantity * unit_price) AS total_amount
                    FROM invoice_items GROUP BY invoice_id
                ) items ON items.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS total_paid
                    FROM payments WHERE status = 'Completed' GROUP BY invoice_id
                ) paid ON paid.invoice_id = i.invoice_id
                WHERE 1 = 1{$doctorFilter}
            ");
            $invoiceStmt->execute($params);
            $invoiceSummary = $invoiceStmt->fetch() ?: [];

            $paymentStmt = $this->db->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN DATE(p.paid_at) = CURDATE() THEN p.amount ELSE 0 END), 0) AS collected_today,
                    COALESCE(SUM(CASE WHEN p.paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN p.amount ELSE 0 END), 0) AS collected_this_month,
                    COALESCE(SUM(p.amount), 0) AS collected_all_time
                FROM payments p
                JOIN patient_invoices i ON i.invoice_id = p.invoice_id
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN slots slot ON slot.slot_id = a.slot_id
                WHERE p.status = 'Completed'{$doctorFilter}
            ");
            $paymentStmt->execute($params);
            $paymentSummary = $paymentStmt->fetch() ?: [];

            $pendingStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM payments p
                JOIN patient_invoices i ON i.invoice_id = p.invoice_id
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN slots slot ON slot.slot_id = a.slot_id
                WHERE p.status = 'Pending'{$doctorFilter}
            ");
            $pendingStmt->execute($params);

            return [
                'billedAmount' => (float) ($invoiceSummary['billed_amount'] ?? 0),
                'collectedAmount' => (float) ($invoiceSummary['collected_amount'] ?? 0),
                'outstandingBalance' => (float) ($invoiceSummary['outstanding_balance'] ?? 0),
                'collectedToday' => (float) ($paymentSummary['collected_today'] ?? 0),
                'collectedThisMonth' => (float) ($paymentSummary['collected_this_month'] ?? 0),
                'collectedAllTime' => (float) ($paymentSummary['collected_all_time'] ?? 0),
                'issuedInvoiceCount' => (int) ($invoiceSummary['issued_invoice_count'] ?? 0),
                'draftInvoiceCount' => (int) ($invoiceSummary['draft_invoice_count'] ?? 0),
                'openInvoiceCount' => (int) ($invoiceSummary['open_invoice_count'] ?? 0),
                'pendingPaymentCount' => (int) ($pendingStmt->fetchColumn()),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician income summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getMonthlyIncome(?int $doctorId, int $months = 6): array
    {
        try {
            $monthCount = max(1, min(12, $months));
            $doctorFilter = $doctorId === null ? '' : ' AND slot.pediatrician_id = ?';
            $params = $doctorId === null ? [] : [$doctorId];

            $stmt = $this->db->prepare("
                SELECT DATE_FORMAT(p.paid_at, '%Y-%m') AS month_key,
                       SUM(p.amount) AS income
                FROM payments p
                JOIN patient_invoices i ON i.invoice_id = p.invoice_id
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN slots slot ON slot.slot_id = a.slot_id
                WHERE p.status = 'Completed'
                  AND p.paid_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL " . ($monthCount - 1) . " MONTH)
                  AND p.paid_at <= NOW(){$doctorFilter}
                GROUP BY month_key
                ORDER BY month_key
            ");
            $stmt->execute($params);
            $income = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $income[(string) $row['month_key']] = (float) $row['income'];
            }

            $labels = [];
            $keys = [];
            $startMonth = new \DateTimeImmutable('first day of this month');
            for ($offset = $monthCount - 1; $offset >= 0; $offset--) {
                $month = $startMonth->modify("-{$offset} months");
                $keys[] = $month->format('Y-m');
                $labels[] = $month->format('M Y');
            }

            return [
                'labels' => $labels,
                'income' => array_map(static fn (string $key): float => round($income[$key] ?? 0.0, 2), $keys),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician monthly income: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRecentInvoices(?int $doctorId, int $limit = 6): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND slot.pediatrician_id = ?';
            $params = $doctorId === null ? [] : [$doctorId];
            $stmt = $this->db->prepare("
                SELECT i.invoice_id,
                       i.invoice_number,
                       i.status,
                       i.created_at,
                       p.patient_id,
                       p.photo,
                       CONCAT_WS(' ', NULLIF(p.first_name, ''), NULLIF(p.middle_name, ''), NULLIF(p.last_name, '')) AS patient_name,
                       COALESCE(items.total_amount, 0) AS total_amount,
                       COALESCE(paid.total_paid, 0) AS total_paid,
                       GREATEST(COALESCE(items.total_amount, 0) - COALESCE(paid.total_paid, 0), 0) AS balance
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN slots slot ON slot.slot_id = a.slot_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(quantity * unit_price) AS total_amount
                    FROM invoice_items GROUP BY invoice_id
                ) items ON items.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS total_paid
                    FROM payments WHERE status = 'Completed' GROUP BY invoice_id
                ) paid ON paid.invoice_id = i.invoice_id
                WHERE i.status = 'Issued'{$doctorFilter}
                ORDER BY i.created_at DESC, i.invoice_id DESC
                LIMIT ?
            ");
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, PDO::PARAM_INT);
            }
            $stmt->bindValue(count($params) + 1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load recent pediatric invoices: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTodayAppointments(?int $doctorId, int $limit = 8): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $params = $doctorId === null ? [] : [$doctorId];
            $stmt = $this->db->prepare("
                SELECT a.appointment_id,
                       a.status,
                       a.booking_type,
                       a.remarks,
                       cal.calendar_date AS appointment_date,
                       s.start_time,
                       s.end_time,
                       at.service_name AS service_name,
                       p.patient_id,
                       p.photo,
                       CONCAT_WS(' ', NULLIF(p.first_name, ''), NULLIF(p.middle_name, ''), NULLIF(p.last_name, '')) AS patient_name,
                       TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE()) AS patient_age,
                       q.queue_number,
                       q.queue_status
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN queue q ON q.appointment_id = a.appointment_id
                WHERE cal.calendar_date = CURDATE()
                  AND a.status = 'Scheduled'{$doctorFilter}
                ORDER BY s.start_time ASC, a.appointment_id ASC
                LIMIT ?
            ");
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, PDO::PARAM_INT);
            }
            $stmt->bindValue(count($params) + 1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load today\'s pediatric appointments: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTodayQueue(?int $doctorId, int $limit = 8): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT q.queue_id,
                       q.queue_number,
                       q.queue_status,
                       TIME(q.created_at) AS queue_time,
                       a.booking_type,
                       COALESCE(at.service_name, 'Consultation') AS service_name,
                       s.start_time,
                       p.patient_id,
                       p.photo,
                       CONCAT_WS(' ', NULLIF(p.first_name, ''), NULLIF(p.middle_name, ''), NULLIF(p.last_name, '')) AS patient_name
                FROM queue q
                JOIN appointments a ON a.appointment_id = q.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service at ON at.service_id = a.service_id
                LEFT JOIN doctor_queue dq ON dq.doctor_queue_id = q.doctor_queue_id
                WHERE cal.calendar_date = CURDATE()
                  AND q.queue_status IN ('Waiting', 'In Progress')
                  AND (? IS NULL OR COALESCE(dq.doctor_id, s.pediatrician_id) = ?)
                ORDER BY CASE q.queue_status WHEN 'In Progress' THEN 0 ELSE 1 END,
                         q.queue_number ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, $doctorId, $doctorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(2, $doctorId, $doctorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(3, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load today\'s pediatric queue: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getRecentCheckups(?int $doctorId, int $limit = 6): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $params = $doctorId === null ? [] : [$doctorId];
            $stmt = $this->db->prepare("
                SELECT c.well_child_encounter_id AS checkup_id,
                       DATE(c.created_at) AS checkup_date,
                       c.clinical_assessment AS notes,
                       p.patient_id,
                       p.photo,
                       CONCAT_WS(' ', NULLIF(p.first_name, ''), NULLIF(p.middle_name, ''), NULLIF(p.last_name, '')) AS patient_name,
                       COALESCE(at.service_name, 'Well-Child Visit') AS service_name
                FROM well_child_encounters c
                JOIN appointments a ON a.appointment_id = c.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE 1 = 1{$doctorFilter}
                ORDER BY c.created_at DESC, c.well_child_encounter_id DESC
                LIMIT ?
            ");
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, PDO::PARAM_INT);
            }
            $stmt->bindValue(count($params) + 1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load recent pediatric encounters: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getMonthlyActivity(?int $doctorId, int $months = 6): array
    {
        try {
            $monthCount = max(1, min(12, $months));
            $appointmentFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $appointmentParams = $doctorId === null ? [] : [$doctorId];
            $checkupFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $checkupParams = $doctorId === null ? [] : [$doctorId];
            $appointmentStmt = $this->db->prepare("
                SELECT DATE_FORMAT(cal.calendar_date, '%Y-%m') AS month_key,
                       COUNT(*) AS appointment_count
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL " . ($monthCount - 1) . " MONTH)
                  AND cal.calendar_date <= CURDATE(){$appointmentFilter}
                GROUP BY month_key
                ORDER BY month_key
            ");
            $appointmentStmt->execute($appointmentParams);
            $appointments = [];
            foreach ($appointmentStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $appointments[(string) $row['month_key']] = (int) $row['appointment_count'];
            }

            $checkupStmt = $this->db->prepare("
                SELECT DATE_FORMAT(c.created_at, '%Y-%m') AS month_key,
                       COUNT(*) AS encounter_count
                FROM well_child_encounters c
                JOIN appointments a ON a.appointment_id = c.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE c.status = 'Completed'
                  AND DATE(c.created_at) >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL " . ($monthCount - 1) . " MONTH)
                  AND DATE(c.created_at) <= CURDATE(){$checkupFilter}
                GROUP BY month_key
                ORDER BY month_key
            ");
            $checkupStmt->execute($checkupParams);
            $checkups = [];
            foreach ($checkupStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $checkups[(string) $row['month_key']] = (int) $row['encounter_count'];
            }

            $labels = [];
            $keys = [];
            $startMonth = new \DateTimeImmutable('first day of this month');
            for ($offset = $monthCount - 1; $offset >= 0; $offset--) {
                $month = $startMonth->modify("-{$offset} months");
                $key = $month->format('Y-m');
                $keys[] = $key;
                $labels[] = $month->format('M Y');
            }

            return [
                'labels' => $labels,
                'appointments' => array_map(static fn (string $key): int => $appointments[$key] ?? 0, $keys),
                'encounters' => array_map(static fn (string $key): int => $checkups[$key] ?? 0, $keys),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician monthly activity: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getServiceDistribution(?int $doctorId): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $stmt = $this->db->prepare("
                SELECT COALESCE(at.service_name, 'General Consultation') AS service_name,
                       COUNT(*) AS appointment_count
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                LEFT JOIN service at ON at.service_id = a.service_id
                WHERE cal.calendar_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                  AND cal.calendar_date <= CURDATE(){$doctorFilter}
                GROUP BY service_name
                ORDER BY appointment_count DESC, service_name ASC
            ");
            $stmt->execute($doctorId === null ? [] : [$doctorId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return [
                'labels' => array_map(static fn (array $row): string => (string) $row['service_name'], $rows),
                'series' => array_map(static fn (array $row): int => (int) $row['appointment_count'], $rows),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician service analytics: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAppointmentStatusBreakdown(?int $doctorId): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $stmt = $this->db->prepare("
                SELECT a.status, COUNT(*) AS total
                FROM appointments a
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN calendar cal ON cal.calendar_id = s.calendar_id
                WHERE cal.calendar_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH){$doctorFilter}
                GROUP BY a.status
            ");
            $stmt->execute($doctorId === null ? [] : [$doctorId]);
            $counts = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $counts[(string) $row['status']] = (int) $row['total'];
            }

            $order = ['Scheduled', 'Arrived', 'Completed', 'Cancelled', 'Missed'];
            foreach (array_keys($counts) as $status) {
                if (!in_array($status, $order, true)) {
                    $order[] = $status;
                }
            }
            $labels = [];
            $series = [];
            foreach ($order as $status) {
                if (($counts[$status] ?? 0) > 0) {
                    $labels[] = $status;
                    $series[] = $counts[$status];
                }
            }

            return ['labels' => $labels, 'series' => $series];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load appointment status breakdown: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAgeGroupDistribution(?int $doctorId): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $params = $doctorId === null ? [] : [$doctorId, $doctorId];
            $stmt = $this->db->prepare("
                SELECT CASE
                    WHEN age_years < 1 THEN 'Infant (<1 yr)'
                    WHEN age_years < 3 THEN 'Toddler (1-2 yrs)'
                    WHEN age_years < 6 THEN 'Preschool (3-5 yrs)'
                    WHEN age_years < 12 THEN 'School (6-11 yrs)'
                    ELSE 'Adolescent (12+ yrs)'
                END AS age_bucket,
                COUNT(*) AS total
                FROM (
                    SELECT DISTINCT care.patient_id, TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE()) AS age_years
                    FROM (
                        SELECT a.patient_id
                        FROM appointments a
                        JOIN slots s ON s.slot_id = a.slot_id
                        WHERE 1 = 1{$doctorFilter}
                        UNION
                        SELECT a.patient_id
                        FROM well_child_encounters c
                        JOIN appointments a ON a.appointment_id = c.appointment_id
                        JOIN slots s ON s.slot_id = a.slot_id
                        WHERE 1 = 1{$doctorFilter}
                    ) care
                    JOIN patients p ON p.patient_id = care.patient_id
                ) grouped
                GROUP BY age_bucket
            ");
            $stmt->execute($params);
            $counts = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $counts[(string) $row['age_bucket']] = (int) $row['total'];
            }

            $buckets = ['Infant (<1 yr)', 'Toddler (1-2 yrs)', 'Preschool (3-5 yrs)', 'School (6-11 yrs)', 'Adolescent (12+ yrs)'];
            return [
                'labels' => $buckets,
                'series' => array_map(static fn (string $bucket): int => $counts[$bucket] ?? 0, $buckets),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient age distribution: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getMilestoneDistribution(?int $doctorId): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $stmt = $this->db->prepare("
                SELECT COALESCE(NULLIF(c.milestone_stage, ''), 'Unspecified') AS milestone_stage,
                       COUNT(*) AS total
                FROM well_child_encounters c
                JOIN appointments a ON a.appointment_id = c.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE 1 = 1{$doctorFilter}
                GROUP BY milestone_stage
                ORDER BY total DESC, milestone_stage ASC
            ");
            $stmt->execute($doctorId === null ? [] : [$doctorId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return [
                'labels' => array_map(static fn (array $row): string => (string) $row['milestone_stage'], $rows),
                'series' => array_map(static fn (array $row): int => (int) $row['total'], $rows),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load milestone distribution: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getSexDistribution(?int $doctorId): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $stmt = $this->db->prepare("
                SELECT p.sex, COUNT(DISTINCT p.patient_id) AS total
                FROM patients p
                JOIN appointments a ON a.patient_id = p.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE 1 = 1{$doctorFilter}
                GROUP BY p.sex
            ");
            $stmt->execute($doctorId === null ? [] : [$doctorId]);
            $counts = ['Male' => 0, 'Female' => 0];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $sex = (string) ($row['sex'] ?? '');
                if (isset($counts[$sex])) {
                    $counts[$sex] = (int) $row['total'];
                }
            }

            return [
                'labels' => array_keys($counts),
                'series' => array_values($counts),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient sex distribution: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getFollowUpReminders(?int $doctorId, int $limit = 5): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $stmt = $this->db->prepare("
                SELECT c.well_child_encounter_id,
                       DATE(c.next_visit_target_date) AS next_visit_date,
                       DATEDIFF(c.next_visit_target_date, CURDATE()) AS days_until,
                       c.milestone_stage,
                       p.patient_id,
                       p.photo,
                       CONCAT_WS(' ', NULLIF(p.first_name, ''), NULLIF(p.middle_name, ''), NULLIF(p.last_name, '')) AS patient_name,
                       TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE()) AS patient_age
                FROM well_child_encounters c
                JOIN appointments a ON a.appointment_id = c.appointment_id
                JOIN slots s ON s.slot_id = a.slot_id
                JOIN patients p ON p.patient_id = a.patient_id
                WHERE c.status = 'Completed'
                  AND c.next_visit_target_date IS NOT NULL
                  AND c.next_visit_target_date >= CURDATE(){$doctorFilter}
                ORDER BY c.next_visit_target_date ASC, c.well_child_encounter_id ASC
                LIMIT ?
            ");
            $bindOffset = 0;
            if ($doctorId !== null) {
                $stmt->bindValue(1, $doctorId, PDO::PARAM_INT);
                $bindOffset = 1;
            }
            $stmt->bindValue($bindOffset + 1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load follow-up reminders: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getTodayBirthdays(?int $doctorId, int $limit = 6): array
    {
        try {
            $doctorFilter = $doctorId === null ? '' : ' AND s.pediatrician_id = ?';
            $stmt = $this->db->prepare("
                SELECT DISTINCT p.patient_id,
                       p.photo,
                       CONCAT_WS(' ', NULLIF(p.first_name, ''), NULLIF(p.middle_name, ''), NULLIF(p.last_name, '')) AS patient_name,
                       TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE()) AS age_years,
                       DATE_FORMAT(p.birth_date, '%M %e') AS birthday_label
                FROM patients p
                JOIN appointments a ON a.patient_id = p.patient_id
                JOIN slots s ON s.slot_id = a.slot_id
                WHERE DAY(p.birth_date) = DAY(CURDATE())
                  AND MONTH(p.birth_date) = MONTH(CURDATE()){$doctorFilter}
                ORDER BY age_years ASC
                LIMIT ?
            ");
            $bindOffset = 0;
            if ($doctorId !== null) {
                $stmt->bindValue(1, $doctorId, PDO::PARAM_INT);
                $bindOffset = 1;
            }
            $stmt->bindValue($bindOffset + 1, max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient birthdays: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function count(string $sql, array $params): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
