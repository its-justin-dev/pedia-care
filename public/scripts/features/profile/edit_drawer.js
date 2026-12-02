
export function initProfileEditDrawer() {
    const forms = document.querySelectorAll('.profile-drawer-form');
    if (!forms.length) return;

    forms.forEach((form) => {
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
                if (photoPreview) {
                    photoPreview.src = currentPhotoSrc;
                    photoPreview.hidden = false;
                }
                if (photoPlaceholder) photoPlaceholder.hidden = true;
            } else {
                if (photoPreview) {
                    photoPreview.removeAttribute('src');
                    photoPreview.hidden = true;
                }
                if (photoPlaceholder) photoPlaceholder.hidden = false;
            }
        };

        photoInput?.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                photoInput.value = '';
                restoreCurrentPhoto();
                if (photoError) {
                    photoError.textContent = 'Choose a JPG, PNG, WEBP, or GIF image.';
                    photoError.hidden = false;
                }
                if (photoFilename) photoFilename.textContent = hasCurrentPhoto ? 'Current photo' : 'No photo selected';
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                photoInput.value = '';
                restoreCurrentPhoto();
                if (photoError) {
                    photoError.textContent = 'The selected image exceeds the 5 MB limit. Choose a smaller photo.';
                    photoError.hidden = false;
                }
                if (photoFilename) photoFilename.textContent = hasCurrentPhoto ? 'Current photo' : 'No photo selected';
                return;
            }

            if (photoError) {
                photoError.textContent = '';
                photoError.hidden = true;
            }
            if (photoFilename) {
                photoFilename.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
            }

            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            if (photoPreview) {
                photoPreview.src = previewUrl;
                photoPreview.hidden = false;
            }
            if (photoPlaceholder) photoPlaceholder.hidden = true;
        });

        form.addEventListener('submit', async (e) => {
            if (submissionConfirmed) return;
            e.preventDefault();
            if (confirmationPending) return;

            const newPassword = form.querySelector('input[name="new_password"]')?.value || '';
            const confirmPassword = form.querySelector('input[name="confirm_password"]')?.value || '';

            if (newPassword && newPassword.length < 6) {
                window.Alert?.toastError('New password must contain at least 6 characters.');
                return;
            }
            if (newPassword && newPassword !== confirmPassword) {
                window.Alert?.toastError('New password and confirmation do not match.');
                return;
            }

            confirmationPending = true;
            const confirmResult = await (window.Alert?.confirm
                ? window.Alert.confirm('Save changes to profile?', 'Confirm Profile Update', 'Save Changes', 'Review Details')
                : Promise.resolve({ isConfirmed: true }));

            confirmationPending = false;
            if (confirmResult.isConfirmed) {
                submissionConfirmed = true;
                form.submit();
            }
        });
    });
}
