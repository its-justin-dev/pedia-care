export function initRegisterForm() {
    const form = document.getElementById('patientRegisterForm');
    if (!form) return;

    const read = (name) => String(form.elements.namedItem(name)?.value ?? '').trim();
    const setText = (id, value) => {
        const element = document.getElementById(id);
        if (element) element.textContent = value || '-';
    };


    const updateRegisterReview = () => {
        setText('revUsername', read('username'));
        setText('revPatientName', [read('first_name'), read('middle_name'), read('last_name')].filter(Boolean).join(' '));
        setText('revPatientBirthSex', [read('birth_date'), read('sex')].filter(Boolean).join(' • '));
        setText('revPatientBloodPhilhealth', [read('blood_type') || 'Unknown', read('philhealth_no') || 'No PhilHealth number'].join(' • '));
        setText('revPatientContactAddress', [read('contact_number'), read('address')].filter(Boolean).join(' • '));
        setText('revPhotoStatus', document.getElementById('photo')?.files?.length ? 'Uploaded' : 'No photo selected');
        setText('revGuardianName', [read('guardian_first_name'), read('guardian_middle_name'), read('guardian_last_name')].filter(Boolean).join(' '));
        setText('revRelationship', read('relationship'));
        setText('revGuardianContact', read('guardian_contact'));
        setText('revGuardianEmail', read('guardian_email') || 'Not provided');
        setText('revGuardianAddress', read('guardian_address') || 'Not provided');
    };

    const showValidationError = (message, field) => {
        if (window.Alert?.toastWarning) {
            window.Alert.toastWarning(message);
        } else if (window.Alert?.toastError) {
            window.Alert.toastError(message);
        }
        field?.focus();
    };

    const validateRegisterStep = (step) => {
        const phase = document.getElementById(`phaseStep${step}`);
        if (!phase) return false;

        const requiredFields = [...phase.querySelectorAll('[required]')]
            .filter((field) => !field.closest('[hidden]'));
        for (const field of requiredFields) {
            if (field.type === 'file' && field.files.length === 0) {
                showValidationError('Please upload a clear photo of the child to continue.', document.querySelector('.reg-upload-btn'));
                return false;
            }
            if (!field.checkValidity()) {
                field.reportValidity();
                field.focus();
                return false;
            }
        }

        if (step === 1 && read('password') !== read('password_confirm')) {
            const error = document.getElementById('pwMatchError');
            if (error) error.style.display = 'block';
            showValidationError('Passwords do not match.', document.getElementById('password_confirm'));
            return false;
        }
        const passwordError = document.getElementById('pwMatchError');
        if (passwordError) passwordError.style.display = 'none';

        if (step === 3) {
            const guardianEmail = read('guardian_email');
            if (guardianEmail && !guardianEmail.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                showValidationError('Please enter a valid email address.', document.getElementById('guardian_email'));
                return false;
            }
        }

        return true;
    };

    form.addEventListener('input', (event) => {
        if (event.target.id === 'password_confirm' || event.target.id === 'password') {
            const error = document.getElementById('pwMatchError');
            if (error && read('password') === read('password_confirm')) error.style.display = 'none';
        }
        updateRegisterReview();
    });
    form.addEventListener('change', updateRegisterReview);

    form.addEventListener('submit', (event) => {
        for (const step of [1, 2, 3]) {
            if (!validateRegisterStep(step)) {
                event.preventDefault();
                window.goToStep?.(step);
                return;
            }
        }
        updateRegisterReview();
    });

    window.PCRegisterValidateStep = validateRegisterStep;
    window.PCRegisterUpdateReview = updateRegisterReview;
    updateRegisterReview();
}
