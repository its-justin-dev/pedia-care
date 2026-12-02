// Field snapshots shared by every dialog that keeps a draft. A drawer or a modal records what the
// user typed into its own controls so a refresh, or a submission the server rejected, does not make
// them type it again.
const PCFieldDraft = (() => {
    function isPersistable(field) {
        const type = String(field.type || '').toLowerCase();
        const name = `${field.name || ''} ${field.id || ''}`.toLowerCase();
        if (['button', 'submit', 'reset', 'file', 'password'].includes(type)) return false;
        if (type === 'hidden' && /csrf|token/.test(name)) return false;
        if (field.dataset.noDraft === 'true') return false;
        return !field.disabled;
    }

    function controls(root) {
        return [...root.querySelectorAll('input, textarea, select')].filter(isPersistable);
    }

    function valueOf(field) {
        if (field instanceof HTMLInputElement && ['checkbox', 'radio'].includes(field.type)) {
            return { checked: field.checked, value: field.value };
        }
        if (field instanceof HTMLSelectElement && field.multiple) {
            return [...field.selectedOptions].map((option) => option.value);
        }
        return field.value;
    }

    // Checkbox and multi-select values are objects and arrays, so a reference compare would report
    // every restored field as a change.
    function differs(field, value) {
        return JSON.stringify(valueOf(field)) !== JSON.stringify(value);
    }

    function applyValue(field, value) {
        if (field instanceof HTMLInputElement && ['checkbox', 'radio'].includes(field.type)) {
            field.checked = value === true || (value && typeof value === 'object' && Boolean(value.checked));
        } else if (field instanceof HTMLSelectElement && field.multiple) {
            const selected = new Set(Array.isArray(value) ? value.map(String) : []);
            [...field.options].forEach((option) => {
                option.selected = selected.has(option.value);
            });
        } else {
            const text = value === null || value === undefined || Array.isArray(value) ? '' : String(value);
            field.value = text;
        }

        if (field.tomselect) field.tomselect.setValue(field.value, true);
    }

    // Two controls can share a name, so the occurrence keeps each slot addressable in order.
    function keysOf(fields) {
        const counts = new Map();
        return fields.map((field, index) => {
            const base = field.name || field.id || `field_${index}`;
            const occurrence = counts.get(base) || 0;
            counts.set(base, occurrence + 1);
            return `${base}#${occurrence}`;
        });
    }

    const formKey = (form, index) => form.id || `form_${index}`;

    function collect(root) {
        const forms = [...root.querySelectorAll('form')].map((form, formIndex) => {
            const fields = controls(form);
            const keys = keysOf(fields);
            const values = {};
            fields.forEach((field, index) => {
                values[keys[index]] = valueOf(field);
            });
            return { id: formKey(form, formIndex), values };
        });

        const loose = controls(root).filter((field) => !field.closest('form'));
        const looseKeys = keysOf(loose);

        return {
            forms,
            looseFields: loose.map((field, index) => ({ key: looseKeys[index], value: valueOf(field) }))
        };
    }

    // Returns how many controls the draft moved, so a caller only announces a restore when one happened.
    function apply(root, state) {
        if (!state) return 0;
        let changed = 0;
        const savedForms = Array.isArray(state) ? state : state.forms || [];

        [...root.querySelectorAll('form')].forEach((form, formIndex) => {
            const savedForm = savedForms.find((item) => item && item.id === formKey(form, formIndex));
            if (!savedForm || !savedForm.values) return;

            const fields = controls(form);
            const keys = keysOf(fields);
            fields.forEach((field, index) => {
                if (!Object.hasOwn(savedForm.values, keys[index])) return;
                if (differs(field, savedForm.values[keys[index]])) changed++;
                applyValue(field, savedForm.values[keys[index]]);
            });
        });

        const savedLoose = new Map((state.looseFields || []).map((item) => [item.key, item.value]));
        const loose = controls(root).filter((field) => !field.closest('form'));
        const looseKeys = keysOf(loose);
        loose.forEach((field, index) => {
            if (!savedLoose.has(looseKeys[index])) return;
            if (differs(field, savedLoose.get(looseKeys[index]))) changed++;
            applyValue(field, savedLoose.get(looseKeys[index]));
        });

        return changed;
    }

    return { collect, apply };
})();

window.PCFieldDraft = PCFieldDraft;
