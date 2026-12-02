function openCancelModal(appointmentId, dateLabel) {
    const modal = document.getElementById('cancelApptModal');
    const container = document.getElementById('cancelApptModal-container');
    const overlay = document.getElementById('cancelApptModal-overlay');
    if (!modal || !container) return;

    document.getElementById('cancelApptId').value = String(appointmentId);
    document.getElementById('cancelApptLabel').textContent = 'No. APT-' + String(appointmentId).padStart(5, '0');
    document.getElementById('cancelApptDateLabel').textContent = dateLabel || '—';
    document.getElementById('cancelReason').value = '';

    modal.classList.remove('is-closing');
    container.classList.add('open');
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    container.setAttribute('aria-hidden', 'false');
    if (overlay) overlay.classList.add('open');
    document.body.classList.add('pc-drawer-lock');
    const reason = document.getElementById('cancelReason');
    if (reason) reason.focus();
}

function closeCancelModal() {
    const modal = document.getElementById('cancelApptModal');
    const container = document.getElementById('cancelApptModal-container');
    const overlay = document.getElementById('cancelApptModal-overlay');
    if (!modal || !container) return;

    container.classList.remove('open');
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    container.setAttribute('aria-hidden', 'true');
    if (overlay) overlay.classList.remove('open');

    if (!document.querySelector('.pc-drawer.open')) {
        document.body.classList.remove('pc-drawer-lock');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const cancelForm = document.getElementById('cancelApptForm');
    if (!cancelForm) return;

    cancelForm.addEventListener('submit', function () {
        const btn = document.getElementById('cancelApptSubmit');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Cancelling…';
        }
    });
});
