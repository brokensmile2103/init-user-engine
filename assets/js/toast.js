/**
 * Init User Engine – Toast (1.8.0)
 *
 * InitUserEngineToast.show(message, type, durationOrOptions)
 *   message  HTML string (escape user text before passing it)
 *   type     'success' | 'error' | 'warning' | 'info' ('danger' = 'error')
 *   options  { duration, title, action: { label, onClick }, dismissible }
 * Returns { el, close() }.
 *
 * Shortcuts: success(), error(), warning(), info(), dismissAll().
 */
(function (window, document) {
    'use strict';

    if (window.InitUserEngineToast && window.InitUserEngineToast.__iue180) return;

    const cfg = window.InitUserEngineToastConfig || {};
    const i18n = cfg.i18n || {};
    const TYPES = ['success', 'error', 'warning', 'info'];
    const POSITIONS = ['bottom-left', 'bottom-center', 'bottom-right', 'top-left', 'top-center', 'top-right'];
    const DEFAULT_DURATION = parseInt(cfg.duration, 10) || 6000;
    const MAX = parseInt(cfg.max, 10) || 4;

    const ICONS = {
        success: '<path d="M20 6 9 17l-5-5"/>',
        error: '<path d="M18 6 6 18M6 6l12 12"/>',
        warning: '<path d="M12 9v4m0 4h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
        info: '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4m0-4h.01"/>'
    };

    const reduceMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function isDark() {
        const theme = (window.InitPluginSuiteUserEngineConfig || {}).theme;
        if (theme === 'dark') return true;
        if (theme === 'light') return false;
        return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    }

    function getContainer() {
        let el = document.getElementById('iue-toast-container');
        if (!el) {
            el = document.createElement('div');
            el.id = 'iue-toast-container';
            el.setAttribute('role', 'region');
            el.setAttribute('aria-label', i18n.notifications || 'Notifications');
            document.body.appendChild(el);
        }

        const pos = POSITIONS.indexOf(cfg.position) !== -1 ? cfg.position : 'bottom-left';
        el.className = 'iue-toast-container iue-toast-pos-' + pos + (isDark() ? ' iue-toast-dark' : '');
        el.dataset.position = pos;
        return el;
    }

    function normalizeType(type) {
        if (type === 'danger') return 'error';
        return TYPES.indexOf(type) !== -1 ? type : 'info';
    }

    function removeToast(toast) {
        if (!toast || toast.__iueClosing) return;
        toast.__iueClosing = true;
        clearTimeout(toast.__iueTimer);

        const done = () => { if (toast.parentNode) toast.parentNode.removeChild(toast); };
        if (reduceMotion()) return done();

        // Keep the height animation smooth when a toast in the middle leaves.
        toast.style.maxHeight = toast.offsetHeight + 'px';
        // Force a reflow so the transition starts from the measured height.
        void toast.offsetHeight;
        toast.classList.remove('iue-toast-show');
        toast.classList.add('iue-toast-leave');
        toast.addEventListener('transitionend', done, { once: true });
        setTimeout(done, 450); // in case transitionend never fires
    }

    function startTimer(toast, ms) {
        clearTimeout(toast.__iueTimer);
        if (ms <= 0) return;
        toast.__iueStarted = Date.now();
        toast.__iueRemaining = ms;
        toast.__iueTimer = setTimeout(() => removeToast(toast), ms);
    }

    function pause(toast) {
        if (toast.__iuePaused || !toast.__iueTimer) return;
        toast.__iuePaused = true;
        clearTimeout(toast.__iueTimer);
        toast.__iueRemaining = Math.max(0, toast.__iueRemaining - (Date.now() - toast.__iueStarted));
        toast.classList.add('iue-toast-paused');
    }

    function resume(toast) {
        if (!toast.__iuePaused) return;
        toast.__iuePaused = false;
        toast.classList.remove('iue-toast-paused');
        startTimer(toast, toast.__iueRemaining);
    }

    function restartProgress(toast, ms) {
        const bar = toast.querySelector('.iue-toast-progress');
        if (!bar) return;
        bar.style.animation = 'none';
        void bar.offsetWidth;
        bar.style.animation = '';
        bar.style.animationDuration = ms + 'ms';
    }

    function enableSwipe(toast) {
        let startX = null;
        let dx = 0;

        toast.addEventListener('pointerdown', (e) => {
            if (e.pointerType === 'mouse' || e.target.closest('button, a')) return;
            startX = e.clientX;
            dx = 0;
            pause(toast);
        });

        toast.addEventListener('pointermove', (e) => {
            if (startX === null) return;
            dx = e.clientX - startX;
            toast.style.transition = 'none';
            toast.style.transform = 'translateX(' + dx + 'px)';
            toast.style.opacity = String(Math.max(0.2, 1 - Math.abs(dx) / 220));
        });

        const end = () => {
            if (startX === null) return;
            startX = null;
            toast.style.transition = '';
            if (Math.abs(dx) > 70) {
                toast.style.transform = 'translateX(' + (dx > 0 ? 120 : -120) + '%)';
                toast.style.opacity = '0';
                setTimeout(() => removeToast(toast), 160);
            } else {
                toast.style.transform = '';
                toast.style.opacity = '';
                resume(toast);
            }
        };

        toast.addEventListener('pointerup', end);
        toast.addEventListener('pointercancel', end);
    }

    function show(message = '', type = 'info', options) {
        if (typeof options === 'number') options = { duration: options };
        options = options || {};
        type = normalizeType(type);

        if (!document.body) {
            document.addEventListener('DOMContentLoaded', () => show(message, type, options), { once: true });
            return { el: null, close() {} };
        }

        const container = getContainer();
        const duration = typeof options.duration === 'number' ? options.duration : DEFAULT_DURATION;
        const html = String(message == null ? '' : message);

        // Same message already on screen: bump it instead of stacking a copy.
        const twin = Array.prototype.find.call(container.children, (t) =>
            !t.__iueClosing && t.__iueType === type && t.__iueHtml === html);
        if (twin) {
            twin.classList.remove('iue-toast-bump');
            void twin.offsetWidth;
            twin.classList.add('iue-toast-bump');
            restartProgress(twin, duration);
            if (!twin.__iuePaused) startTimer(twin, duration);
            else twin.__iueRemaining = duration;
            return { el: twin, close: () => removeToast(twin) };
        }

        const toast = document.createElement('div');
        toast.className = 'iue-toast iue-toast-' + type;
        toast.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');
        toast.setAttribute('aria-live', type === 'error' || type === 'warning' ? 'assertive' : 'polite');
        toast.setAttribute('aria-atomic', 'true');
        toast.__iueType = type;
        toast.__iueHtml = html;

        const title = options.title ? '<div class="iue-toast-title"></div>' : '';
        toast.innerHTML =
            '<div class="iue-toast-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' + ICONS[type] + '</svg></div>' +
            '<div class="iue-toast-body">' + title + '<div class="iue-toast-message"></div></div>' +
            (options.dismissible === false ? '' : '<button type="button" class="iue-toast-close"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>') +
            (duration > 0 ? '<span class="iue-toast-progress" aria-hidden="true"></span>' : '');

        toast.querySelector('.iue-toast-message').innerHTML = html;
        if (options.title) toast.querySelector('.iue-toast-title').textContent = String(options.title);

        const closeBtn = toast.querySelector('.iue-toast-close');
        if (closeBtn) {
            closeBtn.setAttribute('aria-label', i18n.close || 'Close');
            closeBtn.addEventListener('click', () => removeToast(toast));
        }

        if (options.action && options.action.label) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'iue-toast-action';
            btn.textContent = String(options.action.label);
            btn.addEventListener('click', (e) => {
                if (typeof options.action.onClick === 'function') options.action.onClick(e);
                removeToast(toast);
            });
            toast.querySelector('.iue-toast-body').appendChild(btn);
        }

        // Too many on screen: drop the oldest.
        const live = Array.prototype.filter.call(container.children, (t) => !t.__iueClosing);
        for (let i = 0; i <= live.length - MAX; i++) removeToast(live[i]);

        // New toasts appear next to the screen edge.
        if (container.dataset.position.indexOf('top') === 0) container.insertBefore(toast, container.firstChild);
        else container.appendChild(toast);

        if (duration > 0) {
            restartProgress(toast, duration);
            startTimer(toast, duration);
        }

        toast.addEventListener('mouseenter', () => pause(toast));
        toast.addEventListener('mouseleave', () => resume(toast));
        toast.addEventListener('focusin', () => pause(toast));
        toast.addEventListener('focusout', () => resume(toast));
        enableSwipe(toast);

        requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('iue-toast-show')));

        return { el: toast, close: () => removeToast(toast) };
    }

    function dismissAll() {
        const container = document.getElementById('iue-toast-container');
        if (!container) return;
        Array.prototype.slice.call(container.children).forEach(removeToast);
    }

    const api = {
        __iue180: true,
        show: show,
        success: (m, o) => show(m, 'success', o),
        error: (m, o) => show(m, 'error', o),
        warning: (m, o) => show(m, 'warning', o),
        info: (m, o) => show(m, 'info', o),
        dismissAll: dismissAll
    };

    window.InitUserEngineToast = api;
})(window, document);
