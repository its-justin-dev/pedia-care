<?php
declare(strict_types=1);

namespace PediaCare\Services;

use InvalidArgumentException;
use RuntimeException;
use PediaCare\Models\PatientInvoicesModel;
use PediaCare\Models\InvoiceItemsModel;
use PediaCare\Models\InvoiceItemCategoriesModel;
use PediaCare\Models\WellChildImmunizationsModel;
use PediaCare\Models\ServicesModel;
use PediaCare\Models\AppointmentsModel;
use PediaCare\Database\DatabaseConnection;

class BillingService
{
    private PatientInvoicesModel $invoicesModel;
    private InvoiceItemsModel $invoiceItemsModel;
    private InvoiceItemCategoriesModel $categoriesModel;
    private WellChildImmunizationsModel $immunizationsModel;
    private ServicesModel $servicesModel;
    private AppointmentsModel $appointmentsModel;

    public function __construct(
        ?PatientInvoicesModel $invoicesModel = null,
        ?InvoiceItemsModel $invoiceItemsModel = null,
        ?InvoiceItemCategoriesModel $categoriesModel = null,
        ?WellChildImmunizationsModel $immunizationsModel = null,
        ?ServicesModel $servicesModel = null,
        ?AppointmentsModel $appointmentsModel = null
    ) {
        $this->invoicesModel = $invoicesModel ?? new PatientInvoicesModel();
        $this->invoiceItemsModel = $invoiceItemsModel ?? new InvoiceItemsModel();
        $this->categoriesModel = $categoriesModel ?? new InvoiceItemCategoriesModel();
        $this->immunizationsModel = $immunizationsModel ?? new WellChildImmunizationsModel();
        $this->servicesModel = $servicesModel ?? new ServicesModel();
        $this->appointmentsModel = $appointmentsModel ?? new AppointmentsModel();
    }

    public function findInvoice(int $invoiceId): ?array
    {
        return $invoiceId > 0 ? $this->invoicesModel->findById($invoiceId) : null;
    }

    public function getInvoiceScope(int $invoiceId): ?array
    {
        return $invoiceId > 0 ? $this->invoicesModel->getInvoiceScope($invoiceId) : null;
    }

    public function getBillingLedger(string $status = '', string $search = '', int $page = 1, int $pageSize = 25, int $patientId = 0, int $pediatricianId = 0): array
    {
        return $this->invoicesModel->getBillingLedger($status, $search, $page, $pageSize, $patientId, $pediatricianId);
    }

    public function getPatientDashboardSummary(int $patientId): array
    {
        if ($patientId <= 0) {
            throw new InvalidArgumentException('A valid patient ID is required.');
        }

        return $this->invoicesModel->getPatientBillingKpiSummary($patientId);
    }

    public function getPediatricianBillingKpiSummary(int $pediatricianId): array
    {
        if ($pediatricianId <= 0) {
            throw new InvalidArgumentException('A valid pediatrician ID is required.');
        }

        return $this->invoicesModel->getPediatricianBillingKpiSummary($pediatricianId);
    }

    public function getDashboardSummary(): array
    {
        $db = DatabaseConnection::getConnection();

        $today = date('Y-m-d');

        $stmt = $db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END), 0) as cash_collected_today,
                COALESCE(SUM(CASE WHEN payment_method != 'Cash' THEN amount ELSE 0 END), 0) as non_cash_collected_today
            FROM payments
            WHERE status = 'Completed'
            AND DATE(paid_at) = ?
        ");
        $stmt->execute([$today]);
        $todayPayments = $stmt->fetch();
        $cashCollectedToday = (float) ($todayPayments['cash_collected_today'] ?? 0);
        $nonCashCollectedToday = (float) ($todayPayments['non_cash_collected_today'] ?? 0);
        $collectedToday = $cashCollectedToday + $nonCashCollectedToday;

        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as total_collected
            FROM payments
            WHERE status = 'Completed'
        ");
        $stmt->execute();
        $allTimePayments = $stmt->fetch();
        $collectedAllTime = (float) ($allTimePayments['total_collected'] ?? 0);

        $stmt = $db->prepare("
            SELECT
                COALESCE(SUM(COALESCE(t.total_amount, 0) - COALESCE(p.paid_amount, 0)), 0) as outstanding_balance,
                COUNT(DISTINCT pi.invoice_id) as open_invoice_count
            FROM patient_invoices pi
            LEFT JOIN (
                SELECT invoice_id, SUM(quantity * unit_price) as total_amount
                FROM invoice_items
                GROUP BY invoice_id
            ) t ON pi.invoice_id = t.invoice_id
            LEFT JOIN (
                SELECT invoice_id, SUM(amount) as paid_amount
                FROM payments
                WHERE status = 'Completed'
                GROUP BY invoice_id
            ) p ON pi.invoice_id = p.invoice_id
            WHERE pi.status = 'Issued'
            AND (COALESCE(t.total_amount, 0) - COALESCE(p.paid_amount, 0)) > 0.001
        ");
        $stmt->execute();
        $outstandingData = $stmt->fetch();
        $outstandingBalance = (float) ($outstandingData['outstanding_balance'] ?? 0);
        $openInvoiceCount = (int) ($outstandingData['open_invoice_count'] ?? 0);

        $stmt = $db->prepare("
            SELECT
                COALESCE(SUM(t.total_amount), 0) as billed_amount,
                COUNT(*) as issued_invoice_count
            FROM patient_invoices pi
            LEFT JOIN (
                SELECT invoice_id, SUM(quantity * unit_price) as total_amount
                FROM invoice_items
                GROUP BY invoice_id
            ) t ON pi.invoice_id = t.invoice_id
            WHERE pi.status = 'Issued'
        ");
        $stmt->execute();
        $billedData = $stmt->fetch();
        $billedAmount = (float) ($billedData['billed_amount'] ?? 0);
        $issuedInvoiceCount = (int) ($billedData['issued_invoice_count'] ?? 0);

        $stmt = $db->prepare("
            SELECT COUNT(*) as draft_count
            FROM patient_invoices
            WHERE status = 'Draft'
        ");
        $stmt->execute();
        $draftData = $stmt->fetch();
        $draftInvoiceCount = (int) ($draftData['draft_count'] ?? 0);

        $stmt = $db->prepare("
            SELECT COUNT(*) as pending_count
            FROM payments
            WHERE status != 'Completed'
        ");
        $stmt->execute();
        $pendingData = $stmt->fetch();
        $pendingPaymentCount = (int) ($pendingData['pending_count'] ?? 0);

        $stmt = $db->prepare("
            SELECT COUNT(*) as void_count
            FROM patient_invoices
            WHERE status = 'Void'
        ");
        $stmt->execute();
        $voidData = $stmt->fetch();
        $voidInvoiceCount = (int) ($voidData['void_count'] ?? 0);

        return [
            'collectedToday' => $collectedToday,
            'cashCollectedToday' => $cashCollectedToday,
            'nonCashCollectedToday' => $nonCashCollectedToday,
            'collectedAllTime' => $collectedAllTime,
            'outstandingBalance' => $outstandingBalance,
            'openInvoiceCount' => $openInvoiceCount,
            'billedAmount' => $billedAmount,
            'issuedInvoiceCount' => $issuedInvoiceCount,
            'draftInvoiceCount' => $draftInvoiceCount,
            'pendingPaymentCount' => $pendingPaymentCount,
            'voidInvoiceCount' => $voidInvoiceCount,
        ];
    }


    public function compileConsultationBill(int $appointmentId): array
    {
        if ($appointmentId <= 0) {
            throw new InvalidArgumentException('A valid appointment ID is required.');
        }

        $db = DatabaseConnection::getConnection();
        $db->beginTransaction();

        try {
            $lockStmt = $db->prepare("
                SELECT appointment_id, status
                FROM appointments
                WHERE appointment_id = ?
                FOR UPDATE
            ");
            $lockStmt->execute([$appointmentId]);
            $appointment = $lockStmt->fetch();
            if (!$appointment) {
                $db->rollBack();
                throw new RuntimeException('Appointment not found.');
            }

            $existingInvoice = $this->invoicesModel->findByAppointmentId($appointmentId);
            if ($existingInvoice) {
                $db->rollBack();
                return [
                    'success' => true,
                    'invoice_id' => (int) $existingInvoice['invoice_id'],
                    'invoice_number' => (string) $existingInvoice['invoice_number'],
                    'total_amount' => (float) ($existingInvoice['total_amount'] ?? 0),
                    'status' => (string) $existingInvoice['status'],
                    'existing' => true,
                ];
            }

            $encounter = (new \PediaCare\Services\WellChildEncounterService())->getEncounterByAppointment($appointmentId);
            $encounterId = $encounter ? (int) $encounter['well_child_encounter_id'] : 0;

            $invoiceId = $this->invoicesModel->create([
                'invoice_number' => 'TMP-' . bin2hex(random_bytes(8)),
                'appointment_id' => $appointmentId,
                'status' => 'Issued',
            ]);
            $invoiceNumber = $this->generateInvoiceNumber($invoiceId);
            if (!$this->invoicesModel->update($invoiceId, ['invoice_number' => $invoiceNumber])) {
                throw new RuntimeException('Invoice number could not be finalized.');
            }

            $pricingConfig = require __DIR__ . '/../configs/clinicalPricingConfig.php';
            $consultationFee = (float) ($pricingConfig['consultation']['default_fee'] ?? 800.00);

            if ($encounter && $this->hasEncounterData($encounter)) {
                $consultationCategory = $this->getOrCreateCategory('Consultation');
                $this->invoiceItemsModel->create([
                    'invoice_id' => $invoiceId,
                    'invoice_item_category_id' => $consultationCategory['invoice_item_category_id'],
                    'description' => $pricingConfig['consultation']['description'] ?? 'Pediatric Consultation (Professional Fee)',
                    'quantity' => 1,
                    'unit_price' => $consultationFee,
                ]);
            }

            if ($encounterId > 0) {
                $immunizations = $this->immunizationsModel->getByEncounterId($encounterId);
                if (!empty($immunizations)) {
                    $vaccineCategory = $this->getOrCreateCategory('Immunization');

                    foreach ($immunizations as $imm) {
                        $vaccineName = trim((string) ($imm['vaccine_name'] ?? ''));
                        if ($vaccineName === '') {
                            continue;
                        }

                        $vaccinePrice = 0.00;
                        foreach ($pricingConfig['vaccines'] ?? [] as $key => $vaccineData) {
                            if (stripos($vaccineName, $key) !== false) {
                                $vaccinePrice = (float) ($vaccineData['price'] ?? 0.00);
                                break;
                            }
                        }

                        if ($vaccinePrice === 0.00) {
                            $vaccinePrice = 1500.00;
                        }

                        $doseNumber = trim((string) ($imm['dose_number'] ?? ''));
                        $doseLabel = '';
                        if ($doseNumber !== '') {
                            $doseLabel = preg_match('/\bdose\b/i', $doseNumber) ? ' - ' . $doseNumber : ' - Dose ' . $doseNumber;
                        }

                        $this->invoiceItemsModel->create([
                            'invoice_id' => $invoiceId,
                            'invoice_item_category_id' => $vaccineCategory['invoice_item_category_id'],
                            'description' => $vaccineName . $doseLabel,
                            'quantity' => 1,
                            'unit_price' => $vaccinePrice,
                        ]);
                    }
                }

                $physicalExamModel = new \PediaCare\Models\WellChildPhysicalExamsModel();
                $physicalExam = $physicalExamModel->findByEncounterId($encounterId);
                if ($physicalExam && is_array($physicalExam) && $this->hasPhysicalExamData($physicalExam)) {
                    $physicalExamCategory = $this->getOrCreateCategory('Physical Examination');
                    $physicalExamPrice = (float) ($pricingConfig['physical_examination']['comprehensive_exam']['price'] ?? 500.00);
                    $physicalExamDesc = $pricingConfig['physical_examination']['comprehensive_exam']['description'] ?? 'Comprehensive physical examination';

                    $this->invoiceItemsModel->create([
                        'invoice_id' => $invoiceId,
                        'invoice_item_category_id' => $physicalExamCategory['invoice_item_category_id'],
                        'description' => $physicalExamDesc,
                        'quantity' => 1,
                        'unit_price' => $physicalExamPrice,
                    ]);
                }

                $screeningsModel = new \PediaCare\Models\WellChildScreeningsModel();
                $screenings = $screeningsModel->findByEncounterId($encounterId);
                if ($screenings && is_array($screenings) && $this->hasScreeningData($screenings)) {
                    $screeningCategory = $this->getOrCreateCategory('Diagnostic & Screening');
                    $screeningPrice = (float) ($pricingConfig['physical_examination']['developmental_screening']['price'] ?? 350.00);
                    $screeningDesc = $pricingConfig['physical_examination']['developmental_screening']['description'] ?? 'Developmental milestone screening';

                    $this->invoiceItemsModel->create([
                        'invoice_id' => $invoiceId,
                        'invoice_item_category_id' => $screeningCategory['invoice_item_category_id'],
                        'description' => $screeningDesc,
                        'quantity' => 1,
                        'unit_price' => $screeningPrice,
                    ]);
                }

                $prescriptionsModel = new \PediaCare\Models\PatientPrescriptionsModel();
                $prescriptions = $prescriptionsModel->getByAppointmentId($appointmentId);
                if (!empty($prescriptions)) {
                    $medicationsCategory = $this->getOrCreateCategory('Medications & Prescriptions');

                    foreach ($prescriptions as $rx) {
                        $medName = trim((string) ($rx['medication_name'] ?? ''));
                        if ($medName === '') {
                            continue;
                        }

                        $medPrice = $this->getMedicationPrice($medName, $pricingConfig);

                        $this->invoiceItemsModel->create([
                            'invoice_id' => $invoiceId,
                            'invoice_item_category_id' => $medicationsCategory['invoice_item_category_id'],
                            'description' => $medName,
                            'quantity' => 1,
                            'unit_price' => $medPrice,
                        ]);
                    }
                }

                if ($encounter && isset($encounter['vital_signs']) && $this->hasVitalSignsData($encounter['vital_signs'])) {
                    $vitalSignsCategory = $this->getOrCreateCategory('Vital Signs');
                    $vitalSignsPrice = (float) ($pricingConfig['vital_signs']['vital_signs_monitoring']['price'] ?? 250.00);
                    $vitalSignsDesc = $pricingConfig['vital_signs']['vital_signs_monitoring']['description'] ?? 'Vital signs monitoring';

                    $this->invoiceItemsModel->create([
                        'invoice_id' => $invoiceId,
                        'invoice_item_category_id' => $vitalSignsCategory['invoice_item_category_id'],
                        'description' => $vitalSignsDesc,
                        'quantity' => 1,
                        'unit_price' => $vitalSignsPrice,
                    ]);
                }
            }

            $db->commit();

            $invoice = $this->invoicesModel->findById($invoiceId);
            $totalAmount = (float) ($invoice['total_amount'] ?? 0.00);

            return [
                'success' => true,
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoiceNumber,
                'total_amount' => $totalAmount,
                'message' => 'Invoice generated successfully.',
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw new RuntimeException('Failed to compile consultation bill: ' . $e->getMessage(), 0, $e);
        }
    }

    public function getInvoiceBreakdown(int $invoiceId): array
    {
        if ($invoiceId <= 0) {
            throw new InvalidArgumentException('A valid invoice ID is required.');
        }

        $invoice = $this->invoicesModel->findById($invoiceId);
        if (!$invoice) {
            throw new RuntimeException('Invoice not found.');
        }

        $items = $this->invoiceItemsModel->getByInvoiceId($invoiceId);

        return [
            'invoice' => $invoice,
            'items' => $items,
            'total_amount' => (float) ($invoice['total_amount'] ?? 0.00),
        ];
    }

    public function getInvoiceEditorData(int $invoiceId): array
    {
        if ($invoiceId <= 0) {
            throw new InvalidArgumentException('A valid invoice ID is required.');
        }

        $invoice = $this->invoicesModel->findById($invoiceId);
        if (!$invoice) {
            throw new RuntimeException('Invoice not found.');
        }

        $items = $this->invoiceItemsModel->getByInvoiceId($invoiceId);
        $categories = $this->categoriesModel->getAllActive();

        $paymentsModel = new \PediaCare\Models\PaymentsModel();
        $payments = $paymentsModel->getByInvoiceId($invoiceId);

        $canEdit = $invoice['status'] === 'Draft' && empty($payments);

        return [
            'invoice' => $invoice,
            'items' => $items,
            'categories' => $categories,
            'canEdit' => $canEdit,
        ];
    }

    public function updateInvoiceItems(int $invoiceId, array $items): array
    {
        if ($invoiceId <= 0) {
            throw new InvalidArgumentException('A valid invoice ID is required.');
        }

        $db = DatabaseConnection::getConnection();
        $db->beginTransaction();

        try {
            $invoice = $this->invoicesModel->findById($invoiceId);
            if (!$invoice) {
                $db->rollBack();
                throw new RuntimeException('Invoice not found.');
            }

            if ($invoice['status'] !== 'Draft') {
                $db->rollBack();
                throw new RuntimeException('Only draft invoices can be edited.');
            }

            $paymentsModel = new \PediaCare\Models\PaymentsModel();
            $totalPaid = $paymentsModel->getTotalPaidForInvoice($invoiceId);
            if ($totalPaid > 0) {
                $db->rollBack();
                throw new RuntimeException('Cannot edit invoice with payment history.');
            }

            $this->invoiceItemsModel->deleteByInvoiceId($invoiceId);

            $totalAmount = 0;
            foreach ($items as $item) {
                $itemId = $this->invoiceItemsModel->create([
                    'invoice_id' => $invoiceId,
                    'invoice_item_category_id' => (int) ($item['invoice_item_category_id'] ?? 0),
                    'description' => trim((string) ($item['description'] ?? '')),
                    'quantity' => (float) ($item['quantity'] ?? 1),
                    'unit_price' => (float) ($item['unit_price'] ?? 0),
                ]);
                $totalAmount += ((float) ($item['quantity'] ?? 1)) * ((float) ($item['unit_price'] ?? 0));
            }

            $this->invoicesModel->update($invoiceId, ['total_amount' => $totalAmount]);

            $db->commit();

            return [
                'invoice_id' => $invoiceId,
                'total_amount' => $totalAmount,
                'items_count' => count($items),
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw new RuntimeException('Failed to update invoice items: ' . $e->getMessage(), 0, $e);
        }
    }

    public function settlePayment(int $invoiceId, array $paymentData): array
    {
        if ($invoiceId <= 0) {
            throw new InvalidArgumentException('A valid invoice ID is required.');
        }

        $db = DatabaseConnection::getConnection();
        $db->beginTransaction();

        try {
            $invoice = $this->invoicesModel->findById($invoiceId);
            if (!$invoice) {
                $db->rollBack();
                throw new RuntimeException('Invoice not found.');
            }

            if ($invoice['status'] === 'Void') {
                $db->rollBack();
                return ['success' => false, 'error' => 'Cannot process payment for a voided invoice.'];
            }

            $amount = (float) ($paymentData['amount'] ?? 0);
            $paymentMethod = trim((string) ($paymentData['payment_method'] ?? ''));
            $paymentReference = trim((string) ($paymentData['payment_reference'] ?? ''));

            if ($amount <= 0) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Payment amount must be greater than zero.'];
            }

            $allowedMethods = ['Cash', 'Credit Card', 'Debit Card', 'GCash', 'PayMaya', 'Bank Transfer', 'HMO/Insurance', 'Other'];
            if (!in_array($paymentMethod, $allowedMethods, true)) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Invalid payment method.'];
            }

            $receiptNumber = $this->generateReceiptNumber();

            $paymentsModel = new \PediaCare\Models\PaymentsModel();
            $paymentId = $paymentsModel->create([
                'invoice_id' => $invoiceId,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'payment_reference' => $paymentReference ?: null,
                'receipt_number' => $receiptNumber,
                'status' => 'Completed',
                'paid_at' => date('Y-m-d H:i:s'),
            ]);

            $totalPaid = $paymentsModel->getTotalPaidForInvoice($invoiceId);
            $totalAmount = (float) ($invoice['total_amount'] ?? 0);

            if ($totalPaid + 0.001 >= $totalAmount && ($invoice['status'] ?? '') === 'Draft') {
                $this->invoicesModel->update($invoiceId, ['status' => 'Issued']);
            }

            $appointmentId = (int) ($invoice['appointment_id'] ?? 0);
            if ($appointmentId > 0) {
                $this->appointmentsModel->updateStatus($appointmentId, 'Completed');
            }

            $db->commit();

            return [
                'success' => true,
                'payment_id' => $paymentId,
                'receipt_number' => $receiptNumber,
                'total_paid' => $totalPaid,
                'balance' => max(0, $totalAmount - $totalPaid),
                'message' => 'Payment processed successfully.',
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw new RuntimeException('Failed to process payment: ' . $e->getMessage(), 0, $e);
        }
    }

    private function generateInvoiceNumber(int $invoiceId): string
    {
        if ($invoiceId <= 0) {
            throw new InvalidArgumentException('A valid invoice ID is required to generate an invoice number.');
        }

        return 'INV-' . date('Ymd') . '-' . str_pad((string) $invoiceId, 4, '0', STR_PAD_LEFT);
    }

    private function generateReceiptNumber(): string
    {
        $date = date('Ymd');
        $prefix = "OR-{$date}-";

        $db = DatabaseConnection::getConnection();
        $stmt = $db->prepare("
            SELECT receipt_number
            FROM payments
            WHERE receipt_number LIKE ?
            ORDER BY receipt_number DESC
            LIMIT 1
        ");
        $stmt->execute(["{$prefix}%"]);
        $lastReceipt = $stmt->fetch();

        if ($lastReceipt) {
            $lastNumber = (int) substr($lastReceipt['receipt_number'], strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function getOrCreateCategory(string $categoryName): array
    {
        $category = $this->categoriesModel->findByName($categoryName);
        if ($category) {
            return $category;
        }

        try {
            $categoryId = $this->categoriesModel->create([
                'category_name' => $categoryName,
                'description' => "Auto-generated category for {$categoryName}",
                'is_active' => 1,
            ]);

            $newCategory = $this->categoriesModel->findById($categoryId);
            if (!$newCategory) {
                throw new RuntimeException("Failed to retrieve newly created category: {$categoryName}");
            }

            return $newCategory;
        } catch (\Throwable $e) {
            throw new RuntimeException("Failed to create invoice item category '{$categoryName}': " . $e->getMessage(), 0, $e);
        }
    }

    private function hasPhysicalExamData(array $physicalExam): bool
    {
        $fields = [
            'general_appearance', 'head_fontanelles', 'eyes_red_reflex', 'ears_nose_throat',
            'teeth_and_gums', 'cardiovascular', 'respiratory_lungs', 'abdomen_and_umbilicus',
            'genitourinary', 'musculoskeletal_hips', 'spine_and_back', 'skin_and_integument',
            'neurological_reflexes'
        ];

        foreach ($fields as $field) {
            $value = trim((string) ($physicalExam[$field] ?? ''));
            if ($value !== '' && $value !== 'Normal') {
                return true;
            }
        }
        return false;
    }

    private function hasScreeningData(array $screenings): bool
    {
        $fields = [
            'gross_motor_status', 'fine_motor_status', 'language_status', 'social_emotional_status',
            'asq_developmental_result', 'mchat_autism_result', 'vision_screening_result',
            'hearing_screening_result', 'anemia_risk_level', 'lead_risk_level'
        ];

        foreach ($fields as $field) {
            $value = trim((string) ($screenings[$field] ?? ''));
            if ($value !== '' && $value !== 'Normal' && $value !== 'Normal') {
                return true;
            }
        }
        return false;
    }

    private function hasVitalSignsData(array $vitalSigns): bool
    {
        $fields = [
            'temperature_c', 'weight_kg', 'height_cm', 'head_circumference_cm',
            'pulse_rate_bpm', 'respiratory_rate_per_min', 'systolic_bp_mmhg',
            'diastolic_bp_mmhg', 'oxygen_saturation_pct'
        ];

        foreach ($fields as $field) {
            $value = $vitalSigns[$field] ?? null;
            if ($value !== null && $value !== '' && is_numeric($value) && (float) $value > 0) {
                return true;
            }
        }
        return false;
    }

    private function hasEncounterData(array $encounter): bool
    {
        $fields = [
            'milestone_stage', 'feeding_modality', 'feeding_details',
            'sleep_pattern', 'elimination_pattern', 'anticipatory_guidance',
            'clinical_assessment', 'treatment_plan', 'next_visit_target_date'
        ];

        foreach ($fields as $field) {
            $value = trim((string) ($encounter[$field] ?? ''));
            if ($value !== '') {
                return true;
            }
        }
        return false;
    }

    private function getMedicationPrice(string $medicationName, array $pricingConfig): float
    {
        foreach ($pricingConfig['medications'] ?? [] as $key => $medData) {
            if (stripos($medicationName, $key) !== false) {
                return (float) ($medData['price'] ?? 200.00);
            }
        }

        return 200.00;
    }

    public function deleteBillingForAppointment(int $appointmentId): array
    {
        if ($appointmentId <= 0) {
            throw new InvalidArgumentException('A valid appointment ID is required.');
        }

        $db = DatabaseConnection::getConnection();
        $db->beginTransaction();

        try {
            $invoice = $this->invoicesModel->findByAppointmentId($appointmentId);

            if (!$invoice) {
                $db->rollBack();
                return [
                    'success' => true,
                    'message' => 'No billing records found for this appointment.',
                    'deleted' => false,
                ];
            }

            $invoiceId = (int) $invoice['invoice_id'];

            $paymentsModel = new \PediaCare\Models\PaymentsModel();
            $totalPaid = $paymentsModel->getTotalPaidForInvoice($invoiceId);

            if ($totalPaid > 0) {
                $db->rollBack();
                return [
                    'success' => false,
                    'error' => 'Cannot delete billing records: Invoice has already been paid. Total paid: ' . \PediaCare\Configs\EnvHelper::currency() . number_format($totalPaid, 2),
                    'deleted' => false,
                ];
            }

            $stmt = $db->prepare('DELETE FROM payments WHERE invoice_id = ?');
            $paymentsDeleted = $stmt->execute([$invoiceId]);

            $stmt = $db->prepare('DELETE FROM invoice_items WHERE invoice_id = ?');
            $itemsDeleted = $stmt->execute([$invoiceId]);

            $invoiceDeleted = $this->invoicesModel->delete($invoiceId);

            $db->commit();

            return [
                'success' => true,
                'deleted' => true,
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoice['invoice_number'],
                'payments_deleted' => $paymentsDeleted,
                'items_deleted' => $itemsDeleted,
                'invoice_deleted' => $invoiceDeleted,
                'message' => 'Billing records deleted successfully.',
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw new RuntimeException('Failed to delete billing records: ' . $e->getMessage(), 0, $e);
        }
    }
}
