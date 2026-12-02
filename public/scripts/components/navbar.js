
document.addEventListener('DOMContentLoaded', function () {
    const mobileToggle  = document.getElementById('mobileNavToggle');
    const mobileDrawer  = document.getElementById('mobileNavDrawer');
    const mobileOverlay = document.getElementById('mobileNavOverlay');

    function toggleMobileMenu(open) {
        const isOpen = open !== undefined ? open : !mobileDrawer.classList.contains('is-active');
        if (isOpen) {
            mobileToggle.classList.add('is-active');
            mobileToggle.setAttribute('aria-expanded', 'true');
            mobileDrawer.classList.add('is-active');
            mobileDrawer.setAttribute('aria-hidden', 'false');
            mobileOverlay.classList.add('is-active');
            document.body.style.overflow = 'hidden';
        } else {
            mobileToggle.classList.remove('is-active');
            mobileToggle.setAttribute('aria-expanded', 'false');
            mobileDrawer.classList.remove('is-active');
            mobileDrawer.setAttribute('aria-hidden', 'true');
            mobileOverlay.classList.remove('is-active');
            document.body.style.overflow = '';
        }
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            toggleMobileMenu();
        });
    }

    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', function () {
            toggleMobileMenu(false);
        });
    }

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
        if (hash === '#' || hash === '') {
            if (rawHref === '#' || rawHref.endsWith('/#')) {
                link.addEventListener('click', function (e) {
                    const path = window.location.pathname.replace(/\/+$/, '');
                    const appBase = ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.baseUrl) || '').replace(/\/+$/, '');
                    if (path.endsWith('/welcome') || path === '' || path.toLowerCase() === appBase.toLowerCase()) {
                        e.preventDefault();
                        toggleMobileMenu(false);
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                });
            }
            return;
        }

        link.addEventListener('click', function (e) {
            let targetEl = null;
            try { targetEl = document.querySelector(hash); } catch (err) {}

            if (targetEl) {
                e.preventDefault();
                toggleMobileMenu(false);
                const navbar     = document.querySelector('.main-navbar');
                const navHeight  = navbar ? navbar.offsetHeight : 68;
                const targetPos  = targetEl.getBoundingClientRect().top + window.pageYOffset - navHeight;
                window.scrollTo({ top: Math.max(0, targetPos), behavior: 'smooth' });
                if (history.pushState) history.pushState(null, '', hash);
            } else {
                toggleMobileMenu(false);
            }
        });
    });

    if (window.location.hash) {
        setTimeout(function () {
            try {
                const targetEl = document.querySelector(window.location.hash);
                if (targetEl) {
                    const navbar    = document.querySelector('.main-navbar');
                    const navHeight = navbar ? navbar.offsetHeight : 68;
                    window.scrollTo({
                        top: Math.max(0, targetEl.getBoundingClientRect().top + window.pageYOffset - navHeight),
                        behavior: 'smooth'
                    });
                }
            } catch (e) {}
        }, 150);
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 1024 && mobileDrawer && mobileDrawer.classList.contains('is-active')) {
            toggleMobileMenu(false);
        }
    });
});
