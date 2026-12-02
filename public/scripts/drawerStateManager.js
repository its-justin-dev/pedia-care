// Drawer state: which drawer is open, which record it holds, its unsaved draft and its
// inner UI position. Everything is sessionStorage-backed and scoped to the signed-in identity.
const DrawerStateManager = (() => {
    const store = window.PCStateStore;
    const KIND = { open: 'open', data: 'data', forms: 'forms', ui: 'ui' };
    const pathOf = (drawerId, kind) => `${drawerId}_${kind}`;
    const initializedDrawers = new WeakSet();
    const scrollTimers = new Map();

    function setVisible(drawerId, isOpen) {
        const drawer = document.getElementById(drawerId);
        if (!drawer) return false;
        const overlay = document.getElementById(`${drawerId}-overlay`);
        drawer.classList.toggle('open', isOpen);
        overlay?.classList.toggle('open', isOpen);
        drawer.setAttribute('aria-hidden', String(!isOpen));
        overlay?.setAttribute('aria-hidden', String(!isOpen));
        if (isOpen) {
            document.body.classList.add('pc-drawer-lock');
        } else if (!document.querySelector('.pc-drawer.open')) {
            document.body.classList.remove('pc-drawer-lock');
        }
        return true;
    }

    // A page can still open and close drawers when the storage layer is unavailable.
    if (!store || !store.isSupported) {
        return {
            isVisible: (drawerId) => document.getElementById(drawerId)?.classList.contains('open') || false,
            open: (drawerId) => setVisible(drawerId, true),
            close: (drawerId) => setVisible(drawerId, false),
            isOpen: () => false,
            setOpen: () => {},
            setData: () => {},
            getData: (drawerId, fallback = null) => fallback,
            getUi: (drawerId, fallback = null) => fallback,
            setUi: () => {},
            saveFormState: () => {},
            restoreFormState: () => {},
            clear: (drawerId) => setVisible(drawerId, false),
            completeSubmit: (drawerId) => setVisible(drawerId, false),
            initialize: () => false,
            onOpen: (drawerId) => setVisible(drawerId, true),
            onClose: (drawerId) => setVisible(drawerId, false)
        };
    }

    const read = (drawerId, kind, fallback = null) => store.read(store.DRAWER_PREFIX, pathOf(drawerId, kind), fallback);
    const write = (drawerId, kind, value) => store.write(store.DRAWER_PREFIX, pathOf(drawerId, kind), value);
    const drop = (drawerId, kind) => store.remove(store.DRAWER_PREFIX, pathOf(drawerId, kind));

    // Field reading itself belongs to PCFieldDraft so a modal keeps its draft the same way.
    function saveFormState(drawerId) {
        const drawer = document.getElementById(drawerId);
        if (!drawer) return;
        write(drawerId, KIND.forms, window.PCFieldDraft.collect(drawer));
    }

    function restoreFormState(drawerId) {
        const drawer = document.getElementById(drawerId);
        if (!drawer) return;
        const restored = window.PCFieldDraft.apply(drawer, read(drawerId, KIND.forms, {}));

        // A vendor table paints its own cells, so writing the hidden fields it mirrors into leaves
        // the panel showing whatever the server sent. Owners re-read their rows from this event.
        if (restored > 0) {
            document.dispatchEvent(new CustomEvent('pcDrawerFieldsRestored', { detail: { drawerId } }));
        }
    }

    function setScroll(drawerId) {
        const drawer = document.getElementById(drawerId);
        if (!drawer) return;
        const ui = read(drawerId, KIND.ui, {}) || {};
        write(drawerId, KIND.ui, { ...ui, scrollTop: drawer.scrollTop });
    }

    // Identifies the record a drawer is showing so switching records drops the old draft.
    function contextKey(data) {
        if (data === null || data === undefined) return 'none';
        if (typeof data !== 'object') return String(data).slice(0, 200);
        const pick = (keys) => {
            for (const key of keys) {
                const value = key.split('.').reduce((node, part) => (node && node[part] !== undefined ? node[part] : undefined), data);
                if (value !== undefined && value !== null && value !== '') return `${key}:${value}`;
            }
            return '';
        };
        const identity = pick([
            'invoiceData.invoice_id', 'invoice_id', 'invoiceId',
            'appointmentData.appointment_id', 'appointment_id', 'appointmentId',
            'slot_id', 'slotId', 'calendar_id',
            'patientData.patient_id', 'patient_id', 'patientId',
            'user_id', 'userId'
        ]);
        if (identity) return `${identity}/${String(data.mode || data.action || '')}`;
        try {
            return JSON.stringify(data).slice(0, 500);
        } catch (e) {
            return 'unknown';
        }
    }

    function setData(drawerId, data) {
        if (contextKey(read(drawerId, KIND.data)) !== contextKey(data)) {
            drop(drawerId, KIND.forms);
            drop(drawerId, KIND.ui);
        }
        write(drawerId, KIND.data, data);
    }

    function setUi(drawerId, patch) {
        write(drawerId, KIND.ui, { ...(read(drawerId, KIND.ui, {}) || {}), ...patch });
    }

    function open(drawerId, data) {
        if (data !== undefined) setData(drawerId, data);
        write(drawerId, KIND.open, true);
        if (!setVisible(drawerId, true)) return false;
        const drawer = document.getElementById(drawerId);
        const ui = read(drawerId, KIND.ui, {}) || {};
        if (Number(ui.scrollTop || 0) > 0 && drawer) drawer.scrollTop = Number(ui.scrollTop);
        return true;
    }

    // Closing is only ever a user action, and it discards the draft it held.
    function close(drawerId) {
        const drawer = document.getElementById(drawerId);
        if (drawer && drawer.classList.contains('open')) setScroll(drawerId);
        drop(drawerId, KIND.forms);
        drop(drawerId, KIND.ui);
        drop(drawerId, KIND.data);
        write(drawerId, KIND.open, false);
        setVisible(drawerId, false);
        return true;
    }

    function clear(drawerId) {
        drop(drawerId, KIND.open);
        drop(drawerId, KIND.data);
        drop(drawerId, KIND.forms);
        drop(drawerId, KIND.ui);
        setVisible(drawerId, false);
    }

    const api = {
        isVisible: (drawerId) => document.getElementById(drawerId)?.classList.contains('open') || false,

        isOpen(drawerId) {
            return read(drawerId, KIND.open, false) === true;
        },

        setOpen(drawerId, isOpen) {
            write(drawerId, KIND.open, Boolean(isOpen));
        },

        setData,
        getData: (drawerId, fallback = null) => read(drawerId, KIND.data, fallback),

        setUi,
        getUi: (drawerId, fallback = null) => read(drawerId, KIND.ui, fallback),

        saveFormState,
        restoreFormState,

        setVisible,
        open,
        close,
        clear,

        completeSubmit(drawerId) {
            clear(drawerId);
        },

        // Restores a drawer that was open before a refresh. Returns true when it is open.
        initialize(drawerId) {
            const drawer = document.getElementById(drawerId);
            if (!drawer) return false;

            if (!initializedDrawers.has(drawer)) {
                initializedDrawers.add(drawer);
                if (this.isOpen(drawerId)) restoreFormState(drawerId);
            }

            if (!this.isOpen(drawerId)) return false;
            open(drawerId);
            return true;
        },

        onClose(drawerId) {
            close(drawerId);
        },

        onOpen(drawerId, data) {
            open(drawerId, data);
        }
    };

    document.addEventListener('input', (event) => {
        const drawer = event.target.closest?.('.pc-drawer[data-persist-on-refresh="true"]');
        if (drawer) saveFormState(drawer.id);
    }, true);

    document.addEventListener('change', (event) => {
        const drawer = event.target.closest?.('.pc-drawer[data-persist-on-refresh="true"]');
        if (drawer) saveFormState(drawer.id);
    }, true);

    // A vendor table writes into its hidden mirror without firing an event, so the listeners above
    // cannot see every edit. Snapshotting the open drawers as the page goes away captures what is
    // actually on screen when the user refreshes.
    function flushOpenDrawers() {
        document.querySelectorAll('.pc-drawer.open[data-persist-on-refresh="true"]').forEach((drawer) => {
            saveFormState(drawer.id);
            setScroll(drawer.id);
        });
    }

    window.addEventListener('pagehide', flushOpenDrawers);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') flushOpenDrawers();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        const drawer = form.closest?.('.pc-drawer[data-persist-on-refresh="true"]');
        if (!drawer) return;
        saveFormState(drawer.id);
        // A form that leaves this page cannot leave an open-drawer flag behind for it.
        if (staysOnPage(form)) api.setOpen(drawer.id, true);
    }, true);

    function staysOnPage(form) {
        if (form.target && form.target !== '' && form.target !== '_self') return false;
        const action = form.getAttribute('action');
        if (action === null || action === '') return true;
        try {
            return new URL(action, window.location.href).pathname === window.location.pathname;
        } catch (e) {
            return false;
        }
    }

    document.addEventListener('scroll', (event) => {
        const drawer = event.target?.closest?.('.pc-drawer[data-persist-on-refresh="true"]');
        if (!drawer || scrollTimers.has(drawer.id)) return;
        scrollTimers.set(drawer.id, window.setTimeout(() => {
            scrollTimers.delete(drawer.id);
            setScroll(drawer.id);
        }, 300));
    }, { capture: true, passive: true });

    document.addEventListener('DOMContentLoaded', () => {
        window.setTimeout(() => {
            document.querySelectorAll('.pc-drawer[data-persist-on-refresh="true"]').forEach((drawer) => {
                api.initialize(drawer.id);
            });
        }, 0);
    });

    window.DrawerStateManager = api;
    return api;
})();
