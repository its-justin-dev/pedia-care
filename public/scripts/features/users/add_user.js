function togglePasswordVisibility(fieldId, btn) {
    const input = document.getElementById(fieldId);
    if (!input) return;
    const isPw = input.type === 'password';
    input.type = isPw ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) {
        icon.className = isPw ? 'bi bi-eye-slash' : 'bi bi-eye';
    }
}

function previewPatientPhoto(input) {
    const preview     = document.getElementById('photoPreviewImg');
    const placeholder = document.getElementById('photoPlaceholder');
    const fileNameEl  = document.getElementById('photoFileName');

    if (input.files && input.files[0]) {
        const file = input.files[0];

        if (file.size > 5 * 1024 * 1024) {
            alert('File exceeds 5MB limit. Please choose a smaller photo.');
            input.value = '';
            if (fileNameEl)  fileNameEl.textContent = 'No file chosen (PNG, JPG, Max 5MB)';
            if (preview)     preview.style.display  = 'none';
            if (placeholder) placeholder.style.display = 'flex';
            return;
        }

        if (fileNameEl) {
            fileNameEl.textContent  = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            fileNameEl.style.color  = '#0284c7';
            fileNameEl.style.fontWeight = '500';
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            if (preview) {
                preview.src           = e.target.result;
                preview.style.display = 'block';
            }
            if (placeholder) {
                placeholder.style.display = 'none';
            }
        };
        reader.readAsDataURL(file);
    } else {
        if (preview)     preview.style.display     = 'none';
        if (placeholder) placeholder.style.display = 'flex';
        if (fileNameEl) {
            fileNameEl.textContent   = 'No file chosen (PNG, JPG, Max 5MB)';
            fileNameEl.style.color   = '#64748b';
            fileNameEl.style.fontWeight = 'normal';
        }
    }
}

document.addEventListener('submit', function (event) {
    if (event.target && event.target.id === 'addUserForm') {
        event.preventDefault();
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const password   = document.getElementById('password');
    const confirmPw  = document.getElementById('password_confirm');
    const meterText  = document.getElementById('pwText');
    const meterBar   = document.getElementById('pwBar');
    const matchError = document.getElementById('pwMatchError');

    function checkStrength(val) {
        let pts = 0;
        if (val.length >= 6)  pts++;
        if (val.length >= 10) pts++;
        if (/[A-Za-z]/.test(val) && /\d/.test(val)) pts++;
        return pts;
    }

    function evaluatePw() {
        if (!password || !confirmPw) return;
        const val    = password.value;
        const pts    = checkStrength(val);
        const labels = ['Min 6 characters', 'Weak password', 'Moderate password', 'Strong password'];
        const colors = ['#e2e8f0', '#ef4444', '#f59e0b', '#10b981'];

        if (meterText) meterText.textContent = val === '' ? labels[0] : labels[pts];
        if (meterBar) {
            meterBar.style.width      = (pts / 3 * 100) + '%';
            meterBar.style.background = val === '' ? '#e2e8f0' : colors[pts];
        }

        if (matchError) {
            if (confirmPw.value !== '') {
                matchError.style.display = confirmPw.value === val ? 'none' : 'block';
            } else {
                matchError.style.display = 'none';
            }
        }
    }

    if (password)  password.addEventListener('input', evaluatePw);
    if (confirmPw) confirmPw.addEventListener('input', evaluatePw);

});
