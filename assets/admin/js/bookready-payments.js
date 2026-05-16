/**
 * Payments & Stripe settings (vanilla JS).
 */
(function (global) {
	'use strict';

	var API = global.BookReadyAPI;
	var UI = global.BookReadyUI;

	if (!API || !UI) {
		return;
	}

	var CURRENCIES = ['USD', 'EUR', 'GBP', 'PKR', 'AED', 'CAD', 'AUD', 'INR', 'SAR'];

	function timezoneOptions(selected) {
		var common = [
			'UTC',
			'America/New_York',
			'America/Chicago',
			'America/Denver',
			'America/Los_Angeles',
			'Europe/London',
			'Europe/Paris',
			'Asia/Dubai',
			'Asia/Karachi',
			'Asia/Kolkata',
			'Asia/Singapore',
			'Australia/Sydney',
		];
		return common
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

	function pageHtml(settings, stripe) {
		settings = settings || {};
		stripe = stripe || {};
		var modes = settings.payment_modes || [];
		var connected = stripe.connected
			? 'Connected' + (stripe.connected_account_id ? ' (' + stripe.connected_account_id + ')' : '')
			: 'Not connected';

		return (
			'<div class="br-payments">' +
			'<div class="br-card br-card--section">' +
			'<h2 class="br-card__title">Stripe connection</h2>' +
			'<p class="br-muted">Status: <strong>' +
			UI.escapeHtml(connected) +
			'</strong></p>' +
			'<div class="br-toolbar">' +
			'<button type="button" class="br-btn" id="br-stripe-connect">Connect with Stripe</button>' +
			'</div>' +
			'<form id="br-stripe-form" class="br-form">' +
			'<div class="br-field"><label>Mode</label>' +
			'<label class="br-radio"><input type="radio" name="stripe_mode" value="test"' +
			(stripe.mode !== 'live' ? ' checked' : '') +
			' /> Test</label> ' +
			'<label class="br-radio"><input type="radio" name="stripe_mode" value="live"' +
			(stripe.mode === 'live' ? ' checked' : '') +
			' /> Live</label></div>' +
			'<div class="br-field"><label>Publishable key</label><input type="text" name="publishable_key" value="' +
			UI.escapeHtml(stripe.publishable_key || '') +
			'" autocomplete="off" /></div>' +
			'<div class="br-field"><label>Secret key</label><input type="password" name="secret_key" value="" placeholder="' +
			(stripe.secret_key_configured ? '•••••••• (leave blank to keep)' : 'sk_…') +
			'" autocomplete="new-password" /></div>' +
			'<div class="br-field"><label>Webhook secret</label><input type="password" name="webhook_secret" value="" placeholder="' +
			(stripe.webhook_configured ? '•••••••• (leave blank to keep)' : 'whsec_…') +
			'" autocomplete="new-password" /></div>' +
			'<button type="submit" class="br-btn">Save Stripe keys</button>' +
			'</form></div>' +
			'<div class="br-card br-card--section">' +
			'<h2 class="br-card__title">Payment modes</h2>' +
			'<form id="br-payment-modes-form" class="br-form">' +
			'<label class="br-checklist__item"><input type="checkbox" name="mode_online"' +
			(modes.indexOf('online') >= 0 ? ' checked' : '') +
			' /> Online payment (full amount)</label>' +
			'<label class="br-checklist__item"><input type="checkbox" name="mode_deposit"' +
			(modes.indexOf('deposit') >= 0 ? ' checked' : '') +
			' /> Deposit payment</label>' +
			'<div class="br-field br-deposit-pct-field"><label>Default deposit % (1–100)</label>' +
			'<input type="number" name="deposit_pct" min="1" max="100" value="' +
			UI.escapeHtml(settings.deposit_pct != null ? settings.deposit_pct : 50) +
			'" /></div>' +
			'<label class="br-checklist__item"><input type="checkbox" name="mode_offline"' +
			(modes.indexOf('offline') >= 0 ? ' checked' : '') +
			' /> Offline / pay later</label>' +
			'<button type="submit" class="br-btn">Save payment modes</button>' +
			'</form></div>' +
			'<div class="br-card br-card--section">' +
			'<h2 class="br-card__title">Currency & business</h2>' +
			'<form id="br-business-form" class="br-form">' +
			'<div class="br-field"><label>Currency</label><select name="currency">' +
			currencyOptions((settings.currency || 'USD').toUpperCase()) +
			'</select></div>' +
			'<div class="br-field"><label>Business name</label><input type="text" name="business_name" value="' +
			UI.escapeHtml(settings.business_name || '') +
			'" /></div>' +
			'<div class="br-field"><label>Timezone</label><select name="timezone">' +
			timezoneOptions(settings.timezone || 'UTC') +
			'</select></div>' +
			'<button type="submit" class="br-btn">Save business settings</button>' +
			'</form></div>' +
			'</div>'
		);
	}

	function bindForms(mainEl, reload) {
		var connectBtn = mainEl.querySelector('#br-stripe-connect');
		if (connectBtn) {
			connectBtn.addEventListener('click', function () {
				connectBtn.disabled = true;
				API.post('/stripe/connect', {})
					.then(function (res) {
						if (res.authorization_url) {
							window.location.href = res.authorization_url;
						}
					})
					.catch(function (err) {
						UI.error(err.message);
						connectBtn.disabled = false;
					});
			});
		}

		var stripeForm = mainEl.querySelector('#br-stripe-form');
		if (stripeForm) {
			stripeForm.addEventListener('submit', function (e) {
				e.preventDefault();
				var mode = stripeForm.querySelector('input[name="stripe_mode"]:checked').value;
				var payload = {
					mode: mode,
					publishable_key: stripeForm.querySelector('[name="publishable_key"]').value.trim(),
				};
				var sk = stripeForm.querySelector('[name="secret_key"]').value.trim();
				var wh = stripeForm.querySelector('[name="webhook_secret"]').value.trim();
				if (sk) {
					payload.secret_key = sk;
				}
				if (wh) {
					payload.webhook_secret = wh;
				}
				API.post('/stripe/settings', payload)
					.then(function () {
						UI.success('Stripe settings saved.');
						reload();
					})
					.catch(function (err) {
						UI.error(err.message);
					});
			});
		}

		var modesForm = mainEl.querySelector('#br-payment-modes-form');
		if (modesForm) {
			modesForm.addEventListener('submit', function (e) {
				e.preventDefault();
				var modes = [];
				if (modesForm.querySelector('[name="mode_online"]').checked) {
					modes.push('online');
				}
				if (modesForm.querySelector('[name="mode_deposit"]').checked) {
					modes.push('deposit');
				}
				if (modesForm.querySelector('[name="mode_offline"]').checked) {
					modes.push('offline');
				}
				if (!modes.length) {
					UI.error('At least one payment mode must be enabled.');
					return;
				}
				API.put('/settings', {
					payment_modes: modes,
					deposit_pct: parseFloat(modesForm.querySelector('[name="deposit_pct"]').value) || 50,
				})
					.then(function () {
						UI.success('Payment modes saved.');
						reload();
					})
					.catch(function (err) {
						UI.error(err.message);
					});
			});
		}

		var bizForm = mainEl.querySelector('#br-business-form');
		if (bizForm) {
			bizForm.addEventListener('submit', function (e) {
				e.preventDefault();
				API.put('/settings', {
					currency: bizForm.querySelector('[name="currency"]').value,
					business_name: bizForm.querySelector('[name="business_name"]').value.trim(),
					timezone: bizForm.querySelector('[name="timezone"]').value,
				})
					.then(function () {
						UI.success('Business settings saved.');
						reload();
					})
					.catch(function (err) {
						UI.error(err.message);
					});
			});
		}
	}

	function render(mainEl) {
		function load() {
			mainEl.innerHTML =
				'<h1 class="br-page-title">Payments</h1><p class="br-loading">Loading…</p>';

			Promise.all([API.get('/settings'), API.get('/stripe/settings')])
				.then(function (parts) {
					var settings = parts[0] || {};
					var stripe = parts[1] || {};
					settings.stripe = settings.stripe || stripe;
					mainEl.innerHTML =
						'<h1 class="br-page-title">Payments</h1>' + pageHtml(settings, stripe);
					bindForms(mainEl, load);
				})
				.catch(function (err) {
					mainEl.innerHTML =
						'<h1 class="br-page-title">Payments</h1><p class="br-error">' +
						UI.escapeHtml(err.message) +
						'</p>';
				});
		}

		load();
	}

	global.BookReadyPayments = { render: render };
})(window);
