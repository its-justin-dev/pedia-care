(function () {

    let drawer = null;
    let overlay = null;
    let loadingEl = null;
    let errorEl = null;
    let errorMessageEl = null;
    let contentEl = null;
    let activeAppointment = null;
    let currentInvoice = null;
    let invoiceCategories = [];
    let editingLineItems = false;
    const userRole = String(window.APPOINTMENT_ROLE || '').toLowerCase();
    const canManageBilling = ['staff', 'administrator', 'receptionist'].includes(userRole);
    const isPediatrician = userRole === 'pediatrician';

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initInvoiceDrawer);
    } else {
        initInvoiceDrawer();
    }

    function initInvoiceDrawer() {
        drawer = document.getElementById('billingInvoiceDrawer');
        overlay = document.getElementById('billingInvoiceDrawer-overlay');
        if (!drawer) {
            console.error('Invoice drawer element not found during initialization');
            return;
        }

        loadingEl = drawer.querySelector('#billingInvoiceLoading');
        errorEl = drawer.querySelector('#billingInvoiceError');
        errorMessageEl = drawer.querySelector('#billingInvoiceErrorMessage');
        contentEl = drawer.querySelector('#billingInvoiceContent');

        if (!loadingEl || !errorEl || !contentEl) {
            console.error('Invoice drawer content elements not found:', { loadingEl, errorEl, contentEl });
            return;
        }

        setupEventListeners();

        document.addEventListener('openBillingInvoice', (event) => {
            if (!drawer) {
                console.error('Invoice drawer not found');
                return;
            }
            try {
                openInvoiceDrawer(event.detail);
            } catch (error) {
                console.error('Could not open invoice drawer from custom event.', error);
            }
        });

        if (window.DrawerStateManager?.initialize('billingInvoiceDrawer')) {
            const savedAppointment = window.DrawerStateManager.getData('billingInvoiceDrawer');
            if (savedAppointment?.appointment_id) openInvoiceDrawer(savedAppointment);
        }
    }

    const formatDate = (value) => {
        if (!value) return '—';
        const parts = String(value).slice(0, 10).split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) return String(value);
        return new Intl.DateTimeFormat(undefined, {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        }).format(new Date(parts[0], parts[1] - 1, parts[2]));
    };

    const formatCurrency = (value) => {
        if (value === null || value === undefined || isNaN(Number(value))) return '—';
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        }).format(Number(value));
    };

    const fullName = (record, keys) => keys
        .map((key) => String(record[key] || '').trim())
        .filter(Boolean)
        .join(' ');

    function showLoading() {
        loadingEl.hidden = false;
        errorEl.hidden = true;
        contentEl.hidden = true;
    }

    function showError(message) {
        loadingEl.hidden = true;
        errorEl.hidden = false;
        contentEl.hidden = true;
        errorMessageEl.textContent = message || 'Please try again later.';
    }

    function showContent() {
        loadingEl.hidden = true;
        errorEl.hidden = true;
        contentEl.hidden = false;
    }

    function openInvoiceDrawer(record) {
        if (!record || !record.appointment_id) {
            throw new Error('Invalid appointment data.');
        }

        activeAppointment = record;
        currentInvoice = null;
        cancelLineItemEdit(false);
        showLoading();
        renderAppointmentDetails(record);

        drawer.classList.add('open');
        if (overlay) overlay.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        if (overlay) overlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pc-drawer-lock');

        if (window.DrawerStateManager) {
            window.DrawerStateManager.onOpen('billingInvoiceDrawer', record);
        }

        loadInvoiceData(record.appointment_id)
            .then((invoiceData) => {
                showContent();
                renderInvoiceDetails(invoiceData.invoice || null);
            })
            .catch((error) => {
                showError(error.message || 'Could not load invoice information.');
            });
    }

    function closeInvoiceDrawer() {
        if (!drawer.classList.contains('open')) return;
        drawer.classList.remove('open');
        if (overlay) overlay.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
        if (overlay) overlay.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.pc-drawer.open')) {
            document.body.classList.remove('pc-drawer-lock');
        }

        if (window.DrawerStateManager) {
            window.DrawerStateManager.onClose('billingInvoiceDrawer');
        }

    }

    function renderAppointmentDetails(data) {
        const appointmentIdEl = drawer.querySelector('#invoiceAppointmentId');
        const patientNameEl = drawer.querySelector('#invoicePatientName');
        const patientNameInlineEl = drawer.querySelector('#invoicePatientNameInline');
        const serviceEl = drawer.querySelector('#invoiceService');
        const dateEl = drawer.querySelector('#invoiceDate');
        const doctorEl = drawer.querySelector('#invoiceDoctor');
        const statusEl = drawer.querySelector('#invoiceStatus');

        const patientName = fullName(data, ['patient_first_name', 'patient_middle_name', 'patient_last_name']) || '—';
        const appointmentId = parseInt(data.appointment_id, 10);
        if (appointmentIdEl) appointmentIdEl.textContent = appointmentId > 0 ? `No. ${String(appointmentId).padStart(5, '0')}` : '—';
        if (patientNameEl) patientNameEl.textContent = patientName;
        if (patientNameInlineEl) patientNameInlineEl.textContent = patientName;
        if (serviceEl) serviceEl.textContent = data.service_name || '—';
        if (dateEl) dateEl.textContent = formatDate(data.appointment_date);
        if (doctorEl) doctorEl.textContent = data.doctor_name ? 'Dr. ' + data.doctor_name : '—';
        if (statusEl) statusEl.textContent = data.status || '—';

        const patientIdEl = drawer.querySelector('#invoicePatientId');
        const birthDateEl = drawer.querySelector('#invoiceBirthDate');
        const sexEl = drawer.querySelector('#invoiceSex');
        const bloodTypeEl = drawer.querySelector('#invoiceBloodType');
        const philhealthEl = drawer.querySelector('#invoicePhilhealth');
        const photoSection = drawer.querySelector('#invoicePatientPhoto');

        if (patientIdEl) patientIdEl.textContent = data.patient_record_id ? String(data.patient_record_id).padStart(8, '0') : '00000000';
        if (birthDateEl) birthDateEl.textContent = formatDate(data.birth_date);
        if (sexEl) sexEl.textContent = data.sex || '—';
        if (bloodTypeEl) bloodTypeEl.textContent = data.blood_type || 'Unknown';
        if (philhealthEl) philhealthEl.textContent = data.philhealth_no || 'N/A';

        if (photoSection) {
            photoSection.replaceChildren();
            const patientPhotoUrl = data.patient_photo_url || '';
            if (patientPhotoUrl) {
                const image = document.createElement('img');
                image.className = 'ph-id-photo';
                image.src = patientPhotoUrl;
                image.alt = `Patient photo: ${patientName}`;
                photoSection.append(image);
            } else {
                const placeholder = document.createElement('div');
                placeholder.className = 'ph-id-photo-placeholder';
                placeholder.setAttribute('aria-label', 'No patient photo available');
                const icon = document.createElement('i');
                icon.className = 'bi bi-person-fill';
                icon.setAttribute('aria-hidden', 'true');
                placeholder.append(icon);
                photoSection.append(placeholder);
            }
            window.PatientInformation?.setButton(
                photoSection.closest('.ph-national-id'),
                data.patient_id || data.patient_record_id
            );
        }
    }

    function renderInvoiceDetails(invoice) {
        const noInvoiceEl = drawer.querySelector('#invoiceNoInvoice');
        const detailsEl = drawer.querySelector('#invoiceDetails');
        const printBtn = drawer.querySelector('#invoicePrintBtn');
        const recordPaymentBtn = drawer.querySelector('#invoiceRecordPaymentBtn');
        const editActions = drawer.querySelector('#invoiceLineItemsActions');
        const editBtn = drawer.querySelector('#invoiceLineItemsEditBtn');

        if (!invoice || !invoice.invoice_id) {
            currentInvoice = null;
            if (noInvoiceEl) noInvoiceEl.hidden = false;
            if (detailsEl) detailsEl.hidden = true;
            if (printBtn) printBtn.hidden = true;
            if (recordPaymentBtn) recordPaymentBtn.hidden = true;
            if (editActions) editActions.hidden = true;
            return;
        }

        currentInvoice = invoice;
        if (noInvoiceEl) noInvoiceEl.hidden = true;
        if (detailsEl) detailsEl.hidden = false;
        if (printBtn) printBtn.hidden = isPediatrician;
        
        const totalAmount = Number(invoice.total_amount) || 0;
        const paidAmount = Number(invoice.paid_amount) || 0;
        const balanceDue = totalAmount - paidAmount;
        const hasBalance = balanceDue > 0;
        const canRecordPayment = canManageBilling && hasBalance && invoice.status !== 'Void';
        if (recordPaymentBtn) recordPaymentBtn.hidden = !canRecordPayment;
        
        const invoiceCanEdit = canManageBilling
            && ['Draft', 'Issued'].includes(String(invoice.status || ''))
            && !(invoice.payments || []).length;
        if (editActions) editActions.hidden = !canManageBilling;
        if (editBtn) {
            editBtn.disabled = !invoiceCanEdit;
            editBtn.title = invoiceCanEdit
                ? 'Edit invoice line items'
                : 'Invoices with payment history or Void status cannot be edited';
        }

        const invoiceNumberEl = drawer.querySelector('#invoiceNumber');
        const paymentStatusEl = drawer.querySelector('#invoicePaymentStatus');
        const totalAmountEl   = drawer.querySelector('#invoiceTotalAmount');
        const paidAmountEl    = drawer.querySelector('#invoicePaidAmount');
        const balanceEl       = drawer.querySelector('#invoiceBalance');
        const notesField      = drawer.querySelector('#invoiceNotesField');
        const notesEl         = drawer.querySelector('#invoiceNotes');

        if (invoiceNumberEl) invoiceNumberEl.textContent = invoice.invoice_number || '—';

        const statusMap = { Draft: 'Draft', Issued: 'Issued', Void: 'Void' };
        if (paymentStatusEl) {
            const statusText = statusMap[invoice.status] || invoice.status || '—';
            paymentStatusEl.textContent = statusText;
            paymentStatusEl.className = 'ph-id-value invoice-status-badge invoice-status-' + (invoice.status || 'draft').toLowerCase();
        }

        const total   = Number(invoice.total_amount) || 0;
        const paid    = Number(invoice.paid_amount)  || 0;
        const balance = total - paid;

        if (totalAmountEl) totalAmountEl.textContent = formatCurrency(total);
        if (paidAmountEl)  paidAmountEl.textContent  = formatCurrency(paid);
        if (balanceEl) {
            balanceEl.textContent = formatCurrency(balance);
            balanceEl.classList.toggle('ph-id-value-balance-due', balance > 0);
        }

        // Notes (not a DB column — hide permanently)
        if (notesField) notesField.hidden = true;

        renderLineItems(invoice.items || []);

        renderPayments(invoice.payments || []);
    }

    function renderLineItems(items) {
        let section = drawer.querySelector('#invoiceLineItemsSection');
        if (!section) return;

        const tbody = section.querySelector('#invoiceLineItemsBody');
        const empty = section.querySelector('#invoiceLineItemsEmpty');
        if (!tbody) return;

        tbody.innerHTML = '';

        if (!items || items.length === 0) {
            if (empty) empty.hidden = false;
            tbody.closest('table')?.closest('.invoice-table-wrap')?.style.setProperty('display','none');
            return;
        }

        if (empty) empty.hidden = true;
        tbody.closest('table')?.closest('.invoice-table-wrap')?.style.removeProperty('display');

        items.forEach(item => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escHtml(item.category_name || '—')}</td>
                <td>${escHtml(item.description || '—')}</td>
                <td class="invoice-td-num">${Number(item.quantity) || 0}</td>
                <td class="invoice-td-num">${formatCurrency(item.unit_price)}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    function setLineItemEditControls(isEditing) {
        const editBtn = drawer.querySelector('#invoiceLineItemsEditBtn');
        const addBtn = drawer.querySelector('#invoiceLineItemsAddBtn');
        const cancelBtn = drawer.querySelector('#invoiceLineItemsCancelBtn');
        const editTotal = drawer.querySelector('#invoiceLineItemsEditTotal');
        const printBtn = drawer.querySelector('#invoicePrintBtn');
        const displayItems = drawer.querySelector('#invoiceLineItemsDisplay');
        const editRows = drawer.querySelector('#invoiceLineItemsEditRows');

        editingLineItems = isEditing;
        if (editBtn) {
            const icon = editBtn.querySelector('i');
            const label = editBtn.querySelector('span');
            if (icon) icon.className = isEditing ? 'bi bi-check2' : 'bi bi-pencil-square';
            if (label) label.textContent = isEditing ? 'Save' : 'Edit';
            editBtn.setAttribute('aria-label', isEditing ? 'Save line item changes' : 'Edit line items');
        }
        if (addBtn) addBtn.hidden = !isEditing;
        if (cancelBtn) cancelBtn.hidden = !isEditing;
        if (editTotal) editTotal.hidden = !isEditing;
        if (displayItems) displayItems.hidden = isEditing;
        if (editRows) editRows.hidden = !isEditing;
        if (printBtn) printBtn.disabled = isEditing;
    }

    function showLineItemEditMessage(text, isError = false) {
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

    function updateLineItemEditTotal() {
        let total = 0;
        drawer.querySelectorAll('#invoiceLineItemsEditRows .invoice-line-edit-row').forEach((row) => {
            const quantity = Number(row.querySelector('[data-line-quantity]')?.value) || 0;
            const unitPrice = Number(row.querySelector('[data-line-unit-price]')?.value) || 0;
            const lineTotal = quantity * unitPrice;
            total += lineTotal;
        });
        const totalLabel = drawer.querySelector('#invoiceLineItemsEditTotalValue');
        if (totalLabel) totalLabel.textContent = formatCurrency(total);
    }

    function renderEditableLineItems(items) {
        const rowsContainer = drawer.querySelector('#invoiceLineItemsEditRows');
        const empty = drawer.querySelector('#invoiceLineItemsEmpty');
        if (!rowsContainer) return;

        rowsContainer.replaceChildren();
        if (empty) empty.hidden = true;

        (items.length ? items : [{ invoice_item_id: 0, quantity: '1.00', unit_price: '0.00', description: '' }]).forEach((item) => {
            const row = document.createElement('div');
            row.className = 'invoice-line-edit-row';
            row.dataset.invoiceItemId = String(item.invoice_item_id || 0);

            const categoryField = document.createElement('div');
            categoryField.className = 'invoice-line-edit-field';
            const categoryLabel = document.createElement('label');
            categoryLabel.className = 'usr-form-label';
            categoryLabel.textContent = 'Billing category';
            const categorySelect = document.createElement('select');
            categorySelect.className = 'reg-input reg-select';
            categorySelect.setAttribute('data-line-category', '');
            categorySelect.setAttribute('aria-label', 'Billing category');
            categorySelect.required = true;
            invoiceCategories.forEach((category) => {
                const option = document.createElement('option');
                const categoryId = Number(category.invoice_item_category_id);
                const selectedCategoryId = Number(item.invoice_item_category_id || 0);
                option.value = String(categoryId);
                option.textContent = category.category_name;
                option.selected = categoryId === selectedCategoryId;
                option.disabled = Number(category.is_active) !== 1 && categoryId !== selectedCategoryId;
                categorySelect.append(option);
            });
            if (!item.invoice_item_category_id) {
                const firstActiveCategory = invoiceCategories.find((category) => Number(category.is_active) === 1);
                if (firstActiveCategory) categorySelect.value = String(firstActiveCategory.invoice_item_category_id);
            }
            categoryField.append(categoryLabel, categorySelect);
            row.append(categoryField);

            const descriptionField = document.createElement('div');
            descriptionField.className = 'invoice-line-edit-field';
            const descriptionLabel = document.createElement('label');
            descriptionLabel.className = 'usr-form-label';
            descriptionLabel.textContent = 'Charge description';
            const descriptionInput = document.createElement('input');
            descriptionInput.type = 'text';
            descriptionInput.className = 'reg-input';
            descriptionInput.value = item.description || '';
            descriptionInput.maxLength = 255;
            descriptionInput.required = true;
            descriptionInput.placeholder = 'Charge description';
            descriptionInput.setAttribute('data-line-description', '');
            descriptionInput.setAttribute('aria-label', 'Charge description');
            descriptionField.append(descriptionLabel, descriptionInput);
            row.append(descriptionField);

            const valuesField = document.createElement('div');
            valuesField.className = 'invoice-line-edit-field invoice-line-edit-values-field';
            const valuesLabel = document.createElement('label');
            valuesLabel.className = 'usr-form-label';
            valuesLabel.textContent = 'Quantity and unit price';
            const valuesInputs = document.createElement('div');
            valuesInputs.className = 'invoice-line-edit-values';
            const quantityInput = document.createElement('input');
            quantityInput.type = 'number';
            quantityInput.className = 'reg-input';
            quantityInput.value = item.quantity ?? '1.00';
            quantityInput.min = '0.01';
            quantityInput.max = '99999999.99';
            quantityInput.step = '0.01';
            quantityInput.required = true;
            quantityInput.setAttribute('data-line-quantity', '');
            quantityInput.setAttribute('aria-label', 'Quantity');
            const priceInput = document.createElement('input');
            priceInput.type = 'number';
            priceInput.className = 'reg-input';
            priceInput.value = item.unit_price ?? '0.00';
            priceInput.min = '0';
            priceInput.max = '99999999.99';
            priceInput.step = '0.01';
            priceInput.required = true;
            priceInput.setAttribute('data-line-unit-price', '');
            priceInput.setAttribute('aria-label', 'Unit price');
            valuesInputs.append(quantityInput, priceInput);

            valuesField.append(valuesLabel, valuesInputs);
            row.append(valuesField);

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'invoice-line-edit-remove';
            removeButton.setAttribute('aria-label', 'Remove line item');
            removeButton.title = 'Remove line item';
            removeButton.textContent = 'Remove';
            removeButton.addEventListener('click', () => {
                const allRows = rowsContainer.querySelectorAll('.invoice-line-edit-row');
                if (allRows.length <= 1) {
                    window.Alert?.toastError?.('Leave at least one line item.');
                    return;
                }
                row.remove();
                updateLineItemEditTotal();
            });
            row.append(removeButton);

            quantityInput.addEventListener('input', updateLineItemEditTotal);
            priceInput.addEventListener('input', updateLineItemEditTotal);
            rowsContainer.append(row);
        });
        updateLineItemEditTotal();
    }

    async function beginLineItemEdit() {
        if (!currentInvoice || !canManageBilling) return;
        const editButton = drawer.querySelector('#invoiceLineItemsEditBtn');
        if (editButton) editButton.disabled = true;

        try {
            const apiUrl = new URL(drawer.dataset.billingApiUrl || '/api/billing', window.location.origin);
            apiUrl.searchParams.set('action', 'get_invoice_editor');
            apiUrl.searchParams.set('invoice_id', String(currentInvoice.invoice_id));
            const response = await fetch(apiUrl.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Unable to load editable billing items.');
            }
            if (!result.data.canEdit) {
                throw new Error('Invoices with payment history or Void status cannot be edited.');
            }

            invoiceCategories = result.data.categories || [];
            if (!invoiceCategories.some((category) => Number(category.is_active) === 1)) {
                throw new Error('No active billing categories are available.');
            }
            currentInvoice.items = result.data.items || [];
            setLineItemEditControls(true);
            renderEditableLineItems(currentInvoice.items);
        } catch (error) {
            showLineItemEditMessage(error.message || 'Unable to edit invoice line items.', true);
        } finally {
            if (editButton) editButton.disabled = false;
        }
    }

    function cancelLineItemEdit(restoreItems = true) {
        if (!drawer) return;
        setLineItemEditControls(false);
        invoiceCategories = [];
        drawer.querySelector('#invoiceLineItemsEditRows')?.replaceChildren();
        const editTotal = drawer.querySelector('#invoiceLineItemsEditTotalValue');
        if (editTotal) editTotal.textContent = formatCurrency(0);
        if (restoreItems && currentInvoice) renderLineItems(currentInvoice.items || []);
    }

    async function saveLineItemEdit() {
        const rows = [...drawer.querySelectorAll('#invoiceLineItemsEditRows .invoice-line-edit-row')];
        if (rows.length === 0) {
            showLineItemEditMessage('Keep at least one line item on the invoice.', true);
            return;
        }

        const items = rows.map((row) => ({
            invoice_item_id: Number(row.dataset.invoiceItemId) || 0,
            invoice_item_category_id: Number(row.querySelector('[data-line-category]')?.value),
            description: row.querySelector('[data-line-description]')?.value.trim() || '',
            quantity: Number(row.querySelector('[data-line-quantity]')?.value),
            unit_price: Number(row.querySelector('[data-line-unit-price]')?.value)
        }));
        if (items.some((item) => !item.description || !item.invoice_item_category_id || !Number.isFinite(item.quantity) || !Number.isFinite(item.unit_price))) {
            showLineItemEditMessage('Complete each line item with a category, description, quantity, and unit price.', true);
            return;
        }

        const saveButton = drawer.querySelector('#invoiceLineItemsEditBtn');
        const saveLabel = saveButton?.querySelector('span');
        if (saveButton) saveButton.disabled = true;
        if (saveLabel) saveLabel.textContent = 'Saving...';

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const response = await fetch(drawer.dataset.billingApiUrl || '/api/billing', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': token
                },
                body: JSON.stringify({
                    action: 'update_invoice_items',
                    invoice_id: currentInvoice.invoice_id,
                    items
                })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Unable to save invoice line items.');
            }

            setLineItemEditControls(false);
            renderInvoiceDetails(result.data);
            showLineItemEditMessage('Invoice billing updated successfully!', false);
            window.DrawerStateManager?.completeSubmit('billingInvoiceDrawer');
        } catch (error) {
            showLineItemEditMessage(error.message || 'Unable to save invoice line items.', true);
        } finally {
            if (saveButton) saveButton.disabled = false;
            if (saveLabel) saveLabel.textContent = editingLineItems ? 'Save' : 'Edit';
        }
    }

    function renderPayments(payments) {
        let section = drawer.querySelector('#invoicePaymentsSection');
        if (!section) return;

        const tbody = section.querySelector('#invoicePaymentsBody');
        const empty = section.querySelector('#invoicePaymentsEmpty');
        if (!tbody) return;

        tbody.innerHTML = '';

        if (!payments || payments.length === 0) {
            if (empty) empty.hidden = false;
            tbody.closest('table')?.closest('.invoice-table-wrap')?.style.setProperty('display','none');
            return;
        }

        if (empty) empty.hidden = true;
        tbody.closest('table')?.closest('.invoice-table-wrap')?.style.removeProperty('display');

        payments.forEach(pmt => {
            const isCompleted = String(pmt.status || '').toLowerCase() === 'completed';
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${formatDate(pmt.paid_at || pmt.created_at)}</td>
                <td>${escHtml(pmt.payment_method || '—')}</td>
                <td class="or-receipt-number-cell">
                    <span>${escHtml(pmt.receipt_number || '—')}</span>
                    ${isCompleted && pmt.receipt_number && !isPediatrician ? `
                        <button type="button" class="or-print-receipt-btn" 
                            title="Print Official Receipt"
                            data-payment-id="${escHtml(String(pmt.payment_id || ''))}"
                            data-receipt-number="${escHtml(pmt.receipt_number)}"
                            data-amount="${escHtml(String(pmt.amount || '0'))}"
                            data-method="${escHtml(pmt.payment_method || '')}"
                            data-reference="${escHtml(pmt.payment_reference || '')}"
                            data-paid-at="${escHtml(pmt.paid_at || pmt.created_at || '')}">
                            <i class="bi bi-printer" aria-hidden="true"></i>
                            <span>Print OR</span>
                        </button>` : ''}
                </td>
                <td class="invoice-td-num">${formatCurrency(pmt.amount)}</td>
                <td><span class="invoice-payment-status invoice-payment-status-${escHtml((pmt.status || '').toLowerCase())}">${escHtml(pmt.status || '—')}</span></td>
            `;
            tbody.appendChild(tr);
        });

        tbody.querySelectorAll('.or-print-receipt-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (!currentInvoice || !activeAppointment) return;
                document.dispatchEvent(new CustomEvent('printOfficialReceipt', {
                    detail: {
                        payment: {
                            payment_id:       btn.dataset.paymentId,
                            receipt_number:   btn.dataset.receiptNumber,
                            amount:           btn.dataset.amount,
                            payment_method:   btn.dataset.method,
                            payment_reference:btn.dataset.reference,
                            paid_at:          btn.dataset.paidAt,
                        },
                        invoice: currentInvoice,
                        appointment: activeAppointment,
                    }
                }));
            });
        });
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function loadInvoiceData(appointmentId) {
        const apiUrl = new URL(window.APPOINTMENT_API_URL || '/api/appointments', window.location.origin);
        apiUrl.searchParams.set('action', 'get_invoice');
        apiUrl.searchParams.set('appointment_id', String(appointmentId));

        try {
            const response = await fetch(apiUrl.toString(), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Failed to load invoice data.');
            }

            return result.data;
        } catch (error) {
            console.error('Invoice data load failed:', error);
            throw error;
        }
    }

    function setupEventListeners() {

        const closeBtn = drawer.querySelector('.pc-drawer-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', closeInvoiceDrawer);
        }

        const footerCloseBtn = drawer.querySelector('#invoiceDrawerFooterCloseBtn');
        if (footerCloseBtn) {
            footerCloseBtn.addEventListener('click', closeInvoiceDrawer);
        }

        if (overlay) {
            overlay.addEventListener('click', closeInvoiceDrawer);
        }

        drawer.querySelector('#invoiceLineItemsEditBtn')?.addEventListener('click', () => {
            if (editingLineItems) {
                saveLineItemEdit();
            } else {
                beginLineItemEdit();
            }
        });
        drawer.querySelector('#invoiceLineItemsCancelBtn')?.addEventListener('click', () => cancelLineItemEdit(true));
        drawer.querySelector('#invoiceLineItemsAddBtn')?.addEventListener('click', () => {
            const activeCategory = invoiceCategories.find((category) => Number(category.is_active) === 1);
            if (!activeCategory) {
                showLineItemEditMessage('No active billing categories are available.', true);
                return;
            }

            const existingRows = [...drawer.querySelectorAll('#invoiceLineItemsEditRows .invoice-line-edit-row')].map((row) => ({
                invoice_item_id: Number(row.dataset.invoiceItemId) || 0,
                invoice_item_category_id: Number(row.querySelector('[data-line-category]')?.value),
                description: row.querySelector('[data-line-description]')?.value || '',
                quantity: row.querySelector('[data-line-quantity]')?.value || '1.00',
                unit_price: row.querySelector('[data-line-unit-price]')?.value || '0.00'
            }));
            existingRows.push({
                invoice_item_id: 0,
                invoice_item_category_id: Number(activeCategory.invoice_item_category_id),
                description: '',
                quantity: '1.00',
                unit_price: '0.00'
            });
            renderEditableLineItems(existingRows);
            drawer.querySelector('#invoiceLineItemsEditRows .invoice-line-edit-row:last-child [data-line-description]')?.focus();
        });

        const printBtn = drawer.querySelector('#invoicePrintBtn');
        if (printBtn) {
            printBtn.addEventListener('click', () => {
                if (editingLineItems) {
                    showLineItemEditMessage('Save or cancel line-item edits before printing the invoice.', true);
                    return;
                }

                const cleanupPrintMode = () => {
                    document.body.classList.remove('pc-print-invoice');
                    window.removeEventListener('afterprint', cleanupPrintMode);
                };

                document.body.classList.add('pc-print-invoice');
                window.addEventListener('afterprint', cleanupPrintMode);
                window.print();
            });
        }

        const recordPaymentBtn = drawer.querySelector('#invoiceRecordPaymentBtn');
        if (recordPaymentBtn) {
            recordPaymentBtn.addEventListener('click', () => {
                if (!currentInvoice || !activeAppointment) {
                    window.Alert?.toastError?.('Invoice data not available');
                    return;
                }

                const paymentData = {
                    ...currentInvoice,
                    patient_first_name: activeAppointment.patient_first_name,
                    patient_middle_name: activeAppointment.patient_middle_name,
                    patient_last_name: activeAppointment.patient_last_name
                };

                document.dispatchEvent(new CustomEvent('openPaymentModal', {
                    detail: paymentData
                }));
            });
        }

        document.addEventListener('paymentRecorded', handlePaymentRecorded);
    }

    function handlePaymentRecorded(event) {
        if (!event.detail || !currentInvoice) return;
        
        const recordedInvoiceId = event.detail.invoiceId;
        if (recordedInvoiceId === currentInvoice.invoice_id && activeAppointment) {
            loadInvoiceData(activeAppointment.appointment_id)
                .then((invoiceData) => {
                    renderInvoiceDetails(invoiceData.invoice || null);
                })
                .catch((error) => {
                    console.error('Failed to reload invoice after payment:', error);
                });
        }
    }

})();
