(function () {
    'use strict';

    const dialog = document.getElementById('billingInvoiceEditor');
    const form = document.getElementById('billingEditorForm');
    const itemsContainer = document.getElementById('billingEditorItems');
    const totalLabel = document.getElementById('billingEditorTotal');
    const saveButton = document.getElementById('billingEditorSave');
    const apiUrl = dialog?.dataset.apiUrl || '/api/billing';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const currency = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

    if (!dialog || !form || !itemsContainer || !totalLabel || !saveButton) return;

    let activeInvoiceId = 0;
    let categories = [];

    function showToast(text, isError = false) {
        if (typeof window.Alert !== 'undefined') {
            if (isError) {
                window.Alert.toastError(text);
            } else {
                window.Alert.toastSuccess(text);
            }
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: isError ? 'error' : 'success',
                title: text,
                showConfirmButton: false,
                timer: isError ? 3000 : 1500,
                timerProgressBar: true
            });
        } else {
            alert(text);
        }
    }

    function addField(row, labelText, control, className) {
        const field = document.createElement('label');
        field.className = `billing-editor-field ${className || ''}`.trim();
        const label = document.createElement('span');
        label.textContent = labelText;
        field.append(label, control);
        row.append(field);
    }

    function createInput(type, value, attributes = {}) {
        const input = document.createElement('input');
        input.type = type;
        input.value = value ?? '';
        Object.entries(attributes).forEach(([name, attributeValue]) => input.setAttribute(name, String(attributeValue)));
        return input;
    }

    function createItemRow(item = {}) {
        const row = document.createElement('div');
        row.className = 'billing-editor-row';
        row.dataset.invoiceItemId = String(item.invoice_item_id || 0);

        const categorySelect = document.createElement('select');
        categorySelect.required = true;
        categorySelect.setAttribute('aria-label', 'Line item category');
        categories.forEach((category) => {
            const option = document.createElement('option');
            option.value = String(category.invoice_item_category_id);
            option.textContent = category.category_name;
            const active = Number(category.is_active) === 1;
            option.disabled = !active && Number(item.invoice_item_category_id) !== Number(category.invoice_item_category_id);
            option.selected = Number(item.invoice_item_category_id) === Number(category.invoice_item_category_id);
            categorySelect.append(option);
        });
        if (!item.invoice_item_category_id) {
            const defaultCategory = categories.find((category) => Number(category.is_active) === 1);
            if (defaultCategory) categorySelect.value = String(defaultCategory.invoice_item_category_id);
        }

        const descriptionInput = createInput('text', item.description || '', {
            maxlength: 255,
            required: true,
            placeholder: 'Charge description',
            'aria-label': 'Line item description'
        });
        const quantityInput = createInput('number', item.quantity ?? '1.00', {
            min: '0.01',
            max: '99999999.99',
            step: '0.01',
            required: true,
            'aria-label': 'Quantity'
        });
        const unitPriceInput = createInput('number', item.unit_price ?? '0.00', {
            min: '0',
            max: '99999999.99',
            step: '0.01',
            required: true,
            'aria-label': 'Unit price'
        });
        const lineTotal = document.createElement('strong');
        lineTotal.className = 'billing-editor-line-total';
        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'billing-editor-remove';
        removeButton.setAttribute('aria-label', 'Remove line item');
        removeButton.title = 'Remove line item';
        const removeIcon = document.createElement('i');
        removeIcon.className = 'bi bi-trash3';
        removeIcon.setAttribute('aria-hidden', 'true');
        removeButton.append(removeIcon);

        addField(row, 'Category', categorySelect, 'billing-editor-category');
        addField(row, 'Description', descriptionInput, 'billing-editor-description');
        addField(row, 'Qty', quantityInput, 'billing-editor-quantity');
        addField(row, 'Unit price', unitPriceInput, 'billing-editor-price');
        addField(row, 'Line total', lineTotal, 'billing-editor-line');
        row.append(removeButton);

        [quantityInput, unitPriceInput].forEach((input) => input.addEventListener('input', updateTotals));
        removeButton.addEventListener('click', () => {
            row.remove();
            updateTotals();
        });
        itemsContainer.append(row);
        updateTotals();
    }

    function updateTotals() {
        let total = 0;
        itemsContainer.querySelectorAll('.billing-editor-row').forEach((row) => {
            const quantity = Number(row.querySelector('[aria-label="Quantity"]')?.value) || 0;
            const unitPrice = Number(row.querySelector('[aria-label="Unit price"]')?.value) || 0;
            const lineAmount = quantity * unitPrice;
            total += lineAmount;
            row.querySelector('.billing-editor-line-total').textContent = currency.format(lineAmount);
        });
        totalLabel.textContent = currency.format(total);
    }

    async function openEditor(invoiceId) {
        itemsContainer.replaceChildren();
        activeInvoiceId = invoiceId;
        const response = await fetch(`${apiUrl}?action=get_invoice_editor&invoice_id=${encodeURIComponent(invoiceId)}`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.error || 'Unable to load invoice details.');
        }

        const data = result.data;
        if (!data.canEdit) {
            throw new Error('This invoice cannot be changed because it is void or has payment history.');
        }

        categories = Array.isArray(data.categories) ? data.categories : [];
        if (categories.length === 0) {
            throw new Error('No billing categories are available. Add an active category before editing this invoice.');
        }
        const invoiceNumber = data.invoice?.invoice_number || `Invoice #${invoiceId}`;
        document.getElementById('billingEditorSubtitle').textContent = `${invoiceNumber} · Edit charges, quantities, or unit prices.`;
        (data.items || []).forEach(createItemRow);
        if (data.items?.length === 0) createItemRow();
        dialog.showModal();
    }

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.billing-edit-invoice-btn');
        if (!button || button.disabled) return;

        button.disabled = true;
        try {
            await openEditor(Number(button.dataset.invoiceId));
        } catch (error) {
            showToast(error.message || 'Unable to open invoice editor.', true);
        } finally {
            button.disabled = false;
        }
    });

    document.getElementById('billingEditorAddItem')?.addEventListener('click', () => {
        const hasActiveCategory = categories.some((category) => Number(category.is_active) === 1);
        if (!hasActiveCategory) {
            showToast('No active billing categories are available.', true);
            return;
        }
        createItemRow();
    });

    document.getElementById('billingEditorClose')?.addEventListener('click', () => dialog.close());
    document.getElementById('billingEditorCancel')?.addEventListener('click', () => dialog.close());

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;

        const rows = [...itemsContainer.querySelectorAll('.billing-editor-row')];
        if (rows.length === 0) {
            showToast('Keep at least one billing line item.', true);
            return;
        }

        const items = rows.map((row) => ({
            invoice_item_id: Number(row.dataset.invoiceItemId) || 0,
            invoice_item_category_id: Number(row.querySelector('select')?.value),
            description: row.querySelector('.billing-editor-description input')?.value.trim() || '',
            quantity: Number(row.querySelector('[aria-label="Quantity"]')?.value),
            unit_price: Number(row.querySelector('[aria-label="Unit price"]')?.value)
        }));

        saveButton.disabled = true;
        saveButton.querySelector('span').textContent = 'Saving...';
        try {
            const response = await fetch(apiUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ action: 'update_invoice_items', invoice_id: activeInvoiceId, items })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Unable to save billing changes.');
            }
            showToast('Invoice updated successfully!');
            dialog.close();
            window.location.reload();
        } catch (error) {
            showToast(error.message || 'Unable to save billing changes.', true);
        } finally {
            saveButton.disabled = false;
            saveButton.querySelector('span').textContent = 'Save Billing';
        }
    });
})();
