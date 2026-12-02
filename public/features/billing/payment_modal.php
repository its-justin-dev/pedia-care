<?php
declare(strict_types=1);

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

// Opened from inside the invoice drawer, so it has to be a modal: two stacked drawers read as one
// broken screen.
$modalId = 'paymentModal';
$modalTitle = 'Record Payment';
$modalIcon = 'bi-cash-coin';
$modalSize = 'md';
$modalContent = '
    <div id="paymentModalBody" class="payment-modal-body">
        <section class="bk-section">
            <div class="bk-section-head">
                <h3 class="bk-section-title">Invoice Summary</h3>
                <p class="bk-section-sub">Billing totals for the selected invoice.</p>
            </div>
            <div class="invoice-summary">
                <div class="invoice-summary-meta">
                    <div class="invoice-summary-cell">
                        <div class="invoice-summary-label">INVOICE NUMBER</div>
                        <div class="invoice-summary-value invoice-summary-number" id="paymentModalInvoiceNumber">—</div>
                    </div>
                    <div class="invoice-summary-cell">
                        <div class="invoice-summary-label">PATIENT</div>
                        <div class="invoice-summary-value" id="paymentModalPatientName">—</div>
                    </div>
                </div>
                <div class="invoice-summary-amounts">
                    <div class="invoice-summary-cell invoice-amount-card">
                        <div class="invoice-summary-label">TOTAL AMOUNT</div>
                        <div class="invoice-summary-value" id="paymentModalTotalAmount">—</div>
                    </div>
                    <div class="invoice-summary-cell invoice-amount-card">
                        <div class="invoice-summary-label">ALREADY PAID</div>
                        <div class="invoice-summary-value" id="paymentModalPaidAmount">—</div>
                    </div>
                    <div class="invoice-summary-cell invoice-amount-card invoice-balance-card">
                        <div class="invoice-summary-label">BALANCE DUE</div>
                        <div class="invoice-summary-value ph-id-value-balance-due" id="paymentModalBalanceDue">—</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="bk-section">
            <div class="bk-section-head">
                <h3 class="bk-section-title">Payment Details</h3>
                <p class="bk-section-sub">Enter the payment information to record against this invoice.</p>
            </div>

            <p class="payment-modal-message" id="paymentModalMessage" aria-live="polite" hidden></p>

            <form id="paymentModalForm" novalidate>
                <input type="hidden" id="paymentModalInvoiceId" name="invoice_id" value="" />

                <div class="usr-form-group">
                    <label for="paymentModalAmount" class="usr-form-label">
                        Payment Amount <span class="usr-req">(required)</span>
                    </label>
                    <div class="payment-amount-field">
                        <span class="payment-amount-currency" aria-hidden="true"><?= htmlspecialchars(\PediaCare\Configs\EnvHelper::currency()) ?></span>
                        <input
                            type="number"
                            id="paymentModalAmount"
                            name="amount"
                            class="usr-form-control payment-amount-input"
                            min="0.01"
                            step="0.01"
                            placeholder="0.00"
                            required
                            aria-describedby="paymentModalAmountHelp"
                        />
                    </div>
                    <small id="paymentModalAmountHelp" class="invoice-empty-hint">
                        Enter the amount being collected. Cannot exceed the balance due.
                    </small>
                </div>

                <div class="usr-form-group">
                    <label for="paymentModalMethod" class="usr-form-label">
                        Payment Method <span class="usr-req">(required)</span>
                    </label>
                    <select
                        id="paymentModalMethod"
                        name="payment_method"
                        class="usr-form-control"
                        required
                    >
                        <option value="Cash" selected>Cash</option>
                        <option value="GCash">GCash</option>
                        <option value="PayMaya">PayMaya</option>
                        <option value="Credit Card">Credit Card</option>
                        <option value="Debit Card">Debit Card</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="HMO/Insurance">HMO / Insurance</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="usr-form-group">
                    <label for="paymentModalReference" class="usr-form-label">
                        Reference / Transaction Number <span class="reg-opt">(optional)</span>
                    </label>
                    <input
                        type="text"
                        id="paymentModalReference"
                        name="payment_reference"
                        class="usr-form-control"
                        maxlength="100"
                        placeholder="Not required for cash payments"
                        aria-describedby="paymentModalReferenceHelp"
                    />
                    <small id="paymentModalReferenceHelp" class="invoice-empty-hint">
                        Optional for cash. Recommended for electronic payments.
                    </small>
                </div>

                <div class="usr-form-group">
                    <label for="paymentModalReceiptNumber" class="usr-form-label">
                        Official Receipt Number <span class="reg-opt">(auto-generated)</span>
                    </label>
                    <input
                        type="text"
                        id="paymentModalReceiptNumber"
                        class="usr-form-control"
                        placeholder="Assigned automatically when payment is saved"
                        readonly
                        tabindex="-1"
                    />
                </div>
            </form>
        </section>
    </div>
';
$modalFooter = '
    <button type="submit" form="paymentModalForm" class="usr-btn-primary" id="paymentModalSubmitBtn">
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        <span>Record Payment</span>
    </button>
    <button type="button" class="usr-btn-secondary" data-modal-close>Close</button>
';
require dirname(__DIR__, 2) . '/components/modal.php';
