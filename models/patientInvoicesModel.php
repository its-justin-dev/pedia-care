<?php
declare(strict_types=1);

namespace PediaCare\Models;

use PDO;
use PDOException;
use RuntimeException;
use PediaCare\Database\DatabaseConnection;

class PatientInvoicesModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
    }

    public function findById(int $invoiceId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    i.*,
                    COALESCE((
                        SELECT SUM(ii.quantity * ii.unit_price)
                        FROM invoice_items ii
                        WHERE ii.invoice_id = i.invoice_id
                    ), 0) AS total_amount,
                    COALESCE((
                        SELECT SUM(p.amount)
                        FROM payments p
                        WHERE p.invoice_id = i.invoice_id
                          AND p.status = 'Completed'
                    ), 0) AS paid_amount
                FROM patient_invoices i
                WHERE i.invoice_id = ?
            ");
            $stmt->execute([$invoiceId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find patient invoice: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getInvoiceScope(int $invoiceId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.patient_id, slot.pediatrician_id
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                LEFT JOIN slots slot ON slot.slot_id = a.slot_id
                WHERE i.invoice_id = ?
            ");
            $stmt->execute([$invoiceId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to resolve invoice owner: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function findByAppointmentId(int $appointmentId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    i.invoice_id,
                    i.invoice_number,
                    i.appointment_id,
                    i.status,
                    i.status AS payment_status,
                    i.created_at,
                    i.updated_at,
                    COALESCE((
                        SELECT SUM(ii.quantity * ii.unit_price)
                        FROM invoice_items ii
                        WHERE ii.invoice_id = i.invoice_id
                    ), 0) AS total_amount,
                    COALESCE((
                        SELECT SUM(p.amount)
                        FROM payments p
                        WHERE p.invoice_id = i.invoice_id
                          AND p.status = 'Completed'
                    ), 0) AS paid_amount
                FROM patient_invoices i
                WHERE i.appointment_id = ?
            ");
            $stmt->execute([$appointmentId]);
            $invoice = $stmt->fetch();
            if (!$invoice) return null;

            $itemsStmt = $this->db->prepare("
                SELECT
                    ii.invoice_item_id,
                    ii.description,
                    ii.quantity,
                    ii.unit_price,
                    (ii.quantity * ii.unit_price) AS subtotal,
                    COALESCE(c.category_name, 'Uncategorised') AS category_name
                FROM invoice_items ii
                LEFT JOIN invoice_item_categories c ON c.invoice_item_category_id = ii.invoice_item_category_id
                WHERE ii.invoice_id = ?
                ORDER BY ii.invoice_item_id ASC
            ");
            $itemsStmt->execute([$invoice['invoice_id']]);
            $invoice['items'] = $itemsStmt->fetchAll();

            $paymentsStmt = $this->db->prepare("
                SELECT
                    payment_id,
                    amount,
                    payment_method,
                    status,
                    receipt_number,
                    paid_at
                FROM payments
                WHERE invoice_id = ?
                ORDER BY paid_at DESC
            ");
            $paymentsStmt->execute([$invoice['invoice_id']]);
            $invoice['payments'] = $paymentsStmt->fetchAll();

            return $invoice;
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to find invoice by appointment: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getAll(?string $status = null): array
    {
        try {
            $sql = "
                SELECT i.*,
                       COALESCE(SUM(ii.quantity * ii.unit_price), 0) AS total_amount
                FROM patient_invoices i
                LEFT JOIN invoice_items ii ON ii.invoice_id = i.invoice_id
            ";
            $params = [];
            if ($status !== null && $status !== '') {
                $sql .= ' WHERE i.status = ?';
                $params[] = $status;
            }
            $sql .= ' GROUP BY i.invoice_id ORDER BY i.created_at DESC, i.invoice_id DESC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve patient invoices: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getBillingLedger(string $status = '', string $search = '', int $page = 1, int $pageSize = 25, int $patientId = 0, int $pediatricianId = 0): array
    {
        try {
            $filters = [];
            $params = [];
            if ($patientId > 0) {
                $filters[] = 'p.patient_id = ?';
                $params[] = $patientId;
            }
            if ($pediatricianId > 0) {
                $filters[] = 'slot.pediatrician_id = ?';
                $params[] = $pediatricianId;
            }
            if ($status !== '') {
                $filters[] = 'i.status = ?';
                $params[] = $status;
            }
            if (trim($search) !== '') {
                $searchTerm = trim($search);
                $searchWords = preg_split('/\s+/', $searchTerm);

                $allSearchClauses = [];
                $allSearchParams = [];

                foreach ($searchWords as $word) {
                    if ($word === '') continue;
                    $s = '%' . $word . '%';

                    $likeGroup = static function (string $alias, array $columns) use ($s): array {
                        $conditions = [];
                        $bound      = [];
                        foreach ($columns as $column) {
                            $conditions[] = $alias . '.' . $column . ' LIKE ?';
                            $bound[]      = $s;
                        }
                        return [implode(' OR ', $conditions), $bound];
                    };

                    $searchClauses = [];
                    $searchParams  = [];

                    [$cond, $bound] = $likeGroup('i', [
                        'invoice_id', 'invoice_number', 'appointment_id', 'status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('a', [
                        'appointment_id', 'booking_type', 'status', 'remarks', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('p', [
                        'patient_id', 'first_name', 'middle_name', 'last_name', 'birth_date',
                        'birth_time', 'sex', 'blood_type', 'address', 'contact_number',
                        'philhealth_no', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('slot', [
                        'slot_id', 'start_time', 'end_time', 'status', 'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('cal', [
                        'calendar_date', 'day_of_week', 'availability_status', 'holiday_title', 'notes', 'created_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('serv', [
                        'service_id', 'service_name', 'service_code', 'description', 'created_at',
                    ]);
                    $searchClauses[] = '(' . $cond . ')';
                    $searchParams    = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pvs', [
                        'vital_sign_id', 'temperature_c', 'pulse_rate_bpm', 'respiratory_rate_per_min',
                        'systolic_bp_mmhg', 'diastolic_bp_mmhg', 'oxygen_saturation_pct', 'weight_kg',
                        'height_cm', 'head_circumference_cm', 'notes', 'measured_at', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM patient_vital_signs pvs
                            JOIN well_child_encounters pvs_e ON pvs_e.well_child_encounter_id = pvs.well_child_encounter_id
                            JOIN appointments pvs_a ON pvs_a.appointment_id = pvs_e.appointment_id
                            WHERE pvs_a.patient_id = p.patient_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('g', [
                        'guardian_id', 'first_name', 'middle_name', 'last_name', 'relationship',
                        'contact_number', 'email',
                        'address',
                        'created_at', 'updated_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM guardians g
                            WHERE g.guardian_id = p.guardian_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('iitem', [
                        'invoice_item_id', 'description', 'quantity', 'unit_price', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM invoice_items iitem
                            WHERE iitem.invoice_id = i.invoice_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('iicat', [
                        'invoice_item_category_id', 'category_name', 'description', 'is_active', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM invoice_items iitem2
                            JOIN invoice_item_categories iicat ON iicat.invoice_item_category_id = iitem2.invoice_item_category_id
                            WHERE iitem2.invoice_id = i.invoice_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('pay', [
                        'payment_id', 'amount', 'payment_method', 'status', 'payment_reference',
                        'receipt_number', 'paid_at', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM payments pay
                            WHERE pay.invoice_id = i.invoice_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    [$cond, $bound] = $likeGroup('ped', [
                        'pediatrician_id', 'doctor_code', 'first_name', 'middle_name', 'last_name',
                        'suffix', 'sex', 'specialty', 'subspecialty', 'prc_license_number',
                        'ptr_number', 'contact_number', 'email', 'hospital_affiliation',
                        'education', 'created_at',
                    ]);
                    $searchClauses[] = "EXISTS (
                            SELECT 1 FROM pediatricians ped
                            WHERE ped.pediatrician_id = slot.pediatrician_id
                              AND ({$cond})
                        )";
                    $searchParams = array_merge($searchParams, $bound);

                    $allSearchClauses[] = '(' . implode("\n                        OR ", $searchClauses) . ')';
                    $allSearchParams = array_merge($allSearchParams, $searchParams);
                }

                if (!empty($allSearchClauses)) {
                    $filters[] = '(' . implode("\n                    AND ", $allSearchClauses) . ')';
                    $params    = array_merge($params, $allSearchParams);
                }
            }
            $whereSql = $filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters);

            $countStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service serv ON serv.service_id = a.service_id
                LEFT JOIN slots slot ON slot.slot_id = a.slot_id
                LEFT JOIN calendar cal ON cal.calendar_id = slot.calendar_id
                {$whereSql}
            ");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $pageSize = max(1, min(100, $pageSize));
            $pageCount = max(1, (int) ceil($total / $pageSize));
            $page = max(1, min($page, $pageCount));
            $offset = ($page - 1) * $pageSize;

            $stmt = $this->db->prepare("
                SELECT
                    i.invoice_id,
                    i.invoice_number,
                    i.status,
                    i.created_at,
                    a.appointment_id,
                    cal.calendar_date AS appointment_date,
                    p.patient_id,
                    p.first_name AS patient_first_name,
                    p.middle_name AS patient_middle_name,
                    p.last_name AS patient_last_name,
                    CONCAT_WS(' ', NULLIF(p.first_name, ''), NULLIF(p.middle_name, ''), NULLIF(p.last_name, '')) AS patient_name,
                    p.patient_id AS patient_record_id,
                    p.birth_date,
                    p.sex,
                    p.blood_type,
                    p.philhealth_no,
                    p.photo AS patient_photo_url,
                    serv.service_name,
                    ped.first_name AS doctor_first_name,
                    ped.last_name AS doctor_last_name,
                    CONCAT_WS(' ', NULLIF(ped.first_name, ''), NULLIF(ped.last_name, '')) AS doctor_name,
                    a.status AS appointment_status,
                    COALESCE(items.total_amount, 0) AS total_amount,
                    COALESCE(paid.total_paid, 0) AS paid_amount,
                    CASE WHEN i.status = 'Issued' THEN GREATEST(
                        COALESCE(items.total_amount, 0) - COALESCE(paid.total_paid, 0), 0
                    ) ELSE 0 END AS balance_due,
                    (
                        SELECT pmt.payment_method
                        FROM payments pmt
                        WHERE pmt.invoice_id = i.invoice_id
                          AND pmt.status = 'Completed'
                        ORDER BY pmt.paid_at DESC, pmt.payment_id DESC
                        LIMIT 1
                    ) AS latest_payment_method,
                    (
                        SELECT pmt.paid_at
                        FROM payments pmt
                        WHERE pmt.invoice_id = i.invoice_id
                          AND pmt.status = 'Completed'
                        ORDER BY pmt.paid_at DESC, pmt.payment_id DESC
                        LIMIT 1
                    ) AS last_paid_at,
                    COALESCE(payment_records.payment_count, 0) AS payment_count
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN service serv ON serv.service_id = a.service_id
                LEFT JOIN slots slot ON slot.slot_id = a.slot_id
                LEFT JOIN calendar cal ON cal.calendar_id = slot.calendar_id
                LEFT JOIN pediatricians ped ON ped.pediatrician_id = slot.pediatrician_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(quantity * unit_price) AS total_amount
                    FROM invoice_items
                    GROUP BY invoice_id
                ) items ON items.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS total_paid
                    FROM payments
                    WHERE status = 'Completed'
                    GROUP BY invoice_id
                ) paid ON paid.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, COUNT(*) AS payment_count
                    FROM payments
                    GROUP BY invoice_id
                ) payment_records ON payment_records.invoice_id = i.invoice_id
                {$whereSql}
                ORDER BY i.created_at DESC, i.invoice_id DESC
                LIMIT ? OFFSET ?
            ");
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, PDO::PARAM_STR);
            }
            $stmt->bindValue(count($params) + 1, $pageSize, PDO::PARAM_INT);
            $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'total' => $total,
                'page' => $page,
                'pageSize' => $pageSize,
                'pageCount' => $pageCount,
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to retrieve the billing ledger: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getBillingKpiSummary(): array
    {
        try {
            $invoiceStmt = $this->db->query("
                SELECT
                    COALESCE(SUM(i.status = 'Issued'), 0) AS issued_invoice_count,
                    COALESCE(SUM(i.status = 'Draft'), 0) AS draft_invoice_count,
                    COALESCE(SUM(i.status = 'Void'), 0) AS void_invoice_count,
                    COALESCE(SUM(
                        CASE WHEN i.status = 'Issued' THEN COALESCE(items.total_amount, 0) ELSE 0 END
                    ), 0) AS billed_amount,
                    COALESCE(SUM(
                        CASE WHEN i.status = 'Issued' THEN GREATEST(
                            COALESCE(items.total_amount, 0) - COALESCE(completed.total_paid, 0), 0
                        ) ELSE 0 END
                    ), 0) AS outstanding_balance,
                    COALESCE(SUM(
                        CASE WHEN i.status = 'Issued'
                                  AND COALESCE(items.total_amount, 0) > COALESCE(completed.total_paid, 0)
                             THEN 1 ELSE 0 END
                    ), 0) AS open_invoice_count
                FROM patient_invoices i
                LEFT JOIN (
                    SELECT invoice_id, SUM(quantity * unit_price) AS total_amount
                    FROM invoice_items
                    GROUP BY invoice_id
                ) items ON items.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS total_paid
                    FROM payments
                    WHERE status = 'Completed'
                    GROUP BY invoice_id
                ) completed ON completed.invoice_id = i.invoice_id
            ");
            $invoiceSummary = $invoiceStmt->fetch() ?: [];

            $paymentStmt = $this->db->query("
                SELECT
                    COALESCE(SUM(CASE
                        WHEN paid_at >= CURRENT_DATE AND paid_at < CURRENT_DATE + INTERVAL 1 DAY
                             AND status = 'Completed'
                        THEN amount ELSE 0 END
                    ), 0) AS collected_today,
                    COALESCE(SUM(CASE
                        WHEN paid_at >= CURRENT_DATE AND paid_at < CURRENT_DATE + INTERVAL 1 DAY
                             AND status = 'Completed'
                             AND payment_method = 'Cash'
                        THEN amount ELSE 0 END
                    ), 0) AS cash_collected_today,
                    COALESCE(SUM(CASE
                        WHEN paid_at >= CURRENT_DATE AND paid_at < CURRENT_DATE + INTERVAL 1 DAY
                             AND status = 'Completed'
                             AND payment_method <> 'Cash'
                        THEN amount ELSE 0 END
                    ), 0) AS non_cash_collected_today,
                    COALESCE(SUM(CASE WHEN status = 'Completed' THEN amount ELSE 0 END), 0) AS collected_all_time,
                    COALESCE(SUM(status = 'Pending'), 0) AS pending_payment_count
                FROM payments
            ");
            $paymentSummary = $paymentStmt->fetch() ?: [];

            return [
                'issuedInvoiceCount' => (int) ($invoiceSummary['issued_invoice_count'] ?? 0),
                'draftInvoiceCount' => (int) ($invoiceSummary['draft_invoice_count'] ?? 0),
                'voidInvoiceCount' => (int) ($invoiceSummary['void_invoice_count'] ?? 0),
                'billedAmount' => (float) ($invoiceSummary['billed_amount'] ?? 0),
                'outstandingBalance' => (float) ($invoiceSummary['outstanding_balance'] ?? 0),
                'openInvoiceCount' => (int) ($invoiceSummary['open_invoice_count'] ?? 0),
                'collectedToday' => (float) ($paymentSummary['collected_today'] ?? 0),
                'cashCollectedToday' => (float) ($paymentSummary['cash_collected_today'] ?? 0),
                'nonCashCollectedToday' => (float) ($paymentSummary['non_cash_collected_today'] ?? 0),
                'collectedAllTime' => (float) ($paymentSummary['collected_all_time'] ?? 0),
                'pendingPaymentCount' => (int) ($paymentSummary['pending_payment_count'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load billing KPI summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPatientBillingKpiSummary(int $patientId): array
    {
        if ($patientId <= 0) {
            throw new \InvalidArgumentException('A valid patient ID is required.');
        }

        try {
            $stmt = $this->db->prepare("
                SELECT
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued' THEN COALESCE(items.total_amount, 0)
                        ELSE 0
                    END), 0) AS billed_amount,
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued' THEN COALESCE(completed.total_paid, 0)
                        ELSE 0
                    END), 0) AS paid_amount,
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued' THEN GREATEST(
                            COALESCE(items.total_amount, 0) - COALESCE(completed.total_paid, 0), 0
                        )
                        ELSE 0
                    END), 0) AS outstanding_balance,
                    COALESCE(SUM(CASE WHEN i.status = 'Issued' THEN 1 ELSE 0 END), 0) AS issued_invoice_count,
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued'
                            AND COALESCE(items.total_amount, 0) - COALESCE(completed.total_paid, 0) > 0.001
                        THEN 1 ELSE 0
                    END), 0) AS open_invoice_count
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(quantity * unit_price) AS total_amount
                    FROM invoice_items
                    GROUP BY invoice_id
                ) items ON items.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS total_paid
                    FROM payments
                    WHERE status = 'Completed'
                    GROUP BY invoice_id
                ) completed ON completed.invoice_id = i.invoice_id
                WHERE a.patient_id = ?
            ");
            $stmt->execute([$patientId]);
            $summary = $stmt->fetch() ?: [];

            return [
                'billedAmount' => (float) ($summary['billed_amount'] ?? 0),
                'paidAmount' => (float) ($summary['paid_amount'] ?? 0),
                'outstandingBalance' => (float) ($summary['outstanding_balance'] ?? 0),
                'issuedInvoiceCount' => (int) ($summary['issued_invoice_count'] ?? 0),
                'openInvoiceCount' => (int) ($summary['open_invoice_count'] ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load patient billing KPI summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function getPediatricianBillingKpiSummary(int $pediatricianId): array
    {
        if ($pediatricianId <= 0) {
            throw new \InvalidArgumentException('A valid pediatrician ID is required.');
        }

        try {
            $stmt = $this->db->prepare("
                SELECT
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued' THEN COALESCE(items.total_amount, 0)
                        ELSE 0
                    END), 0) AS billed_amount,
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued' THEN COALESCE(completed.total_paid, 0)
                        ELSE 0
                    END), 0) AS paid_amount,
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued' THEN GREATEST(
                            COALESCE(items.total_amount, 0) - COALESCE(completed.total_paid, 0), 0
                        )
                        ELSE 0
                    END), 0) AS outstanding_balance,
                    COALESCE(SUM(CASE WHEN i.status = 'Issued' THEN 1 ELSE 0 END), 0) AS issued_invoice_count,
                    COALESCE(SUM(CASE WHEN i.status = 'Draft' THEN 1 ELSE 0 END), 0) AS draft_invoice_count,
                    COALESCE(SUM(CASE
                        WHEN i.status = 'Issued'
                            AND COALESCE(items.total_amount, 0) - COALESCE(completed.total_paid, 0) > 0.001
                        THEN 1 ELSE 0
                    END), 0) AS open_invoice_count
                FROM patient_invoices i
                JOIN appointments a ON a.appointment_id = i.appointment_id
                JOIN slots slot ON slot.slot_id = a.slot_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(quantity * unit_price) AS total_amount
                    FROM invoice_items
                    GROUP BY invoice_id
                ) items ON items.invoice_id = i.invoice_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS total_paid
                    FROM payments
                    WHERE status = 'Completed'
                    GROUP BY invoice_id
                ) completed ON completed.invoice_id = i.invoice_id
                WHERE slot.pediatrician_id = ?
            ");
            $stmt->execute([$pediatricianId]);
            $summary = $stmt->fetch() ?: [];

            return [
                'billedAmount'       => (float) ($summary['billed_amount']       ?? 0),
                'paidAmount'         => (float) ($summary['paid_amount']          ?? 0),
                'outstandingBalance' => (float) ($summary['outstanding_balance']  ?? 0),
                'issuedInvoiceCount' => (int)   ($summary['issued_invoice_count'] ?? 0),
                'draftInvoiceCount'  => (int)   ($summary['draft_invoice_count']  ?? 0),
                'openInvoiceCount'   => (int)   ($summary['open_invoice_count']   ?? 0),
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to load pediatrician billing KPI summary: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO patient_invoices (invoice_number, appointment_id, status)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $data['invoice_number'],
                $data['appointment_id'],
                $data['status'] ?? 'Draft',
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to create patient invoice: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function update(int $invoiceId, array $data): bool
    {
        $fields = [];
        $values = [];
        foreach (['invoice_number', 'status'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if ($fields === []) {
            return false;
        }

        try {
            $values[] = $invoiceId;
            $stmt = $this->db->prepare(
                'UPDATE patient_invoices SET ' . implode(', ', $fields) . ' WHERE invoice_id = ?'
            );
            return $stmt->execute($values);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to update patient invoice: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function delete(int $invoiceId): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM patient_invoices WHERE invoice_id = ?');
            return $stmt->execute([$invoiceId]);
        } catch (PDOException $e) {
            throw new RuntimeException('Failed to delete patient invoice: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
