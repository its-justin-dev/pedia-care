
export function initRegisterHeader() {
    window.togglePasswordVisibility = (fieldId, button) => {
        const field = document.getElementById(fieldId);
        if (!field) return;

        const isPassword = field.type === 'password';
        field.type = isPassword ? 'text' : 'password';

        const icon = button?.querySelector('i');
        if (icon) icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        if (button) button.title = isPassword ? 'Hide Password' : 'Show Password';
    };

    window.previewPatientPhoto = (input) => {
        const file = input?.files?.[0];
        const preview = document.getElementById('photoPreviewImg');
        const placeholder = document.getElementById('photoPlaceholder');
        const fileName = document.getElementById('photoFileName');
        if (!preview || !placeholder || !fileName) return;

        if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
        if (!file) {
            preview.removeAttribute('src');
            preview.hidden = true;
            placeholder.hidden = false;
            fileName.textContent = 'No file chosen (PNG, JPG, Max 5MB)';
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        preview.dataset.objectUrl = objectUrl;
        preview.src = objectUrl;
        preview.hidden = false;
        preview.style.display = 'block';
        placeholder.hidden = true;
        fileName.textContent = file.name;
    };
}
