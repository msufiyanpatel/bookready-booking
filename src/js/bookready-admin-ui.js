/**
 * Shared admin UI helpers: toast, slide-over, media picker.
 */
(function (global) {
	'use strict';

	var toastStack;

	function escapeHtml(t) {
		var d = document.createElement('div');
		d.textContent = t == null ? '' : String(t);
		return d.innerHTML;
	}

	function ensureToastStack() {
		if (!toastStack) {
			toastStack = document.createElement('div');
			toastStack.className = 'br-toast-stack';
			toastStack.setAttribute('aria-live', 'polite');
			document.body.appendChild(toastStack);
		}
		return toastStack;
	}

	function toast(message, type) {
		var stack = ensureToastStack();
		var el = document.createElement('div');
		el.className = 'br-toast br-toast--' + (type || 'success');
		el.textContent = message;
		stack.appendChild(el);
		window.setTimeout(function () {
			if (el.parentNode) {
				el.parentNode.removeChild(el);
			}
		}, 4000);
	}

	function statusBadge(status) {
		var s = (status || 'pending').replace(/\s/g, '_');
		return (
			'<span class="br-badge br-badge--' +
			escapeHtml(s) +
			'">' +
			escapeHtml(status) +
			'</span>'
		);
	}

	function formatMoney(amount) {
		var currency = (global.BookReadyAdmin && global.BookReadyAdmin.currency) || 'USD';
		try {
			return new Intl.NumberFormat(undefined, {
				style: 'currency',
				currency: currency,
			}).format(Number(amount) || 0);
		} catch (e) {
			return currency + ' ' + Number(amount || 0).toFixed(2);
		}
	}

	function openSlideOver(title, bodyHtml, onSave, options) {
		options = options || {};
		var backdrop = document.createElement('div');
		backdrop.className = 'br-slideover-backdrop';
		backdrop.innerHTML =
			'<div class="br-slideover" role="dialog" aria-modal="true">' +
			'<div class="br-slideover__header">' +
			'<h2>' +
			escapeHtml(title) +
			'</h2>' +
			'<button type="button" class="br-slideover__close" aria-label="Close">&times;</button>' +
			'</div>' +
			'<div class="br-slideover__body">' +
			bodyHtml +
			'</div>' +
			'<div class="br-slideover__footer">' +
			'<button type="button" class="br-btn br-btn--ghost br-slideover-cancel">Cancel</button>' +
			'<button type="button" class="br-btn br-slideover-save">Save</button>' +
			'</div>' +
			'</div>';

		function onEscapeKey(e) {
			if (e.key === 'Escape') {
				close();
			}
		}

		function close() {
			document.body.classList.remove('br-body--slideover-open');
			document.removeEventListener('keydown', onEscapeKey);
			if (backdrop.parentNode) {
				backdrop.parentNode.removeChild(backdrop);
			}
		}

		backdrop.querySelector('.br-slideover__close').addEventListener('click', close);
		backdrop.querySelector('.br-slideover-cancel').addEventListener('click', close);
		backdrop.addEventListener('click', function (e) {
			if (e.target === backdrop) {
				close();
			}
		});

		var saveBtn = backdrop.querySelector('.br-slideover-save');
		saveBtn.addEventListener('click', function () {
			saveBtn.disabled = true;
			saveBtn.textContent = 'Saving…';
			Promise.resolve(onSave(backdrop))
				.then(function (result) {
					if (result && result.stayOpen) {
						return;
					}
					close();
				})
				.catch(function (err) {
					toast(err.message || 'Save failed', 'error');
				})
				.finally(function () {
					saveBtn.disabled = false;
					saveBtn.textContent = 'Save';
				});
		});

		document.body.classList.add('br-body--slideover-open');
		document.body.appendChild(backdrop);

		var panel = backdrop.querySelector('.br-slideover');
		if (panel) {
			window.setTimeout(function () {
				var first = panel.querySelector(
					'input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled]), button.br-slideover__close'
				);
				if (first) {
					first.focus();
				}
			}, 0);
		}

		document.addEventListener('keydown', onEscapeKey);

		return backdrop;
	}

	function bindMediaPicker(container, urlInputSelector, previewSelector) {
		var urlInput = container.querySelector(urlInputSelector);
		var preview = previewSelector ? container.querySelector(previewSelector) : null;
		var pickBtn = container.querySelector('.br-media-pick');

		function updatePreview() {
			if (!preview || !urlInput) {
				return;
			}
			var url = urlInput.value.trim();
			preview.innerHTML = url
				? '<img src="' + escapeHtml(url) + '" alt="" />'
				: '<span class="br-muted">No image</span>';
		}

		if (urlInput) {
			urlInput.addEventListener('input', updatePreview);
			updatePreview();
		}

		if (pickBtn && global.wp && global.wp.media) {
			pickBtn.addEventListener('click', function (e) {
				e.preventDefault();
				var frame = global.wp.media({
					title: 'Select image',
					button: { text: 'Use image' },
					multiple: false,
					library: { type: 'image' },
				});
				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					if (urlInput && attachment.url) {
						urlInput.value = attachment.url;
						updatePreview();
					}
				});
				frame.open();
			});
		} else if (pickBtn) {
			pickBtn.style.display = 'none';
		}
	}

	global.BookReadyUI = {
		escapeHtml: escapeHtml,
		toast: toast,
		success: function (m) {
			toast(m, 'success');
		},
		error: function (m) {
			toast(m, 'error');
		},
		statusBadge: statusBadge,
		formatMoney: formatMoney,
		openSlideOver: openSlideOver,
		bindMediaPicker: bindMediaPicker,
		confirm: function (message) {
			return window.confirm(message);
		},
	};
})(window);
