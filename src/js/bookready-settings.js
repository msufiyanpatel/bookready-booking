/**
 * General & booking settings (vanilla JS).
 */
(function (global) {
	'use strict';

	var API = global.BookReadyAPI;
	var UI = global.BookReadyUI;

	if (!API || !UI) {
		return;
	}

	var CURRENCIES = ['USD', 'EUR', 'GBP', 'PKR', 'AED', 'CAD', 'AUD', 'INR', 'SAR'];
	var dirty = false;
	var beforeUnloadHandler = null;

	function timezoneOptions(selected) {
		var list =
			(global.BookReadyAdmin && global.BookReadyAdmin.timezones) ||
			['UTC', 'America/New_York', 'Europe/London', 'Asia/Dubai', 'Asia/Karachi'];
		return list
			.map(function (tz) {
				return (
					'<option value="' +
					UI.escapeHtml(tz) +
					'"' +
					(selected === tz ? ' selected' : '') +
					'>' +
					UI.escapeHtml(tz) +
					'</option>'
				);
			})
			.join('');
	}

	function currencyOptions(selected) {
		return CURRENCIES.map(function (c) {
			return (
				'<option value="' +
				UI.escapeHtml(c) +
				'"' +
				(selected === c ? ' selected' : '') +
				'>' +
				UI.escapeHtml(c) +
				'</option>'
			);
		}).join('');
	}

	function pageHtml(s) {
		s = s || {};
		return (
			'<form id="br-settings-form" class="br-settings-form">' +
			'<div class="br-card br-card--section">' +
			'<h2 class="br-card__title">General</h2>' +
			'<div class="br-form br-form--grid">' +
			'<div class="br-field"><label>Business name</label>' +
			'<input type="text" name="business_name" value="' +
			UI.escapeHtml(s.business_name || '') +
			'" /></div>' +
			'<div class="br-field"><label>Business email</label>' +
			'<input type="email" name="business_email" value="' +
			UI.escapeHtml(s.business_email || '') +
			'" /></div>' +
			'<div class="br-field"><label>Phone</label>' +
			'<input type="text" name="phone" value="' +
			UI.escapeHtml(s.phone || '') +
			'" /></div>' +
			'<div class="br-field br-field--full"><label>Address</label>' +
			'<textarea name="address" rows="3">' +
			UI.escapeHtml(s.address || '') +
			'</textarea></div>' +
			'<div class="br-field"><label>Timezone</label>' +
			'<select name="timezone">' +
			timezoneOptions(s.timezone || 'UTC') +
			'</select></div>' +
			'<div class="br-field"><label>Currency</label>' +
			'<select name="currency">' +
			currencyOptions((s.currency || 'USD').toUpperCase()) +
			'</select></div>' +
			'<div class="br-field"><label>Date format</label>' +
			'<select name="date_format">' +
			'<option value="DD/MM/YYYY"' +
			(s.date_format === 'DD/MM/YYYY' ? ' selected' : '') +
			'>DD/MM/YYYY</option>' +
			'<option value="MM/DD/YYYY"' +
			(s.date_format === 'MM/DD/YYYY' ? ' selected' : '') +
			'>MM/DD/YYYY</option>' +
			'<option value="YYYY-MM-DD"' +
			(s.date_format === 'YYYY-MM-DD' ? ' selected' : '') +
			'>YYYY-MM-DD</option>' +
			'</select></div>' +
			'<div class="br-field"><label>Time format</label>' +
			'<select name="time_format">' +
			'<option value="12hr"' +
			(s.time_format === '12hr' || !s.time_format ? ' selected' : '') +
			'>12-hour</option>' +
			'<option value="24hr"' +
			(s.time_format === '24hr' ? ' selected' : '') +
			'>24-hour</option>' +
			'</select></div>' +
			'</div></div>' +
			'<div class="br-card br-card--section">' +
			'<h2 class="br-card__title">Booking rules</h2>' +
			'<div class="br-form br-form--grid">' +
			'<div class="br-field"><label>Minimum advance booking (hours)</label>' +
			'<input type="number" name="min_advance_booking_hours" min="0" value="' +
			UI.escapeHtml(s.min_advance_booking_hours != null ? s.min_advance_booking_hours : 1) +
			'" /></div>' +
			'<div class="br-field"><label>Maximum advance booking (days)</label>' +
			'<input type="number" name="max_advance_booking_days" min="1" value="' +
			UI.escapeHtml(s.max_advance_booking_days != null ? s.max_advance_booking_days : 90) +
			'" /></div>' +
			'<div class="br-field"><label>Cancellation allowed until (hours before)</label>' +
			'<input type="number" name="cancellation_hours_before" min="0" value="' +
			UI.escapeHtml(
				s.cancellation_hours_before != null ? s.cancellation_hours_before : 24
			) +
			'" /></div>' +
			'<div class="br-field"><label>Slot interval</label>' +
			'<select name="slot_interval">' +
			'<option value="15"' +
			(s.slot_interval === 15 ? ' selected' : '') +
			'>15 minutes</option>' +
			'<option value="30"' +
			(!s.slot_interval || s.slot_interval === 30 ? ' selected' : '') +
			'>30 minutes</option>' +
			'<option value="60"' +
			(s.slot_interval === 60 ? ' selected' : '') +
			'>60 minutes</option>' +
			'</select></div>' +
			'</div></div>' +
			'<div class="br-settings-footer">' +
			'<button type="submit" class="br-btn" id="br-settings-save">Save changes</button>' +
			'<span class="br-muted br-unsaved-hint" id="br-unsaved-hint" hidden>Unsaved changes</span>' +
			'</div>' +
			'</form>'
		);
	}

	function setDirty(isDirty) {
		dirty = isDirty;
		var hint = document.getElementById('br-unsaved-hint');
		if (hint) {
			hint.hidden = !dirty;
		}
	}

	function collectPayload(form) {
		return {
			business_name: form.querySelector('[name="business_name"]').value.trim(),
			business_email: form.querySelector('[name="business_email"]').value.trim(),
			phone: form.querySelector('[name="phone"]').value.trim(),
			address: form.querySelector('[name="address"]').value.trim(),
			timezone: form.querySelector('[name="timezone"]').value,
			currency: form.querySelector('[name="currency"]').value,
			date_format: form.querySelector('[name="date_format"]').value,
			time_format: form.querySelector('[name="time_format"]').value,
			min_advance_booking_hours: parseInt(
				form.querySelector('[name="min_advance_booking_hours"]').value,
				10
			),
			max_advance_booking_days: parseInt(
				form.querySelector('[name="max_advance_booking_days"]').value,
				10
			),
			cancellation_hours_before: parseInt(
				form.querySelector('[name="cancellation_hours_before"]').value,
				10
			),
			slot_interval: parseInt(form.querySelector('[name="slot_interval"]').value, 10),
		};
	}

	function enableUnsavedWarning() {
		if (beforeUnloadHandler) {
			return;
		}

		beforeUnloadHandler = function (e) {
			if (!dirty) {
				return;
			}
			e.preventDefault();
			e.returnValue = '';
		};
		window.addEventListener('beforeunload', beforeUnloadHandler);
	}

	function disableUnsavedWarning() {
		if (beforeUnloadHandler) {
			window.removeEventListener('beforeunload', beforeUnloadHandler);
			beforeUnloadHandler = null;
		}
	}

	function confirmLeave() {
		if (!dirty) {
			return true;
		}
		return window.confirm('You have unsaved changes. Leave without saving?');
	}

	function bindForm(mainEl) {
		var form = mainEl.querySelector('#br-settings-form');
		if (!form) {
			return;
		}

		form.addEventListener('input', function () {
			setDirty(true);
		});
		form.addEventListener('change', function () {
			setDirty(true);
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var payload = collectPayload(form);
			if (payload.business_email && payload.business_email.indexOf('@') < 0) {
				UI.error('Please enter a valid business email.');
				return;
			}
			var btn = form.querySelector('#br-settings-save');
			btn.disabled = true;
			API.put('/settings', payload)
				.then(function () {
					setDirty(false);
					UI.success('Settings saved.');
					if (global.BookReadyAdmin && payload.currency) {
						global.BookReadyAdmin.currency = payload.currency;
					}
				})
				.catch(function (err) {
					UI.error(err.message);
				})
				.finally(function () {
					btn.disabled = false;
				});
		});

		enableUnsavedWarning();
	}

	function render(mainEl) {
		disableUnsavedWarning();
		setDirty(false);
		mainEl.innerHTML =
			'<h1 class="br-page-title">Settings</h1><p class="br-loading">Loading…</p>';

		API.get('/settings')
			.then(function (settings) {
				mainEl.innerHTML =
					'<h1 class="br-page-title">Settings</h1>' + pageHtml(settings);
				bindForm(mainEl);
			})
			.catch(function (err) {
				mainEl.innerHTML =
					'<h1 class="br-page-title">Settings</h1><p class="br-error">' +
					UI.escapeHtml(err.message) +
					'</p>';
			});
	}

	global.BookReadySettings = {
		render: render,
		confirmLeave: confirmLeave,
	};
})(window);
