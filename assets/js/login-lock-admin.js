/**
 * Init User Engine – Login Lock Page settings (1.8.1).
 *
 * "Choose image" buttons open the WordPress media library and put the image URL
 * in the field next to them. "Clear" empties the field.
 */
document.addEventListener('click', function (e) {
	var clearBtn = e.target.closest('.iue-lock-media-clear');
	if (clearBtn) {
		e.preventDefault();
		var clearInput = document.getElementById(clearBtn.dataset.target);
		if (clearInput) {
			clearInput.value = '';
			clearInput.dispatchEvent(new Event('change', { bubbles: true }));
			clearInput.focus();
		}
		return;
	}

	var pickBtn = e.target.closest('.iue-lock-media-pick');
	if (!pickBtn) {
		return;
	}

	e.preventDefault();

	var input = document.getElementById(pickBtn.dataset.target);
	if (!input || !window.wp || !window.wp.media) {
		return;
	}

	var frame = window.wp.media({
		title: pickBtn.dataset.title || '',
		button: { text: pickBtn.dataset.button || '' },
		library: { type: 'image' },
		multiple: false
	});

	frame.on('select', function () {
		var attachment = frame.state().get('selection').first().toJSON();
		if (attachment && attachment.url) {
			input.value = attachment.url;
			input.dispatchEvent(new Event('change', { bubbles: true }));
		}
	});

	frame.open();
});

// Dim the Login Lock Page rows while Require Login to Access Site is off.
// 1.8.7: Allowed REST Routes is dimmed too while Block Back Doors is off.
(function () {
	var toggle = document.getElementById('iue-require-login');
	if (!toggle) {
		return;
	}

	var blockApi = document.getElementById('iue-lock-block-api');

	function sync() {
		document.querySelectorAll('.iue-lock-row').forEach(function (row) {
			var off = !toggle.checked;
			if (!off && blockApi && row.classList.contains('iue-lock-row-api')) {
				off = !blockApi.checked;
			}
			row.classList.toggle('iue-is-off', off);
		});
	}

	toggle.addEventListener('change', sync);
	if (blockApi) {
		blockApi.addEventListener('change', sync);
	}
	sync();
})();
