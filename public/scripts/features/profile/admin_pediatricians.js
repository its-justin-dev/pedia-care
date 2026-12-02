(() => {
    const form = document.querySelector('.pediatrician-admin-profile-form');
    if (!form) return;

    const photoInput = form.querySelector('.profile-photo-input');
    const photoPreview = form.querySelector('.profile-photo-preview');
    const photoPlaceholder = form.querySelector('.profile-photo-placeholder');
    const photoFilename = form.querySelector('.profile-photo-filename');
    const photoError = form.querySelector('.profile-photo-error');
    const currentPhotoSrc = photoPreview?.getAttribute('src') || '';
    const hasCurrentPhoto = Boolean(currentPhotoSrc);
    let previewUrl = null;
    let confirmationPending = false;
    let submissionConfirmed = false;

    photoInput?.addEventListener('change', () => {
        const file = photoInput.files?.[0];
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type)) {
            photoInput.value = '';
            photoError.textContent = 'Choose a JPG, PNG, WEBP, or GIF image.';
            photoError.hidden = false;
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            photoInput.value = '';
            photoError.textContent = 'The selected image exceeds the 5 MB limit.';
            photoError.hidden = false;
            return;
        }

        photoError.textContent = '';
        photoError.hidden = true;
        photoFilename.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        photoPreview.src = previewUrl;
        photoPreview.hidden = false;
        photoPlaceholder.hidden = true;
    });

    form.addEventListener('submit', (event) => {
        if (submissionConfirmed) return;
        event.preventDefault();
        if (confirmationPending || !form.reportValidity()) return;
        confirmationPending = true;

        const confirmation = window.Swal && typeof window.Swal.fire === 'function'
            ? window.Swal.fire({
                title: 'Save pediatrician profile?',
                text: 'Professional and clinic-managed profile information will be updated.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Save profile',
                cancelButtonText: 'Review',
                confirmButtonColor: '#0284c7',
                reverseButtons: true
            }).then(result => result.isConfirmed)
            : Promise.resolve(window.confirm('Save pediatrician profile?'));

        confirmation.then(confirmed => {
            confirmationPending = false;
            if (!confirmed) {
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }
                if (hasCurrentPhoto) {
                    photoPreview.src = currentPhotoSrc;
                    photoPreview.hidden = false;
                    photoPlaceholder.hidden = true;
                    photoFilename.textContent = 'Current photo';
                } else {
                    photoInput.value = '';
                    photoPreview.removeAttribute('src');
                    photoPreview.hidden = true;
                    photoPlaceholder.hidden = false;
                    photoFilename.textContent = 'No photo selected';
                }
                return;
            }
            submissionConfirmed = true;
            const button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
                button.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Saving...';
            }
            form.requestSubmit();
        });
    });
})();