/**
 * Init User Engine – Login Lock Page (1.8.1).
 *
 * - Designs with the form inside the page: focus the username field (guest.js
 *   exposes window.openLoginModal, which runs in "inline" mode there).
 * - Admin preview: forms are never sent.
 *
 * Classic Window keeps using require-login.js to open the login window.
 */
document.addEventListener('DOMContentLoaded', function () {
	var cfg = window.InitUserEngineLoginLock || {};
	var i18n = cfg.i18n || {};

	if (cfg.preview) {
		// Capture phase on document: runs before the forms' own submit handlers.
		document.addEventListener('submit', function (e) {
			e.preventDefault();
			e.stopImmediatePropagation();

			var message = i18n.preview_blocked || 'Preview: forms are not sent.';
			if (window.InitUserEngineToast && typeof window.InitUserEngineToast.show === 'function') {
				window.InitUserEngineToast.show(message, 'info');
			}
		}, true);
	}

	if (!cfg.inline || !document.getElementById('iue-lock-form')) {
		return;
	}

	// Do not pop the on-screen keyboard over the page on touch devices.
	var finePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;

	function openInlineForm() {
		if (typeof window.openLoginModal !== 'function') {
			return false;
		}
		window.openLoginModal({ focus: finePointer });
		return true;
	}

	if (!openInlineForm()) {
		window.setTimeout(openInlineForm, 150);
	}
});
