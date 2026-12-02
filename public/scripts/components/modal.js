// Modal shell behaviour plus refresh persistence. Content always belongs to the page, so a
// restored modal is re-opened through the same openModal() path and announced with an event the
// owning script can answer.
const PC_MODAL_OPEN_KEY = (id) => `modal_${id}_open`;
const PC_MODAL_DATA_KEY = (id) => `modal_${id}_data`;
const PC_MODAL_FORMS_KEY = (id) => `modal_${id}_forms`;
// Has to stay at or above --pc-modal-motion in modal.css: hiding the container mid-transition truncates
// the upward exit the user is watching.
const PC_MODAL_EXIT_MS = 320;

function pcModalStore() {
    const store = window.PCStateStore;
    return store && store.isSupported ? store : null;
}

function pcModalRemember(id, data) {
    const store = pcModalStore();
    if (!store) return;
    store.write(store.PAGE_PREFIX, PC_MODAL_OPEN_KEY(id), true);
    store.write(store.PAGE_PREFIX, PC_MODAL_DATA_KEY(id), data === undefined ? null : data);
}

// Closing is always a deliberate discard, and so is a submission the page accepted: either way the
// dialog forgets the draft it was holding.
function pcModalForget(id) {
    const store = pcModalStore();
    if (!store) return;
    store.remove(store.PAGE_PREFIX, PC_MODAL_OPEN_KEY(id));
    store.remove(store.PAGE_PREFIX, PC_MODAL_DATA_KEY(id));
    store.remove(store.PAGE_PREFIX, PC_MODAL_FORMS_KEY(id));
}

function pcModalSaveFields(id) {
    const store = pcModalStore();
    const modal = document.getElementById(id);
    if (!store || !modal || !window.PCFieldDraft) return;
    store.write(store.PAGE_PREFIX, PC_MODAL_FORMS_KEY(id), window.PCFieldDraft.collect(modal));
}

function pcModalParts(id) {
    return {
        m: document.getElementById(id),
        o: document.getElementById(id + '-overlay'),
        c: document.getElementById(id + '-container')
    };
}

function pcModalMount(o, c) {
    if (o && o.parentElement !== document.body) document.body.appendChild(o);
    if (c && c.parentElement !== document.body) document.body.appendChild(c);
}

// modal.php ships the dialog and its wrapper hidden so an unused modal stays out of the accessibility
// tree, so opening has to lift both — the overlay is empty decoration and keeps its own value.
function pcModalAria(m, c, value) {
    [m, c].forEach((el) => el && el.setAttribute('aria-hidden', value));
}

// `instant` is used for a restore: the dialog is painted already-open, so re-attaching it does not
// replay the entry animation a user would read as lag after a refresh.
function pcModalReveal(id, instant) {
    const { m, o, c } = pcModalParts(id);
    if (!m) {
        console.error('Modal element not found:', id);
        return false;
    }
    pcModalMount(o, c);
    // A reopen during the exit window has to drop the closing state, or the dialog is left holding the
    // lifted transform the exit rule owns.
    if (c) c.classList.remove('is-closing');

    if (instant) {
        [m, o, c].forEach((el) => el && el.classList.add('pc-modal-instant', 'open'));
        pcModalAria(m, c, 'false');
        document.body.classList.add('pc-modal-lock');
        window.setTimeout(() => {
            [m, o, c].forEach((el) => el && el.classList.remove('pc-modal-instant'));
        }, 60);
        return true;
    }

    // Force a style calculation/reflow so the initial offset above the centre is registered by the
    // browser, then open in this same task: the transition still runs, and a frame the browser never
    // hands out (background tab) cannot leave the dialog stuck closed.
    void m.offsetWidth;
    if (c) void c.offsetWidth;

    m.classList.add('open');
    if (o) o.classList.add('open');
    if (c) c.classList.add('open');
    pcModalAria(m, c, 'false');
    document.body.classList.add('pc-modal-lock');

    return true;
}

function openModal(id, data) {
    const m = document.getElementById(id);
    if (m) m.__pcReturnFocus = document.activeElement;
    if (!pcModalReveal(id, false)) return;
    pcModalRemember(id, data);
    if (m) {
        const target = m.querySelector('.pc-modal-close, [data-modal-close]') || m;
        try { target.focus({ preventScroll: true }); } catch (_) { target.focus(); }
    }
    if (window.PCShell) window.PCShell.sync();
}

function closeModal(id) {
    const m = document.getElementById(id);
    const o = document.getElementById(id + '-overlay');
    const c = document.getElementById(id + '-container');
    if (!m) return;

    const returnFocus = m.__pcReturnFocus;
    pcModalForget(id);

    m.classList.remove('open');
    if (o) o.classList.remove('open');
    if (c) c.classList.add('is-closing');
    if (window.PCShell) window.PCShell.sync();

    setTimeout(() => {
        if (c) {
            c.classList.remove('open');
            c.classList.remove('is-closing');
        }

        // Focus has to leave before the subtree is hidden, or the dialog keeps the caret in a branch
        // assistive tech has been told does not exist.
        if (m.contains(document.activeElement)) {
            if (returnFocus && returnFocus.isConnected) {
                try { returnFocus.focus({ preventScroll: true }); } catch (_) { document.activeElement.blur(); }
            } else {
                document.activeElement.blur();
            }
        }

        pcModalAria(m, c, 'true');
        if (!document.querySelector('.pc-modal.open')) {
            document.body.classList.remove('pc-modal-lock');
        }
        if (window.PCShell) window.PCShell.sync();
        if (!document.querySelector('.pc-modal.open, .pc-drawer.open')
            && returnFocus && returnFocus.isConnected) {
            try { returnFocus.focus({ preventScroll: true }); } catch (_) {}
        }
    }, PC_MODAL_EXIT_MS);
}

// The shell owns Escape once it is loaded; this keeps the dialog closable on pages that mount a modal
// without it, and only ever closes the topmost one so a modal above a drawer does not dismiss both.
document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || window.PCShell) return;
    const dialogs = document.querySelectorAll('.pc-drawer.open, .pc-modal.open');
    if (!dialogs.length) return;
    const top = dialogs[dialogs.length - 1];
    if (top.classList.contains('pc-modal')) closeModal(top.id);
});

document.addEventListener('click', function (e) {
    const closeBtn = e.target.closest('[data-modal-close], .pc-modal-close');
    if (closeBtn) {
        const modal = closeBtn.closest('.pc-modal');
        if (modal) {
            closeModal(modal.id);
        }
    }
});

document.addEventListener('click', function (e) {
    if (e.target.classList.contains('pc-modal-overlay') || e.target.classList.contains('pc-modal-container')) {
        const id = e.target.id.replace('-overlay', '').replace('-container', '');
        closeModal(id);
    }
});

// Re-opens every modal this page persisted. An owner that fills the modal asynchronously claims the
// restore through the event; an unclaimed modal with no server-rendered content is dropped rather
// than shown empty.
function pcModalRestorePersisted() {
    const store = pcModalStore();
    if (!store) return;
    document.querySelectorAll('.pc-modal').forEach((modal) => {
        if (!store.read(store.PAGE_PREFIX, PC_MODAL_OPEN_KEY(modal.id), false)) return;
        const data = store.read(store.PAGE_PREFIX, PC_MODAL_DATA_KEY(modal.id), null);
        const draft = store.read(store.PAGE_PREFIX, PC_MODAL_FORMS_KEY(modal.id), null);
        const fieldsRestored = window.PCFieldDraft ? window.PCFieldDraft.apply(modal, draft) : 0;
        const detail = { modalId: modal.id, data, fieldsRestored, claimed: false };
        document.dispatchEvent(new CustomEvent('pcModalRestore', { detail }));
        const content = modal.querySelector('.pc-modal-content');
        if (!detail.claimed && !(content && content.textContent.trim() !== '')) {
            pcModalForget(modal.id);
            return;
        }
        pcModalReveal(modal.id, true);
        pcModalRemember(modal.id, data);
    });
}

document.addEventListener('input', (event) => {
    const modal = event.target?.closest?.('.pc-modal.open');
    if (modal) pcModalSaveFields(modal.id);
}, true);

document.addEventListener('change', (event) => {
    const modal = event.target?.closest?.('.pc-modal.open');
    if (modal) pcModalSaveFields(modal.id);
}, true);

window.openModal = openModal;
window.closeModal = closeModal;
window.ModalStateManager = {
    isOpen: (id) => Boolean(pcModalStore()?.read(pcModalStore().PAGE_PREFIX, PC_MODAL_OPEN_KEY(id), false)),
    getData: (id, fallback = null) => pcModalStore()?.read(pcModalStore().PAGE_PREFIX, PC_MODAL_DATA_KEY(id), fallback) ?? fallback,
    // Owners that fill a dialog asynchronously move the record it was opened with, and any feedback
    // they want to survive a refresh, back in through here.
    setData(id, data) {
        pcModalStore()?.write(pcModalStore().PAGE_PREFIX, PC_MODAL_DATA_KEY(id), data);
    },
    forget: pcModalForget,
    restore: pcModalRestorePersisted
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.setTimeout(pcModalRestorePersisted, 0));
} else {
    window.setTimeout(pcModalRestorePersisted, 0);
}
