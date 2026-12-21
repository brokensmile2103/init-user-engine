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
                        <svg width="20" height="20" viewBox="120 -840 720 720" fill="currentColor" aria-hidden="true">
                            <path d="m252.85-230.85-22-22L458-480 230.85-707.15l22-22L480-502l227.15-227.15 22 22L502-480l227.15 227.15-22 22L480-458 252.85-230.85Z"/>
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
// Material Symbols (Google, Apache License 2.0) – see licenses/material-symbols.txt.
// facebook, x, google, whatsapp: Simple Icons (CC0 1.0).
const IUE_Icons = {
    eye: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M600.5-379.5Q650-429 650-500t-49.5-120.5Q551-670 480-670t-120.5 49.5Q310-571 310-500t49.5 120.5Q409-330 480-330t120.5-49.5Zm-200-41Q368-453 368-500t32.5-79.5Q433-612 480-612t79.5 32.5Q592-547 592-500t-32.5 79.5Q527-388 480-388t-79.5-32.5ZM216-283Q98-366 40-500q58-134 176-217t264-83q146 0 264 83t176 217q-58 134-176 217t-264 83q-146 0-264-83Zm264-217Zm222.5 174.5Q804-391 857-500q-53-109-154.5-174.5T480-740q-121 0-222.5 65.5T102-500q54 109 155.5 174.5T480-260q121 0 222.5-65.5Z"/></svg>',
    eyeoff: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="m629-419-44-44q26-71-27-118t-115-24l-44-44q17-11 38-16t43-5q71 0 120.5 49.5T650-500q0 22-5.5 43.5T629-419Zm129 129-40-40q49-36 85.5-80.5T857-500q-50-111-150-175.5T490-740q-42 0-86 8t-69 19l-46-47q35-16 89.5-28T485-800q143 0 261.5 81.5T920-500q-26 64-67 117t-95 93Zm58 226L648-229q-35 14-79 21.5t-89 7.5q-146 0-265-81.5T40-500q20-52 55.5-101.5T182-696L56-822l42-43 757 757-39 44ZM223-654q-37 27-71.5 71T102-500q51 111 153.5 175.5T488-260q33 0 65-4t48-12l-64-64q-11 5-27 7.5t-30 2.5q-70 0-120-49t-50-121q0-15 2.5-30t7.5-27l-97-97Zm305 142Zm-116 58Z"/></svg>',
    
    coin: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M373-253q-93-93-93-227t93-227q93-93 227-93t227 93q93 93 93 227t-93 227q-93 93-227 93t-227-93Zm-79 81q-113-14-183.5-103.5T40-480q0-115 70.5-204.5T294-788v58q-88 16-141 87.5T100-480q0 91 53 162.5T294-230v58Zm306-308Zm183.5 183.5Q860-373 860-480t-76.5-183.5Q707-740 600-740t-183.5 76.5Q340-587 340-480t76.5 183.5Q493-220 600-220t183.5-76.5Z"/></svg>',
    cash: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M540-420q-50 0-85-35t-35-85q0-50 35-85t85-35q50 0 85 35t35 85q0 50-35 85t-85 35ZM220-280q-24.75 0-42.37-17.63Q160-315.25 160-340v-400q0-24.75 17.63-42.38Q195.25-800 220-800h640q24.75 0 42.38 17.62Q920-764.75 920-740v400q0 24.75-17.62 42.37Q884.75-280 860-280H220Zm100-60h440q0-42 29-71t71-29v-200q-42 0-71-29t-29-71H320q0 42-29 71t-71 29v200q42 0 71 29t29 71Zm480 180H100q-24.75 0-42.37-17.63Q40-195.25 40-220v-460h60v460h700v60ZM220-340v-400 400Z"/></svg>',
    exchange: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M323-450v-316L202-645l-42-42 193-193 193 193-42 42-121-121v316h-60ZM607-80 414-273l42-42 121 121v-316h60v316l121-121 42 42L607-80Z"/></svg>',
    star: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="m323-245 157-94 157 95-42-178 138-120-182-16-71-168-71 167-182 16 138 120-42 178Zm-90 125 65-281L80-590l288-25 112-265 112 265 288 25-218 189 65 281-247-149-247 149Zm247-355Z"/></svg>',
    camera: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M479.5-267q72.5 0 121.5-49t49-121.5q0-72.5-49-121T479.5-607q-72.5 0-121 48.5t-48.5 121q0 72.5 48.5 121.5t121 49Zm0-60q-47.5 0-78.5-31.5t-31-79q0-47.5 31-78.5t78.5-31q47.5 0 79 31t31.5 78.5q0 47.5-31.5 79t-79 31.5ZM140-120q-24 0-42-18t-18-42v-513q0-23 18-41.5t42-18.5h147l73-87h240l73 87h147q23 0 41.5 18.5T880-693v513q0 24-18.5 42T820-120H140Zm0-60h680v-513H645l-73-87H388l-73 87H140v513Zm340-257Z"/></svg>',
    diamond: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M480-120 80-600l120-240h560l120 240-400 480ZM368-630h224l-75-150h-74l-75 150Zm82 381v-321H183l267 321Zm60 0 267-321H510v321Zm149-381h136l-75-150H584l75 150Zm-494 0h136l75-150H240l-75 150Z"/></svg>',
    task: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="m423-329 277-277-43-43-234 234-121-121-42 42 163 165ZM180-120q-24.75 0-42.37-17.63Q120-155.25 120-180v-600q0-24.75 17.63-42.38Q155.25-840 180-840h205q5-35 32-57.5t63-22.5q36 0 63 22.5t32 57.5h205q24.75 0 42.38 17.62Q840-804.75 840-780v600q0 24.75-17.62 42.37Q804.75-120 780-120H180Zm0-60h600v-600H180v600Zm324.5-627.5Q515-818 515-832t-10.5-24.5Q494-867 480-867t-24.5 10.5Q445-846 445-832t10.5 24.5Q466-797 480-797t24.5-10.5ZM180-180v-600 600Z"/></svg>',
    history: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M477-120q-149 0-253-105.5T120-481h60q0 125 86 213t211 88q127 0 215-89t88-216q0-124-89-209.5T477-780q-68 0-127.5 31T246-667h105v60H142v-208h60v106q52-61 123.5-96T477-840q75 0 141 28t115.5 76.5Q783-687 811.5-622T840-482q0 75-28.5 141t-78 115Q684-177 618-148.5T477-120Zm128-197L451-469v-214h60v189l137 134-43 43Z"/></svg>',
    referral: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M686-80q-47.5 0-80.75-33.25T572-194q0-8 5-34L278-403q-16.28 17.34-37.64 27.17Q219-366 194-366q-47.5 0-80.75-33T80-480q0-48 33.25-81T194-594q24 0 45 9.3 21 9.29 37 25.7l301-173q-2-8-3.5-16.5T572-766q0-47.5 33.25-80.75T686-880q47.5 0 80.75 33.25T800-766q0 47.5-33.25 80.75T686-652q-23.27 0-43.64-9Q622-670 606-685L302-516q3 8 4.5 17.5t1.5 18q0 8.5-1 16t-3 15.5l303 173q16-15 36.09-23.5 20.1-8.5 43.07-8.5Q734-308 767-274.75T800-194q0 47.5-33.25 80.75T686-80Zm.04-60q22.96 0 38.46-15.54 15.5-15.53 15.5-38.5 0-22.96-15.54-38.46-15.53-15.5-38.5-15.5-22.96 0-38.46 15.54-15.5 15.53-15.5 38.5 0 22.96 15.54 38.46 15.53 15.5 38.5 15.5Zm-492-286q22.96 0 38.46-15.54 15.5-15.53 15.5-38.5 0-22.96-15.54-38.46-15.53-15.5-38.5-15.5-22.96 0-38.46 15.54-15.5 15.53-15.5 38.5 0 22.96 15.54 38.46 15.53 15.5 38.5 15.5ZM724.5-727.54q15.5-15.53 15.5-38.5 0-22.96-15.54-38.46-15.53-15.5-38.5-15.5-22.96 0-38.46 15.54-15.5 15.53-15.5 38.5 0 22.96 15.54 38.46 15.53 15.5 38.5 15.5 22.96 0 38.46-15.54ZM686-194ZM194-480Zm492-286Z"/></svg>',
    calendar: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M180-80q-24 0-42-18t-18-42v-620q0-24 18-42t42-18h65v-60h65v60h340v-60h65v60h65q24 0 42 18t18 42v620q0 24-18 42t-42 18H180Zm0-60h600v-430H180v430Zm0-490h600v-130H180v130Zm0 0v-130 130Zm300 230q-17 0-28.5-11.5T440-440q0-17 11.5-28.5T480-480q17 0 28.5 11.5T520-440q0 17-11.5 28.5T480-400Zm-188.5-11.5Q280-423 280-440t11.5-28.5Q303-480 320-480t28.5 11.5Q360-457 360-440t-11.5 28.5Q337-400 320-400t-28.5-11.5ZM640-400q-17 0-28.5-11.5T600-440q0-17 11.5-28.5T640-480q17 0 28.5 11.5T680-440q0 17-11.5 28.5T640-400ZM480-240q-17 0-28.5-11.5T440-280q0-17 11.5-28.5T480-320q17 0 28.5 11.5T520-280q0 17-11.5 28.5T480-240Zm-188.5-11.5Q280-263 280-280t11.5-28.5Q303-320 320-320t28.5 11.5Q360-297 360-280t-11.5 28.5Q337-240 320-240t-28.5-11.5ZM640-240q-17 0-28.5-11.5T600-280q0-17 11.5-28.5T640-320q17 0 28.5 11.5T680-280q0 17-11.5 28.5T640-240Z"/></svg>',
    clock: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="m627-287 45-45-159-160v-201h-60v225l174 181ZM480-80q-82 0-155-31.5t-127.5-86Q143-252 111.5-325T80-480q0-82 31.5-155t86-127.5Q252-817 325-848.5T480-880q82 0 155 31.5t127.5 86Q817-708 848.5-635T880-480q0 82-31.5 155t-86 127.5Q708-143 635-111.5T480-80Zm0-400Zm0 340q140 0 240-100t100-240q0-140-100-240T480-820q-140 0-240 100T140-480q0 140 100 240t240 100Z"/></svg>',
    fire: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M220-400q0 63 28.5 118.5T328-189q-4-12-6-24.5t-2-24.5q0-32 12-60t35-51l113-111 113 111q23 23 35 51t12 60q0 12-2 24.5t-6 24.5q51-37 79.5-92.5T740-400q0-54-23-105.5T651-600q-21 15-44 23.5t-46 8.5q-61 0-101-41.5T420-714v-20q-46 33-83 73t-63 83.5q-26 43.5-40 89T220-400Zm260 24-71 70q-14 14-21.5 31t-7.5 37q0 41 29 69.5t71 28.5q42 0 71-28.5t29-69.5q0-20-7.5-37T551-306l-71-70Zm0-464v132q0 34 23.5 57t57.5 23q18 0 33.5-7.5T622-658l18-22q74 42 117 117t43 163q0 134-93 227T480-80q-134 0-227-93t-93-227q0-128 86-246.5T480-840Z"/></svg>',
    inbox: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M140-160q-24 0-42-18t-18-42v-520q0-24 18-42t42-18h680q24 0 42 18t18 42v520q0 24-18 42t-42 18H140Zm340-302L140-685v465h680v-465L480-462Zm0-60 336-218H145l335 218ZM140-685v-55 520-465Z"/></svg>',
    user: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M372-523q-42-42-42-108t42-108q42-42 108-42t108 42q42 42 42 108t-42 108q-42 42-108 42t-108-42ZM160-160v-94q0-38 19-65t49-41q67-30 128.5-45T480-420q62 0 123 15.5T731-360q31 14 50 41t19 65v94H160Zm60-60h520v-34q0-16-9.5-30.5T707-306q-64-31-117-42.5T480-360q-57 0-111 11.5T252-306q-14 7-23 21.5t-9 30.5v34Zm324.5-346.5Q570-592 570-631t-25.5-64.5Q519-721 480-721t-64.5 25.5Q390-670 390-631t25.5 64.5Q441-541 480-541t64.5-25.5ZM480-631Zm0 411Z"/></svg>',
    logout: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M180-120q-24 0-42-18t-18-42v-600q0-24 18-42t42-18h299v60H180v600h299v60H180Zm486-185-43-43 102-102H360v-60h363L621-612l43-43 176 176-174 174Z"/></svg>',

    more: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M207.86-432Q188-432 174-446.14t-14-34Q160-500 174.14-514t34-14Q228-528 242-513.86t14 34Q256-460 241.86-446t-34 14Zm272 0Q460-432 446-446.14t-14-34Q432-500 446.14-514t34-14Q500-528 514-513.86t14 34Q528-460 513.86-446t-34 14Zm272 0Q732-432 718-446.14t-14-34Q704-500 718.14-514t34-14Q772-528 786-513.86t14 34Q800-460 785.86-446t-34 14Z"/></svg>',

    // Sharing + social
    facebook: '<svg width="20" height="20" viewBox="-2 -2 28 28" fill="currentColor" aria-hidden="true"><path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z"/></svg>',
    x: '<svg width="20" height="20" viewBox="-2 -2 28 28" fill="currentColor" aria-hidden="true"><path d="M14.234 10.162 22.977 0h-2.072l-7.591 8.824L7.251 0H.258l9.168 13.343L.258 24H2.33l8.016-9.318L16.749 24h6.993zm-2.837 3.299-.929-1.329L3.076 1.56h3.182l5.965 8.532.929 1.329 7.754 11.09h-3.182z"/></svg>',
    google: '<svg width="20" height="20" viewBox="-2 -2 28 28" fill="currentColor" aria-hidden="true"><path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/></svg>',
    whatsapp: '<svg width="20" height="20" viewBox="-2 -2 28 28" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>',
    share: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M220-80q-24 0-42-18t-18-42v-469q0-24 18-42t42-18h169v60H220v469h520v-469H569v-60h171q24 0 42 18t18 42v469q0 24-18 42t-42 18H220Zm229-267v-457l-88 88-43-43 161-161 161 161-43 43-88-88v457h-60Z"/></svg>',

    // Common actions
    copy: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M300-200q-24 0-42-18t-18-42v-560q0-24 18-42t42-18h440q24 0 42 18t18 42v560q0 24-18 42t-42 18H300Zm0-60h440v-560H300v560ZM180-80q-24 0-42-18t-18-42v-620h60v620h500v60H180Zm120-180v-560 560Z"/></svg>',
    gift: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M140-277v97h680v-97H140Zm0-443h125q-5-9-8-22.5t-3-24.5q0-47 33-80t79-33q31 0 57 15.5t41 39.5l16 26 17-26q16-25 41-40t54-15q48 0 81 32.5t33 80.5q0 11-2.5 22t-7.5 25h124q24 0 42 18t18 42v480q0 24-18 42t-42 18H140q-24 0-42-18t-18-42v-480q0-24 18-42t42-18Zm0 336h680v-276H571l100 139-48 36-143-198-143 198-48-36 100-139H140v276Zm264.5-345.5Q420-745 420-767t-15.5-37.5Q389-820 367-820t-37.5 15.5Q314-789 314-767t15.5 37.5Q345-714 367-714t37.5-15.5ZM592-714q23 0 38.5-15.5T646-767q0-22-15.5-37.5T592-820q-21 0-36.5 15.5T540-767q0 22 15.5 37.5T592-714Z"/></svg>',
    crown: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M203-160v-60h554v60H203Zm-1-144-53-334q-5 2-9.5 2.5t-9.5.5q-21 0-35.5-14.5T80-685q0-21 14.5-36t35.5-15q21 0 36 15t15 36q0 8-2.5 16t-7.5 14l148 66 141-194q-14-6-22.5-18.5T429-830q0-21 15-35.5t36-14.5q21 0 36 14.5t15 35.5q0 16-8.5 28.5T500-783l141 194 148-66q-5-6-7.5-14t-2.5-16q0-21 15-36t35-15q21 0 36 15t15 36q0 21-15 35.5T829-635q-5 0-9-1t-9-3l-53 335H202Zm51-60h454l32-203-118 53-141-195-141 195-118-53 32 203Zm227 0Z"/></svg>',
    check: '<svg width="20" height="20" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="M378-246 154-470l43-43 181 181 384-384 43 43-427 427Z"/></svg>',
};

const IUE_BadgeSVG = `<svg viewBox="80 -920 800 800" width="18" height="18" fill="currentColor" class="iue-badge-icon"><path d="m233-120 65-281L80-590l288-25 112-265 112 265 288 25-218 189 65 281-247-149-247 149Z"/></svg>`;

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
    task: 'm423-329 277-277-43-43-234 234-121-121-42 42 163 165ZM180-120q-24.75 0-42.37-17.63Q120-155.25 120-180v-600q0-24.75 17.63-42.38Q155.25-840 180-840h205q5-35 32-57.5t63-22.5q36 0 63 22.5t32 57.5h205q24.75 0 42.38 17.62Q840-804.75 840-780v600q0 24.75-17.62 42.37Q804.75-120 780-120H180Zm0-60h600v-600H180v600Zm324.5-627.5Q515-818 515-832t-10.5-24.5Q494-867 480-867t-24.5 10.5Q445-846 445-832t10.5 24.5Q466-797 480-797t24.5-10.5ZM180-180v-600 600Z',
    chat: 'M80-80v-740q0-24 18-42t42-18h680q24 0 42 18t18 42v520q0 24-18 42t-42 18H240L80-80Zm134-220h606v-520H140v600l74-80Zm-74 0v-520 520Z',
    book: 'M560-574v-48q33-14 67.5-21t72.5-7q26 0 51 4t49 10v44q-24-9-48.5-13.5T700-610q-38 0-73 9.5T560-574Zm0 220v-49q33-13.5 67.5-20.25T700-430q26 0 51 4t49 10v44q-24-9-48.5-13.5T700-390q-38 0-73 9t-67 27Zm0-110v-48q33-14 67.5-21t72.5-7q26 0 51 4t49 10v44q-24-9-48.5-13.5T700-500q-38 0-73 9.5T560-464ZM248-300q53.57 0 104.28 12.5Q403-275 452-250v-427q-45-30-97.62-46.5Q301.76-740 248-740q-38 0-74.5 9.5T100-707v434q31-14 70.5-20.5T248-300Zm264 50q50-25 98-37.5T712-300q38 0 78.5 6t69.5 16v-429q-34-17-71.82-25-37.82-8-76.18-8-54 0-104.5 16.5T512-677v427Zm-30 90q-51-38-111-58.5T248-239q-36.54 0-71.77 9T106-208q-23.1 11-44.55-3Q40-225 40-251v-463q0-15 7-27.5T68-761q42-20 87.39-29.5 45.4-9.5 92.61-9.5 63 0 122.5 17T482-731q51-35 109.5-52T712-800q46.87 0 91.93 9.5Q849-781 891-761q14 7 21.5 19.5T920-714v463q0 27.89-22.5 42.45Q875-194 853-208q-34-14-69.23-22.5Q748.54-239 712-239q-63 0-121 21t-109 58ZM276-489Z',
    star: 'm323-245 157-94 157 95-42-178 138-120-182-16-71-168-71 167-182 16 138 120-42 178Zm-90 125 65-281L80-590l288-25 112-265 112 265 288 25-218 189 65 281-247-149-247 149Zm247-355Z',
    heart: 'm480-121-41-37q-105.77-97.12-174.88-167.56Q195-396 154-451.5T96.5-552Q80-597 80-643q0-90.15 60.5-150.58Q201-854 290-854q57 0 105.5 27t84.5 78q42-54 89-79.5T670-854q89 0 149.5 60.42Q880-733.15 880-643q0 46-16.5 91T806-451.5Q765-396 695.88-325.56 626.77-255.12 521-158l-41 37Zm0-79q101.24-93 166.62-159.5Q712-426 750.5-476t54-89.14q15.5-39.13 15.5-77.72 0-66.14-42-108.64T670.22-794q-51.52 0-95.37 31.5T504-674h-49q-26-56-69.85-88-43.85-32-95.37-32Q224-794 182-751.5t-42 108.82q0 38.68 15.5 78.18 15.5 39.5 54 90T314-358q66 66 166 158Zm0-297Z',
    gift: 'M140-277v97h680v-97H140Zm0-443h125q-5-9-8-22.5t-3-24.5q0-47 33-80t79-33q31 0 57 15.5t41 39.5l16 26 17-26q16-25 41-40t54-15q48 0 81 32.5t33 80.5q0 11-2.5 22t-7.5 25h124q24 0 42 18t18 42v480q0 24-18 42t-42 18H140q-24 0-42-18t-18-42v-480q0-24 18-42t42-18Zm0 336h680v-276H571l100 139-48 36-143-198-143 198-48-36 100-139H140v276Zm264.5-345.5Q420-745 420-767t-15.5-37.5Q389-820 367-820t-37.5 15.5Q314-789 314-767t15.5 37.5Q345-714 367-714t37.5-15.5ZM592-714q23 0 38.5-15.5T646-767q0-22-15.5-37.5T592-820q-21 0-36.5 15.5T540-767q0 22 15.5 37.5T592-714Z',
    fire: 'M220-400q0 63 28.5 118.5T328-189q-4-12-6-24.5t-2-24.5q0-32 12-60t35-51l113-111 113 111q23 23 35 51t12 60q0 12-2 24.5t-6 24.5q51-37 79.5-92.5T740-400q0-54-23-105.5T651-600q-21 15-44 23.5t-46 8.5q-61 0-101-41.5T420-714v-20q-46 33-83 73t-63 83.5q-26 43.5-40 89T220-400Zm260 24-71 70q-14 14-21.5 31t-7.5 37q0 41 29 69.5t71 28.5q42 0 71-28.5t29-69.5q0-20-7.5-37T551-306l-71-70Zm0-464v132q0 34 23.5 57t57.5 23q18 0 33.5-7.5T622-658l18-22q74 42 117 117t43 163q0 134-93 227T480-80q-134 0-227-93t-93-227q0-128 86-246.5T480-840Z',
    clock: 'm627-287 45-45-159-160v-201h-60v225l174 181ZM480-80q-82 0-155-31.5t-127.5-86Q143-252 111.5-325T80-480q0-82 31.5-155t86-127.5Q252-817 325-848.5T480-880q82 0 155 31.5t127.5 86Q817-708 848.5-635T880-480q0 82-31.5 155t-86 127.5Q708-143 635-111.5T480-80Zm0-400Zm0 340q140 0 240-100t100-240q0-140-100-240T480-820q-140 0-240 100T140-480q0 140 100 240t240 100Z',
    user: 'M372-523q-42-42-42-108t42-108q42-42 108-42t108 42q42 42 42 108t-42 108q-42 42-108 42t-108-42ZM160-160v-94q0-38 19-65t49-41q67-30 128.5-45T480-420q62 0 123 15.5T731-360q31 14 50 41t19 65v94H160Zm60-60h520v-34q0-16-9.5-30.5T707-306q-64-31-117-42.5T480-360q-57 0-111 11.5T252-306q-14 7-23 21.5t-9 30.5v34Zm324.5-346.5Q570-592 570-631t-25.5-64.5Q519-721 480-721t-64.5 25.5Q390-670 390-631t25.5 64.5Q441-541 480-541t64.5-25.5ZM480-631Zm0 411Z',
    coin: 'M373-253q-93-93-93-227t93-227q93-93 227-93t227 93q93 93 93 227t-93 227q-93 93-227 93t-227-93Zm-79 81q-113-14-183.5-103.5T40-480q0-115 70.5-204.5T294-788v58q-88 16-141 87.5T100-480q0 91 53 162.5T294-230v58Zm306-308Zm183.5 183.5Q860-373 860-480t-76.5-183.5Q707-740 600-740t-183.5 76.5Q340-587 340-480t76.5 183.5Q493-220 600-220t183.5-76.5Z',
    eye: 'M600.5-379.5Q650-429 650-500t-49.5-120.5Q551-670 480-670t-120.5 49.5Q310-571 310-500t49.5 120.5Q409-330 480-330t120.5-49.5Zm-200-41Q368-453 368-500t32.5-79.5Q433-612 480-612t79.5 32.5Q592-547 592-500t-32.5 79.5Q527-388 480-388t-79.5-32.5ZM216-283Q98-366 40-500q58-134 176-217t264-83q146 0 264 83t176 217q-58 134-176 217t-264 83q-146 0-264-83Zm264-217Zm222.5 174.5Q804-391 857-500q-53-109-154.5-174.5T480-740q-121 0-222.5 65.5T102-500q54 109 155.5 174.5T480-260q121 0 222.5-65.5Z',
    trophy: 'M298-120v-60h152v-148q-54-11-96-46.5T296-463q-74-8-125-60t-51-125v-44q0-25 17.5-42.5T180-752h104v-88h392v88h104q25 0 42.5 17.5T840-692v44q0 73-51 125t-125 60q-16 53-58 88.5T510-328v148h152v60H298Zm-14-406v-166H180v44q0 45 29.5 78.5T284-526Zm292.5 101q39.5-40 39.5-97v-258H344v258q0 57 39.5 97t96.5 40q57 0 96.5-40ZM676-526q45-10 74.5-43.5T780-648v-44H676v166Zm-196-57Z',
    bookmark: 'M200-120v-665q0-24 18-42t42-18h440q24 0 42 18t18 42v665L480-240 200-120Zm60-91 220-93 220 93v-574H260v574Zm0-574h440-440Z',
    share: 'M686-80q-47.5 0-80.75-33.25T572-194q0-8 5-34L278-403q-16.28 17.34-37.64 27.17Q219-366 194-366q-47.5 0-80.75-33T80-480q0-48 33.25-81T194-594q24 0 45 9.3 21 9.29 37 25.7l301-173q-2-8-3.5-16.5T572-766q0-47.5 33.25-80.75T686-880q47.5 0 80.75 33.25T800-766q0 47.5-33.25 80.75T686-652q-23.27 0-43.64-9Q622-670 606-685L302-516q3 8 4.5 17.5t1.5 18q0 8.5-1 16t-3 15.5l303 173q16-15 36.09-23.5 20.1-8.5 43.07-8.5Q734-308 767-274.75T800-194q0 47.5-33.25 80.75T686-80Zm.04-60q22.96 0 38.46-15.54 15.5-15.53 15.5-38.5 0-22.96-15.54-38.46-15.53-15.5-38.5-15.5-22.96 0-38.46 15.54-15.5 15.53-15.5 38.5 0 22.96 15.54 38.46 15.53 15.5 38.5 15.5Zm-492-286q22.96 0 38.46-15.54 15.5-15.53 15.5-38.5 0-22.96-15.54-38.46-15.53-15.5-38.5-15.5-22.96 0-38.46 15.54-15.5 15.53-15.5 38.5 0 22.96 15.54 38.46 15.53 15.5 38.5 15.5ZM724.5-727.54q15.5-15.53 15.5-38.5 0-22.96-15.54-38.46-15.53-15.5-38.5-15.5-22.96 0-38.46 15.54-15.5 15.53-15.5 38.5 0 22.96 15.54 38.46 15.53 15.5 38.5 15.5 22.96 0 38.46-15.54ZM686-194ZM194-480Zm492-286Z',
    pen: 'M180-180h44l472-471-44-44-472 471v44Zm-60 60v-128l575-574q8-8 19-12.5t23-4.5q11 0 22 4.5t20 12.5l44 44q9 9 13 20t4 22q0 11-4.5 22.5T823-694L248-120H120Zm659-617-41-41 41 41Zm-105 64-22-22 44 44-22-22Z',
    paw: 'M169.86-485Q132-485 106-511.14t-26-64Q80-613 106.14-639t64-26Q208-665 234-638.86t26 64Q260-537 233.86-511t-64 26ZM291-681.14q-26-26.14-26-64T291.14-809q26.14-26 64-26T419-808.86q26 26.14 26 64T418.86-681q-26.14 26-64 26T291-681.14Zm250 0q-26-26.14-26-64T541.14-809q26.14-26 64-26T669-808.86q26 26.14 26 64T668.86-681q-26.14 26-64 26T541-681.14ZM789.86-485Q752-485 726-511.14t-26-64Q700-613 726.14-639t64-26Q828-665 854-638.86t26 64Q880-537 853.86-511t-64 26ZM266-75q-42 0-69-31.53-27-31.52-27-74.47 0-42 25.5-74.5T250-318q22-22 41-46.5t36-50.5q29-44 65-82t88-38q52 0 88.5 38t65.5 83q17 26 35.5 50t40.5 46q29 30 54.5 62.5T790-181q0 42.95-27 74.47Q736-75 694-75q-54 0-107-9t-107-9q-54 0-107 9t-107 9Z',
    dice: 'M335.5-264.62q14.5-14.62 14.5-35.5 0-20.88-14.62-35.38-14.62-14.5-35.5-14.5-20.88 0-35.38 14.62-14.5 14.62-14.5 35.5 0 20.88 14.62 35.38 14.62 14.5 35.5 14.5 20.88 0 35.38-14.62Zm0-360q14.5-14.62 14.5-35.5 0-20.88-14.62-35.38-14.62-14.5-35.5-14.5-20.88 0-35.38 14.62-14.5 14.62-14.5 35.5 0 20.88 14.62 35.38 14.62 14.5 35.5 14.5 20.88 0 35.38-14.62Zm180 180q14.5-14.62 14.5-35.5 0-20.88-14.62-35.38-14.62-14.5-35.5-14.5-20.88 0-35.38 14.62-14.5 14.62-14.5 35.5 0 20.88 14.62 35.38 14.62 14.5 35.5 14.5 20.88 0 35.38-14.62Zm180 180q14.5-14.62 14.5-35.5 0-20.88-14.62-35.38-14.62-14.5-35.5-14.5-20.88 0-35.38 14.62-14.5 14.62-14.5 35.5 0 20.88 14.62 35.38 14.62 14.5 35.5 14.5 20.88 0 35.38-14.62Zm0-360q14.5-14.62 14.5-35.5 0-20.88-14.62-35.38-14.62-14.5-35.5-14.5-20.88 0-35.38 14.62-14.5 14.62-14.5 35.5 0 20.88 14.62 35.38 14.62 14.5 35.5 14.5 20.88 0 35.38-14.62ZM180-120q-24 0-42-18t-18-42v-600q0-24 18-42t42-18h600q24 0 42 18t18 42v600q0 24-18 42t-42 18H180Zm0-60h600v-600H180v600Zm0-600v600-600Z',
    check: 'M378-246 154-470l43-43 181 181 384-384 43 43-427 427Z'
};

function iueTaskIcon(name) {
    const path = IUE_TASK_ICONS[name] || IUE_TASK_ICONS.task;
    return `<svg viewBox="0 -960 960 960" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="${path}"/></svg>`;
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
            <svg width="30" height="30" viewBox="0 -960 960 960" fill="currentColor">
                <path d="M339.65-147.8q-65.59-27.8-114.82-77.03-49.23-49.23-77.03-114.82Q120-405.23 120-480.09q0-74.87 27.92-140.46 27.93-65.6 76.93-114.6 49-49 114.85-76.93Q405.56-840 480-840q6.58 0 10.98 4.41t4.4 11q0 6.59-4.4 10.97-4.4 4.39-10.98 4.39-136.38 0-232.81 96.42-96.42 96.43-96.42 232.81t96.42 232.81q96.43 96.42 232.81 96.42t232.81-96.42q96.42-96.43 96.42-232.81 0-6.62 4.41-11t11-4.38q6.59 0 10.98 4.4Q840-486.58 840-480q0 74.44-27.92 140.3-27.93 65.85-76.93 114.85-49 49-114.6 76.93Q554.96-120 480.09-120q-74.86 0-140.44-27.8Z"/>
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

    showUserEngineModal(InitUserEngineData.i18n.inbox_title, `<div class="iue-loading"><svg width="30" height="30" viewBox="0 -960 960 960" fill="currentColor"><path d="M339.65-147.8q-65.59-27.8-114.82-77.03-49.23-49.23-77.03-114.82Q120-405.23 120-480.09q0-74.87 27.92-140.46 27.93-65.6 76.93-114.6 49-49 114.85-76.93Q405.56-840 480-840q6.58 0 10.98 4.41t4.4 11q0 6.59-4.4 10.97-4.4 4.39-10.98 4.39-136.38 0-232.81 96.42-96.42 96.43-96.42 232.81t96.42 232.81q96.43 96.42 232.81 96.42t232.81-96.42q96.42-96.43 96.42-232.81 0-6.62 4.41-11t11-4.38q6.59 0 10.98 4.4Q840-486.58 840-480q0 74.44-27.92 140.3-27.93 65.85-76.93 114.85-49 49-114.6 76.93Q554.96-120 480.09-120q-74.86 0-140.44-27.8Z"/></svg></div>`, 'large');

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

    showUserEngineModal(i18n.exp_log_title || 'Experience Log', `<div class="iue-loading"><svg width="30" height="30" viewBox="0 -960 960 960" fill="currentColor"><path d="M339.65-147.8q-65.59-27.8-114.82-77.03-49.23-49.23-77.03-114.82Q120-405.23 120-480.09q0-74.87 27.92-140.46 27.93-65.6 76.93-114.6 49-49 114.85-76.93Q405.56-840 480-840q6.58 0 10.98 4.41t4.4 11q0 6.59-4.4 10.97-4.4 4.39-10.98 4.39-136.38 0-232.81 96.42-96.42 96.43-96.42 232.81t96.42 232.81q96.43 96.42 232.81 96.42t232.81-96.42q96.42-96.43 96.42-232.81 0-6.62 4.41-11t11-4.38q6.59 0 10.98 4.4Q840-486.58 840-480q0 74.44-27.92 140.3-27.93 65.85-76.93 114.85-49 49-114.6 76.93Q554.96-120 480.09-120q-74.86 0-140.44-27.8Z"/></svg></div>`);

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
            <svg width="30" height="30" viewBox="0 -960 960 960" fill="currentColor">
                <path d="M339.65-147.8q-65.59-27.8-114.82-77.03-49.23-49.23-77.03-114.82Q120-405.23 120-480.09q0-74.87 27.92-140.46 27.93-65.6 76.93-114.6 49-49 114.85-76.93Q405.56-840 480-840q6.58 0 10.98 4.41t4.4 11q0 6.59-4.4 10.97-4.4 4.39-10.98 4.39-136.38 0-232.81 96.42-96.42 96.43-96.42 232.81t96.42 232.81q96.43 96.42 232.81 96.42t232.81-96.42q96.42-96.43 96.42-232.81 0-6.62 4.41-11t11-4.38q6.59 0 10.98 4.4Q840-486.58 840-480q0 74.44-27.92 140.3-27.93 65.85-76.93 114.85-49 49-114.6 76.93Q554.96-120 480.09-120q-74.86 0-140.44-27.8Z"/>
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
                    <div class="iue-loading"><svg width="30" height="30" viewBox="0 -960 960 960" fill="currentColor"><path d="M339.65-147.8q-65.59-27.8-114.82-77.03-49.23-49.23-77.03-114.82Q120-405.23 120-480.09q0-74.87 27.92-140.46 27.93-65.6 76.93-114.6 49-49 114.85-76.93Q405.56-840 480-840q6.58 0 10.98 4.41t4.4 11q0 6.59-4.4 10.97-4.4 4.39-10.98 4.39-136.38 0-232.81 96.42-96.42 96.43-96.42 232.81t96.42 232.81q96.43 96.42 232.81 96.42t232.81-96.42q96.42-96.43 96.42-232.81 0-6.62 4.41-11t11-4.38q6.59 0 10.98 4.4Q840-486.58 840-480q0 74.44-27.92 140.3-27.93 65.85-76.93 114.85-49 49-114.6 76.93Q554.96-120 480.09-120q-74.86 0-140.44-27.8Z"/></svg></div>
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
            <svg width="30" height="30" viewBox="0 -960 960 960" fill="currentColor">
                <path d="M339.65-147.8q-65.59-27.8-114.82-77.03-49.23-49.23-77.03-114.82Q120-405.23 120-480.09q0-74.87 27.92-140.46 27.93-65.6 76.93-114.6 49-49 114.85-76.93Q405.56-840 480-840q6.58 0 10.98 4.41t4.4 11q0 6.59-4.4 10.97-4.4 4.39-10.98 4.39-136.38 0-232.81 96.42-96.42 96.43-96.42 232.81t96.42 232.81q96.43 96.42 232.81 96.42t232.81-96.42q96.42-96.43 96.42-232.81 0-6.62 4.41-11t11-4.38q6.59 0 10.98 4.4Q840-486.58 840-480q0 74.44-27.92 140.3-27.93 65.85-76.93 114.85-49 49-114.6 76.93Q554.96-120 480.09-120q-74.86 0-140.44-27.8Z"/>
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
