/**
 * Reusable, self-contained modal wrapper.
 * Usage:
 *   window.PCModal.open({ title: '...', body: '<p>...</p>', footer: '...' });
 *   window.PCModal.close();
 */
(function () {
    'use strict';

    var overlay = null;
    var titleEl = null;
    var bodyEl = null;
    var footerEl = null;
    var previouslyFocused = null;

    function ensure() {
        if (overlay) return overlay;

        overlay = document.createElement('div');
        overlay.className = 'pc-modal-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-hidden', 'true');

        var modal = document.createElement('div');
        modal.className = 'pc-modal';

        var header = document.createElement('div');
        header.className = 'pc-modal-header';

        titleEl = document.createElement('h2');
        titleEl.className = 'pc-modal-title';
        titleEl.textContent = '';

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'pc-modal-close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.innerHTML = '<i class="bi bi-x-lg"></i>';
        closeBtn.addEventListener('click', close);

        header.appendChild(titleEl);
        header.appendChild(closeBtn);

        bodyEl = document.createElement('div');
        bodyEl.className = 'pc-modal-body';

        footerEl = document.createElement('div');
        footerEl.className = 'pc-modal-footer';
        footerEl.style.display = 'none';

        modal.appendChild(header);
        modal.appendChild(bodyEl);
        modal.appendChild(footerEl);

        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) close();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && overlay && overlay.classList.contains('is-open')) {
                close();
            }
        });

        return overlay;
    }

    function open(options) {
        options = options || {};
        ensure();

        if (typeof options.title === 'string') {
            titleEl.textContent = options.title;
        } else {
            titleEl.textContent = '';
        }

        if (typeof options.body === 'string') {
            bodyEl.innerHTML = options.body;
        } else if (options.body instanceof Node) {
            bodyEl.innerHTML = '';
            bodyEl.appendChild(options.body);
        } else {
            bodyEl.innerHTML = '';
        }

        if (typeof options.footer === 'string' && options.footer.trim() !== '') {
            footerEl.style.display = 'flex';
            footerEl.innerHTML = options.footer;
        } else if (options.footer instanceof Node) {
            footerEl.style.display = 'flex';
            footerEl.innerHTML = '';
            footerEl.appendChild(options.footer);
        } else {
            footerEl.style.display = 'none';
            footerEl.innerHTML = '';
        }

        overlay.setAttribute('aria-hidden', 'false');
        overlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';

        previouslyFocused = document.activeElement;
        try {
            var closeBtn = overlay.querySelector('.pc-modal-close');
            if (closeBtn) closeBtn.focus();
        } catch (e) { }

        if (typeof options.onOpen === 'function') {
            try { options.onOpen(overlay); } catch (e) { }
        }

        return overlay;
    }

    function close() {
        if (!overlay) return;
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';

        if (typeof close.cleanup === 'function') {
            try { close.cleanup(); } catch (e) { }
        }

        if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
            try { previouslyFocused.focus(); } catch (e) { }
        }
    }

    window.PCModal = {
        ensure: ensure,
        open: open,
        close: close
    };
})();
