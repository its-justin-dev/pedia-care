<?php
declare(strict_types=1);

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<div class="pc-drawer-overlay" id="billingInvoiceDrawer-overlay" aria-hidden="true"></div>
<aside
    class="pc-drawer appointment-invoice-drawer"
    id="billingInvoiceDrawer"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="billingInvoiceTitle"
    tabindex="-1"
    data-billing-api-url="<?= htmlspecialchars(\PediaCare\Core\Router::url('/api/billing'), ENT_QUOTES, 'UTF-8') ?>"
    data-persist-on-refresh="true"
>
    <header class="pc-drawer-header">
        <h2 class="pc-drawer-title" id="billingInvoiceTitle">
            <i class="bi bi-receipt" aria-hidden="true"></i>
            <span>Invoice & Settlement</span>
        </h2>
        <button type="button" class="pc-drawer-close" data-drawer-close aria-label="Close drawer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </header>

    <div class="bk-body pc-drawer-content appointment-invoice-drawer-content" id="billingInvoiceDrawerContent">
        <div id="billingInvoiceLoading" class="bk-empty" hidden>
            <i class="bi bi-hourglass-split" style="font-size: 2rem; color: #94a3b8;"></i>
            <strong>Loading invoice data...</strong>
        </div>

        <div id="billingInvoiceError" class="bk-empty" hidden>
            <i class="bi bi-exclamation-triangle" style="font-size: 2rem; color: #dc2626;"></i>
            <strong>Unable to load invoice</strong>
            <span id="billingInvoiceErrorMessage">Please try again later.</span>
        </div>

        <div id="billingInvoiceContent" class="bk-body" hidden>
            <section class="bk-section">
                <div class="bk-section-head">
                    <h3 class="bk-section-title">Patient ID Card</h3>
                    <p class="bk-section-sub">Patient information associated with this appointment.</p>
                </div>

                <div class="ph-national-id">
                    <div class="ph-id-header">
                        <div class="ph-id-logo"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></div>
                        <div class="ph-id-header-text">
                            <div class="ph-id-title"><?= htmlspecialchars(strtoupper((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME'))) ?></div>
                            <div class="ph-id-subtitle">Pediatric Patient ID</div>
                        </div>
                        <div class="ph-id-flag" aria-label="Philippine flag">
                            <div class="ph-flag-stripe ph-flag-blue"></div>
                            <div class="ph-flag-stripe ph-flag-red"></div>
                        </div>
                    </div>
                    <div class="ph-id-body">
                        <div class="ph-id-photo-section">
                            <div id="invoicePatientPhoto"></div>
                            <button type="button" class="pi-info-button" data-patient-info-button hidden>
                                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                                <span>Patient information</span>
                            </button>
                        </div>
                        <div class="ph-id-info-section">
                            <div class="ph-id-field">
                                <div class="ph-id-label">PATIENT ID NO.</div>
                                <div class="ph-id-value ph-id-value-primary" id="invoicePatientId">—</div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">FULL NAME</div>
                                <div class="ph-id-value ph-id-value-name" id="invoicePatientName">—</div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">DATE OF BIRTH</div>
                                    <div class="ph-id-value" id="invoiceBirthDate">—</div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">SEX</div>
                                    <div class="ph-id-value" id="invoiceSex">—</div>
                                </div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">BLOOD TYPE</div>
                                    <div class="ph-id-value" id="invoiceBloodType">—</div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">PHILHEALTH NO.</div>
                                    <div class="ph-id-value" id="invoicePhilhealth">—</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ph-id-footer">
                        <i class="bi bi-shield-fill-check" aria-hidden="true"></i>
                        <span>Official Patient Record</span>
                    </div>
                </div>
            </section>

            <section class="bk-section">
                <div class="bk-section-head">
                    <h3 class="bk-section-title">Appointment Details</h3>
                    <p class="bk-section-sub">Patient and service information for this appointment.</p>
                </div>
                <div class="ph-national-id">
                    <div class="ph-id-body">
                        <div class="ph-id-info-section">
                            <div class="ph-id-field">
                                <div class="ph-id-label">APPOINTMENT NO.</div>
                                <div class="ph-id-value ph-id-value-primary" id="invoiceAppointmentId">—</div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">PATIENT NAME</div>
                                <div class="ph-id-value ph-id-value-name" id="invoicePatientNameInline">—</div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">SERVICE</div>
                                    <div class="ph-id-value" id="invoiceService">—</div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">DATE</div>
                                    <div class="ph-id-value" id="invoiceDate">—</div>
                                </div>
                            </div>
                            <div class="ph-id-field-row">
                                <div class="ph-id-field">
                                    <div class="ph-id-label">DOCTOR</div>
                                    <div class="ph-id-value" id="invoiceDoctor">—</div>
                                </div>
                                <div class="ph-id-field">
                                    <div class="ph-id-label">STATUS</div>
                                    <div class="ph-id-value" id="invoiceStatus">—</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="bk-section" id="invoiceSection">
                <div class="bk-section-head">
                    <h3 class="bk-section-title">Invoice Information</h3>
                    <p class="bk-section-sub">Billing details and payment status.</p>
                </div>
                <div id="invoiceNoInvoice" class="bk-empty">
                    <i class="bi bi-receipt" style="font-size: 2rem; color: #94a3b8;"></i>
                    <strong>No invoice generated</strong>
                    <span>An invoice has not been created for this appointment yet.</span>
                </div>
                <div id="invoiceDetails" class="invoice-summary" hidden>
                    <div class="invoice-summary-meta">
                        <div class="invoice-summary-cell">
                            <div class="invoice-summary-label">INVOICE NUMBER</div>
                            <div class="invoice-summary-value invoice-summary-number" id="invoiceNumber">—</div>
                        </div>
                        <div class="invoice-summary-cell">
                            <div class="invoice-summary-label">PAYMENT STATUS</div>
                            <div><span class="invoice-status-badge" id="invoicePaymentStatus">—</span></div>
                        </div>
                    </div>
                    <div class="invoice-summary-amounts">
                        <div class="invoice-summary-cell invoice-amount-card">
                            <div class="invoice-summary-label">TOTAL AMOUNT</div>
                            <div class="invoice-summary-value" id="invoiceTotalAmount">—</div>
                        </div>
                        <div class="invoice-summary-cell invoice-amount-card">
                            <div class="invoice-summary-label">PAID AMOUNT</div>
                            <div class="invoice-summary-value" id="invoicePaidAmount">—</div>
                        </div>
                        <div class="invoice-summary-cell invoice-amount-card invoice-balance-card">
                            <div class="invoice-summary-label">BALANCE DUE</div>
                            <div class="invoice-summary-value" id="invoiceBalance">—</div>
                        </div>
                    </div>
                    <div class="ph-id-field" id="invoiceNotesField" hidden>
                        <div class="ph-id-label">NOTES</div>
                        <div class="ph-id-value" id="invoiceNotes">—</div>
                    </div>
                </div>
            </section>

            <section class="bk-section" id="invoiceLineItemsSection">
                <div class="bk-section-head invoice-line-items-heading">
                    <div>
                        <h3 class="bk-section-title">Line Items</h3>
                        <p class="bk-section-sub">Services and charges billed for this appointment.</p>
                    </div>
                    <div class="invoice-line-items-actions" id="invoiceLineItemsActions" hidden>
                        <button type="button" class="invoice-line-edit-btn" id="invoiceLineItemsEditBtn">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            <span>Edit</span>
                        </button>
                        <button type="button" class="usr-btn-secondary invoice-line-edit-cancel" id="invoiceLineItemsCancelBtn" hidden>Cancel</button>
                    </div>
                </div>
                <p id="invoiceLineItemsEmpty" class="invoice-empty-hint" hidden>No line items recorded for this invoice.</p>
                <div class="invoice-table-wrap table-ui" id="invoiceLineItemsDisplay">
                    <table class="invoice-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Description</th>
                                <th class="invoice-td-num">Qty</th>
                                <th class="invoice-td-num">Unit Price</th>
                            </tr>
                        </thead>
                        <tbody id="invoiceLineItemsBody"></tbody>
                    </table>
                </div>
                <div class="invoice-line-items-edit-list" id="invoiceLineItemsEditRows" hidden></div>
                <button type="button" class="invoice-line-edit-add" id="invoiceLineItemsAddBtn" hidden>
                    <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    <span>Add another line item</span>
                </button>
                <div class="invoice-line-edit-total" id="invoiceLineItemsEditTotal" hidden>
                    <span>Updated total</span>
                    <strong id="invoiceLineItemsEditTotalValue"><?= htmlspecialchars(\PediaCare\Configs\EnvHelper::currency()) ?>0.00</strong>
                </div>
            </section>

            <section class="bk-section" id="invoicePaymentsSection">
                <div class="bk-section-head">
                    <h3 class="bk-section-title">Payment History</h3>
                    <p class="bk-section-sub">All payments recorded against this invoice.</p>
                </div>
                <p id="invoicePaymentsEmpty" class="invoice-empty-hint" hidden>No payments recorded yet.</p>
                <div class="invoice-table-wrap table-ui">
                    <table class="invoice-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Receipt No.</th>
                                <th class="invoice-td-num">Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="invoicePaymentsBody"></tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>
    <footer class="invoice-drawer-footer">
        <div class="invoice-actions">
            <button type="button" class="usr-btn-primary" id="invoiceRecordPaymentBtn" hidden>
                <i class="bi bi-cash-coin" aria-hidden="true"></i>
                <span>Record Payment</span>
            </button>
            <button type="button" class="usr-btn-secondary" id="invoicePrintBtn" hidden>
                <i class="bi bi-printer" aria-hidden="true"></i>
                <span>Print Invoice</span>
            </button>
        </div>
        <button type="button" class="usr-btn-secondary" id="invoiceDrawerFooterCloseBtn" aria-label="Close invoice drawer">Close</button>
    </footer>
</aside>
<?php require dirname(__DIR__, 2) . '/features/patient/patient_information.php'; ?>
