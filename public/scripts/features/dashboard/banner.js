
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.staff-dashboard-photo-form');
    const input = form?.querySelector('input[type="file"]');
    if (!form || !input) return;

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!allowedTypes.includes(file.type)) {
            input.value = '';
            window.alert('Choose a JPG, PNG, WEBP, or GIF image.');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            input.value = '';
            window.alert('The selected image exceeds the 5 MB limit. Choose a smaller photo.');
            return;
        }

        if (window.confirm('Update your staff profile photo?')) {
            form.requestSubmit();
        } else {
            input.value = '';
        }
    });

    form.addEventListener('submit', () => {
        const button = form.querySelector('.staff-dashboard-photo-edit');
        if (button) {
            button.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i>';
            button.setAttribute('aria-label', 'Saving profile photo');
        }
    });
});
