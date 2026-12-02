<?php
use PediaCare\Core\Router;

$billingSearch = trim((string) ($_GET['search'] ?? ''));

$billingRequestPathRaw = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: Router::url('/staff/billing'));
$billingRequestPath = htmlspecialchars($billingRequestPathRaw, ENT_QUOTES, 'UTF-8');
?>
<section class="usr-table-panel table-ui billing-ledger-panel" aria-label="Billing invoice ledger">
    <form id="billingLedgerForm" class="usr-filter-toolbar billing-ledger-toolbar" method="get" action="<?= $billingRequestPath ?>">
        <label class="usr-search-box">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input
                type="search"
                id="billingSearchInput"
                name="search"
                class="usr-search-input"
                value="<?= htmlspecialchars($billingSearch, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Search invoices, patients, or pediatricians"
                aria-label="Search invoices by invoice number, patient name, pediatrician, or appointment details"
                autocomplete="off"
            >
        </label>
        <p class="billing-ledger-count" id="billingLedgerCount" aria-live="polite">Loading...</p>
    </form>

    <div class="appt-scroll-hint" id="billingLedgerScrollHint" hidden>
        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
        <span>Scroll horizontally to view all columns</span>
    </div>

    <div class="usr-table-responsive" role="region" aria-label="Billing invoices" tabindex="0" id="billingLedgerTableWrapper">
        <table class="usr-table billing-ledger-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Patient</th>
                    <th>Appointment</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th class="billing-amount-cell">Billed</th>
                    <th class="billing-amount-cell">Paid</th>
                    <th class="billing-amount-cell">Balance Due</th>
                    <th>Last Payment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="billingLedgerBody">
                <tr>
                    <td colspan="10" class="billing-ledger-empty">
                        <i class="bi bi-hourglass-split medrec-loading-spin billing-ledger-empty-icon" aria-hidden="true"></i>
                        <strong class="billing-ledger-empty-title">Loading invoices...</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <nav id="billingLedgerPagination" class="billing-ledger-pagination" aria-label="Billing ledger pages" hidden></nav>
</section>

<dialog id="billingInvoiceEditor" class="billing-editor-dialog" data-api-url="<?= htmlspecialchars(Router::url('/api/billing'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="billing-editor-header">
        <h3 id="billingEditorSubtitle">Edit Invoice</h3>
        <button type="button" id="billingEditorClose" aria-label="Close editor">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <form id="billingEditorForm" class="billing-editor-form">
        <div id="billingEditorItems" class="billing-editor-items"></div>
        <div class="billing-editor-footer">
            <button type="button" id="billingEditorAddItem" class="usr-btn-secondary">
                <i class="bi bi-plus-circle" aria-hidden="true"></i>
                <span>Add Item</span>
            </button>
            <div class="billing-editor-total">
                <span>Total:</span>
                <strong id="billingEditorTotal"><?= htmlspecialchars(\PediaCare\Configs\EnvHelper::currency()) ?>0.00</strong>
            </div>
        </div>
        <div class="billing-editor-actions">
            <button type="button" id="billingEditorCancel" class="usr-btn-secondary">Cancel</button>
            <button type="submit" id="billingEditorSave" class="usr-btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>Save Billing</span>
            </button>
        </div>
    </form>
</dialog>

<script>
    window.BILLING_LEDGER_API_URL = <?= json_encode(Router::url('/api/billing'), JSON_UNESCAPED_SLASHES) ?>;
    window.BILLING_LEDGER_RESET_URL = <?= json_encode($billingRequestPathRaw, JSON_UNESCAPED_SLASHES) ?>;
</script>
