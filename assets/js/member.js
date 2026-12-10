// Support dark mode
function initApplyDarkTheme() {
    const config = window.InitPluginSuiteUserEngineConfig || {};
    const theme = config.theme;

    const dashboard = document.querySelector('.iue-dashboard');
    if (!dashboard) return;

    dashboard.classList.remove('dark');

    if (theme === 'dark') {
        dashboard.classList.add('dark');
    } else if (theme === 'auto') {
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (prefersDark) {
            dashboard.classList.add('dark');
        }
    }
}

// =====================================================================
// 1.8.2: LAZY MINI DASHBOARD
//
// With "Lazy Mini Dashboard" on, the header only has an empty .iue-dashboard[data-iue-lazy]
// placeholder. The real dashboard (dashboard.php, theme override included) comes from
// GET /dashboard the first time it is needed, replaces the placeholder and fires
// 'iue:dashboard:loaded' on document (detail { dashboard }).
//
// Public API: window.InitUserEngineDashboard.load() / .open() -> Promise<Element|null>,
// .isLoaded(). The element is replaced once, so never keep a reference to the placeholder.
// =====================================================================
const IUEDashboard = (() => {
    let pending = null;

    function current() {
        return document.querySelector('.iue-dashboard');
    }

    function isLazy(el) {
        return !!(el && el.hasAttribute('data-iue-lazy'));
    }

    function showError(el) {
        const t = (window.InitUserEngineData && InitUserEngineData.i18n) || {};
        el.setAttribute('aria-busy', 'false');
        el.classList.add('iue-dashboard-failed');
        el.innerHTML = '<div class="iue-dashboard-error" role="alert"><p></p><button type="button" class="iue-dashboard-retry"></button></div>';
        el.querySelector('p').textContent = t.dashboard_load_error || 'Could not load your dashboard.';

        const retry = el.querySelector('.iue-dashboard-retry');
        retry.textContent = t.dashboard_retry || 'Try again';
        retry.addEventListener('click', (e) => {
            // Keep the dropdown open: the outside-click handler must not see this click.
            e.stopPropagation();
            load();
        });
    }

    function showLoading(el) {
        if (!el.classList.contains('iue-dashboard-failed')) return;
        el.classList.remove('iue-dashboard-failed');
        el.innerHTML = '<div class="iue-dashboard-loading" role="status"><span class="iue-dashboard-spinner" aria-hidden="true"></span></div>';
    }

    function ready(el) {
        initApplyDarkTheme();
        initUserEngineIcons(el);
        initUserEngineBadges(el);
        if (typeof iueCheckinSync === 'function') iueCheckinSync();
        document.dispatchEvent(new CustomEvent('iue:dashboard:loaded', { detail: { dashboard: el } }));
    }

    function load() {
        const el = current();
        if (!el) return Promise.resolve(null);
        if (!isLazy(el)) return Promise.resolve(el);
        if (pending) return pending;

        const data = window.InitUserEngineData || {};
        showLoading(el);
        el.setAttribute('aria-busy', 'true');

        pending = fetch(iueRestUrl('/dashboard', { url: window.location.href }), {
            method: 'GET',
            credentials: 'include',
            cache: 'no-store',
            headers: { 'X-WP-Nonce': data.nonce || '' }
        })
            .then((res) => (res.ok ? res.json() : Promise.reject(new Error('http ' + res.status))))
            .then((json) => {
                const tpl = document.createElement('template');
                tpl.innerHTML = (json && typeof json.html === 'string' ? json.html : '').trim();

                const fresh = tpl.content.querySelector('.iue-dashboard');
                if (!fresh) throw new Error('empty dashboard');

                const placeholder = current();
                if (!isLazy(placeholder)) return placeholder; // replaced meanwhile

                if (placeholder.classList.contains('open')) fresh.classList.add('open');
                placeholder.replaceWith(tpl.content);
                ready(fresh);
                return fresh;
            })
            .catch((err) => {
                console.error('[InitUserEngine] Dashboard failed to load', err);
                const placeholder = current();
                if (isLazy(placeholder)) showError(placeholder);
                return null;
            })
            .finally(() => { pending = null; });

        return pending;
    }

    function open() {
        const el = current();
        if (el) el.classList.add('open');
        return load();
    }

    function isLoaded() {
        const el = current();
        return !!el && !isLazy(el);
    }

    return { load, open, isLoaded };
})();

window.InitUserEngineDashboard = IUEDashboard;

// Open / close the mini dashboard (loads it first when lazy).
function iueToggleDashboard() {
    const dashboard = document.querySelector('.iue-dashboard');
    if (!dashboard) return;

    if (dashboard.classList.toggle('open')) {
        IUEDashboard.load();
    }
}

// Toggle mini dashboard
function initDashboardToggle() {
    const avatar = document.getElementById('init-user-engine-avatar');
    if (!avatar || !document.querySelector('.iue-dashboard')) return;

    avatar.addEventListener('click', function (e) {
        e.stopPropagation();
        iueToggleDashboard();
    });

    // The dashboard element is replaced when it loads: look it up on every click.
    document.addEventListener('click', function (e) {
        const dashboard = document.querySelector('.iue-dashboard');
        if (dashboard && !avatar.contains(e.target) && !dashboard.contains(e.target)) {
            dashboard.classList.remove('open');
        }
    });

    // Lazy: start loading as soon as the member shows intent, so it is usually ready on click.
    if (!document.querySelector('.iue-dashboard[data-iue-lazy]')) return;

    let hoverTimer = null;
    const prefetch = () => {
        clearTimeout(hoverTimer);
        IUEDashboard.load();
    };
    avatar.addEventListener('mouseenter', () => {
        hoverTimer = setTimeout(prefetch, 120);
    });
    avatar.addEventListener('mouseleave', () => clearTimeout(hoverTimer));
    avatar.addEventListener('focusin', prefetch);
    avatar.addEventListener('touchstart', prefetch, { passive: true });
}

// Handle menu clicks (mở modal sau này)
function initMenuClick() {
    document.addEventListener('click', function (e) {
        const target = e.target.closest('.iue-menu-link, .iue-level-badge-link');
        if (!target) return;

        e.preventDefault();
        const action = target.dataset.action;
        if (!action) return;

        const dashboard = document.querySelector('.iue-dashboard');
        if (dashboard && dashboard.classList.contains('open')) {
            dashboard.classList.remove('open');
        }

        if (action === 'vip') {
            loadVipModal();
            return;
        }

        if (action === 'daily-task') {
            loadDailyTasks();
            return;
        }

        if (action === 'history') {
            loadTransactionHistory();
            return;
        }

        if (action === 'inbox') {
            loadInbox();
            return;
        }

        if (action === 'referral') {
            loadReferral();
            return;
        }

        if (action === 'exp-log') {
            loadExpLog();
            return;
        }

        if (action === 'exchange') {
            loadExchangeModal();
            return;
        }

        if (action === 'redeem-code') {
            loadRedeemModal();
            return;
        }

        if (action === 'redeem-vip-code') {
            loadRedeemVipModal();
            return;
        }

        if (action === 'edit-profile') {
            loadEditProfileModal();
            return;
        }
    });
}

// Hệ thống phím tắt Alt + Key
document.addEventListener('keydown', function (e) {
    if (!e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;

    const key = e.key.toLowerCase();

    if (key === 'u') {
        e.preventDefault();
        iueToggleDashboard();
        return;
    }

    if (key === 'a') {
        e.preventDefault();
        iueShowAvatarModal();
        return;
    }

    if (key === 'e') {
        e.preventDefault();
        loadExpLog();
        return;
    }

    if (key === 'v') {
        e.preventDefault();
        loadVipModal();
        return;
    }

    if (key === 'd') {
        e.preventDefault();
        loadDailyTasks();
        return;
    }

    if (key === 'h') {
        e.preventDefault();
        loadTransactionHistory();
        return;
    }

    if (key === 'i') {
        e.preventDefault();
        loadInbox();
        return;
    }

    if (key === 'r') {
        e.preventDefault();
        loadReferral();
        return;
    }

    if (key === 'p') {
        e.preventDefault();
        loadEditProfileModal();
        return;
    }

    if (key === 'x') {
        e.preventDefault();
        loadExchangeModal();
        return;
    }

    if (key === 'c') {
        e.preventDefault();
        loadRedeemModal();
        return;
    }

    if (/^[1-9]$/.test(key)) {
        const index = parseInt(key, 10) - 1;
        const clickLink = () => {
            const menuLinks = document.querySelectorAll('.iue-menu-link');
            if (menuLinks[index]) menuLinks[index].click();
        };

        if (IUEDashboard.isLoaded()) {
            if (document.querySelectorAll('.iue-menu-link')[index]) {
                e.preventDefault();
                clickLink();
            }
        } else if (document.querySelector('.iue-dashboard')) {
            e.preventDefault();
            IUEDashboard.load().then((el) => { if (el) clickLink(); });
        }
    }
});

document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-iue-redeem]');
    if (!btn) return;

    e.preventDefault();

    const code = btn.getAttribute('data-code') || '';
    if (typeof loadRedeemModal === 'function') {
        loadRedeemModal();

        setTimeout(() => {
            const input = document.querySelector('#iue-redeem-input, [data-redeem-input]');
            if (input && code) {
                input.value = code;
                try { input.focus(); input.select(); } catch (err) {}
            }
        }, 0);
    }
});

document.addEventListener('DOMContentLoaded', () => {
    document.body.addEventListener('click', (e) => {
        const wrapper = e.target.closest('.iue-avatar-wrapper[data-iue-avatar-trigger]');
        if (wrapper) {
            e.preventDefault();
            if (typeof iueShowAvatarModal === 'function') {
                const dashboard = document.querySelector('.iue-dashboard');
                if (dashboard && dashboard.classList.contains('open')) {
                    dashboard.classList.remove('open');
                }
                
                iueShowAvatarModal();
            } else {
                console.warn('[InitUserEngine] Avatar modal function not found: iueShowAvatarModal()');
            }
        }
    });
});

// Hook event để bắn hiệu ứng
document.addEventListener('iue:checkin:success', function (e) {
    const streak = parseInt(e.detail.streak || 0, 10);

    if (typeof runEffect !== 'function') return;

    if (streak > 0 && streak % 30 === 0) {
        runEffect('celebrationBurst');
    } else if (streak > 0 && streak % 7 === 0) {
        runEffect('cannonBlast');
    }
});

document.addEventListener('iue:reward:claimed', function () {
    if (typeof runEffect !== 'function') return;
    runEffect('firework');
});

document.addEventListener('iue:level:up', function () {
    if (typeof runEffect !== 'function') return;
    runEffect('starlightBurst');
});

// MODAL
function showUserEngineModal(title, contentHTML, size = 'medium') {
    const modalId = 'iue-modal';
    let modal = document.getElementById(modalId);

    // Nếu chưa tồn tại → tạo modal mới
    if (!modal) {
        modal = document.createElement('div');
        modal.id = modalId;
        modal.innerHTML = `
            <div class="iue-overlay"></div>
            <div class="iue-modal-content">
                <div class="iue-modal-header">
                    <h3></h3>
                    <button class="iue-modal-close" aria-label="Close">
                        <svg width="20" height="20" viewBox="0 0 24 24">
                            <path d="m21 21-9-9m0 0L3 3m9 9 9-9m-9 9-9 9"
                                  stroke="currentColor"
                                  stroke-width="1.1"
                                  stroke-linecap="round"
                                  stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
                <div class="iue-modal-body"></div>
            </div>
        `;
        document.body.appendChild(modal);
        // document.body.style.overflow = 'hidden';

        // Sự kiện đóng modal
        modal.querySelector('.iue-modal-close')?.addEventListener('click', closeModal);
        modal.querySelector('.iue-overlay')?.addEventListener('click', closeModal);
        document.addEventListener('keydown', handleEsc);
    }

    // Gán class dark nếu cần (vào #iue-modal)
    applyModalDarkTheme(modal);

    // Kích thước modal-content
    const modalContent = modal.querySelector('.iue-modal-content');
    modalContent.className = 'iue-modal-content'; // reset
    modalContent.classList.add(`iue-modal-${size}`);

    // Nội dung
    modal.querySelector('h3').innerText = title;
    modal.querySelector('.iue-modal-body').innerHTML = contentHTML;
}

function applyModalDarkTheme(modal) {
    const config = window.InitPluginSuiteUserEngineConfig || {};
    const theme = config.theme;

    modal.classList.remove('dark');

    if (theme === 'dark') {
        modal.classList.add('dark');
    } else if (theme === 'auto') {
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (prefersDark) {
            modal.classList.add('dark');
        }
    }
}

function closeModal() {
    const modal = document.getElementById('iue-modal');
    if (modal) modal.remove();
    document.body.style.overflow = '';
    document.removeEventListener('keydown', handleEsc);
}

function handleEsc(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
}

// ICON
const IUE_Icons = {
    eye: '<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><circle fill="none" stroke="currentColor" cx="10" cy="10" r="3.45"></circle><path fill="none" stroke="currentColor" d="m19.5,10c-2.4,3.66-5.26,7-9.5,7h0,0,0c-4.24,0-7.1-3.34-9.49-7C2.89,6.34,5.75,3,9.99,3h0,0,0c4.25,0,7.11,3.34,9.5,7Z"></path></svg>',
    eyeoff: '<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path fill="none" stroke="currentColor" d="m7.56,7.56c.62-.62,1.49-1.01,2.44-1.01,1.91,0,3.45,1.54,3.45,3.45,0,.95-.39,1.82-1.01,2.44"></path><path fill="none" stroke="currentColor" d="m19.5,10c-2.4,3.66-5.26,7-9.5,7h0,0,0c-4.24,0-7.1-3.34-9.49-7C2.89,6.34,5.75,3,9.99,3h0,0,0c4.25,0,7.11,3.34,9.5,7Z"></path><line fill="none" stroke="currentColor" x1="2.5" y1="2.5" x2="17.5" y2="17.5"></line></svg>',
    
    coin: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><ellipse fill="none" stroke="currentColor" cx="10" cy="4.64" rx="7.5" ry="3.14"></ellipse><path fill="none" stroke="currentColor" d="M17.5,8.11 C17.5,9.85 14.14,11.25 10,11.25 C5.86,11.25 2.5,9.84 2.5,8.11"></path><path fill="none" stroke="currentColor" d="M17.5,11.25 C17.5,12.99 14.14,14.39 10,14.39 C5.86,14.39 2.5,12.98 2.5,11.25"></path><path fill="none" stroke="currentColor" d="M17.49,4.64 L17.5,14.36 C17.5,16.1 14.14,17.5 10,17.5 C5.86,17.5 2.5,16.09 2.5,14.36 L2.5,4.64"></path></svg>`,
    cash: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><rect width="17" height="12" fill="none" stroke="currentColor" x="1.5" y="4.5"></rect><rect width="18" height="3" x="1" y="7"></rect></svg>`,
    exchange: `<svg width="20" height="20" viewBox="0 0 17 17" xmlns="http://www.w3.org/2000/svg" fill="currentColor"><path d="M6 15.04V8H5v7.04L1.35 11.4l-.7.7 4.85 4.86 4.85-4.86-.7-.7zm-.51.5h.02zM15.65 5.6 12 1.96v7.1h-1v-7.1L7.35 5.6l-.7-.7L11.5.04l4.85 4.86z"/></svg>`,
    star: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><polygon fill="none" stroke="currentColor" stroke-width="1.01" points="10 2 12.63 7.27 18.5 8.12 14.25 12.22 15.25 18 10 15.27 4.75 18 5.75 12.22 1.5 8.12 7.37 7.27"></polygon></svg>`,
    camera: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><circle fill="none" stroke="currentColor" stroke-width="1.1" cx="10" cy="10.8" r="3.8"></circle><path fill="none" stroke="currentColor" d="M1,4.5 C0.7,4.5 0.5,4.7 0.5,5 L0.5,17 C0.5,17.3 0.7,17.5 1,17.5 L19,17.5 C19.3,17.5 19.5,17.3 19.5,17 L19.5,5 C19.5,4.7 19.3,4.5 19,4.5 L13.5,4.5 L13.5,2.9 C13.5,2.6 13.3,2.5 13,2.5 L7,2.5 C6.7,2.5 6.5,2.6 6.5,2.9 L6.5,4.5 L1,4.5 L1,4.5 Z"></path></svg>`,
    diamond: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 256 256"><path d="M15 3h-.4l-.2.2h-.1v.1l-.1.1L1 17.4l-.6.5.5.7 23 29.7q.2.5.7.7l.4.6.5-.6q.5-.2.5-.7l23-29.7.6-.7-.6-.6L36 3.5l-.2-.2-.2-.2V3zm.8 2h7l-9 9.7zm11.5 0h6.9l2 9.7zm-2.3.5L35.7 17H14.2zm11.7 1.8L46 17h-7.2zm-23.4 0L11.2 17H4zM3.8 19h7.5L21 41.2zm9.7 0h23L25 45.5zm25.1 0h7.6L29 41.2z" transform="scale(5.12)" font-family="none" font-weight="none" font-size="none" text-anchor="none" style="mix-blend-mode:normal"/></svg>`,
    task: `<svg width="20" height="20" viewBox="0 0 28 28" fill="none"><path d="M4 5.25C4 3.45 5.46 2 7.25 2h13.5C22.55 2 24 3.46 24 5.25v12.13q-.18.12-.34.28l-1.16 1.16V5.25c0-.97-.78-1.75-1.75-1.75H7.25c-.97 0-1.75.78-1.75 1.75v17.5c0 .97.78 1.75 1.75 1.75h8.07l1.5 1.5H7.25A3.25 3.25 0 0 1 4 22.75z" fill="currentColor"/><path d="M10.5 8.75a1.25 1.25 0 1 1-2.5 0 1.25 1.25 0 0 1 2.5 0m-1.25 6.5a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5m0 5.25a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5M12.75 8a.75.75 0 0 0 0 1.5h6.5a.75.75 0 0 0 0-1.5zM12 14c0-.41.34-.75.75-.75h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 12 14m.75 4.5a.75.75 0 0 0 0 1.5h6.5a.75.75 0 0 0 0-1.5zm13.03 1.28-6 6a.75.75 0 0 1-1.06 0l-3-3a.75.75 0 0 1 1.06-1.06l2.47 2.47 5.47-5.47a.75.75 0 1 1 1.06 1.06" fill="currentColor"/></svg>`,
    history: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><polyline fill="currentColor" points="1 2 2 2 2 6 6 6 6 7 1 7 1 2"></polyline><path fill="none" stroke="currentColor" stroke-width="1.1" d="M2.1,6.548 C3.391,3.29 6.746,1 10.5,1 C15.5,1 19.5,5 19.5,10 C19.5,15 15.5,19 10.5,19 C5.5,19 1.5,15 1.5,10"></path><rect width="1" height="7" x="9" y="4"></rect><path fill="none" stroke="currentColor" stroke-width="1.1" d="M13.018,14.197 L9.445,10.625"></path></svg>`,
    referral: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><line fill="none" stroke="currentColor" stroke-width="1.1" x1="13.4" y1="14" x2="6.3" y2="10.7"></line><line fill="none" stroke="currentColor" stroke-width="1.1" x1="13.5" y1="5.5" x2="6.5" y2="8.8"></line><circle fill="none" stroke="currentColor" stroke-width="1.1" cx="15.5" cy="4.6" r="2.3"></circle><circle fill="none" stroke="currentColor" stroke-width="1.1" cx="15.5" cy="14.8" r="2.3"></circle><circle fill="none" stroke="currentColor" stroke-width="1.1" cx="4.5" cy="9.8" r="2.3"></circle></svg>`,
    calendar: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M 2,3 2,17 18,17 18,3 2,3 Z M 17,16 3,16 3,8 17,8 17,16 Z M 17,7 3,7 3,4 17,4 17,7 Z"></path><rect width="1" height="3" x="6" y="2"></rect><rect width="1" height="3" x="13" y="2"></rect></svg>`,
    clock: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><circle fill="none" stroke="currentColor" stroke-width="1.1" cx="10" cy="10" r="9"></circle><rect width="1" height="7" x="9" y="4"></rect><path fill="none" stroke="currentColor" stroke-width="1.1" d="M13.018,14.197 L9.445,10.625"></path></svg>`,
    fire: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 16 16"><path d="M9.32 15.65a.8.8 0 0 1-.09-.85c.18-.34.25-.74.2-1.12a2 2 0 0 0-.26-.78 2 2 0 0 0-.54-.6A4 4 0 0 1 7.14 10c-1.7 2.24-1.05 3.51-.23 4.63a.75.75 0 0 1-.01.9 1 1 0 0 1-.4.29 1 1 0 0 1-.48.02 5.4 5.4 0 0 1-2.85-1.6 5 5 0 0 1-.9-1.56A5 5 0 0 1 2 10.9s-.13-2.46 2.84-4.87c0 0 3.51-2.98 2.3-5.18a.6.6 0 0 1 .1-.65.6.6 0 0 1 .63-.15L8 .1a7.6 7.6 0 0 1 2.96 3.5 7.2 7.2 0 0 1 .19 4.52q.49-.44.8-1.03l.03-.06c.2-.48.82-.33 1.05-.02.09.14 2.3 3.35 1.11 6.05a5.5 5.5 0 0 1-1.84 2.03 6 6 0 0 1-2.14.9 1 1 0 0 1-.47-.05 1 1 0 0 1-.38-.29M7.55 7.9a.4.4 0 0 1 .55.15q.06.09.08.2l.04.35c.02.5.02 1.04.22 1.53q.3.76.93 1.3a3 3 0 0 1 1.16 1.42c.22.57.25 1.2.08 1.77a4 4 0 0 0 1.4-.75l.1-.09a3.2 3.2 0 0 0 1.16-2.28 5.3 5.3 0 0 0-.82-2.97q-.39.54-.99.8-.37.15-.78.19a1 1 0 0 1-.43-.1 1 1 0 0 1-.32-.33.8.8 0 0 1-.04-.73c.41-.97.54-2.05.37-3.1A6 6 0 0 0 8.6 2.1c-.14 2.2-2.4 4.25-2.87 4.7l-.22.19c-2.43 1.96-2.26 3.75-2.26 3.83a3.7 3.7 0 0 0 .46 2.05 4 4 0 0 0 1.52 1.54c-.73-1.6-.73-3.52 1.95-6.27z"></path></svg>`,
    inbox: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><polyline fill="none" stroke="currentColor" points="1.4,6.5 10,11 18.6,6.5"></polyline><path d="M 1,4 1,16 19,16 19,4 1,4 Z M 18,15 2,15 2,5 18,5 18,15 Z"></path></svg>`,
    user: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><circle fill="none" stroke="currentColor" stroke-width="1.1" cx="9.9" cy="6.4" r="4.4"></circle><path fill="none" stroke="currentColor" stroke-width="1.1" d="M1.5,19 C2.3,14.5 5.8,11.2 10,11.2 C14.2,11.2 17.7,14.6 18.5,19.2"></path></svg>`,
    logout: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><polygon points="13 2 3 2 3 17 13 17 13 16 4 16 4 3 13 3 13 2"></polygon><line stroke="currentColor" x1="7.96" y1="9.49" x2="16.96" y2="9.49"></line><polyline fill="none" stroke="currentColor" points="14.17 6.31 17.35 9.48 14.17 12.66"></polyline></svg>`,

    more: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><circle cx="3" cy="10" r="2"></circle><circle cx="10" cy="10" r="2"></circle><circle cx="17" cy="10" r="2"></circle></svg>`,

    // Sharing + social
    facebook: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M11,10h2.6l0.4-3H11V5.3c0-0.9,0.2-1.5,1.5-1.5H14V1.1c-0.3,0-1-0.1-2.1-0.1C9.6,1,8,2.4,8,5v2H5.5v3H8v8h3V10z"></path></svg>`,
    x: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="m15.08,2.1h2.68l-5.89,6.71,6.88,9.1h-5.4l-4.23-5.53-4.84,5.53H1.59l6.24-7.18L1.24,2.1h5.54l3.82,5.05,4.48-5.05Zm-.94,14.23h1.48L6,3.61h-1.6l9.73,12.71h0Z"></path></svg>`,
    google: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M17.86,9.09 C18.46,12.12 17.14,16.05 13.81,17.56 C9.45,19.53 4.13,17.68 2.47,12.87 C0.68,7.68 4.22,2.42 9.5,2.03 C11.57,1.88 13.42,2.37 15.05,3.65 C15.22,3.78 15.37,3.93 15.61,4.14 C14.9,4.81 14.23,5.45 13.5,6.14 C12.27,5.08 10.84,4.72 9.28,4.98 C8.12,5.17 7.16,5.76 6.37,6.63 C4.88,8.27 4.62,10.86 5.76,12.82 C6.95,14.87 9.17,15.8 11.57,15.25 C13.27,14.87 14.76,13.33 14.89,11.75 L10.51,11.75 L10.51,9.09 L17.86,9.09 L17.86,9.09 Z"></path></svg>`,
    whatsapp: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M16.7,3.3c-1.8-1.8-4.1-2.8-6.7-2.8c-5.2,0-9.4,4.2-9.4,9.4c0,1.7,0.4,3.3,1.3,4.7l-1.3,4.9l5-1.3c1.4,0.8,2.9,1.2,4.5,1.2 l0,0l0,0c5.2,0,9.4-4.2,9.4-9.4C19.5,7.4,18.5,5,16.7,3.3 M10.1,17.7L10.1,17.7c-1.4,0-2.8-0.4-4-1.1l-0.3-0.2l-3,0.8l0.8-2.9 l-0.2-0.3c-0.8-1.2-1.2-2.7-1.2-4.2c0-4.3,3.5-7.8,7.8-7.8c2.1,0,4.1,0.8,5.5,2.3c1.5,1.5,2.3,3.4,2.3,5.5 C17.9,14.2,14.4,17.7,10.1,17.7 M14.4,11.9c-0.2-0.1-1.4-0.7-1.6-0.8c-0.2-0.1-0.4-0.1-0.5,0.1c-0.2,0.2-0.6,0.8-0.8,0.9 c-0.1,0.2-0.3,0.2-0.5,0.1c-0.2-0.1-1-0.4-1.9-1.2c-0.7-0.6-1.2-1.4-1.3-1.6c-0.1-0.2,0-0.4,0.1-0.5C8,8.8,8.1,8.7,8.2,8.5 c0.1-0.1,0.2-0.2,0.2-0.4c0.1-0.2,0-0.3,0-0.4C8.4,7.6,7.9,6.5,7.7,6C7.5,5.5,7.3,5.6,7.2,5.6c-0.1,0-0.3,0-0.4,0 c-0.2,0-0.4,0.1-0.6,0.3c-0.2,0.2-0.8,0.8-0.8,2c0,1.2,0.8,2.3,1,2.4c0.1,0.2,1.7,2.5,4,3.5c0.6,0.2,1,0.4,1.3,0.5 c0.6,0.2,1.1,0.2,1.5,0.1c0.5-0.1,1.4-0.6,1.6-1.1c0.2-0.5,0.2-1,0.1-1.1C14.8,12.1,14.6,12,14.4,11.9"></path></svg>`,
    share: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M2.47,13.11 C4.02,10.02 6.27,7.85 9.04,6.61 C9.48,6.41 10.27,6.13 11,5.91 L11,2 L18.89,9 L11,16 L11,12.13 C9.25,12.47 7.58,13.19 6.02,14.25 C3.03,16.28 1.63,18.54 1.63,18.54 C1.63,18.54 1.38,15.28 2.47,13.11 L2.47,13.11 Z M5.3,13.53 C6.92,12.4 9.04,11.4 12,10.92 L12,13.63 L17.36,9 L12,4.25 L12,6.8 C11.71,6.86 10.86,7.02 9.67,7.49 C6.79,8.65 4.58,10.96 3.49,13.08 C3.18,13.7 2.68,14.87 2.49,16 C3.28,15.05 4.4,14.15 5.3,13.53 L5.3,13.53 Z"></path></svg>`,

    // Common actions
    copy: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><rect width="12" height="16" fill="none" stroke="currentColor" x="3.5" y="2.5"></rect><polyline fill="none" stroke="currentColor" points="5 0.5 17.5 0.5 17.5 17"></polyline></svg>`,
    gift: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 485 485" xml:space="preserve"><path d="M0 69.9V415h485V70zm455 30v93.3h-35.5a46.3 46.3 0 0 0-74.5-50.3l-47.5 44.7-47.4-44.6-.2-.1a46.3 46.3 0 0 0-74.4 50.3H30V99.9zm-79.2 93.3-8-.2v.2h-32.4l30-28.2q4.6-4.1 10.8-4.2a16.2 16.2 0 0 1 .8 32.4zm-148.6-.2-8 .2H218a16.2 16.2 0 1 1 11.7-28.2l30 28.2h-32.4zM30 385.1v-162h222.5v67.7h30v-67.6h30v107.6h30V223.2H455v162z"></path></svg>`,
    crown: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2 15.29V5.71c0-1.33.77-1.65 1.71-.71L6.3 7.59a1 1 0 0 0 1.41 0L11.29 4a1 1 0 0 1 1.41 0l3.59 3.59a1 1 0 0 0 1.41 0L20.29 5c.94-.94 1.71-.62 1.71.71v9.59c0 3-2 5-5 5H7a5 5 0 0 1-5-5.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>`,
    check: `<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><polyline fill="none" stroke="currentColor" stroke-width="1.1" points="4,10 8,15 17,4"></polyline></svg>`,
};

const IUE_BadgeSVG = `<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" class="iue-badge-icon"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 22 12 18.56 5.82 22 7 14.14l-5-4.87 6.91-1.01L12 2z"/></svg>`;

function initUserEngineIcons(container = document) {
    container.querySelectorAll('[data-iue-icon]').forEach(el => {
        const name = el.getAttribute('data-iue-icon');
        if (IUE_Icons[name]) {
            el.innerHTML = IUE_Icons[name];
            el.setAttribute('aria-hidden', 'true');
            el.classList.add('iue-icon-rendered');
        }
    });
}

function initUserEngineBadges(container = document) {
    container.querySelectorAll('.iue-badge-level:not(.iue-badge-enhanced)').forEach(el => {
        el.classList.add('iue-badge-enhanced');

        // Lấy nội dung hiện có (Lv.x)
        const text = el.textContent;
        el.textContent = '';

        // Tạo nội dung mới: SVG + span
        const svgWrap = document.createElement('span');
        svgWrap.innerHTML = IUE_BadgeSVG;
        el.appendChild(svgWrap.firstElementChild);

        const textSpan = document.createElement('span');
        textSpan.className = 'iue-badge-number';
        textSpan.textContent = text;
        el.appendChild(textSpan);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initUserEngineIcons();
    initUserEngineBadges();
});

// ===== Avatar size helpers (dùng biến mới) =====
function iueGetAvatarMaxBytes() {
    const mb = Number(InitUserEngineData?.avatar_max_upload_mb) || 0;
    return mb > 0 ? mb * 1024 * 1024 : 0; // 0 => no limit
}

function iueShowTooLargeToast() {
    const msg = InitUserEngineData?.i18n?.avatar_too_large
        || (InitUserEngineData?.avatar_max_upload_mb > 0
            ? `Image too large (max ${InitUserEngineData.avatar_max_upload_mb}MB)`
            : 'Image too large');
    InitUserEngineToast.show(msg, 'warning');
}

// AVATAR
// 1.7.8: chọn URL hợp với kích thước hiển thị từ danh sách { size: url } do server trả về:
// size nhỏ nhất mà vẫn >= px, không có thì lấy size lớn nhất.
function iuePickAvatarUrl(sizes, px) {
    const list = Object.keys(sizes || {})
        .map(key => [parseInt(key, 10) || 0, sizes[key]])
        .filter(item => item[1])
        .sort((a, b) => a[0] - b[0]);

    if (!list.length) return '';

    const found = list.find(item => item[0] >= px);
    return (found || list[list.length - 1])[1];
}

// Đổi mọi avatar của user trên trang. Cập nhật cả srcset (2x): trước 1.7.8 chỉ đổi src,
// màn hình Retina vẫn dùng srcset trỏ vào file avatar cũ đã bị xoá → ảnh vỡ.
function iueApplyAvatarSizes(sizes) {
    document.querySelectorAll('img.iue-avatar-img').forEach(img => {
        const px = parseInt(img.getAttribute('width'), 10) || img.clientWidth || 50;
        const url1x = iuePickAvatarUrl(sizes, px);
        const url2x = iuePickAvatarUrl(sizes, px * 2);

        if (!url1x) return;

        img.src = url1x;
        if (url2x && url2x !== url1x) {
            img.srcset = `${url2x} 2x`;
        } else {
            img.removeAttribute('srcset');
        }
    });

    const largest = iuePickAvatarUrl(sizes, Infinity);
    if (largest) {
        InitUserEngineData.avatar_preview_url = largest;
    }
}

function iueShowAvatarModal() {
    const wrapper = document.querySelector('.iue-avatar-wrapper[data-iue-avatar-trigger]');
    // ví dụ flag từ server: InitUserEngineData.can_upload_avatar === false
    if (wrapper && !InitUserEngineData.can_upload_avatar) {
        return;
    }

    const img = wrapper?.querySelector('img');
    // 1.7.8: ưu tiên ảnh lớn nhất do server cung cấp cho khung xem trước.
    let currentSrc = InitUserEngineData.avatar_preview_url || '';

    if (!currentSrc) {
        currentSrc = img?.src || '';

        // Nếu là gravatar → nâng size lên 100 cho rõ preview
        if (currentSrc.includes('gravatar.com') && currentSrc.includes('s=50')) {
            currentSrc = currentSrc.replace('s=50', 's=100');
        }

        // Nếu là avatar custom size 50 → đổi sang size 80 cho nét
        if (currentSrc.match(/-50\.(jpg|jpeg|png|webp)$/)) {
            currentSrc = currentSrc.replace(/-50\.(jpg|jpeg|png|webp)$/, '-80.$1');
        }
    }

    const html = `
        <div class="iue-avatar-upload-box">
            <div class="iue-avatar-dropzone" id="iueAvatarDropzone">
                <p>${InitUserEngineData.i18n.avatar_drop_text || 'Drop image here or click to upload'}</p>
                <input type="file" accept="image/*" id="iueAvatarFileInput">
            </div>
            <div class="iue-avatar-preview-wrapper" id="iueAvatarPreviewWrapper">
                <img id="iueAvatarPreviewImg" src="${currentSrc}" alt="Preview">
            </div>
            <div class="iue-avatar-actions">
                <button class="iue-avatar-upload-btn" id="iueAvatarUploadBtn">
                    ${InitUserEngineData.i18n.avatar_save || 'Save Avatar'}
                </button>
                <button class="iue-avatar-remove-btn" id="iueAvatarRemoveBtn">
                    ${InitUserEngineData.i18n.avatar_remove || 'Remove Avatar'}
                </button>
            </div>
        </div>
    `;

    showUserEngineModal(
        InitUserEngineData.i18n.upload_avatar || 'Upload Avatar',
        html
    );

    const removeBtn = document.getElementById('iueAvatarRemoveBtn');
    if (removeBtn) {
        setupConfirmableButton(removeBtn, {
            onConfirm: () => {
                removeBtn.disabled = true;
                removeBtn.textContent = InitUserEngineData.i18n.avatar_removing || 'Removing...';

                fetch(`${InitUserEngineData.rest_url}/avatar/remove`, {
                    method: 'POST',
                    headers: {
                        'X-WP-Nonce': InitUserEngineData.nonce
                    },
                })
                .then(res => res.json())
                .then(data => {
                    if (!data.url) throw new Error('Remove failed');
                    iueApplyAvatarSizes(data.sizes || { 50: data.url });
                    document.querySelector('#iue-modal .iue-modal-close')?.click();
                })
                .catch(err => {
                    console.error('[InitUserEngine] Remove avatar failed:', err);
                    alert(InitUserEngineData.i18n.avatar_remove_fail || 'Failed to remove avatar.');
                })
                .finally(() => {
                    removeBtn.disabled = false;
                    removeBtn.textContent = InitUserEngineData.i18n.avatar_remove || 'Remove Avatar';
                });
            }
        });
    }
}

// Preview file khi chọn
document.addEventListener('change', (e) => {
    const input = e.target;
    if (input.id !== 'iueAvatarFileInput') return;

    const file = input.files[0];
    if (!file || !file.type.startsWith('image/')) return;

    const maxBytes = iueGetAvatarMaxBytes();
    if (maxBytes > 0 && file.size > maxBytes) {
        iueShowTooLargeToast();
        return;
    }

    const previewImg = document.getElementById('iueAvatarPreviewImg');
    if (previewImg) {
        previewImg.src = URL.createObjectURL(file);
    }
});

// Upload avatar
document.addEventListener('click', (e) => {
    const btn = e.target.closest('#iueAvatarUploadBtn');
    if (!btn) return;

    const input = document.getElementById('iueAvatarFileInput');
    const file = input?.files[0];

    if (!file || !file.type.startsWith('image/')) {
        InitUserEngineToast.show(
            InitUserEngineData.i18n.avatar_invalid || 'Please select a valid image.',
            'error'
        );
        return;
    }

    const maxBytes = iueGetAvatarMaxBytes();
    if (maxBytes > 0 && file.size > maxBytes) {
        iueShowTooLargeToast();
        return;
    }

    const formData = new FormData();
    formData.append('avatar', file);

    btn.disabled = true;
    btn.textContent = InitUserEngineData.i18n.avatar_uploading || 'Uploading...';

    fetch(`${InitUserEngineData.rest_url}/avatar`, {
        method: 'POST',
        headers: {
            'X-WP-Nonce': InitUserEngineData.nonce
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        const sizes = data.sizes || (data.url_orig ? { 0: data.url_orig } : { 50: data.url_50, 80: data.url_80 });
        if (!iuePickAvatarUrl(sizes, 50)) throw new Error('Upload failed');

        iueApplyAvatarSizes(sizes);

        document.querySelector('#iue-modal .iue-modal-close')?.click();
    })
    .catch(err => {
        console.error('[InitUserEngine] Upload avatar failed:', err);
        InitUserEngineToast.show(
            InitUserEngineData.i18n.avatar_upload_fail || 'Upload failed. Please try again.',
            'error'
        );
    })
    .finally(() => {
        btn.disabled = false;
        btn.textContent = InitUserEngineData.i18n.avatar_save || 'Save Avatar';
    });
});

// CHECKIN
// 1.8.2: the countdown no longer needs the dashboard in the page. State comes from
// .iue-checkin-box, or from the lazy placeholder (.iue-dashboard[data-iue-lazy], same
// data-checkin / data-rewarded attributes); every element is looked up when used, so the box
// fetched later by the lazy dashboard simply picks up the running countdown (iueCheckinSync).
var iueCheckinSync = null;

function initCheckin() {
    const stateEl = () => document.querySelector('.iue-checkin-box') || document.querySelector('.iue-dashboard[data-iue-lazy]');
    if (!stateEl()) return;

    const box         = () => document.querySelector('.iue-checkin-box');
    const inBox       = (sel) => { const b = box(); return b ? b.querySelector(sel) : null; };
    const button      = () => inBox('.iue-checkin-button');
    const timer       = () => inBox('.iue-checkin-timer');

    const STORAGE_KEY_REMAINING = 'iue_checkin_remaining_seconds';
    const STORAGE_KEY_DATE      = 'iue_checkin_date';
    const COUNTDOWN = InitUserEngineData.online_minutes * 60;

    let countdownInterval = null;
    let remainingSeconds  = 0;
    let started           = false; // countdown logic already ran in this page (running or done)

    function clearCountdown() {
        if (countdownInterval) clearInterval(countdownInterval);
        countdownInterval = null;
    }

    function updateCountdownDisplay(seconds) {
        const countdownEl = inBox('.iue-timer-countdown');
        if (!countdownEl) return;
        const min = String(Math.floor(seconds / 60)).padStart(2, '0');
        const sec = String(seconds % 60).padStart(2, '0');
        countdownEl.textContent = `${min}:${sec}`;
    }

    function showTimer(show) {
        timer()?.classList.toggle('iue-hidden', !show);
        if (show) button()?.classList.add('iue-hidden');
    }

    // Chỉ lưu khi unload/hidden, không lưu mỗi giây
    function saveRemainingTime() {
        if (remainingSeconds > 0) {
            localStorage.setItem(STORAGE_KEY_REMAINING, remainingSeconds);
            localStorage.setItem(STORAGE_KEY_DATE, new Date().toLocaleDateString('en-CA')); // YYYY-MM-DD theo local
        }
    }

    function getRemainingTime() {
        const savedDate = localStorage.getItem(STORAGE_KEY_DATE);
        const today = new Date().toLocaleDateString('en-CA');
        if (savedDate !== today) {
            clearStoredTime();
            return null; // null = khác ngày, thiết bị khác hoặc ngày mới
        }
        const val = parseInt(localStorage.getItem(STORAGE_KEY_REMAINING) || '0', 10);
        return val > 0 ? val : null;
    }

    function clearStoredTime() {
        localStorage.removeItem(STORAGE_KEY_REMAINING);
        localStorage.removeItem(STORAGE_KEY_DATE);
    }

    function startCountdown(initialSeconds) {
        clearCountdown();
        started = true;
        showTimer(true);

        remainingSeconds = initialSeconds;
        updateCountdownDisplay(remainingSeconds);

        countdownInterval = setInterval(() => {
            if (document.hidden) return; // Tab ẩn không đếm

            remainingSeconds--;

            if (remainingSeconds > 0) {
                updateCountdownDisplay(remainingSeconds);
            } else {
                clearCountdown();
                clearStoredTime();
                showTimer(false);
                claimReward();
            }
        }, 1000);

        // Lưu khi ẩn tab hoặc tắt trang.
        // Dùng 'pagehide' thay cho 'beforeunload': listener beforeunload khiến một số trình duyệt
        // (Firefox, Safari) bỏ qua back/forward cache → bấm Back phải tải lại toàn bộ trang.
        document.addEventListener('visibilitychange', saveRemainingTime);
        window.addEventListener('pagehide', saveRemainingTime);
    }

    function setState(name, value) {
        [box(), document.querySelector('.iue-dashboard[data-iue-lazy]')].forEach((el) => {
            if (el) el.dataset[name] = value;
        });
    }

    function claimReward() {
        fetch(InitUserEngineData.rest_url + '/claim-reward', {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': InitUserEngineData.nonce
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'reward_claimed') {
                setState('rewarded', '1');
                IUEBalance.set({ coin: data.coin, cash: data.cash });
                if (typeof data.level !== 'undefined') updateUserLevelBadge(data.level);

                document.dispatchEvent(new CustomEvent('iue:reward:claimed', { detail: data }));
                if (parseInt(data.level_up_count || 0, 10) > 0) {
                    document.dispatchEvent(new CustomEvent('iue:level:up', { detail: data }));
                }

                InitUserEngineToast.show(InitUserEngineData.i18n.reward_claimed, 'success');
            }
        })
        .catch(err => {
            console.error('Claim reward failed', err);
            InitUserEngineToast.show(InitUserEngineData.i18n.error, 'error');
        });
    }

    function checkExistingCountdown() {
        const el = stateEl();
        if (!el) return false;
        const checkin = el.dataset.checkin === '1';
        const rewarded = el.dataset.rewarded === '1';
        if (!checkin || rewarded) return false;

        const remaining = getRemainingTime();

        if (remaining !== null) {
            // Cùng thiết bị, cùng ngày → tiếp tục đếm
            startCountdown(remaining);
            return true;
        } else {
            // Thiết bị khác hoặc ngày mới → đếm từ đầu
            startCountdown(COUNTDOWN);
            return true;
        }
    }

    // Lazy dashboard just arrived: show the countdown that is already running.
    iueCheckinSync = function () {
        if (!box()) return;
        if (countdownInterval) {
            showTimer(true);
            updateCountdownDisplay(remainingSeconds);
        } else if (started) {
            showTimer(false); // reward already claimed in this page
        } else {
            checkExistingCountdown();
        }
    };

    checkExistingCountdown();

    // POST /checkin. Optional flags used by the streak restore flow:
    //   prompt_restore        ask for an offer instead of checking in when days were missed
    //   restore_streak / restore_cost   accept that offer at the price that was shown
    function requestCheckin(payload = {}) {
        return fetch(InitUserEngineData.rest_url + '/checkin', {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': InitUserEngineData.nonce
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json());
    }

    function applyCheckinSuccess(data) {
        setState('checkin', '1');
        const streakEl = inBox('.iue-checkin-streak');
        if (streakEl) streakEl.textContent = data.streak;

        IUEBalance.set({ coin: data.coin, cash: data.cash });
        if (typeof data.level !== 'undefined') updateUserLevelBadge(data.level);

        document.dispatchEvent(new CustomEvent('iue:checkin:success', { detail: data }));
        if (parseInt(data.level_up_count || 0, 10) > 0) {
            document.dispatchEvent(new CustomEvent('iue:level:up', { detail: data }));
        }

        InitUserEngineToast.show(
            data.streak_restored
                ? InitUserEngineData.i18n.checkin_restore_success
                : InitUserEngineData.i18n.checkin_success,
            'success'
        );
        startCountdown(COUNTDOWN);
    }

    // Delegated: the button may arrive later with the lazy dashboard.
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.iue-checkin-box .iue-checkin-button');
        if (!btn || btn.disabled) return;

        const idleLabel = btn.textContent;

        btn.disabled = true;
        btn.textContent = InitUserEngineData.i18n.checking_in || '...';

        requestCheckin({ prompt_restore: true })
        .then(data => {
            if (data.status === 'success') {
                // Stays disabled (hidden by the countdown), as before 1.8.2.
                btn.textContent = idleLabel;
                applyCheckinSuccess(data);
            } else if (data.status === 'restore_available') {
                // Missed a few days: let the user choose before anything is charged.
                btn.disabled = false;
                btn.textContent = idleLabel;
                loadCheckinRestoreModal(data, { request: requestCheckin, onSuccess: applyCheckinSuccess });
            } else if (data.code) {
                // REST error (e.g. another check-in still in progress).
                btn.disabled = false;
                btn.textContent = idleLabel;
                InitUserEngineToast.show(iueEsc(data.message || InitUserEngineData.i18n.error), 'error');
            } else {
                btn.disabled = false;
                btn.textContent = InitUserEngineData.i18n.already_checked_in || 'Checked in';
                InitUserEngineToast.show(InitUserEngineData.i18n.already_checked_in, 'info');
            }
        })
        .catch(err => {
            console.error(err);
            btn.disabled = false;
            btn.textContent = idleLabel;
            InitUserEngineToast.show(InitUserEngineData.i18n.error, 'error');
        });
    });
}

// CHECKIN: keep a broken streak by spending Coin
// offer    = server answer with status 'restore_available' (streak, missed_days, cost, balance...)
// handlers = { request(payload) -> Promise<json>, onSuccess(json) }
function loadCheckinRestoreModal(offer, handlers) {
    const t         = InitUserEngineData.i18n || {};
    const labelCoin = InitUserEngineData.label_coin || 'Coin';

    const cost      = Math.max(0, parseInt(offer.cost, 10) || 0);
    const balance   = Math.max(0, parseInt(offer.balance, 10) || 0);
    const canAfford = balance >= cost;
    const costText  = cost > 0 ? `${iueFmt(cost)} ${labelCoin}` : (t.checkin_restore_free || 'Free');

    const confirmLabel = `${t.checkin_restore_confirm || 'Keep Streak'} (${costText})`;
    const skipLabel    = t.checkin_restore_skip || 'Reset Streak & Check In';

    // Same as the menu links: tuck the mini dashboard away while a modal is open.
    const dashboard = document.querySelector('.iue-dashboard');
    if (dashboard) dashboard.classList.remove('open');

    showUserEngineModal(t.checkin_restore_title || 'Keep Your Streak', `
        <div class="iue-streak-restore">
            <p class="iue-streak-restore-intro">${iueEsc(t.checkin_restore_intro || `You missed a few days. Spend ${labelCoin} to keep your streak going, or check in now and start over.`)}</p>

            <ul class="iue-streak-restore-list">
                <li><span>${iueEsc(t.checkin_restore_streak || 'Current streak')}</span><strong>${iueFmt(offer.streak)}</strong></li>
                <li><span>${iueEsc(t.checkin_restore_missed || 'Missed days')}</span><strong>${iueFmt(offer.missed_days)}</strong></li>
                <li><span>${iueEsc(t.checkin_restore_cost || 'Cost')}</span><strong>${iueEsc(costText)}</strong></li>
                <li><span>${iueEsc(t.checkin_restore_balance || 'Your balance')}</span><strong>${iueFmt(balance)} ${iueEsc(labelCoin)}</strong></li>
            </ul>

            ${canAfford ? '' : `<p class="iue-streak-restore-warning">${iueEsc(t.checkin_restore_insufficient || `Not enough ${labelCoin}.`)}</p>`}

            <div class="iue-streak-restore-actions">
                <button type="button" class="iue-btn" id="iue-streak-restore-confirm"${canAfford ? '' : ' disabled'}>${iueEsc(confirmLabel)}</button>
                <button type="button" class="iue-btn iue-btn-secondary" id="iue-streak-restore-skip">${iueEsc(skipLabel)}</button>
            </div>

            <p class="iue-streak-restore-note">${iueEsc(t.checkin_restore_note || 'Choosing to reset still checks you in today, but your streak restarts from 1.')}</p>
        </div>
    `, 'small');

    const confirmBtn = document.getElementById('iue-streak-restore-confirm');
    const skipBtn    = document.getElementById('iue-streak-restore-skip');
    if (!confirmBtn || !skipBtn) return;

    function submit(payload, pressedBtn, pressedLabel) {
        confirmBtn.disabled = true;
        skipBtn.disabled    = true;
        pressedBtn.textContent = t.checking_in || '...';

        handlers.request(payload)
        .then(res => {
            closeModal();

            if (res && res.status === 'success') {
                handlers.onSuccess(res);
            } else if (res && res.status === 'already_checked_in') {
                InitUserEngineToast.show(iueEsc(t.already_checked_in), 'info');
            } else {
                // Not enough balance, price changed, offer expired...: nothing was charged.
                // The Check In button is enabled again and will fetch a fresh offer.
                InitUserEngineToast.show(iueEsc((res && res.message) || t.error), 'error');
            }
        })
        .catch(err => {
            console.error('[Init User Engine] Streak restore error:', err);
            InitUserEngineToast.show(iueEsc(t.error), 'error');
            confirmBtn.disabled = !canAfford;
            skipBtn.disabled    = false;
            pressedBtn.textContent = pressedLabel;
        });
    }

    confirmBtn.addEventListener('click', () => {
        submit({ restore_streak: true, restore_cost: cost }, confirmBtn, confirmLabel);
    });

    skipBtn.addEventListener('click', () => {
        submit({}, skipBtn, skipLabel);
    });
}

// DAILY TASK (1.8.0: progress, claim, bonus)
const IUE_TASK_ICONS = {
    task: '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
    chat: '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.4A8 8 0 1 1 21 12z"/>',
    book: '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M8 7h7"/>',
    star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
    heart: '<path d="M12 20s-7-4.4-9-9a4.8 4.8 0 0 1 9-3 4.8 4.8 0 0 1 9 3c-2 4.6-9 9-9 9z"/>',
    gift: '<path d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13"/><path d="M12 7S10.5 3 8 3a2 2 0 0 0 0 4M12 7s1.5-4 4-4a2 2 0 0 1 0 4"/>',
    fire: '<path d="M12 21c4 0 7-2.8 7-6.8 0-3.4-2.2-5.5-4-7.7-.5 2-1.6 3-2.8 3.4C12.6 7 11 4.3 8.5 3c.3 3-2.4 5.2-3.3 7.4A6.8 6.8 0 0 0 12 21z"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    coin: '<circle cx="12" cy="12" r="9"/><path d="M14.5 9.5c-.4-.9-1.4-1.5-2.5-1.5-1.5 0-2.5.8-2.5 2s1 1.7 2.5 2 2.5.8 2.5 2-1 2-2.5 2c-1.1 0-2.1-.6-2.5-1.5M12 6v2m0 8v2"/>',
    eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    trophy: '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
    bookmark: '<path d="M6 3h12v18l-6-4-6 4z"/>',
    share: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
    pen: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m14 6 4 4"/>',
    paw: '<circle cx="5.5" cy="10" r="2"/><circle cx="9.5" cy="5.5" r="2"/><circle cx="14.5" cy="5.5" r="2"/><circle cx="18.5" cy="10" r="2"/><path d="M12 12c-3 0-6 4.5-6 6.5 0 1.5 1.3 2 2.5 2 1.5 0 2.3-.8 3.5-.8s2 .8 3.5.8c1.2 0 2.5-.5 2.5-2 0-2-3-6.5-6-6.5z"/>',
    dice: '<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1"/><circle cx="16" cy="16" r="1"/><circle cx="12" cy="12" r="1"/>',
    check: '<path d="M20 6 9 17l-5-5"/>'
};

function iueTaskIcon(name) {
    const path = IUE_TASK_ICONS[name] || IUE_TASK_ICONS.task;
    return `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${path}</svg>`;
}

function iueTaskRewards(rewards) {
    const r = rewards || {};
    const d = InitUserEngineData;
    const parts = [];
    if (r.coin > 0) parts.push(`<span class="iue-dt-chip iue-dt-chip-coin">+${iueFmt(r.coin)} ${iueEsc(d.label_coin || 'Coin')}</span>`);
    if (r.exp > 0) parts.push(`<span class="iue-dt-chip iue-dt-chip-exp">+${iueFmt(r.exp)} EXP</span>`);
    if (r.cash > 0) parts.push(`<span class="iue-dt-chip iue-dt-chip-cash">+${iueFmt(r.cash)} ${iueEsc(d.label_cash || 'Cash')}</span>`);
    return parts.join('');
}

// The badge may count more than claimable rewards (themes add their own reminders),
// so after a claim it goes down by the number of rewards claimed.
function iueDecreaseDailyTaskBadge(claimed) {
    document.querySelectorAll('.iue-menu-link[data-action="daily-task"]').forEach(link => {
        let badge = link.querySelector('.iue-badge');
        if (!badge) return;
        const count = Math.max(0, (parseInt(badge.textContent, 10) || 0) - claimed);
        if (count > 0) badge.textContent = String(count);
        else badge.remove();
    });
}

function renderDailyTasks(container, tasks) {
    const t = InitUserEngineData.i18n || {};
    const list = Array.isArray(tasks) ? tasks : [];

    if (list.length === 0) return renderError(container, iueEsc(t.daily_task_empty || 'No daily tasks found.'));

    const counted = list.filter(x => x.mode !== 'bonus');
    const doneCount = counted.filter(x => x.status === 'done' || x.status === 'claimed').length;
    const claimable = list.filter(x => x.status === 'claimable').length;
    const pct = counted.length ? Math.round(doneCount / counted.length * 100) : 0;
    const summary = String(t.daily_task_summary || '%1$d/%2$d done').replace('%1$d', doneCount).replace('%2$d', counted.length);

    const head = `
        <div class="iue-dt-head">
            <div class="iue-dt-head-text">
                <strong>${iueEsc(summary)}</strong>
                <span>${iueEsc(t.daily_task_reset || '')}</span>
            </div>
            ${claimable > 1 ? `<button type="button" class="iue-dt-btn iue-dt-claim-all" data-task="all">${iueEsc(t.daily_task_claim_all || 'Claim all')}</button>` : ''}
            <div class="iue-dt-head-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${pct}"><span style="width:${pct}%"></span></div>
        </div>`;

    const items = list.map(task => {
        const status = task.status || (task.completed ? 'done' : 'pending');
        const target = Math.max(1, parseInt(task.target, 10) || 1);
        const progress = Math.min(target, parseInt(task.progress, 10) || 0);
        const showBar = target > 1;
        const key = iueEsc(task.key || '');
        let action = '';

        if (status === 'claimable') {
            action = `<button type="button" class="iue-dt-btn iue-dt-claim" data-task="${key}">${iueEsc(t.daily_task_claim || 'Claim')}</button>`;
        } else if (status === 'claimed' || status === 'done') {
            action = `<span class="iue-dt-state iue-dt-state-done">${iueTaskIcon('check')}<span>${iueEsc(status === 'claimed' ? (t.daily_task_claimed || 'Claimed') : (t.daily_task_done || 'Done'))}</span></span>`;
        } else if (task.url) {
            action = `<a class="iue-dt-btn iue-dt-btn-ghost" href="${iueEsc(task.url)}">${iueEsc(t.daily_task_go || 'Go')}</a>`;
        } else if (task.mode === 'auto') {
            action = `<span class="iue-dt-state">${iueEsc(t.daily_task_auto || 'Auto')}</span>`;
        } else if (!showBar) {
            action = `<span class="iue-dt-state">${progress}/${target}</span>`;
        }

        return `
            <div class="iue-dt-item iue-dt-${iueEsc(status)}${task.mode === 'bonus' ? ' iue-dt-bonus' : ''}" data-task="${key}">
                <span class="iue-dt-icon">${iueTaskIcon(task.icon)}</span>
                <div class="iue-dt-main">
                    <div class="iue-dt-title">${iueEsc(task.title || 'Untitled task')}${task.vip_only ? ' <span class="iue-dt-vip">VIP</span>' : ''}</div>
                    ${task.description ? `<div class="iue-dt-desc">${iueEsc(task.description)}</div>` : ''}
                    ${showBar ? `<div class="iue-dt-progress"><div class="iue-dt-bar"><span style="width:${Math.round(progress / target * 100)}%"></span></div><em>${progress}/${target}</em></div>` : ''}
                    <div class="iue-dt-rewards">${iueTaskRewards(task.rewards || (task.reward ? { [task.reward.type === 'cash' ? 'cash' : 'coin']: task.reward.amount } : {}))}</div>
                </div>
                <div class="iue-dt-action">${action}</div>
            </div>`;
    }).join('');

    container.innerHTML = `<div class="iue-dt">${head}<div class="iue-dt-list">${items}</div></div>`;
}

function loadDailyTasks() {
    const endpoint = `${InitUserEngineData.rest_url}/daily-tasks`;
    const t = InitUserEngineData.i18n || {};

    showUserEngineModal(t.daily_task_title, `
        <div class="iue-loading">
            <svg width="30" height="30" viewBox="0 0 25 25" fill="none">
                <path d="M4.5 12.5a8 8 0 1 0 8-8" stroke="currentColor" stroke-width="1"/>
            </svg>
        </div>`);

    fetch(endpoint, {
        method: 'GET',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': InitUserEngineData.nonce }
    })
    .then(res => res.json())
    .then(res => {
        const container = document.querySelector('#iue-modal .iue-modal-body');
        if (!container) return;
        if (!Array.isArray(res)) return renderError(container, iueEsc(t.daily_task_load_error || 'Failed to load daily tasks.'));
        renderDailyTasks(container, res);
        bindDailyTaskClaims(container);
    })
    .catch(err => {
        console.error('[Init User Engine] Failed to load daily tasks:', err);
        const container = document.querySelector('#iue-modal .iue-modal-body');
        if (container) renderError(container, iueEsc(t.daily_task_load_error || 'Failed to load daily tasks.'));
    });
}

function bindDailyTaskClaims(container) {
    if (container.__iueDtBound) return;
    container.__iueDtBound = true;

    container.addEventListener('click', (e) => {
        const btn = e.target.closest('.iue-dt-claim, .iue-dt-claim-all');
        if (!btn || btn.disabled || !container.querySelector('.iue-dt')) return;
        e.preventDefault();
        claimDailyTask(container, btn.getAttribute('data-task'), btn);
    });
}

function claimDailyTask(container, key, btn) {
    const t = InitUserEngineData.i18n || {};
    container.querySelectorAll('.iue-dt-claim, .iue-dt-claim-all').forEach(b => { b.disabled = true; });
    btn.classList.add('is-loading');

    fetch(`${InitUserEngineData.rest_url}/daily-tasks/claim`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': InitUserEngineData.nonce },
        body: JSON.stringify({ key })
    })
    .then(res => res.json().then(data => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        if (!ok || !data || data.status !== 'claimed') {
            InitUserEngineToast.show(iueEsc((data && data.message) || t.error || 'Error!'), 'error');
            container.querySelectorAll('.iue-dt-claim, .iue-dt-claim-all').forEach(b => { b.disabled = false; });
            btn.classList.remove('is-loading');
            return;
        }

        IUEBalance.set({ coin: data.coin, cash: data.cash });
        if (typeof data.level !== 'undefined') updateUserLevelBadge(data.level);
        if (Array.isArray(data.tasks)) renderDailyTasks(container, data.tasks);
        iueDecreaseDailyTaskBadge(Array.isArray(data.claimed) ? data.claimed.length : 0);

        const gained = iueTaskRewards(data.rewards).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
        InitUserEngineToast.show(iueEsc(gained || t.reward_claimed || ''), 'success', { title: t.daily_task_claim_success || t.reward_claimed });

        document.dispatchEvent(new CustomEvent('iue:daily-task:claimed', { detail: data }));
        if (parseInt(data.level_up_count || 0, 10) > 0) {
            document.dispatchEvent(new CustomEvent('iue:level:up', { detail: data }));
        }
    })
    .catch(() => {
        InitUserEngineToast.show(iueEsc(t.error || 'Error!'), 'error');
        container.querySelectorAll('.iue-dt-claim, .iue-dt-claim-all').forEach(b => { b.disabled = false; });
        btn.classList.remove('is-loading');
    });
}

// INBOX
let currentInboxFilter = 'all';

function loadInbox(page = 1, filter = currentInboxFilter) {
    currentInboxFilter = filter;
    const perPage = 20;
    const endpoint = iueRestUrl('/inbox', { page, per_page: perPage, filter });
    const headers = {
        'Content-Type': 'application/json',
        'X-WP-Nonce': InitUserEngineData.nonce
    };

    showUserEngineModal(InitUserEngineData.i18n.inbox_title, `<div class="iue-loading"><svg width="30" height="30" viewBox="0 0 25 25" fill="none"><path d="M4.5 12.5a8 8 0 1 0 8-8" stroke="currentColor" stroke-width="1"/></svg></div>`, 'large');

    fetch(endpoint, { method: 'GET', credentials: 'include', headers })
        .then(res => res.json())
        .then(res => {
            const container = document.querySelector('#iue-modal .iue-modal-body');
            if (!container) return;

            const { data, total_pages, page } = res;

            if (!Array.isArray(data) || data.length === 0) {
                const isAll = filter === 'all';

                container.innerHTML = `
                    <div class="iue-empty-wrap">
                        <p class="iue-empty">
                            ${isAll
                                ? InitUserEngineData.i18n.no_messages
                                : (InitUserEngineData.i18n.no_messages_in_filter || 'No messages in this category.')
                            }
                        </p>
                        ${!isAll
                            ? `<button class="iue-back-all">${InitUserEngineData.i18n.view_all || 'View all messages'}</button>`
                            : ''
                        }
                    </div>
                `;

                if (!isAll) {
                    container.querySelector('.iue-back-all')
                        ?.addEventListener('click', () => loadInbox(1, 'all'));
                }

                return;
            }

            const listEl = document.createElement('div');
            listEl.className = 'iue-inbox-list';
            listEl.innerHTML = data.map(renderInboxItem).join('');

            const controls = `
                <div class="iue-inbox-controls">
                    <button class="iue-mark-all-read" type="button">${InitUserEngineData.i18n.mark_all_read}</button>
                    <button class="iue-delete-all" type="button">${InitUserEngineData.i18n.delete_all}</button>
                </div>
            `;

            const tabs = `
                <div class="iue-inbox-tabs">
                    <button data-filter="all" class="${filter==='all'?'active':''}">
                        ${InitUserEngineData.i18n.inbox_all || 'All'}
                    </button>
                    <button data-filter="unread" class="${filter==='unread'?'active':''}">
                        ${InitUserEngineData.i18n.inbox_unread || 'Unread'}
                    </button>
                    <button data-filter="system" class="${filter==='system'?'active':''}">
                        ${InitUserEngineData.i18n.inbox_system || 'System'}
                    </button>
                    <button data-filter="rewards" class="${filter==='rewards'?'active':''}">
                        ${InitUserEngineData.i18n.inbox_rewards || 'Rewards'}
                    </button>
                    <button data-filter="activity" class="${filter==='activity'?'active':''}">
                        ${InitUserEngineData.i18n.inbox_activity || 'Activity'}
                    </button>
                    <button data-filter="other" class="${filter==='other'?'active':''}">
                        ${InitUserEngineData.i18n.inbox_other || 'Other'}
                    </button>
                </div>
                `;

            container.innerHTML = tabs + controls;
            container.appendChild(listEl);

            const pagination = renderPagination({
                page,
                totalPages: total_pages,
                onClick: (p) => loadInbox(p, currentInboxFilter)
            });

            if (pagination) container.appendChild(pagination);

            attachInboxEvents(container);
            initUserEngineIcons(container);
        })
        .catch(err => {
            console.error('[Init User Engine] Failed to load inbox:', err);
            const container = document.querySelector('#iue-modal .iue-modal-body');
            if (container) {
                container.innerHTML = `<p class="iue-error">${InitUserEngineData.i18n.load_inbox_error}</p>`;
            }
        });
}

function renderInboxItem(entry) {
    const id = entry.id || 0;
    const title = entry.title || 'No title';
    const content = entry.content || ''; // server trả plain text (đã strip)
    const time = entry.time || '';
    const isRead = entry.status === 'read';
    const link = entry.link || null;
    const priorityClass = entry.priority === 'high' ? ' iue-high-priority' : '';
    // Chỉ hiện icon/kiểu ghim khi tin CHƯA đọc (xem UX v1.6.2) — tin đã đọc
    // coi như tin thường, tránh chiếm chỗ ở đầu modal Inbox. Backend đã tự
    // set pinned = 0 khi tin chuyển sang đã đọc; check thêm !isRead ở đây
    // chỉ để phòng hờ dữ liệu cũ (tin ghim + đã đọc từ trước bản v1.6.2).
    const pinnedClass = (entry.pinned && !isRead) ? ' iue-pinned' : '';
    const redeemCode = entry.metadata?.redeem_code ? String(entry.metadata.redeem_code) : '';

    // --- helpers ---
    const escRe = (s) => String(s).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    // highlight 1 lần đầu tiên gặp token (dùng tag tuỳ config)
    function highlightToken(rawText, token, tag = 'mark') {
        if (!rawText || !token) return rawText;
        const re = new RegExp(`\\b${escRe(token)}\\b`);
        return rawText.replace(re, (m) => `<${tag}>${m}</${tag}>`);
    }

    const highlightTag = (window.InitUserEngineUI?.highlightTag) || 'mark';

    // Chỉ áp dụng highlight khi CÓ redeem_code
    const contentHighlighted = redeemCode
        ? highlightToken(content, redeemCode, highlightTag)
        : content;

    const header = `
        <div class="iue-inbox-header">
            <strong>${title}</strong>
            <small>${time}</small>
        </div>
    `;

    const body = `<div class="iue-inbox-content">${contentHighlighted}</div>`;

    // Giữ NGUYÊN logic link như cũ
    const contentInner = header + body;
    const contentBlock = `
        <div class="iue-inbox-content-wrap">
            ${link
                ? `<a href="${link}" class="iue-inbox-link" target="_blank" rel="noopener noreferrer">${contentInner}</a>`
                : contentInner}
        </div>
    `;

    // Chỉ hiển thị CTA Redeem khi có redeem_code và có created_by
    const extraCta = (redeemCode && entry.metadata?.created_by) ? `
        <button class="iue-inbox-redeem-now"
                data-iue-redeem
                data-code="${redeemCode}">
            ${InitUserEngineData?.i18n?.redeem_now || 'Redeem now'}
        </button>
    ` : '';

    const actions = `
        <div class="iue-inbox-actions">
            ${extraCta}
            <button class="iue-inbox-more" data-id="${id}" aria-haspopup="true">
                <span class="iue-icon" data-iue-icon="more"></span>
            </button>
            <div class="iue-inbox-menu" data-id="${id}" hidden>
                <button class="iue-inbox-read" data-id="${id}" ${isRead ? 'disabled' : ''}>
                    ${InitUserEngineData?.i18n?.mark_as_read || 'Mark as read'}
                </button>
                <button class="iue-inbox-delete" data-id="${id}">
                    ${InitUserEngineData?.i18n?.delete || 'Delete'}
                </button>
            </div>
        </div>
    `;

    return `
        <div class="iue-inbox-item${isRead ? '' : ' iue-unread'}${priorityClass}${pinnedClass}" data-id="${id}">
            ${contentBlock}
            ${actions}
        </div>
    `;
}

function attachInboxEvents(container) {
    // Dropdown toggle
    container.querySelectorAll('.iue-inbox-more')?.forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            e.stopPropagation();
            const id = btn.dataset.id;
            if (!id) return;

            // Close all others
            document.querySelectorAll('.iue-inbox-menu').forEach(menu => {
                if (menu.dataset.id !== id) menu.hidden = true;
            });

            const menu = container.querySelector(`.iue-inbox-menu[data-id="${id}"]`);
            if (menu) {
                menu.hidden = !menu.hidden;
            }
        });
    });

    // Click outside to close all menus
    document.addEventListener('click', e => {
        if (!e.target.closest('.iue-inbox-actions')) {
            document.querySelectorAll('.iue-inbox-menu').forEach(menu => menu.hidden = true);
        }
    });

    // Xoá từng tin
    container.querySelectorAll('.iue-inbox-delete')?.forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            if (!id) return;
            deleteInboxItem(id, btn);
        });
    });

    // Đánh dấu đã đọc từng tin
    container.querySelectorAll('.iue-inbox-read')?.forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            if (!id) return;
            markInboxRead(id, btn);
        });
    });

    // Đánh dấu là đã đọc khi click vào link (nếu chưa đọc)
    container.querySelectorAll('.iue-inbox-link')?.forEach(link => {
        link.addEventListener('click', e => {
            const item = link.closest('.iue-inbox-item');
            if (!item || item.classList.contains('iue-unread') === false) return;

            const id = item.dataset.id;
            if (!id) return;

            // Gọi API đánh dấu đã đọc (nhưng không reload UI)
            fetch(`${InitUserEngineData.rest_url}/inbox/mark-read`, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': InitUserEngineData.nonce
                },
                body: JSON.stringify({ id })
            }).then(() => {
                item.classList.remove('iue-unread');
                updateInboxUnreadIndicator();
            });
        });
    });

    // Đánh dấu tất cả đã đọc
    const markAllBtn = container.querySelector('.iue-mark-all-read');
    if (markAllBtn) {
        setupConfirmableButton(markAllBtn, { onConfirm: markInboxAllRead });
    }

    // Xoá tất cả
    const deleteAllBtn = container.querySelector('.iue-delete-all');
    if (deleteAllBtn) {
        setupConfirmableButton(deleteAllBtn, { onConfirm: deleteInboxAll });
    }

    // Nhóm
    container.querySelectorAll('.iue-inbox-tabs button').forEach(btn => {
        btn.addEventListener('click', () => {
            loadInbox(1, btn.dataset.filter);
        });
    });
}

function deleteInboxItem(id, btn) {
    btn.disabled = true;
    fetch(`${InitUserEngineData.rest_url}/inbox/delete`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': InitUserEngineData.nonce
        },
        body: JSON.stringify({ id })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'deleted') {
            const el = btn.closest('.iue-inbox-item');
            if (el) el.remove();
            updateInboxUnreadIndicator();
        }
    })
    .catch(err => console.error('Delete inbox item failed', err));
}

function deleteInboxAll() {
    fetch(`${InitUserEngineData.rest_url}/inbox/delete-all`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': InitUserEngineData.nonce
        }
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'all_deleted') {
            InitUserEngineToast.show(InitUserEngineData.i18n.delete_all_success, 'success');
            loadInbox();
            updateInboxUnreadIndicator();
        }
    })
    .catch(err => {
        console.error('Delete all inbox failed', err);
        InitUserEngineToast.show(InitUserEngineData.i18n.error, 'error');
    });
}

function markInboxRead(id, btn) {
    btn.disabled = true;
    fetch(`${InitUserEngineData.rest_url}/inbox/mark-read`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': InitUserEngineData.nonce
        },
        body: JSON.stringify({ id })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'marked') {
            const el = btn.closest('.iue-inbox-item');
            if (el) el.classList.remove('iue-unread');
            updateInboxUnreadIndicator();
        }
    })
    .catch(err => console.error('Mark inbox read failed', err));
}

function markInboxAllRead() {
    fetch(`${InitUserEngineData.rest_url}/inbox/mark-all-read`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': InitUserEngineData.nonce
        }
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'all_marked') {
            InitUserEngineToast.show(InitUserEngineData.i18n.mark_all_read_success, 'success');
            loadInbox();
            updateInboxUnreadIndicator();
        }
    })
    .catch(err => console.error('Mark all inbox read failed', err));
}

function updateInboxUnreadIndicator() {
    const unreadDot = document.querySelector('.iue-unread-dot');
    const menuInbox = document.querySelector('.iue-menu-link[data-action="inbox"]');
    const badge     = menuInbox?.querySelector('.iue-badge');
    const avatar    = document.getElementById('init-user-engine-avatar');

    const stillUnread = document.querySelectorAll('.iue-inbox-item.iue-unread').length;

    if (stillUnread <= 0) {
        unreadDot?.remove();
        badge?.remove();
        avatar?.classList.remove('iue-has-unread');
    } else {
        // Nếu chưa có badge thì tạo luôn
        if (!badge) {
            const span = document.createElement('span');
            span.className = 'iue-badge';
            span.textContent = iueFmt(stillUnread);
            menuInbox?.querySelector('span')?.appendChild(span);
        } else {
            badge.textContent = iueFmt(stillUnread);
        }

        // Nếu chưa có dot thì tạo lại
        if (!unreadDot && avatar && !avatar.querySelector('.iue-unread-dot')) {
            const dot = document.createElement('span');
            dot.className = 'iue-unread-dot';
            avatar.appendChild(dot);
        }

        avatar?.classList.add('iue-has-unread');
    }
}

// LEVEL
function loadExpLog(page = 1) {
    // Level / EXP numbers: level badge of the dashboard, or the lazy placeholder (1.8.2), which
    // carries the same data-level / data-exp / data-exp-max so the log opens without fetching it.
    const badgeEl = document.querySelector('.iue-level-badge-link')
        || document.querySelector('.iue-dashboard[data-iue-lazy][data-level]');
    if (!badgeEl) {
        // Placeholder changed by a theme without the numbers: load the dashboard first.
        if (!IUEDashboard.isLoaded() && document.querySelector('.iue-dashboard')) {
            IUEDashboard.load().then((el) => {
                if (el && document.querySelector('.iue-level-badge-link')) loadExpLog(page);
            });
        }
        return;
    }

    const i18n = InitUserEngineData?.i18n || {};
    const currentExp = parseInt(badgeEl.dataset.exp || 0, 10);
    const currentLevel = parseInt(badgeEl.dataset.level || 1, 10);
    const expRequired = parseInt(badgeEl.dataset.expMax || (1000 + (currentLevel - 1) * 500), 10);
    const percent = Math.min(100, Math.round((currentExp / expRequired) * 100));
    const perPage = 20;

    const endpoint = iueRestUrl('/exp-log', { page, per_page: perPage });
    const headers = {
        'Content-Type': 'application/json',
        'X-WP-Nonce': InitUserEngineData.nonce
    };

    showUserEngineModal(i18n.exp_log_title || 'Experience Log', `<div class="iue-loading"><svg width="30" height="30" viewBox="0 0 25 25" fill="none"><path d="M4.5 12.5a8 8 0 1 0 8-8" stroke="currentColor" stroke-width="1"/></svg></div>`);

    fetch(endpoint, {
        method: 'GET',
        credentials: 'include',
        headers
    })
    .then(res => res.json())
    .then(res => {
        const container = document.querySelector('#iue-modal .iue-modal-body');
        if (!container) return;

        const { data, total_pages, page } = res;

        if (!Array.isArray(data)) {
            renderError(container, i18n.exp_log_load_fail || 'Failed to load experience log.');
            return;
        }

        const expBar = `
            <div class="iue-exp-progress">
                <div class="iue-exp-info">
                    ${('Level %d – %d / %d EXP').replace('%d', currentLevel).replace('%d', currentExp).replace('%d', expRequired)}
                </div>
                <div class="iue-exp-bar">
                    <div class="iue-exp-bar-fill" style="width:${percent}%"></div>
                </div>
            </div>
        `;

        const listEl = document.createElement('div');
        listEl.className = 'iue-exp-log-list';

        if (data.length === 0) {
            listEl.innerHTML = `<p class="iue-empty-log">${i18n.no_exp_log || 'No EXP activity yet.'}</p>`;
        } else {
            listEl.innerHTML = data.map(entry => renderExpLogItem(entry, i18n)).join('');
        }

        container.innerHTML = expBar;
        container.appendChild(listEl);

        const pagination = renderPagination({
            page,
            totalPages: total_pages,
            onClick: loadExpLog
        });

        if (pagination) container.appendChild(pagination);
    })
    .catch(err => {
        console.error('[Init User Engine] Failed to load EXP log:', err);
        const container = document.querySelector('#iue-modal .iue-modal-body');
        if (container) {
            renderError(container, i18n.exp_log_load_fail || 'Failed to load experience log.');
        }
    });
}

function renderExpLogItem(entry, i18n = {}) {
    const amount  = Math.abs(iueParse(entry.amount));
    const sign    = entry.change === 'deduct' ? '–' : '+';
    const message = entry.message || (i18n.exp_log_unknown || 'Unknown');
    const rawTime = entry.time || '';

    // Format chuỗi YYYY-MM-DD HH:mm:ss → đẹp hơn chút (VD: 24/06/2025 lúc 14:33)
    let formattedTime = rawTime;
    try {
        const [datePart, timePart] = rawTime.split(' ');
        const [y, m, d] = datePart.split('-');
        formattedTime = `${d}/${m}/${y} ${timePart}`;
    } catch (e) {
        // fallback giữ nguyên rawTime
    }

    return `
        <div class="iue-exp-log-item">
            <strong>${i18n.exp_log_exp || 'EXP'}</strong>: ${sign}${iueFmt(amount)} ${message} · ${formattedTime}
        </div>
    `;
}

// PROFILE
function loadEditProfileModal() {
    const t = InitUserEngineData.i18n || {};

    // Mở modal ngay kèm spinner (đồng bộ với các modal khác), rồi mới tải dữ liệu hồ sơ.
    showUserEngineModal(t.edit_profile_title || 'Edit Profile', `
        <div class="iue-loading iue-edit-profile-loading">
            <svg width="30" height="30" viewBox="0 0 25 25" fill="none">
                <path d="M4.5 12.5a8 8 0 1 0 8-8" stroke="currentColor" stroke-width="1"/>
            </svg>
        </div>`);

    // Chỉ render khi modal vẫn đang chờ dữ liệu này (chưa bị đóng hoặc thay bằng modal khác).
    const isStillLoading = () => !!document.querySelector('#iue-modal .iue-edit-profile-loading');

    fetch(`${InitUserEngineData.rest_url}/profile/me`, {
        credentials: 'include',
        headers: {
            'X-WP-Nonce': InitUserEngineData.nonce
        }
    })
    .then(res => {
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        return res.json();
    })
    .then(user => {
        if (!isStillLoading()) return;
        renderEditProfileModal(user, t);
    })
    .catch(err => {
        console.error('[Init User Engine] Failed to fetch profile:', err);
        if (!isStillLoading()) return;

        const container = document.querySelector('#iue-modal .iue-modal-body');
        if (container) {
            renderError(container, t.fetch_profile_failed || 'Could not load profile data.');
        }
        InitUserEngineToast.show(t.fetch_profile_failed || 'Could not load profile data.', 'error');
    });
}

function renderEditProfileModal(user, t) {
    const nameLimit = user.display_name_limit || {};
    const limits    = user.limits || {};
    const needCurrentPassword = user.require_current_password !== false;

    // Chỉ dựng khung HTML tĩnh; mọi giá trị của user được gán qua DOM (.value) bên dưới, không bao giờ nối chuỗi vào HTML.
    showUserEngineModal(t.edit_profile_title || 'Edit Profile', `
       <div class="iue-edit-profile-container">
           <div class="iue-form-group">
               <label for="iue-display-name">${t.display_name || 'Display Name'}</label>
               <input type="text" id="iue-display-name" placeholder="${t.display_name_placeholder || 'Your public display name'}" />
               <p class="iue-form-hint" id="iue-display-name-hint" hidden></p>
           </div>
           <div class="iue-form-group">
               <label for="iue-bio">${t.bio || 'Bio'}</label>
               <textarea id="iue-bio" rows="3" placeholder="${t.bio_placeholder || 'Short self introduction'}" aria-describedby="iue-bio-counter"></textarea>
               <p class="iue-form-hint iue-char-counter" id="iue-bio-counter" aria-live="polite"></p>
           </div>
           <div class="iue-form-group">
               <label for="iue-new-password">${t.new_password || 'New Password'}</label>
               <input type="password" id="iue-new-password" autocomplete="new-password" placeholder="${t.leave_blank_to_keep || 'Leave blank to keep current password'}" />
           </div>
           <div class="iue-form-group" id="iue-current-password-group" hidden>
               <label for="iue-current-password">${t.current_password || 'Current Password'}</label>
               <input type="password" id="iue-current-password" autocomplete="current-password" placeholder="${t.current_password_placeholder || 'Required to set a new password'}" />
           </div>
           <div class="iue-form-group">
               <label for="iue-facebook">Facebook</label>
               <input type="url" id="iue-facebook" placeholder="${t.facebook_placeholder || 'https://facebook.com/yourprofile'}" />
           </div>
           <div class="iue-form-group">
               <label for="iue-twitter">Twitter</label>
               <input type="url" id="iue-twitter" placeholder="${t.twitter_placeholder || 'https://twitter.com/yourhandle'}" />
           </div>
           <div class="iue-form-group">
               <label for="iue-discord">Discord</label>
               <input type="text" id="iue-discord" placeholder="${t.discord_placeholder || 'Your Discord username or invite'}" />
           </div>
           <div class="iue-form-group">
               <label for="iue-website">Website</label>
               <input type="url" id="iue-website" placeholder="${t.website_placeholder || 'https://yourwebsite.com'}" />
           </div>
           <div class="iue-form-group">
               <label for="iue-gender">${t.gender || 'Gender'}</label>
               <select id="iue-gender">
                   <option value="">${t.gender_unspecified || 'Prefer not to say'}</option>
                   <option value="male">${t.gender_male || 'Male'}</option>
                   <option value="female">${t.gender_female || 'Female'}</option>
                   <option value="other">${t.gender_other || 'Other'}</option>
               </select>
           </div>
           <div class="iue-form-group">
               <label for="iue-dob">${t.dob || 'Date of Birth'}</label>
               <input type="date" id="iue-dob" max="${iueTodayISO()}" />
           </div>
           <div class="iue-form-actions">
               <button id="iue-save-profile" class="iue-btn">${t.save || 'Save'}</button>
           </div>
       </div>
   `);

    const $ = (id) => document.getElementById(id);

    const fields = {
        display_name: $('iue-display-name'),
        bio: $('iue-bio'),
        new_password: $('iue-new-password'),
        current_password: $('iue-current-password'),
        facebook: $('iue-facebook'),
        twitter: $('iue-twitter'),
        discord: $('iue-discord'),
        website: $('iue-website'),
        gender: $('iue-gender'),
        dob: $('iue-dob')
    };

    if (!fields.display_name || !fields.bio) return;

    // Gán giá trị qua DOM để dấu nháy hay ký tự đặc biệt không phá vỡ HTML (chống XSS).
    fields.display_name.value = user.display_name || '';
    fields.bio.value          = user.bio || '';
    fields.facebook.value     = user.facebook || '';
    fields.twitter.value      = user.twitter || '';
    fields.discord.value      = user.discord || '';
    fields.website.value      = user.website || '';
    fields.dob.value          = /^\d{4}-\d{2}-\d{2}$/.test(user.dob || '') ? user.dob : '';
    fields.gender.value       = ['male', 'female', 'other'].includes(user.gender) ? user.gender : '';

    // Giới hạn độ dài (server vẫn kiểm tra lại và báo lỗi nếu vượt).
    const maxOf = (key) => {
        const n = parseInt(limits[key], 10);
        return n > 0 ? n : 0;
    };
    const setMax = (el, max) => {
        if (el && max > 0) el.setAttribute('maxlength', String(max));
    };

    // Tên cũ dài hơn giới hạn mới: không cắt tên đang có, chỉ chặn khi đổi tên.
    if ((user.display_name || '').length <= maxOf('display_name')) {
        setMax(fields.display_name, maxOf('display_name'));
    }
    setMax(fields.bio, maxOf('bio'));
    setMax(fields.discord, maxOf('discord'));
    setMax(fields.facebook, maxOf('url'));
    setMax(fields.twitter, maxOf('url'));
    setMax(fields.website, maxOf('url'));

    // Bộ đếm ký tự cho Bio.
    const bioCounter = $('iue-bio-counter');
    const bioMax     = maxOf('bio');
    const updateBioCounter = () => {
        if (!bioCounter || !bioMax) return;
        const len = fields.bio.value.length;
        bioCounter.textContent = `${iueFmt(len)} / ${iueFmt(bioMax)}`;
        bioCounter.classList.toggle('iue-char-counter-over', len > bioMax);
    };
    fields.bio.addEventListener('input', updateBioCounter);
    updateBioCounter();

    // Ô mật khẩu hiện tại chỉ hiện khi bắt đầu nhập mật khẩu mới.
    const currentGroup = $('iue-current-password-group');
    const toggleCurrentPassword = () => {
        if (!currentGroup) return;
        currentGroup.hidden = !(needCurrentPassword && fields.new_password.value !== '');
    };
    fields.new_password.addEventListener('input', toggleCurrentPassword);
    toggleCurrentPassword();

    const nameHint = $('iue-display-name-hint');

    // Giới hạn đổi tên hiển thị: khoá ô nhập khi chưa tới ngày được đổi, server vẫn kiểm tra lại.
    if (nameLimit.locked) {
        fields.display_name.disabled = true;
    }

    if (nameHint && nameLimit.notice) {
        nameHint.textContent = nameLimit.notice;
        nameHint.hidden = false;
        fields.display_name.setAttribute('aria-describedby', 'iue-display-name-hint');
    }

    const showFieldError = (message, fieldKey) => {
        InitUserEngineToast.show(iueEsc(message), 'error');

        const el = fieldKey && fields[fieldKey];
        if (el && !el.disabled) {
            if (fieldKey === 'current_password' && currentGroup) currentGroup.hidden = false;
            el.setAttribute('aria-invalid', 'true');
            el.focus();
        }
    };

    Object.values(fields).forEach((el) => {
        if (!el) return;
        el.addEventListener('input', () => el.removeAttribute('aria-invalid'));
    });

    const saveBtn = $('iue-save-profile');
    if (!saveBtn) return;

    saveBtn.addEventListener('click', () => {
        const dobValue = fields.dob.value;

        // Validate nhẹ phía client để phản hồi ngay, server vẫn là nơi validate chuẩn (authoritative).
        if (dobValue && dobValue > iueTodayISO()) {
            showFieldError(t.dob_future || 'Date of birth cannot be in the future.', 'dob');
            return;
        }

        if (bioMax && fields.bio.value.trim().length > bioMax) {
            showFieldError((t.field_too_long || '%1$s is too long (maximum %2$d characters).')
                .replace('%1$s', t.bio || 'Bio')
                .replace('%2$d', iueFmt(bioMax)), 'bio');
            return;
        }

        if (needCurrentPassword && fields.new_password.value !== '' && fields.current_password.value === '') {
            showFieldError(t.current_password_required || 'Please enter your current password to set a new one.', 'current_password');
            return;
        }

        const data = {
            display_name: fields.display_name.value.trim(),
            bio: fields.bio.value.trim(),
            new_password: fields.new_password.value,
            current_password: fields.current_password ? fields.current_password.value : '',
            facebook: fields.facebook.value.trim(),
            twitter: fields.twitter.value.trim(),
            discord: fields.discord.value.trim(),
            website: fields.website.value.trim(),
            gender: fields.gender.value,
            dob: dobValue
        };

        saveBtn.disabled = true;

        fetch(`${InitUserEngineData.rest_url}/profile/update`, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': InitUserEngineData.nonce
            },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(res => {
            if (res && res.success) {
                const saved = res.data || {};

                // Đổi mật khẩu tạo phiên đăng nhập mới: dùng nonce mới cho các request sau.
                if (saved.nonce) {
                    InitUserEngineData.nonce = saved.nonce;
                }

                InitUserEngineToast.show(
                    iueEsc(saved.password_changed
                        ? (t.password_changed || 'Profile updated. Your password was changed and your other devices were signed out.')
                        : (t.update_success || 'Profile updated successfully!')),
                    'success'
                );
                closeModal();

                if (saved.display_name) {
                    const nameEl = document.querySelector('#iue-dashboard-display-name');
                    if (nameEl) {
                        nameEl.textContent = saved.display_name;
                    }
                }
            } else {
                const field = res && res.data && typeof res.data.field === 'string' ? res.data.field : '';
                showFieldError((res && res.message) || (t.update_failed || 'Could not update profile.'), field);
                saveBtn.disabled = false;
            }
        })
        .catch(err => {
            console.error('[Init User Engine] Profile update error:', err);
            InitUserEngineToast.show(t.error_generic || 'An error occurred while updating.', 'error');
            saveBtn.disabled = false;
        });
    });
}

// REFERRAL
// referral_modal.js
function loadReferral() {
    const t = InitUserEngineData.i18n || {};
    const affCode = InitUserEngineData.referral_code || '';
    const rewards = InitUserEngineData.referral_rewards || {};
    const siteTitle = document.title;
    const baseUrl = location.origin;
    const referralUrl = `${baseUrl}/?aff=${affCode}`;

    const rewardHTML = `
        <div class="iue-referral-benefits">
            <h4>${t.referral_benefits || 'Referral Benefits'}</h4>
            <div class="iue-referral-benefit-row">
                <strong>${t.you_get || 'You get:'}</strong>
                +${iueFmt(rewards.ref_reward_coin || 0)} ${InitUserEngineData.label_coin}, 
                +${iueFmt(rewards.ref_reward_exp || 0)} EXP, 
                +${iueFmt(rewards.ref_reward_cash || 0)} ${InitUserEngineData.label_cash}
            </div>
            <div class="iue-referral-benefit-row">
                <strong>${t.friend_get || 'Your friend gets:'}</strong>
                +${iueFmt(rewards.ref_new_coin || 0)} ${InitUserEngineData.label_coin}, 
                +${iueFmt(rewards.ref_new_exp || 0)} EXP, 
                +${iueFmt(rewards.ref_new_cash || 0)} ${InitUserEngineData.label_cash}
            </div>
        </div>
    `;

    const modalHTML = `
        <div class="iue-referral-container">
            <h3 class="iue-referral-heading">
                ${t.referral_heading || 'Invite your friends and earn rewards'}
            </h3>

            <div class="iue-referral-box">
                <div class="iue-referral-code">${affCode}</div>
                <div class="iue-referral-code-label">
                    ${t.referral_code_label || 'Your Referral Code'}
                </div>
            </div>

            <div class="iue-referral-input-wrap">
                <input id="iue-referral-link" type="text" readonly value="${referralUrl}" />
                <button class="iue-referral-copy-btn" aria-label="Copy">
                    <span data-iue-icon="copy"></span>
                </button>
            </div>

            <div class="iue-referral-share">
                <p>${t.referral_share || 'Share via'}</p>
                <div class="iue-referral-socials">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(referralUrl)}"
                       target="_blank" rel="noopener" data-iue-icon="facebook" aria-label="Facebook"></a>

                    <a href="https://x.com/share?text=${encodeURIComponent(siteTitle)}&url=${encodeURIComponent(referralUrl)}"
                       target="_blank" rel="noopener" data-iue-icon="x" aria-label="X"></a>

                    <a href="https://mail.google.com/mail/?view=cm&fs=1&su=${encodeURIComponent(siteTitle)}&body=${encodeURIComponent(referralUrl)}"
                       target="_blank" rel="noopener" data-iue-icon="google" aria-label="Gmail"></a>

                    <a href="https://wa.me/?text=${encodeURIComponent(referralUrl)}"
                       target="_blank" rel="noopener" data-iue-icon="whatsapp" aria-label="WhatsApp"></a>

                    <a href="#" class="iue-referral-share-btn"
                       data-title="${siteTitle}"
                       data-text="${t.referral_text || 'Join me here!'}"
                       data-link="${referralUrl}"
                       data-iue-icon="share" aria-label="System Share"></a>
                </div>
            </div>

            ${rewardHTML}

            <div class="iue-referral-history">
                <h4>${t.referral_history || 'Your Referral History'}</h4>
                <div class="iue-referral-log" id="iue-referral-log">
                    <div class="iue-loading"><svg width="30" height="30" viewBox="0 0 25 25" fill="none"><path d="M4.5 12.5a8 8 0 1 0 8-8" stroke="currentColor" stroke-width="1"/></svg></div>
                </div>
            </div>
        </div>
    `;

    showUserEngineModal(t.referral_title || 'Invite Friends', modalHTML);
    initUserEngineIcons(document.querySelector('#iue-modal'));

    const copyBtn = document.querySelector('.iue-referral-copy-btn');
    const inputEl = document.getElementById('iue-referral-link');

    copyBtn?.addEventListener('click', () => {
        inputEl.select();
        document.execCommand('copy');
        InitUserEngineToast.show(t.referral_copied || 'Link copied!', 'success');
    });

    const webShareBtn = document.querySelector('.iue-referral-share-btn');
    if (webShareBtn && navigator.share) {
        webShareBtn.addEventListener('click', (e) => {
            e.preventDefault();
            navigator.share({
                title: webShareBtn.dataset.title,
                text: webShareBtn.dataset.text,
                url: webShareBtn.dataset.link
            }).catch(() => {});
        });
    }

    // Load referral log
    fetch(`${InitUserEngineData.rest_url}/referral-log`, {
        credentials: 'include',
        headers: {
            'X-WP-Nonce': InitUserEngineData.nonce
        }
    })
    .then(res => res.json())
    .then(data => {
        const container = document.getElementById('iue-referral-log');
        if (!data || !Array.isArray(data.data) || data.data.length === 0) {
            container.innerHTML = `<div class="iue-referral-empty">${t.no_referrals || 'No referral data yet.'}</div>`;
            return;
        }

        container.innerHTML = '<ul class="iue-referral-list">' + data.data.map(u => `
            <li>
                <strong>${u.username}</strong>
                <span class="iue-referral-date">${u.registered}</span>
            </li>
        `).join('') + '</ul>';
    })
    .catch(() => {
        document.getElementById('iue-referral-log').innerHTML = `<div class="iue-referral-error">${t.load_fail || 'Could not load referral history.'}</div>`;
    });
} 

// TOAST → assets/js/toast.js (1.8.0, loaded for guests too)

// TRANSACTION
function loadTransactionHistory(page = 1) {
    const perPage = 20;
    const endpoint = iueRestUrl('/transactions', { page, per_page: perPage });
    const headers = {
        'Content-Type': 'application/json',
        'X-WP-Nonce': InitUserEngineData.nonce
    };

    showUserEngineModal(InitUserEngineData.i18n.transaction_title, `
        <div class="iue-loading">
            <svg width="30" height="30" viewBox="0 0 25 25" fill="none">
                <path d="M4.5 12.5a8 8 0 1 0 8-8" stroke="currentColor" stroke-width="1"/>
            </svg>
        </div>`);

    fetch(endpoint, {
        method: 'GET',
        credentials: 'include',
        headers
    })
    .then(res => res.json())
    .then(res => {
        const container = document.querySelector('#iue-modal .iue-modal-body');
        if (!container) return;

        const { data, total_pages, page } = res;

        if (!Array.isArray(data)) return renderError(container, 'Invalid response format.');
        if (data.length === 0) return renderError(container, 'No transactions found.');

        const listEl = document.createElement('div');
        listEl.className = 'iue-transaction-list';
        listEl.innerHTML = data.map(renderTransactionItem).join('');

        container.innerHTML = '';
        container.appendChild(listEl);

        const pagination = renderPagination({
            page,
            totalPages: total_pages,
            onClick: loadTransactionHistory
        });

        if (pagination) container.appendChild(pagination);
    })
    .catch(err => {
        console.error('[Init User Engine] Failed to load transactions:', err);
        const container = document.querySelector('#iue-modal .iue-modal-body');
        if (container) renderError(container, 'Failed to load transaction history.');
    });
}

function renderError(container, message) {
    container.innerHTML = `<p class="iue-error">${message}</p>`;
}

function renderTransactionItem(entry) {
    const rawType  = entry.type || 'unknown';
    const type     = rawType.toLowerCase();
    const amount   = Math.abs(iueParse(entry.amount));
    const change   = (entry.change || '').trim();
    const sign     = change === '-' ? '–' : '+';
    const message  = entry.message || 'Unknown action';

    const label = type === 'cash'
        ? InitUserEngineData.label_cash || 'Cash'
        : InitUserEngineData.label_coin || 'Coin';

    const amountClass = change === '-' ? 'iue-amount-negative' : 'iue-amount-positive';

    const timeStr = entry.time || '???';

    return `
        <div class="iue-transaction-item">
            <div class="iue-trans-row">
                <span class="iue-trans-message">${message}</span>
                <span class="${amountClass}">${sign}${iueFmt(amount)} ${label}</span>
            </div>
            <div class="iue-trans-meta">${timeStr}</div>
        </div>
    `;
}

// VIP
function loadVipModal() {
    const t = InitUserEngineData.i18n || {};
    const labelCoin = InitUserEngineData.label_coin || 'Coin';
    const labelCash = InitUserEngineData.label_cash || 'Cash';
    const userIsVip = InitUserEngineData.is_vip || false;
    const vipExpiry = InitUserEngineData.vip_expiry || 0;
    const paymentCurrency = InitUserEngineData.vip_payment_currency || 'coin';
    const purchaseDisabled = !!InitUserEngineData.vip_purchase_disabled;
    const stackingDisabled = !!InitUserEngineData.vip_stacking_disabled;
    // 1.6.9: tính lại sau mỗi lần mua (mua xong là đã VIP).
    let blockedByStacking = stackingDisabled && userIsVip;

    const statusText = userIsVip
        ? (t.vip_until || 'VIP until') + ' ' + new Date(vipExpiry * 1000).toLocaleDateString()
        : (t.vip_not || 'Not a VIP');

    const coinPrices = InitUserEngineData.vip_prices || {};
    const cashPrices = InitUserEngineData.vip_cash_prices || {};

    const packageInfo = {
        1: { days: 7, label: t.vip_7d || 'VIP 7 days' },
        2: { days: 30, label: t.vip_30d || 'VIP 30 days' },
        3: { days: 90, label: t.vip_90d || 'VIP 90 days' },
        4: { days: 180, label: t.vip_180d || 'VIP 180 days' },
        5: { days: 360, label: t.vip_360d || 'VIP 360 days' },
        6: { days: 99999, label: t.vip_lifetime || 'VIP Lifetime' }
    };

    let currencySelector = '';
    if (paymentCurrency === 'both') {
        currencySelector = `
            <div class="iue-vip-currency-selector">
                <button type="button" class="iue-vip-currency-btn active" data-currency="coin">
                    ${t.vip_pay_with_coin || 'Pay with Coin'}
                </button>
                <button type="button" class="iue-vip-currency-btn" data-currency="cash">
                    ${t.vip_pay_with_cash || 'Pay with Cash'}
                </button>
            </div>
        `;
    }

    let noteHtml = `<p><strong>${t.vip_note_title || 'Note:'}</strong> ${t.vip_note_extend || 'VIP will be extended if purchased again before expiration.'}</p>`;
    if (purchaseDisabled) {
        noteHtml = `<p class="iue-vip-note--warning">${t.vip_purchase_disabled_note || 'VIP activation is currently disabled by the site admin.'}</p>`;
    } else if (blockedByStacking) {
        noteHtml = `<p class="iue-vip-note--warning">${t.vip_stacking_disabled_note || 'You already have an active VIP. Please wait until it expires before activating it again.'}</p>`;
    }

    showUserEngineModal(t.vip_title || 'VIP Membership', `
        <div class="iue-vip-container">
            <div class="iue-vip-current">
                <strong>${t.vip_status_prefix || 'Current status:'}</strong>
                <span class="iue-vip-status">${statusText}</span>
            </div>
            ${purchaseDisabled ? '' : currencySelector}
            <div class="iue-vip-grid"></div>
            <div class="iue-vip-note">
                ${noteHtml}
            </div>
        </div>
    `);

    const grid = document.querySelector('#iue-modal .iue-vip-grid');
    if (!grid) return;

    let activeCurrency = paymentCurrency === 'both' ? 'coin' : paymentCurrency;

    function renderGrid() {
        grid.innerHTML = '';

        if (purchaseDisabled) {
            grid.innerHTML = `<p class="iue-vip-disabled-text">${t.vip_purchase_disabled_note || 'VIP activation is currently disabled by the site admin.'}</p>`;
            return;
        }

        for (let i = 1; i <= 6; i++) {
            const info = packageInfo[i];

            // 1.6.9: luôn đọc số dư hiện tại (trước đây chụp 1 lần lúc mở modal,
            // nên sau khi mua / điểm danh trạng thái "đủ tiền" bị sai).
            const live = IUEBalance.get();
            let rawPrice, priceLabel, userBalance;
            if (activeCurrency === 'cash') {
                rawPrice = cashPrices['vip_cash_price_' + i];
                priceLabel = labelCash;
                userBalance = live.cash !== null ? live.cash : (parseInt(InitUserEngineData.user_cash, 10) || 0);
            } else {
                rawPrice = coinPrices['vip_price_' + i];
                priceLabel = labelCoin;
                userBalance = live.coin !== null ? live.coin : (parseInt(InitUserEngineData.user_coin, 10) || 0);
            }

            const price = parseInt(rawPrice || 0, 10);
            const isInactive = price <= 0 || blockedByStacking;
            const unaffordable = price > userBalance;

            const displayPrice = (price <= 0)
                ? `<span class="iue-vip-disabled-text">${t.vip_unavailable || 'Unavailable'}</span>`
                : `${price.toLocaleString()} <span>${priceLabel}</span>`;

            const buttonClass = ['iue-vip-buy-btn'];
            if (unaffordable || blockedByStacking) buttonClass.push('disabled');

            let buttonLabel = t.vip_buy_btn || 'Buy Now';
            if (price <= 0) buttonLabel = t.vip_unavailable || 'Unavailable';
            else if (blockedByStacking) buttonLabel = t.vip_active_already || 'Already VIP';

            const card = document.createElement('div');
            card.className = 'iue-vip-card' + (isInactive ? ' iue-vip-card--disabled' : '');
            card.dataset.package = i;
            card.innerHTML = `
                <div class="iue-vip-title">${info.label}</div>
                <div class="iue-vip-price">${displayPrice}</div>
                <button class="${buttonClass.join(' ')}" ${isInactive ? 'disabled' : ''}>
                    ${buttonLabel}
                </button>
            `;
            grid.appendChild(card);
        }

        grid.querySelectorAll('.iue-vip-buy-btn').forEach(btn => {
            btn.addEventListener('click', handlePurchase);
        });
    }

    function handlePurchase(e) {
        const btn = e.target;
        const card = btn.closest('.iue-vip-card');
        const packageId = parseInt(card.dataset.package, 10);
        if (!packageId || isNaN(packageId)) return;

        btn.disabled = true;

        fetch(`${InitUserEngineData.rest_url}/vip/purchase`, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': InitUserEngineData.nonce
            },
            body: JSON.stringify({
                package_id: packageId,
                currency: activeCurrency
            })
        })
        .then(res => res.json())
        .then(res => {
            if (res && res.success) {
                InitUserEngineData.is_vip = true;
                InitUserEngineData.vip_expiry = res.new_expiry;

                // 1.6.9: số dư thật từ server → cập nhật mọi nơi hiển thị Coin/Cash
                // (trước đây chỉ trừ trong bộ nhớ, thanh số dư không đổi).
                if (res.balances) {
                    IUEBalance.set(res.balances);
                } else {
                    IUEBalance.refresh().then(() => renderGrid());
                }

                blockedByStacking = stackingDisabled;
                if (blockedByStacking) {
                    const note = document.querySelector('#iue-modal .iue-vip-note');
                    if (note) {
                        note.innerHTML = `<p class="iue-vip-note--warning">${t.vip_stacking_disabled_note || 'You already have an active VIP. Please wait until it expires before activating it again.'}</p>`;
                    }
                }

                const vipStatus = document.querySelector('.iue-vip-status');
                if (vipStatus) {
                    const expiry = new Date(res.new_expiry * 1000).toLocaleDateString();
                    vipStatus.textContent = (t.vip_until || 'VIP until') + ' ' + expiry;
                }

                renderGrid();

                InitUserEngineToast.show(t.vip_purchase_success || 'VIP purchased successfully!', 'success');
            } else {
                const msg = (res && res.message) || (t.vip_purchase_fail || 'Could not purchase VIP package.');
                InitUserEngineToast.show(msg, 'error');
                btn.disabled = false;
                btn.textContent = t.vip_buy_btn || 'Buy Now';
            }
        })
        .catch(err => {
            console.error('[Init User Engine] VIP purchase error:', err);
            InitUserEngineToast.show(t.vip_error_generic || 'An error occurred during VIP purchase.', 'error');
            btn.disabled = false;
            btn.textContent = t.vip_buy_btn || 'Buy Now';
        });
    }

    if (paymentCurrency === 'both') {
        document.querySelectorAll('.iue-vip-currency-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.iue-vip-currency-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeCurrency = btn.dataset.currency;
                renderGrid();
            });
        });
    }

    // 1.6.9: số dư đổi ở nơi khác (tab khác, header đồng bộ...) khi modal đang mở → vẽ lại.
    const onBalanceChange = () => {
        if (!grid.isConnected) {
            document.removeEventListener('iue:balance:change', onBalanceChange);
            return;
        }
        renderGrid();
    };
    document.addEventListener('iue:balance:change', onBalanceChange);

    renderGrid();
}

// EXCHANGE: Cash <-> Coin
function loadExchangeModal() {
    const t = InitUserEngineData.i18n || {};
    const rateCashToCoin = parseFloat(InitUserEngineData.rate_coin_per_cash || 0);
    const rateCoinToCash = parseFloat(InitUserEngineData.rate_cash_per_coin || 0);
    const labelCoin = InitUserEngineData.label_coin || 'Coin';
    const labelCash = InitUserEngineData.label_cash || 'Cash';

    const hasCashToCoin = rateCashToCoin > 0;
    const hasCoinToCash = rateCoinToCash > 0;

    if (!hasCashToCoin && !hasCoinToCash) {
        showUserEngineModal(t.exchange_title || 'Exchange', `
            <div class="iue-exchange-disabled">
                <p>${t.exchange_disabled || 'Exchange is currently disabled.'}</p>
            </div>
        `, 'small');
        return;
    }

    const currentCoin = (() => {
        const el = document.querySelector('.iue-value-coin');
        return el ? iueParse(el.textContent) : 0;
    })();

    const currentCash = (() => {
        const el = document.querySelector('.iue-value-cash');
        return el ? iueParse(el.textContent) : 0;
    })();

    let direction = hasCashToCoin ? 'cash_to_coin' : 'coin_to_cash';

    const html = `
        <div class="iue-exchange-box">
            <div class="iue-exchange-toggle">
                <button type="button" class="iue-exchange-tab ${direction === 'cash_to_coin' ? 'active' : ''}" 
                    data-dir="cash_to_coin" ${!hasCashToCoin ? 'disabled' : ''}>
                    ${labelCash} → ${labelCoin}
                </button>
                <button type="button" class="iue-exchange-tab ${direction === 'coin_to_cash' ? 'active' : ''}" 
                    data-dir="coin_to_cash" ${!hasCoinToCash ? 'disabled' : ''}>
                    ${labelCoin} → ${labelCash}
                </button>
            </div>

            <div class="iue-exchange-rate" id="iue-exchange-rate-display"></div>

            <div class="iue-exchange-balance">
                <div>${labelCash}: <strong class="iue-ex-balance-cash">${currentCash.toLocaleString()}</strong></div>
                <div>${labelCoin}: <strong class="iue-ex-balance-coin">${currentCoin.toLocaleString()}</strong></div>
            </div>

            <div class="iue-form-group">
                <label for="iue-exchange-amount" id="iue-exchange-label"></label>
                <div class="iue-exchange-input-row">
                    <input type="number" id="iue-exchange-amount" min="1" step="1" placeholder="0" />
                    <button type="button" class="iue-btn iue-btn-mini" id="iue-exchange-max">${t.exchange_max || 'Max'}</button>
                </div>
            </div>

            <div class="iue-exchange-preview">
                <span>${t.exchange_receive || 'You will receive'}:</span>
                <strong><span id="iue-exchange-result">0</span> <span id="iue-exchange-result-label"></span></strong>
            </div>

            <div class="iue-form-actions">
                <button id="iue-exchange-submit" class="iue-btn">${t.exchange_submit || 'Convert'}</button>
            </div>

            <p class="iue-exchange-note">
                ${t.exchange_note || 'Conversion is irreversible. Please review before confirming.'}
            </p>
        </div>
    `;

    showUserEngineModal(t.exchange_title || 'Exchange', html, 'small');

    const tabs = document.querySelectorAll('.iue-exchange-tab');
    const rateDisplay = document.getElementById('iue-exchange-rate-display');
    const labelEl = document.getElementById('iue-exchange-label');
    const resultLabel = document.getElementById('iue-exchange-result-label');
    const input = document.getElementById('iue-exchange-amount');
    const receiveEl = document.getElementById('iue-exchange-result');
    const btnMax = document.getElementById('iue-exchange-max');
    const btnSubmit = document.getElementById('iue-exchange-submit');

    function updateUI() {
        const isCashToCoin = direction === 'cash_to_coin';
        const rate = isCashToCoin ? rateCashToCoin : rateCoinToCash;
        const fromLabel = isCashToCoin ? labelCash : labelCoin;
        const toLabel = isCashToCoin ? labelCoin : labelCash;

        rateDisplay.innerHTML = `<strong>${t.exchange_rate || 'Rate'}:</strong> 1 ${fromLabel} → ${rate} ${toLabel}`;
        labelEl.textContent = `${t.exchange_amount || 'Amount'} (${fromLabel})`;
        resultLabel.textContent = toLabel;
        receiveEl.textContent = '0';
        input.value = '';

        tabs.forEach(tab => {
            tab.classList.toggle('active', tab.dataset.dir === direction);
        });
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            if (tab.disabled) return;
            direction = tab.dataset.dir;
            updateUI();
        });
    });

    function recompute() {
        const val = Math.max(0, parseInt(input.value || '0', 10));
        const isCashToCoin = direction === 'cash_to_coin';
        const rate = isCashToCoin ? rateCashToCoin : rateCoinToCash;
        const result = Math.floor(val * rate);
        receiveEl.textContent = result.toLocaleString('vi-VN');
    }

    input?.addEventListener('input', recompute);

    btnMax?.addEventListener('click', () => {
        const isCashToCoin = direction === 'cash_to_coin';
        const max = isCashToCoin ? currentCash : currentCoin;
        input.value = String(max);
        recompute();
    });

    btnSubmit?.addEventListener('click', () => {
        const amount = parseInt(input.value || '0', 10);
        const isCashToCoin = direction === 'cash_to_coin';
        const rate = isCashToCoin ? rateCashToCoin : rateCoinToCash;

        if (!amount || amount <= 0) {
            InitUserEngineToast.show(t.exchange_invalid || 'Enter a valid amount.', 'warning');
            return;
        }

        const maxBalance = isCashToCoin ? currentCash : currentCoin;
        if (amount > maxBalance) {
            const msg = isCashToCoin 
                ? (t.exchange_insufficient || 'Not enough Cash.') 
                : (t.exchange_insufficient_coin || 'Not enough Coin.');
            InitUserEngineToast.show(msg, 'error');
            return;
        }

        btnSubmit.disabled = true;
        btnSubmit.textContent = t.exchange_processing || 'Processing...';

        const endpoint = isCashToCoin ? '/exchange' : '/exchange-reverse';
        const bodyKey = isCashToCoin ? 'cash' : 'coin';

        fetch(`${InitUserEngineData.rest_url}${endpoint}`, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': InitUserEngineData.nonce
            },
            body: JSON.stringify({ [bodyKey]: amount })
        })
        .then(res => res.json())
        .then(res => {
            if (res && res.status === 'exchanged') {
                IUEBalance.set(res.balances || {});

                InitUserEngineToast.show(t.exchange_success || 'Exchanged successfully!', 'success');
                closeModal();
            } else {
                const msg = (res && (res.message || res.code)) || (t.exchange_error || 'Exchange failed.');
                InitUserEngineToast.show(msg, 'error');
                btnSubmit.disabled = false;
                btnSubmit.textContent = t.exchange_submit || 'Convert';
            }
        })
        .catch(err => {
            console.error('[Init User Engine] Exchange error:', err);
            InitUserEngineToast.show(t.exchange_error || 'Exchange failed.', 'error');
            btnSubmit.disabled = false;
            btnSubmit.textContent = t.exchange_submit || 'Convert';
        });
    });

    updateUI();
    initUserEngineIcons(document.getElementById('iue-modal'));
}

function loadRedeemModal() {
    const t = InitUserEngineData.i18n || {};
    const labelCoin = InitUserEngineData.label_coin || 'Coin';
    const labelCash = InitUserEngineData.label_cash || 'Cash';

    // UI modal
    showUserEngineModal(
        t.redeem_title || 'Redeem Code',
        `
        <div class="iue-redeem-box">
            <div class="iue-form-group">
                <input type="text" id="iue-redeem-input" class="iue-input"
                       placeholder="${t.redeem_placeholder || 'Enter redeem code...'}" />
            </div>

            <div class="iue-form-actions">
                <button id="iue-redeem-submit" class="iue-btn">
                    ${t.redeem_submit || 'Redeem'}
                </button>
            </div>

            <p class="iue-redeem-note">
                ${t.redeem_you_will_receive || 'You will receive:'}
                <span class="iue-muted">${labelCoin}, ${labelCash}</span>
            </p>
        </div>
        `,
        'small'
    );

    initUserEngineIcons(document.getElementById('iue-modal'));

    const input  = document.getElementById('iue-redeem-input');
    const submit = document.getElementById('iue-redeem-submit');

    function doRedeem() {
        const code = (input.value || '').trim();
        if (!code) {
            InitUserEngineToast.show(t.redeem_empty || 'Please enter a redeem code.', 'warning');
            input.focus();
            return;
        }

        submit.disabled = true;
        const originalText = submit.textContent;
        submit.textContent = t.redeem_processing || 'Processing...';

        fetch(`${InitUserEngineData.rest_url}/redeem-code`, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': InitUserEngineData.nonce
            },
            body: JSON.stringify({ code })
        })
        .then(res => res.json())
        .then(res => {
            if (res && res.success) {
                // 1.6.9: dùng số dư thật từ server (đã gồm bonus VIP). Bản cũ cộng
                // res.coin vào số đang hiển thị nên lệch khi có bonus VIP, và cộng
                // trùng nếu số dư đã được đồng bộ qua header.
                if (res.balances) {
                    IUEBalance.set(res.balances);
                } else {
                    IUEBalance.refresh();
                }

                InitUserEngineToast.show(t.redeem_success || 'Redeem successful!', 'success');

                // phát event cho hiệu ứng nếu muốn nghe bên ngoài
                document.dispatchEvent(new CustomEvent('iue:redeem:success', { detail: res }));

                closeModal();
            } else {
                // map message từ server về i18n client nếu có
                const msg = (res && res.message) || t.redeem_error || 'Failed to redeem code.';
                // ưu tiên các key đã định nghĩa
                let uiMsg = msg;
                if (/Invalid redeem code/i.test(msg)) uiMsg = t.redeem_invalid || msg;
                else if (/expired/i.test(msg))      uiMsg = t.redeem_expired || msg;
                else if (/not active yet/i.test(msg)) uiMsg = t.redeem_not_started || msg;
                else if (/used up/i.test(msg))      uiMsg = t.redeem_used_up || msg;
                else if (/already been used/i.test(msg)) uiMsg = t.redeem_used || msg;
                else if (/assigned to another user/i.test(msg)) uiMsg = t.redeem_assigned_other || msg;

                InitUserEngineToast.show(uiMsg, 'error');
                submit.disabled = false;
                submit.textContent = originalText;
                input.focus();
            }
        })
        .catch(err => {
            console.error('[Init User Engine] Redeem error:', err);
            InitUserEngineToast.show(t.redeem_error || 'Failed to redeem code.', 'error');
            submit.disabled = false;
            submit.textContent = originalText;
        });
    }

    // click nút
    submit?.addEventListener('click', doRedeem);

    // enter để submit
    input?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            doRedeem();
        }
    });

    // auto focus
    setTimeout(() => input?.focus(), 50);
}

function loadRedeemVipModal() {
    const t = InitUserEngineData.i18n || {};

    // UI modal
    showUserEngineModal(
        t.redeem_vip_title || 'Redeem VIP Code',
        `
        <div class="iue-redeem-box">
            <div class="iue-form-group">
                <input type="text" id="iue-redeem-vip-input" class="iue-input"
                       placeholder="${t.redeem_vip_placeholder || 'Enter VIP code...'}" />
            </div>

            <div class="iue-form-actions">
                <button id="iue-redeem-vip-submit" class="iue-btn">
                    ${t.redeem_submit || 'Redeem'}
                </button>
            </div>

            <p class="iue-redeem-note">
                ${t.redeem_vip_you_will_receive || 'You will receive VIP membership days.'}
            </p>
        </div>
        `,
        'small'
    );

    initUserEngineIcons(document.getElementById('iue-modal'));

    const input  = document.getElementById('iue-redeem-vip-input');
    const submit = document.getElementById('iue-redeem-vip-submit');

    function doRedeemVip() {
        const code = (input.value || '').trim();
        if (!code) {
            InitUserEngineToast.show(t.redeem_empty || 'Please enter a redeem code.', 'warning');
            input.focus();
            return;
        }

        submit.disabled = true;
        const originalText = submit.textContent;
        submit.textContent = t.redeem_processing || 'Processing...';

        fetch(`${InitUserEngineData.rest_url}/redeem-vip-code`, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': InitUserEngineData.nonce
            },
            body: JSON.stringify({ code })
        })
        .then(res => res.json())
        .then(res => {
            if (res && res.success) {
                InitUserEngineData.is_vip = true;
                if (typeof res.new_expiry !== 'undefined') {
                    InitUserEngineData.vip_expiry = res.new_expiry;
                }

                InitUserEngineToast.show(t.redeem_vip_success || 'VIP code redeemed successfully!', 'success');

                document.dispatchEvent(new CustomEvent('iue:redeem-vip:success', { detail: res }));

                closeModal();
            } else {
                const msg = (res && res.message) || t.redeem_error || 'Failed to redeem code.';
                let uiMsg = msg;
                if (/Invalid VIP code/i.test(msg)) uiMsg = t.redeem_invalid || msg;
                else if (/expired/i.test(msg))      uiMsg = t.redeem_expired || msg;
                else if (/not active yet/i.test(msg)) uiMsg = t.redeem_not_started || msg;
                else if (/used up/i.test(msg))      uiMsg = t.redeem_used_up || msg;
                else if (/already been used/i.test(msg)) uiMsg = t.redeem_used || msg;
                else if (/assigned to another user/i.test(msg)) uiMsg = t.redeem_assigned_other || msg;
                else if (/currently disabled/i.test(msg)) uiMsg = t.vip_purchase_disabled_note || msg;
                else if (/already have an active VIP/i.test(msg)) uiMsg = t.vip_stacking_disabled_note || msg;

                InitUserEngineToast.show(uiMsg, 'error');
                submit.disabled = false;
                submit.textContent = originalText;
                input.focus();
            }
        })
        .catch(err => {
            console.error('[Init User Engine] Redeem VIP error:', err);
            InitUserEngineToast.show(t.redeem_error || 'Failed to redeem code.', 'error');
            submit.disabled = false;
            submit.textContent = originalText;
        });
    }

    // click nút
    submit?.addEventListener('click', doRedeemVip);

    // enter để submit
    input?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            doRedeemVip();
        }
    });

    // auto focus
    setTimeout(() => input?.focus(), 50);
}

// UTILS
function renderPagination({ page, totalPages, onClick, maxVisible = 5 }) {
    if (totalPages <= 1) return null;

    const wrapper = document.createElement('div');
    wrapper.className = 'iue-pagination';

    // Helper để tạo nút
    function createButton(label, pageNum, isActive = false, isDisabled = false) {
        const btn = document.createElement('button');
        btn.textContent = label;
        btn.className = 'iue-page-btn';
        if (isActive) btn.classList.add('active');
        if (isDisabled) btn.disabled = true;

        if (!isDisabled && pageNum !== page) {
            btn.addEventListener('click', () => onClick(pageNum));
        }

        return btn;
    }

    // Prev
    wrapper.appendChild(createButton('«', page - 1, false, page === 1));

    // Logic hiển thị các trang
    let start = Math.max(1, page - Math.floor(maxVisible / 2));
    let end = start + maxVisible - 1;
    if (end > totalPages) {
        end = totalPages;
        start = Math.max(1, end - maxVisible + 1);
    }

    if (start > 1) {
        wrapper.appendChild(createButton('1', 1));
        if (start > 2) {
            const dot = document.createElement('span');
            dot.textContent = '…';
            dot.className = 'iue-pagination-dots';
            wrapper.appendChild(dot);
        }
    }

    for (let i = start; i <= end; i++) {
        wrapper.appendChild(createButton(i, i, i === page));
    }

    if (end < totalPages) {
        if (end < totalPages - 1) {
            const dot = document.createElement('span');
            dot.textContent = '…';
            dot.className = 'iue-pagination-dots';
            wrapper.appendChild(dot);
        }
        wrapper.appendChild(createButton(totalPages, totalPages));
    }

    // Next
    wrapper.appendChild(createButton('»', page + 1, false, page === totalPages));

    return wrapper;
}

function updateUserLevelBadge(level) {
    const badge = document.querySelector('.iue-badge-level');
    if (!badge) return;

    const levelNumEl = badge.querySelector('.iue-badge-number');
    const svg = badge.querySelector('svg');

    // Update level number
    if (levelNumEl) {
        levelNumEl.textContent = 'Lv.' + level;
    }

    // Update fill color
    if (svg) {
        let fill = '#FFD700'; // default
        if (level >= 100) fill = '#00bcd4';
        else if (level >= 50) fill = '#5bc0de';
        else if (level >= 25) fill = '#C0C0C0';
        else if (level >= 10) fill = '#CD7F32';
        svg.setAttribute('fill', fill);
    }
}

function setupConfirmableButton(button, options = {}) {
    const {
        confirmText = InitUserEngineData.i18n.confirm_action || 'Click again to confirm',
        resetAfter = 5000,
        onConfirm = () => {}
    } = options;

    let confirming = false;
    let timeout;

    function reset() {
        if (!confirming) return;
        confirming = false;
        button.classList.remove('iue-confirming');
        button.textContent = button.dataset.originalText;
        clearTimeout(timeout);
        document.removeEventListener('click', outsideClickHandler);
    }

    function outsideClickHandler(e) {
        if (!button.contains(e.target)) {
            reset();
        }
    }

    button.dataset.originalText = button.textContent;

    button.addEventListener('click', function handleClick(e) {
        e.stopPropagation();
        if (confirming) {
            reset();
            onConfirm();
        } else {
            confirming = true;
            button.classList.add('iue-confirming');
            button.textContent = confirmText;

            document.addEventListener('click', outsideClickHandler);
            timeout = setTimeout(reset, resetAfter);
        }
    });
}

// Escape text before it goes into an innerHTML template
const iueEsc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[c]));

// Number formatting helpers
const iueFmt = (n) => {
  const v = typeof n === 'string' ? parseInt(n.replace(/[^\d-]/g, ''), 10) : Number(n);
  return Number.isFinite(v) ? v.toLocaleString('vi-VN') : '0';
};
const iueParse = (text) => parseInt(String(text || '0').replace(/[^\d-]/g, ''), 10) || 0;

// =====================================================================
// Live balance sync (1.6.9)
//
// One place that keeps every Coin/Cash number on the page in sync:
//   - every element with class .iue-value-coin / .iue-value-cash,
//     or with data-iue-balance="coin|cash"
//   - InitUserEngineData.user_coin / user_cash (used by the VIP modal)
//
// The server sends X-IUE-Coin / X-IUE-Cash headers on any REST or AJAX
// response that changed the signed-in user's balance (check-in, VIP,
// exchange, theme shops, games...). fetch() and XMLHttpRequest are
// observed (headers only, the body is never touched), so features update
// the balance without any extra code. Other open tabs follow through
// BroadcastChannel, and a page restored from the back/forward cache asks
// GET /balance for the real numbers.
//
// Public API: window.InitUserEngineBalance.set({ coin, cash }), .get(),
// .refresh(). Event: 'iue:balance:change' on document, detail { coin, cash, changed }.
// =====================================================================
const IUEBalance = (() => {
    const CURRENCIES = ['coin', 'cash'];
    const state = { coin: null, cash: null };
    let channel = null;

    const data = window.InitUserEngineData || {};
    if (typeof data.user_coin !== 'undefined') state.coin = parseInt(data.user_coin, 10) || 0;
    if (typeof data.user_cash !== 'undefined') state.cash = parseInt(data.user_cash, 10) || 0;

    try {
        if ('BroadcastChannel' in window && data.current_user) {
            channel = new BroadcastChannel('iue-balance-' + data.current_user);
            channel.onmessage = (e) => {
                if (e && e.data && typeof e.data === 'object') set(e.data, { broadcast: false });
            };
        }
    } catch (_) {
        channel = null;
    }

    function toValue(v) {
        if (v === null || typeof v === 'undefined' || v === '') return null;
        const n = typeof v === 'number' ? v : parseInt(String(v).replace(/[^\d-]/g, ''), 10);
        return Number.isFinite(n) && n >= 0 ? Math.floor(n) : null;
    }

    function render(currency, value) {
        const nodes = document.querySelectorAll('.iue-value-' + currency + ', [data-iue-balance="' + currency + '"]');
        nodes.forEach((el) => {
            el.textContent = iueFmt(value);
            el.setAttribute('data-value', String(value));
        });
    }

    function set(next, opts = {}) {
        if (!next || typeof next !== 'object') return get();

        const changed = {};
        CURRENCIES.forEach((cur) => {
            const v = toValue(next[cur]);
            if (v === null) return;
            if (state[cur] !== v) changed[cur] = v;
            state[cur] = v;
            render(cur, v);
        });

        if (window.InitUserEngineData) {
            if (state.coin !== null) window.InitUserEngineData.user_coin = state.coin;
            if (state.cash !== null) window.InitUserEngineData.user_cash = state.cash;
        }

        if (Object.keys(changed).length) {
            document.dispatchEvent(new CustomEvent('iue:balance:change', {
                detail: { coin: state.coin, cash: state.cash, changed }
            }));
            if (channel && opts.broadcast !== false) {
                try { channel.postMessage({ coin: state.coin, cash: state.cash }); } catch (_) {}
            }
        }

        return get();
    }

    function get() {
        return { coin: state.coin, cash: state.cash };
    }

    function fromHeaderValues(coin, cash) {
        if (coin === null && cash === null) return;
        set({ coin, cash });
    }

    const originalFetch = window.fetch ? window.fetch.bind(window) : null;

    let refreshing = null;
    function refresh() {
        if (refreshing) return refreshing;
        if (!data.rest_url || !originalFetch) return Promise.resolve(get());

        refreshing = originalFetch(data.rest_url + '/balance', {
            method: 'GET',
            credentials: 'include',
            cache: 'no-store',
            headers: { 'X-WP-Nonce': data.nonce || '' }
        })
            .then((res) => (res.ok ? res.json() : null))
            .then((json) => (json ? set(json) : get()))
            .catch(() => get())
            .finally(() => { refreshing = null; });

        return refreshing;
    }

    // --- Observe fetch() (headers only) ---
    if (originalFetch && !window.fetch.__iueBalanceSync) {
        const wrapped = function () {
            return originalFetch.apply(null, arguments).then((res) => {
                try {
                    if (res && res.headers) {
                        fromHeaderValues(res.headers.get('X-IUE-Coin'), res.headers.get('X-IUE-Cash'));
                    }
                } catch (_) {}
                return res;
            });
        };
        wrapped.__iueBalanceSync = true;
        window.fetch = wrapped;
    }

    // --- Observe XMLHttpRequest (jQuery, UIkit util.ajax...) ---
    const XHR = window.XMLHttpRequest;
    if (XHR && XHR.prototype && !XHR.prototype.__iueBalanceSync) {
        const originalSend = XHR.prototype.send;
        XHR.prototype.send = function () {
            this.addEventListener('load', function () {
                try {
                    // getAllResponseHeaders() only lists readable headers, so it never
                    // logs "unsafe header" warnings on cross-origin requests.
                    const raw = this.getAllResponseHeaders() || '';
                    const coin = /^x-iue-coin:\s*(\d+)/im.exec(raw);
                    const cash = /^x-iue-cash:\s*(\d+)/im.exec(raw);
                    fromHeaderValues(coin ? coin[1] : null, cash ? cash[1] : null);
                } catch (_) {}
            });
            return originalSend.apply(this, arguments);
        };
        XHR.prototype.__iueBalanceSync = true;
    }

    // A page restored from the back/forward cache shows old numbers: ask the server.
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) refresh();
    });

    return { set, get, refresh };
})();

window.InitUserEngineBalance = IUEBalance;

// Ngày hôm nay theo local time, định dạng YYYY-MM-DD (dùng làm max cho input[type=date])
const iueTodayISO = () => {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

// Ghép URL REST kèm query string. rest_url có thể đã chứa sẵn "?" khi site dùng
// permalink "Plain" (dạng ?rest_route=/inituser/v1) → phải nối bằng "&" thay vì "?".
function iueRestUrl(path, params = {}) {
    const base  = InitUserEngineData.rest_url + path;
    const query = new URLSearchParams(params).toString();
    if (!query) return base;
    return base + (base.indexOf('?') === -1 ? '?' : '&') + query;
}

// Init
document.addEventListener('DOMContentLoaded', function () {
    initApplyDarkTheme();
    initDashboardToggle();
    initMenuClick();
    initCheckin();
});
