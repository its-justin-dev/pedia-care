// Low-level sessionStorage layer shared by page state and drawers.
// Keys are scoped to the signed-in identity and expire, so a shared browser tab cannot
// inherit another user's drafts.
const PCStateStore = (() => {
    const PAGE_PREFIX = 'pc_state_';
    const DRAWER_PREFIX = 'pc_drawer_';
    const SEPARATOR = '__';
    const TTL_MS = 6 * 60 * 60 * 1000;

    const isSupported = (() => {
        try {
            const probe = '__pc_state_probe__';
            window.sessionStorage.setItem(probe, probe);
            window.sessionStorage.removeItem(probe);
            return true;
        } catch (e) {
            return false;
        }
    })();

    // Set by the inline script in components/navbar.php and components/sidebar.php.
    const rawScope = typeof window.PC_SESSION_SCOPE === 'string' ? window.PC_SESSION_SCOPE : '';
    const scope = rawScope.toLowerCase().replace(/[^a-z0-9]/g, '') || 'anon';

    const keyOf = (prefix, path) => `${prefix}${scope}${SEPARATOR}${path}`;
    const ownedPrefix = (prefix) => `${prefix}${scope}${SEPARATOR}`;

    function eachKey(visitor) {
        for (let i = 0; i < window.sessionStorage.length; i++) {
            const key = window.sessionStorage.key(i);
            if (key) visitor(key);
        }
    }

    function write(prefix, path, value) {
        if (!isSupported) return false;
        try {
            window.sessionStorage.setItem(keyOf(prefix, path), JSON.stringify({ v: value, t: Date.now() }));
            return true;
        } catch (e) {
            console.warn('PCStateStore: Failed to save ' + path, e);
            return false;
        }
    }

    function read(prefix, path, fallback = null) {
        if (!isSupported) return fallback;
        const key = keyOf(prefix, path);
        let raw;
        try {
            raw = window.sessionStorage.getItem(key);
        } catch (e) {
            return fallback;
        }
        if (raw === null) return fallback;
        try {
            const parsed = JSON.parse(raw);
            const isEnvelope = parsed && typeof parsed === 'object' && !Array.isArray(parsed) && 't' in parsed && 'v' in parsed;
            const entry = isEnvelope ? parsed : { v: parsed, t: Date.now() };
            if (Date.now() - Number(entry.t || 0) > TTL_MS) {
                window.sessionStorage.removeItem(key);
                return fallback;
            }
            return entry.v;
        } catch (e) {
            window.sessionStorage.removeItem(key);
            return fallback;
        }
    }

    function remove(prefix, path) {
        if (!isSupported) return;
        try {
            window.sessionStorage.removeItem(keyOf(prefix, path));
        } catch (e) {}
    }

    function paths(prefix) {
        if (!isSupported) return [];
        const owned = ownedPrefix(prefix);
        const found = [];
        eachKey((key) => {
            if (key.startsWith(owned)) found.push(key.slice(owned.length));
        });
        return found;
    }

    // Removes keys from an earlier key format or from a different signed-in identity.
    function purgeForeign() {
        if (!isSupported) return;
        const stale = [];
        eachKey((key) => {
            if (!key.startsWith(PAGE_PREFIX) && !key.startsWith(DRAWER_PREFIX)) return;
            const prefix = key.startsWith(PAGE_PREFIX) ? PAGE_PREFIX : DRAWER_PREFIX;
            if (!key.startsWith(ownedPrefix(prefix))) stale.push(key);
        });
        stale.forEach((key) => {
            try {
                window.sessionStorage.removeItem(key);
            } catch (e) {}
        });
    }
    purgeForeign();

    return {
        isSupported,
        scope,
        PAGE_PREFIX,
        DRAWER_PREFIX,
        keyOf,
        read,
        write,
        remove,
        paths,

        clearAll() {
            if (!isSupported) return;
            const targets = [];
            eachKey((key) => {
                if (/^pc_(state|drawer|rxdraft|immdraft)/.test(key)) targets.push(key);
            });
            targets.forEach((key) => {
                try {
                    window.sessionStorage.removeItem(key);
                } catch (e) {}
            });
        }
    };
})();

window.PCStateStore = PCStateStore;

const PageStateManager = (() => {
    const store = window.PCStateStore;
    const boundInputs = new WeakSet();
    const SCROLL_NAMESPACE = 'scroll';

    const api = {
        set(namespace, key, value) {
            store.write(store.PAGE_PREFIX, `${namespace}_${key}`, value);
        },

        get(namespace, key, fallback = null) {
            return store.read(store.PAGE_PREFIX, `${namespace}_${key}`, fallback);
        },

        remove(namespace, key) {
            store.remove(store.PAGE_PREFIX, `${namespace}_${key}`);
        },

        clearNamespace(namespace) {
            store.paths(store.PAGE_PREFIX)
                .filter((path) => path === namespace || path.startsWith(`${namespace}_`))
                .forEach((path) => store.remove(store.PAGE_PREFIX, path));
        },

        bindInput(namespace, inputId) {
            const el = document.getElementById(inputId);
            if (!el || boundInputs.has(el)) return;
            boundInputs.add(el);

            const saved = api.get(namespace, inputId, null);
            if (typeof saved === 'string' && saved !== '' && el.value === '') {
                el.value = saved;
            }

            const handler = () => api.set(namespace, inputId, el.value);
            el.addEventListener('input', handler);
            el.addEventListener('change', handler);
        },

        clearAll() {
            store.clearAll();
        }
    };

    function restoreScroll() {
        if (!store.isSupported || window.location.hash) return;
        const saved = api.get(SCROLL_NAMESPACE, window.location.pathname, null);
        if (!saved || Math.abs(window.scrollY - Number(saved.y || 0)) < 4) return;
        if (document.body.classList.contains('pc-drawer-lock')) return;
        window.scrollTo({ left: Number(saved.x || 0), top: Number(saved.y || 0), behavior: 'instant' });
    }

    function startScrollTracking() {
        if (!store.isSupported) return;
        let timer = null;
        const remember = () => {
            // A locked body reports 0 while a drawer is open; keep the position behind it.
            if (document.body.classList.contains('pc-drawer-lock')) return;
            api.set(SCROLL_NAMESPACE, window.location.pathname, { x: window.scrollX, y: window.scrollY });
        };
        window.addEventListener('scroll', () => {
            clearTimeout(timer);
            timer = setTimeout(remember, 250);
        }, { passive: true });
        window.addEventListener('pagehide', remember);

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', restoreScroll, { once: true });
        } else {
            restoreScroll();
        }
        window.setTimeout(restoreScroll, 300);
    }

    startScrollTracking();

    return api;
})();

window.PageStateManager = PageStateManager;
