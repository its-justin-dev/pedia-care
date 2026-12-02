
// Inline body.style writes from the sidebar/mobile-nav overlays used to clear the drawer lock, which
// let the page behind an open drawer scroll again. Locks are now counted per source.
const PC_LOCK_SOURCES = [];

function pcLock(name) {
    if (PC_LOCK_SOURCES.indexOf(name) === -1) PC_LOCK_SOURCES.push(name);
    pcSyncLocks();
}

function pcUnlock(name) {
    const i = PC_LOCK_SOURCES.indexOf(name);
    if (i !== -1) PC_LOCK_SOURCES.splice(i, 1);
    pcSyncLocks();
}

// Dozens of feature scripts add and remove the lock classes by hand, and several of them clear the
// class while another dialog is still open. Deriving the lock from what is actually open keeps the
// page behind a dialog still without touching every call site.
let pcSyncingLock = false;

function pcSyncLocks() {
    if (pcSyncingLock) return;
    pcSyncingLock = true;
    const body = document.body;
    body.classList.toggle('pc-drawer-lock', !!document.querySelector('.pc-drawer.open'));
    body.classList.toggle('pc-modal-lock', !!document.querySelector('.pc-modal.open'));
    body.classList.toggle('pc-shell-lock', PC_LOCK_SOURCES.length > 0);
    pcSyncingLock = false;
}

function pcWatchLocks() {
    if (!document.body || typeof MutationObserver === 'undefined') return;
    new MutationObserver(pcSyncLocks).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    const openDialogs = document.querySelectorAll('.pc-drawer.open, .pc-modal.open');
    if (openDialogs.length) pcSyncLocks();
}

const PC_FOCUSABLE = [
    'a[href]', 'button:not([disabled])', 'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])', 'textarea:not([disabled])', '[tabindex]:not([tabindex="-1"])',
    'summary', '[contenteditable="true"]'
].join(',');

// Vendor widgets (Tom Select, Tabulator, SweetAlert2) attach their popups to document.body, so a
// trapped Tab must not steal focus back while one of those owns it.
const PC_PORTAL = '.tom-select-container, [class^="tml-"], .tabulator-popup, .tabulator-edit-list,'
    + ' .selectize-dropdown, .swal2-container, .flatpickr-calendar, .ui-datepicker';

function pcTrapKeydown(event, root) {
    if (event.key !== 'Tab' || !root) return;
    const active = document.activeElement;
    if (active && active.closest) {
        if (active.closest(PC_PORTAL)) return;
        // A dialog hands its keyboard over only to one stacked above it. The trap root is the panel,
        // which always sits inside its own .pc-modal-container, so ownership has to be compared
        // container-to-container; matching it against the panel made every top-level modal look
        // like a stacked dialog and skipped the trap entirely.
        const owner = root.closest('.pc-modal-container') || root;
        const stacked = active.closest('.pc-modal-container');
        if (stacked && stacked !== owner) return;
    }
    const nodes = Array.from(root.querySelectorAll(PC_FOCUSABLE)).filter((el) => {
        if (el.offsetWidth < 1 && el.offsetHeight < 1) return false;
        return !el.closest('[hidden]');
    });
    if (!nodes.length) return;
    const first = nodes[0];
    const last = nodes[nodes.length - 1];
    if (!root.contains(active)) { event.preventDefault(); first.focus(); return; }
    if (event.shiftKey && (active === first || active === root)) { event.preventDefault(); last.focus(); return; }
    if (!event.shiftKey && (active === last || active === root)) { event.preventDefault(); first.focus(); }
}

function pcDialogDepth() {
    return document.querySelectorAll('.pc-drawer.open, .pc-modal.open').length;
}

function openDrawer(id, data) {
    const d = document.getElementById(id);
    if (!d) {
        console.error('Drawer element not found:', id);
        return;
    }
    if (!d.hasAttribute('tabindex')) d.setAttribute('tabindex', '-1');
    d.__pcReturnFocus = document.activeElement;
    if (d.dataset.persistOnRefresh === 'true' && window.DrawerStateManager) {
        window.DrawerStateManager.open(id, data);
    } else {
        const o = document.getElementById(id + '-overlay');
        d.classList.add('open');
        if (o) o.classList.add('open');
        d.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pc-drawer-lock');
    }
    if (pcDialogDepth() === 1) {
        const target = d.querySelector('[data-drawer-close], .pc-drawer-close') || d;
        try { target.focus({ preventScroll: true }); } catch (_) { target.focus(); }
    }
    pcSyncLocks();
}

function closeDrawer(id) {
    const d = document.getElementById(id);
    if (!d) return;
    const wasOpen = d.classList.contains('open');
    const returnFocus = d.__pcReturnFocus;
    if (d.dataset.persistOnRefresh === 'true' && window.DrawerStateManager) {
        window.DrawerStateManager.close(id);
    } else {
        const o = document.getElementById(id + '-overlay');
        d.classList.remove('open');
        if (o) o.classList.remove('open');
        d.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.pc-drawer.open')) {
            document.body.classList.remove('pc-drawer-lock');
        }
    }
    if (wasOpen && !document.querySelector('.pc-drawer.open, .pc-modal.open')) {
        d.removeAttribute('tabindex');
        if (returnFocus && returnFocus.isConnected) {
            try { returnFocus.focus({ preventScroll: true }); } catch (_) {}
        }
    }
    d.__pcReturnFocus = null;
    pcSyncLocks();
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const open = document.querySelectorAll('.pc-drawer.open, .pc-modal.open');
        if (!open.length) return;
        // The topmost dialog owns Escape so a modal above a drawer closes first.
        const target = open[open.length - 1];
        if (target.classList.contains('pc-modal')) {
            if (typeof window.closeModal === 'function') window.closeModal(target.id);
            return;
        }
        closeDrawer(target.id);
        return;
    }

    if (e.key !== 'Tab') return;
    const dialogs = document.querySelectorAll('.pc-drawer.open, .pc-modal-container.open .pc-modal');
    if (!dialogs.length) return;
    pcTrapKeydown(e, dialogs[dialogs.length - 1]);
});

document.addEventListener('click', function (e) {
    const closeBtn = e.target.closest('.pc-drawer-close');
    if (closeBtn) {
        const drawer = closeBtn.closest('.pc-drawer');
        if (drawer) {
            closeDrawer(drawer.id);
        }
    }
});

document.addEventListener('click', function (e) {
    if (e.target.classList.contains('pc-drawer-overlay')) {
        const drawerId = e.target.id.replace('-overlay', '');
        closeDrawer(drawerId);
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const sidebar   = document.getElementById('sidebar');
    const overlay   = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('sidebarMobileToggle');
    const closeBtn  = document.getElementById('sidebarCloseBtn');

    if (!sidebar) return;

    function openSidebar() {
        sidebar.classList.add('open');
        if (overlay) overlay.classList.add('show');
        pcLock('sidebar');
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', 'true');
            toggleBtn.innerHTML = '<i class="bi bi-x-lg"></i>';
        }
    }

    function closeSidebar() {
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
        pcUnlock('sidebar');
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', 'false');
            toggleBtn.innerHTML = '<i class="bi bi-list"></i>';
        }
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
        });
    }

    if (closeBtn)  closeBtn.addEventListener('click', closeSidebar);
    if (overlay)   overlay.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) closeSidebar();
    });

    document.querySelectorAll('.sidebar-nav a, .sidebar-bottom a, .sidebar-user-links a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 1024) closeSidebar();
        });
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 1024 && sidebar.classList.contains('open')) closeSidebar();
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const mobileToggle  = document.getElementById('mobileNavToggle');
    const mobileDrawer  = document.getElementById('mobileNavDrawer');
    const mobileOverlay = document.getElementById('mobileNavOverlay');

    if (!mobileToggle) return;

    function toggleMobileMenu(open) {
        const isOpen = open !== undefined ? open : !mobileDrawer.classList.contains('is-active');
        if (isOpen) {
            mobileToggle.classList.add('is-active');
            mobileToggle.setAttribute('aria-expanded', 'true');
            mobileDrawer.classList.add('is-active');
            mobileDrawer.setAttribute('aria-hidden', 'false');
            mobileOverlay.classList.add('is-active');
            pcLock('mobileNav');
        } else {
            mobileToggle.classList.remove('is-active');
            mobileToggle.setAttribute('aria-expanded', 'false');
            mobileDrawer.classList.remove('is-active');
            mobileDrawer.setAttribute('aria-hidden', 'true');
            mobileOverlay.classList.remove('is-active');
            pcUnlock('mobileNav');
        }
    }

    mobileToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        toggleMobileMenu();
    });

    if (mobileOverlay) mobileOverlay.addEventListener('click', function () { toggleMobileMenu(false); });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && mobileDrawer && mobileDrawer.classList.contains('is-active')) {
            toggleMobileMenu(false);
        }
    });

    document.querySelectorAll('a').forEach(function (link) {
        const rawHref = link.getAttribute('href');
        if (!rawHref) return;

        if (link.closest('#mobileNavDrawer') && !rawHref.includes('#')) {
            link.addEventListener('click', function () { toggleMobileMenu(false); });
            return;
        }

        const hashIdx = rawHref.indexOf('#');
        if (hashIdx === -1) return;
        const hash = rawHref.substring(hashIdx);
        if (!hash || hash === '#') return;

        link.addEventListener('click', function (e) {
            let targetEl = null;
            try { targetEl = document.querySelector(hash); } catch (_) {}
            if (targetEl) {
                e.preventDefault();
                toggleMobileMenu(false);
                const navbar   = document.querySelector('.main-navbar');
                const offset   = navbar ? navbar.offsetHeight : 68;
                window.scrollTo({ top: Math.max(0, targetEl.getBoundingClientRect().top + window.pageYOffset - offset), behavior: 'smooth' });
                if (history.pushState) history.pushState(null, '', hash);
            } else {
                toggleMobileMenu(false);
            }
        });
    });

    (function () {
        const feedbackSelector = [
            '.usr-alert-error',
            '.usr-alert-danger',
            '.usr-alert-success',
            '.sq-alert-danger',
            '.sq-alert-success',
            '.alert-box.alert-error',
            '.alert-box.alert-success',
            '.profile-alert-error',
            '.pediatrician-appointment-alert',
            '.pediatrician-dashboard-alert',
            '.backend-feedback-error',
            '.backend-feedback-warning',
            '.pat-current-queue-error',
            '.pat-queue-board-error'
        ].join(',');
        const scriptElement = document.currentScript;
        const scriptDirectory = scriptElement && scriptElement.src
            ? new URL('.', scriptElement.src)
            : new URL('/public/scripts/', window.location.origin);
        const queue = Array.isArray(window.PCBackendFeedbackQueue)
            ? window.PCBackendFeedbackQueue
            : [];
        window.PCBackendFeedbackQueue = queue;
        let isFlushing = false;
        let isReady = false;

        function enqueueFeedback(type, message) {
            const normalizedType = ['success', 'warning', 'error'].indexOf(type) >= 0 ? type : 'error';
            const normalizedMessage = String(message || '').replace(/\s+/g, ' ').trim();
            if (!normalizedMessage) return;

            if (!isReady && queue.some(function (notification) {
                return notification.type === normalizedType && notification.message === normalizedMessage;
            })) {
                return;
            }

            queue.push({ type: normalizedType, message: normalizedMessage });
            if (isReady) flushQueue();
        }

        window.PCBackendFeedback = { notify: enqueueFeedback };

        function loadScript(src) {
            return new Promise(function (resolve, reject) {
                const script = document.createElement('script');
                script.src = src;
                script.async = true;
                script.onload = resolve;
                script.onerror = function () {
                    reject(new Error('Failed to load notification script: ' + src));
                };
                document.head.appendChild(script);
            });
        }

        function ensureStylesheet() {
            if (document.querySelector('link[href*="sweetalert2.min.css"]')) {
                return Promise.resolve();
            }

            return new Promise(function (resolve) {
                const stylesheet = document.createElement('link');
                let timeoutId = window.setTimeout(function () {
                    console.warn('SweetAlert2 stylesheet did not finish loading in time.');
                    resolve();
                }, 2000);
                stylesheet.rel = 'stylesheet';
                stylesheet.href = new URL('../styles/sweetalert2.min.css?v=11', scriptDirectory).href;
                stylesheet.onload = function () {
                    window.clearTimeout(timeoutId);
                    resolve();
                };
                stylesheet.onerror = function () {
                    window.clearTimeout(timeoutId);
                    console.error('Failed to load the SweetAlert2 stylesheet.');
                    resolve();
                };
                document.head.appendChild(stylesheet);
            });
        }

        async function ensureToastHelper() {
            const stylesheetPromise = ensureStylesheet();
            if (!window.Swal || typeof window.Swal.fire !== 'function') {
                await loadScript(new URL('sweetalert2.all.min.js?v=11', scriptDirectory).href);
            }
            if (!window.Alert || typeof window.Alert.toastError !== 'function') {
                await loadScript(new URL('alert.js?v=20261010-backend-toasts1', scriptDirectory).href);
            }
            await stylesheetPromise;
        }

        async function flushQueue() {
            if (isFlushing || queue.length === 0) return;
            isFlushing = true;
            let activeNotification = null;

            try {
                await ensureToastHelper();
                while (queue.length > 0) {
                    activeNotification = queue.shift();
                    const options = {
                        position: 'top-end',
                        timer: 4000,
                        showConfirmButton: false,
                        timerProgressBar: true
                    };
                    const method = activeNotification.type === 'success'
                        ? 'toastSuccess'
                        : activeNotification.type === 'warning'
                            ? 'toastWarning'
                            : 'toastError';
                    await window.Alert[method](activeNotification.message, options);
                    activeNotification = null;
                }
            } catch (error) {
                console.error('Backend feedback could not be displayed as a toast.', error);
                if (activeNotification) {
                    window.alert(activeNotification.message);
                }
                while (queue.length > 0) {
                    const notification = queue.shift();
                    window.alert(notification.message);
                }
            } finally {
                isFlushing = false;
                if (queue.length > 0) flushQueue();
            }
        }

        function collectFeedback(root, seenMessages, includeDescendants) {
            const nodes = [];
            includeDescendants = includeDescendants !== false;
            if (root.nodeType === Node.ELEMENT_NODE && root.matches(feedbackSelector)) {
                nodes.push(root);
            }
            if (includeDescendants && root.querySelectorAll) {
                nodes.push.apply(nodes, root.querySelectorAll(feedbackSelector));
            }

            nodes.forEach(function (node) {
                if (!node.isConnected) return;
                if (node.getClientRects().length === 0) return;
                const message = (node.textContent || '').replace(/\s+/g, ' ').trim();
                if (!message) return;

                const isWarning = node.matches(
                    '.backend-feedback-warning, .pediatrician-appointment-alert[role="status"], .pediatrician-dashboard-alert[role="status"]'
                );
                const type = node.matches('.usr-alert-success, .sq-alert-success, .alert-box.alert-success')
                    ? 'success'
                    : isWarning
                        ? 'warning'
                        : 'error';
                const key = type + ':' + message;
                node.remove();

                if (seenMessages.has(key)) return;
                seenMessages.add(key);
                queue.push({ type: type, message: message });
            });

            if (queue.length > 0) flushQueue();
        }

        function startFeedbackObserver() {
            isReady = true;
            collectFeedback(document.body, new Set());

            const observer = new MutationObserver(function (records) {
                const seenMessages = new Set();
                records.forEach(function (record) {
                    if (record.type === 'attributes') {
                        collectFeedback(record.target, seenMessages, false);
                        return;
                    }
                    if (record.target.nodeType === Node.ELEMENT_NODE && record.target.matches(feedbackSelector)) {
                        collectFeedback(record.target, seenMessages, false);
                    }
                    record.addedNodes.forEach(function (node) {
                        if (node.nodeType === Node.ELEMENT_NODE) {
                            collectFeedback(node, seenMessages);
                        }
                    });
                });
            });
            observer.observe(document.body, {
                attributes: true,
                attributeFilter: ['class'],
                childList: true,
                subtree: true
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startFeedbackObserver, { once: true });
        } else {
            startFeedbackObserver();
        }
    })();

    if (window.location.hash) {
        setTimeout(function () {
            try {
                const el = document.querySelector(window.location.hash);
                if (el) {
                    const navbar = document.querySelector('.main-navbar');
                    const offset = navbar ? navbar.offsetHeight : 68;
                    window.scrollTo({ top: Math.max(0, el.getBoundingClientRect().top + window.pageYOffset - offset), behavior: 'smooth' });
                }
            } catch (_) {}
        }, 150);
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 1024 && mobileDrawer && mobileDrawer.classList.contains('is-active')) {
            toggleMobileMenu(false);
        }
    });
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', pcWatchLocks);
} else {
    pcWatchLocks();
}

window.PCShell = {
    lock: pcLock,
    unlock: pcUnlock,
    sync: pcSyncLocks,
    trap: pcTrapKeydown,
    focusable: PC_FOCUSABLE
};
