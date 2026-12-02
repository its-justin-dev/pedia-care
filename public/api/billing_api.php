<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Core\Csrf;
use PediaCare\Core\Router;
use PediaCare\Core\Session;
use PediaCare\Services\BillingService;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

Session::start();
$role = (string) Session::get('user_role', '');
$isPatientRole = $role === 'Patient';
$isPediatricianRole = $role === 'Pediatrician';
$isStaffRole = in_array($role, ['Staff', 'Receptionist', 'Administrator'], true);
if (!$isPatientRole && !$isPediatricianRole && !$isStaffRole) {
    http_response_code($role === '' ? 401 : 403);
    echo json_encode(['success' => false, 'error' => 'You are not authorized to access billing.']);
    exit;
}

try {
    $service = new BillingService();
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    $patientId = $isPatientRole ? (int) Session::get('patient_id', 0) : 0;
    $pediatricianId = 0;
    if ($isPediatricianRole) {
        try {
            $doctor = (new \PediaCare\Services\PediatriciansService())
                ->getPediatricianByUserId((int) Session::get('user_id', 0));
            $pediatricianId = (int) ($doctor['pediatrician_id'] ?? 0);
        } catch (\Throwable $e) {
            error_log('Failed to resolve pediatrician for billing API: ' . $e->getMessage());
        }
    }

    $canAccessInvoice = static function (int $invoiceId) use (
        $service,
        $isPatientRole,
        $isPediatricianRole,
        $patientId,
        $pediatricianId
    ): bool {
        if (!$isPatientRole && !$isPediatricianRole) {
            return true;
        }

        $scope = $service->getInvoiceScope($invoiceId);
        if ($scope === null) {
            return false;
        }

        if ($isPatientRole) {
            return $patientId > 0 && (int) ($scope['patient_id'] ?? 0) === $patientId;
        }

        return $pediatricianId > 0 && (int) ($scope['pediatrician_id'] ?? 0) === $pediatricianId;
    };

    if ($method === 'GET') {
        $action = trim((string) ($_GET['action'] ?? ''));

        $pageSize = 25;
        if ($action === 'get_ledger') {
            $search = trim((string) ($_GET['search'] ?? ''));
            $status = trim((string) ($_GET['status'] ?? ''));
            if ($status !== '' && !in_array($status, ['Draft', 'Issued', 'Void'], true)) {
                $status = '';
            }
            $page = max(1, (int) ($_GET['page'] ?? 1));

            if ($isPediatricianRole && $pediatricianId <= 0) {
                echo json_encode([
                    'success' => true,
                    'data'    => [
                        'rows'      => [],
                        'total'     => 0,
                        'page'      => $page,
                        'pageSize'  => $pageSize,
                        'pageCount' => 0,
                        'filters'   => ['search' => $search, 'status' => $status],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            $ledger = $service->getBillingLedger($status, $search, $page, $pageSize, $patientId, $pediatricianId);
            $rows = $ledger['rows'];
            foreach ($rows as &$row) {
                $row['patient_photo_url'] = Router::uploadedFileUrl((string) ($row['patient_photo_url'] ?? ''));
            }
            unset($row);

            echo json_encode([
                'success' => true,
                'data'    => [
                    'rows'      => $rows,
                    'total'     => $ledger['total'],
                    'page'      => $ledger['page'],
                    'pageSize'  => $ledger['pageSize'],
                    'pageCount' => $ledger['pageCount'],
                    'filters'   => ['search' => $search, 'status' => $status],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'get_summary') {
            $kpiRole = $isPatientRole ? 'patient' : ($isPediatricianRole ? 'pediatrician' : 'staff');
            $kpiPediatricianId = $pediatricianId;

            $metrics = require dirname(__DIR__, 2) . '/public/features/billing/kpiMetrics.php';

            echo json_encode([
                'success' => true,
                'data'    => ['metrics' => $metrics],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'get_invoice_details') {
            $invoiceId = (int) ($_GET['invoice_id'] ?? 0);
            if ($invoiceId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid invoice ID.']);
                exit;
            }

            if (!$canAccessInvoice($invoiceId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'You are not authorized to view this invoice.']);
                exit;
            }

            $invoiceDetails = $service->getInvoiceBreakdown($invoiceId);

            echo json_encode([
                'success' => true,
                'data' => $invoiceDetails,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action !== 'get_invoice_editor') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid billing action.']);
            exit;
        }

        $invoiceId = (int) ($_GET['invoice_id'] ?? 0);
        if ($invoiceId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid invoice ID.']);
            exit;
        }

        if (!$canAccessInvoice($invoiceId)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'You are not authorized to view this invoice.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'data' => $service->getInvoiceEditorData($invoiceId),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
        exit;
    }

    if ($isPediatricianRole) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'You do not have permission to modify billing records.']);
        exit;
    }

    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (!str_contains($contentType, 'application/json')) {
        http_response_code(415);
        echo json_encode(['success' => false, 'error' => 'JSON request body required.']);
        exit;
    }

    $input = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid request body.']);
        exit;
    }

    if (!Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Security validation failed. Refresh the page and try again.']);
        exit;
    }

    if (!$isStaffRole && trim((string) ($input['action'] ?? '')) !== 'record_payment') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'You do not have permission to modify billing records.']);
        exit;
    }

    if (($input['action'] ?? '') === 'create_invoice_category') {
        $category = $service->createInvoiceCategory(
            (string) ($input['category_name'] ?? ''),
            (string) ($input['description'] ?? '')
        );
        echo json_encode(['success' => true, 'data' => $category], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if (($input['action'] ?? '') === 'record_payment') {
        $invoiceId = (int) ($input['invoice_id'] ?? 0);
        if ($invoiceId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'A valid invoice ID is required.']);
            exit;
        }

        $invoice = $service->findInvoice($invoiceId);
        if (!$invoice) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Invoice not found.']);
            exit;
        }

        if (!$canAccessInvoice($invoiceId)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'You are not authorized to pay this invoice.']);
            exit;
        }

        $amount = (float) ($input['amount'] ?? 0);
        if ($amount <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Payment amount must be greater than zero.']);
            exit;
        }

        $allowedMethods = ['Cash', 'Credit Card', 'Debit Card', 'GCash', 'PayMaya', 'Bank Transfer', 'HMO/Insurance', 'Other'];
        $paymentMethod = trim((string) ($input['payment_method'] ?? ''));
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid payment method. Allowed methods: ' . implode(', ', $allowedMethods)]);
            exit;
        }

        $totalAmount = (float) ($invoice['total_amount'] ?? 0);
        $paymentsModel = new \PediaCare\Models\PaymentsModel();
        $totalPaid = $paymentsModel->getTotalPaidForInvoice($invoiceId);
        $balanceDue = max(0, $totalAmount - $totalPaid);
        if ($amount > $balanceDue + 0.001) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Payment amount cannot exceed balance due of ' . \PediaCare\Configs\EnvHelper::currency() . number_format($balanceDue, 2) . '.']);
            exit;
        }

        $result = $service->settlePayment($invoiceId, [
            'amount'            => $amount,
            'payment_method'    => $paymentMethod,
            'payment_reference' => $input['payment_reference'] ?? '',
        ]);

        if (!($result['success'] ?? false)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $result['error'] ?? 'Payment could not be processed.']);
            exit;
        }

        echo json_encode(['success' => true, 'data' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if (($input['action'] ?? '') !== 'update_invoice_items') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid billing action.']);
        exit;
    }

    $updatedInvoice = $service->updateInvoiceItems(
        (int) ($input['invoice_id'] ?? 0),
        is_array($input['items'] ?? null) ? $input['items'] : []
    );

    echo json_encode(['success' => true, 'data' => $updatedInvoice], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (\DomainException $e) {
    http_response_code(409);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (\RuntimeException $e) {
    error_log('Billing API request failed: ' . $e->getMessage());
    $status = $e->getMessage() === 'Invoice not found.' ? 404 : 500;
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $status === 404 ? 'Invoice not found.' : 'Unable to update billing at this time.']);
} catch (\Throwable $e) {
    error_log('Billing API request failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An internal server error occurred.']);
}
