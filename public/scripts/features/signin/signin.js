
document.addEventListener('DOMContentLoaded', () => {
    const passwordInput     = document.getElementById('password');
    const passwordToggleBtn = document.getElementById('passwordToggleBtn');
    const toggleIcon        = document.getElementById('toggleIcon');

    if (passwordToggleBtn && passwordInput && toggleIcon) {
        passwordToggleBtn.addEventListener('click', () => {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleIcon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }
});
