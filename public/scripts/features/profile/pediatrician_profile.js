(() => {
    const drawerId = 'pediatricianProfileDrawer';
    if (window.location.hash === '#edit' && document.getElementById(drawerId)) {
        window.addEventListener('DOMContentLoaded', () => openDrawer(drawerId), { once: true });
    }

    document.querySelectorAll('.profile-drawer-form').forEach((form) => {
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

        const restoreCurrentPhoto = () => {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
            if (hasCurrentPhoto) {
                photoPreview.src = currentPhotoSrc;
                photoPreview.hidden = false;
                photoPlaceholder.hidden = true;
            } else {
                photoPreview.removeAttribute('src');
                photoPreview.hidden = true;
                photoPlaceholder.hidden = false;
            }
        };

        photoInput?.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                photoInput.value = '';
                restoreCurrentPhoto();
                photoError.textContent = 'Choose a JPG, PNG, WEBP, or GIF image.';
                photoError.hidden = false;
                photoFilename.textContent = hasCurrentPhoto ? 'Current photo' : 'No photo selected';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                photoInput.value = '';
                restoreCurrentPhoto();
                photoError.textContent = 'The selected image exceeds the 5 MB limit. Choose a smaller photo.';
                photoError.hidden = false;
                photoFilename.textContent = hasCurrentPhoto ? 'Current photo' : 'No photo selected';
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
            if (submissionConfirmed) {
                const submitButton = form.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Saving...';
                }
                return;
            }

            event.preventDefault();
            if (confirmationPending || !form.reportValidity()) return;

            confirmationPending = true;
            const confirmationText = 'Your profile details, photo, and portal access settings will be updated.';
            const confirmation = window.Swal && typeof window.Swal.fire === 'function'
                ? window.Swal.fire({
                    title: 'Save profile changes?',
                    text: confirmationText,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Save changes',
                    cancelButtonText: 'Review',
                    confirmButtonColor: '#0284c7',
                    reverseButtons: true
                }).then((result) => result.isConfirmed)
                : Promise.resolve(window.confirm(`Save profile changes? ${confirmationText}`));

            confirmation.then((confirmed) => {
                confirmationPending = false;
                if (!confirmed) return;
                submissionConfirmed = true;
                form.requestSubmit();
            });
        });
    });
})();
