let currentStep = 1;
const totalSteps = 4;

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
            const dataUrl = e.target.result;

            if (preview) {
                preview.src           = dataUrl;
                preview.style.display = 'block';
            }
            if (placeholder) {
                placeholder.style.display = 'none';
            }

            if (window.PageStateManager) {
                try {
                    window.PageStateManager.set('register', 'photo_preview',  dataUrl);
                    window.PageStateManager.set('register', 'photo_filename', file.name);
                    window.PageStateManager.set('register', 'photo_size',     file.size);
                } catch (err) {
                    console.warn('Could not save photo preview to sessionStorage:', err);
                }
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

        if (window.PageStateManager) {
            window.PageStateManager.remove('register', 'photo_preview');
            window.PageStateManager.remove('register', 'photo_filename');
            window.PageStateManager.remove('register', 'photo_size');
        }
    }
}

function validateStep(step) {
    const currentCard = document.getElementById('phaseStep' + step);
    if (!currentCard) return true;

    currentCard.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

    if (step === 1) {
        const username    = document.getElementById('username');
        const password    = document.getElementById('password');
        const confirm     = document.getElementById('password_confirm');
        const matchError  = document.getElementById('pwMatchError');

        if (!username || username.value.trim().length < 3) {
            username.classList.add('is-invalid');
            username.focus();
            return false;
        }
        if (!password || password.value.length < 6) {
            password.classList.add('is-invalid');
            password.focus();
            return false;
        }
        if (!confirm || confirm.value !== password.value) {
            confirm.classList.add('is-invalid');
            if (matchError) matchError.style.display = 'block';
            confirm.focus();
            return false;
        } else {
            if (matchError) matchError.style.display = 'none';
        }

    } else if (step === 2) {
        const firstName  = document.getElementById('first_name');
        const lastName   = document.getElementById('last_name');
        const birthDate  = document.getElementById('birth_date');
        const sex        = document.getElementById('sex');
        const photo      = document.getElementById('photo');

        if (!firstName || firstName.value.trim() === '') {
            firstName.classList.add('is-invalid'); firstName.focus(); return false;
        }
        if (!lastName || lastName.value.trim() === '') {
            lastName.classList.add('is-invalid'); lastName.focus(); return false;
        }
        if (!birthDate || birthDate.value === '') {
            birthDate.classList.add('is-invalid'); birthDate.focus(); return false;
        }
        if (!sex || sex.value === '') {
            sex.classList.add('is-invalid'); sex.focus(); return false;
        }

        const hasPhotoFile    = photo && photo.files && photo.files.length > 0;
        const hasPhotoPreview = window.PageStateManager && window.PageStateManager.get('register', 'photo_preview', null);

        if (!hasPhotoFile) {
            if (hasPhotoPreview) {
                alert('Photo preview detected but file is missing. Please re-select the photo file to continue.');
            } else {
                alert('Please select a photo for the child profile.');
            }
            if (photo) photo.focus();
            return false;
        }

        const address = document.getElementById('address');
        if (!address || address.value.trim() === '') {
            alert('Please enter the residential address.');
            if (address) {
                address.classList.add('is-invalid');
                address.focus();
            }
            return false;
        }

        const patientContact = document.getElementById('contact_number');
        if (patientContact && patientContact.value.trim() !== '') {
            if (patientContact.value.replace(/[^0-9]/g, '').length !== 11) {
                alert('Patient contact number must be exactly 11 digits (e.g. 09123456789).');
                patientContact.classList.add('is-invalid'); patientContact.focus(); return false;
            }
        }

    } else if (step === 3) {
        const gFirst       = document.getElementById('guardian_first_name');
        const gLast        = document.getElementById('guardian_last_name');
        const relationship = document.getElementById('relationship');
        const gContact     = document.getElementById('guardian_contact');

        if (!gFirst || gFirst.value.trim() === '') {
            gFirst.classList.add('is-invalid'); gFirst.focus(); return false;
        }
        if (!gLast || gLast.value.trim() === '') {
            gLast.classList.add('is-invalid'); gLast.focus(); return false;
        }
        if (!relationship || relationship.value === '') {
            relationship.classList.add('is-invalid'); relationship.focus(); return false;
        }
        if (!gContact || gContact.value.trim() === '') {
            gContact.classList.add('is-invalid'); gContact.focus(); return false;
        }
        if (gContact.value.replace(/[^0-9]/g, '').length !== 11) {
            alert('Guardian contact number must be exactly 11 digits (e.g. 09123456789).');
            gContact.classList.add('is-invalid'); gContact.focus(); return false;
        }
    }

    return true;
}

function updateReviewSummary() {
    const username = document.getElementById('username')?.value || '-';
    const first    = document.getElementById('first_name')?.value  || '';
    const mid      = document.getElementById('middle_name')?.value || '';
    const last     = document.getElementById('last_name')?.value   || '';
    const bday     = document.getElementById('birth_date')?.value  || '-';
    const sex      = document.getElementById('sex')?.value         || '-';
    const contact  = document.getElementById('contact_number')?.value || 'None';
    const addr     = document.getElementById('address')?.value     || 'None';

    const gFirst   = document.getElementById('guardian_first_name')?.value  || '';
    const gMid     = document.getElementById('guardian_middle_name')?.value || '';
    const gLast    = document.getElementById('guardian_last_name')?.value   || '';
    const rel      = document.getElementById('relationship')?.value         || '-';
    const gContact = document.getElementById('guardian_contact')?.value     || '-';
    const gEmail     = document.getElementById('guardian_email')?.value      || '';
    const gAddr      = document.getElementById('guardian_address')?.value    || '';

    const bTime    = document.getElementById('birth_time')?.value   || '';
    const blood    = document.getElementById('blood_type')?.value   || 'Unknown';
    const phil     = document.getElementById('philhealth_no')?.value || 'None';

    const pName = (first + ' ' + (mid ? mid + ' ' : '') + last).trim() || '-';
    const gName = (gFirst + ' ' + (gMid ? gMid + ' ' : '') + gLast).trim() || '-';

    const photoFile     = document.getElementById('photo');
    const hasPhoto      = photoFile && photoFile.files && photoFile.files.length > 0;
    const photoFileName = hasPhoto ? photoFile.files[0].name : null;
    const photoPreview  = window.PageStateManager ? window.PageStateManager.get('register', 'photo_preview', null) : null;

    const setEl = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

    setEl('revUsername',                username);
    setEl('revPatientName',             pName);
    setEl('revPatientBirthSex',         bday + (bTime ? ' (' + bTime + ')' : '') + ' • ' + sex);
    setEl('revPatientBloodPhilhealth',  'Blood: ' + blood + ' | PhilHealth: ' + phil);
    setEl('revPatientContactAddress',   contact + ' | ' + addr);
    setEl('revPhotoStatus',             photoFileName ? '✓ ' + photoFileName : (photoPreview ? '⚠ Preview only – re-select file' : '✗ Not selected'));
    setEl('revGuardianName',            gName);
    setEl('revRelationship',            rel);
    setEl('revGuardianContact',         gContact);
    setEl('revGuardianEmail',           gEmail || 'None');
    setEl('revGuardianAddress',         gAddr || 'Same as patient address');
}

function updateStepperUI() {
    for (let i = 1; i <= totalSteps; i++) {
        const card = document.getElementById('phaseStep' + i);
        if (card) {
            card.classList.toggle('active', i === currentStep);
        }

        const stepItem = document.querySelector(`.reg-stepper-item[data-step="${i}"]`);
        if (stepItem) {
            stepItem.classList.remove('active', 'completed');
            if (i === currentStep) {
                stepItem.classList.add('active');
            } else if (i < currentStep) {
                stepItem.classList.add('completed');
                stepItem.querySelector('.reg-step-badge').innerHTML = '<i class="bi bi-check-lg"></i>';
            } else {
                stepItem.querySelector('.reg-step-badge').textContent = i;
            }
        }

        if (i < totalSteps) {
            const line = document.getElementById('stepLine' + i);
            if (line) line.classList.toggle('completed', i < currentStep);
        }
    }

    const prevBtn    = document.getElementById('regPrevBtn');
    const nextBtn    = document.getElementById('regNextBtn');
    const submitBtn  = document.getElementById('regSubmitBtn');
    const signInLink = document.getElementById('regSignInLink');

    if (currentStep === 1) {
        if (prevBtn)    prevBtn.style.display    = 'none';
        if (signInLink) signInLink.style.display = 'inline-flex';
        if (nextBtn)    nextBtn.style.display    = 'inline-flex';
        if (submitBtn)  submitBtn.style.display  = 'none';
    } else if (currentStep === totalSteps) {
        if (prevBtn)    prevBtn.style.display    = 'inline-flex';
        if (signInLink) signInLink.style.display = 'none';
        if (nextBtn)    nextBtn.style.display    = 'none';
        if (submitBtn)  submitBtn.style.display  = 'inline-flex';
        updateReviewSummary();
    } else {
        if (prevBtn)    prevBtn.style.display    = 'inline-flex';
        if (signInLink) signInLink.style.display = 'none';
        if (nextBtn)    nextBtn.style.display    = 'inline-flex';
        if (submitBtn)  submitBtn.style.display  = 'none';
    }

    if (window.PageStateManager) {
        window.PageStateManager.set('register', 'current_step', currentStep);
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
}

function goToStep(step) {
    if (step < currentStep) {
        currentStep = step;
        updateStepperUI();
    } else if (step > currentStep) {
        if (validateStep(currentStep)) {
            currentStep = step;
            updateStepperUI();
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const password   = document.getElementById('password');
    const confirm    = document.getElementById('password_confirm');
    const meterText  = document.getElementById('pwText');
    const meterBar   = document.getElementById('pwBar');
    const matchError = document.getElementById('pwMatchError');
    const nextBtn    = document.getElementById('regNextBtn');
    const prevBtn    = document.getElementById('regPrevBtn');

    if (window.PageStateManager) {
        const savedStep = window.PageStateManager.get('register', 'current_step', 1);
        if (savedStep && savedStep >= 1 && savedStep <= totalSteps) {
            currentStep = savedStep;
        }

        const savedPhotoPreview  = window.PageStateManager.get('register', 'photo_preview',  null);
        const savedPhotoFilename = window.PageStateManager.get('register', 'photo_filename', null);
        const savedPhotoSize     = window.PageStateManager.get('register', 'photo_size',     null);

        if (savedPhotoPreview && savedPhotoFilename) {
            const preview     = document.getElementById('photoPreviewImg');
            const placeholder = document.getElementById('photoPlaceholder');
            const fileNameEl  = document.getElementById('photoFileName');

            if (preview) { preview.src = savedPhotoPreview; preview.style.display = 'block'; }
            if (placeholder) placeholder.style.display = 'none';
            if (fileNameEl) {
                const sizeKB = savedPhotoSize ? (savedPhotoSize / 1024).toFixed(1) : '?';
                fileNameEl.innerHTML    = savedPhotoFilename + ' (' + sizeKB + ' KB)<br>'
                    + '<span style="color:#f59e0b;font-size:11px;">⚠️ Preview only – please re-select file after refresh</span>';
                fileNameEl.style.color       = '#f59e0b';
                fileNameEl.style.fontWeight  = '500';
            }
        }

        // Credentials are never written to sessionStorage, only the recoverable profile fields.
        const inputsToPersist = [
            'username',
            'first_name', 'middle_name', 'last_name',
            'birth_date', 'birth_time', 'sex', 'blood_type',
            'philhealth_no', 'contact_number', 'address',
            'guardian_first_name', 'guardian_middle_name', 'guardian_last_name',
            'relationship', 'guardian_contact', 'guardian_email',
            'guardian_address',
        ];

        inputsToPersist.forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;

            const saved = window.PageStateManager.get('register', id, null);
            if (saved !== null && saved !== '' && el.value === '') {
                el.value = saved;
            }

            const save = () => window.PageStateManager.set('register', id, el.value);
            el.addEventListener('input',  save);
            el.addEventListener('change', save);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (validateStep(currentStep) && currentStep < totalSteps) {
                currentStep++;
                updateStepperUI();
            }
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (currentStep > 1) { currentStep--; updateStepperUI(); }
        });
    }

    function checkStrength(val) {
        let pts = 0;
        if (val.length >= 6)  pts++;
        if (val.length >= 10) pts++;
        if (/[A-Za-z]/.test(val) && /\d/.test(val)) pts++;
        return pts;
    }

    function evaluatePw() {
        if (!password || !confirm) return;
        const val    = password.value;
        const pts    = checkStrength(val);
        const labels = ['Min 6 characters', 'Weak password', 'Moderate password', 'Strong password'];
        const colors = ['#e2e8f0', '#ef4444', '#f59e0b', '#10b981'];

        if (meterText) meterText.textContent = val === '' ? labels[0] : labels[pts];
        if (meterBar) {
            meterBar.style.width      = (pts / 3 * 100) + '%';
            meterBar.style.background = val === '' ? '#e2e8f0' : colors[pts];
        }

        if (confirm.value !== '') {
            if (matchError) matchError.style.display = confirm.value === val ? 'none' : 'block';
        } else {
            if (matchError) matchError.style.display = 'none';
        }
    }

    if (password) password.addEventListener('input', evaluatePw);
    if (confirm)  confirm.addEventListener('input',  evaluatePw);
    if (password && password.value !== '') evaluatePw();

    const form = document.getElementById('patientRegisterForm');
    if (form) {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();            
            const confirmed = await confirmRegistration();
            
            if (confirmed) {
                if (window.PageStateManager) window.PageStateManager.clearNamespace('register');
                form.submit();            }
        });
    }

    updateStepperUI();
});

async function confirmRegistration() {
    const title = 'Confirm Patient Registration';
    const text = 'Are you sure you want to register this patient? Please review all information before proceeding.';
    
    if (window.Swal && typeof window.Swal.fire === 'function') {
        const result = await window.Swal.fire({
            title: title,
            text: text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Register Patient',
            cancelButtonText: 'Review Again',
            confirmButtonColor: '#0284c7',
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: true
        });
        return result.isConfirmed;
    }
    
    return window.confirm(`${title}\n\n${text}`);
}
