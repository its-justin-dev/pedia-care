(() => {
    const drawerId = 'adminProfileDrawer';
    const form = document.querySelector('.profile-drawer-form');
    let confirmationPending = false;
    let submissionConfirmed = false;

    if (window.location.hash === '#edit' && document.getElementById(drawerId)) {
        window.addEventListener('DOMContentLoaded', () => openDrawer(drawerId), { once: true });
    }

    if (!form) return;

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

        const confirmation = window.Swal && typeof window.Swal.fire === 'function'
            ? window.Swal.fire({
                title: 'Save profile changes?',
                text: 'Your administrator profile and portal account information will be updated.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Save changes',
                cancelButtonText: 'Review',
                confirmButtonColor: '#0284c7',
                reverseButtons: true
            }).then((result) => result.isConfirmed)
            : Promise.resolve(window.confirm('Save profile changes? Your administrator profile and portal account information will be updated.'));

        confirmation.then((confirmed) => {
            confirmationPending = false;
            if (!confirmed) return;
            submissionConfirmed = true;
            form.requestSubmit();
        });
    });
})();
