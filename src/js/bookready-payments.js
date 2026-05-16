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

	function webhookUrl() {
		var cfg = global.BookReadyAdmin;
		if (cfg && cfg.apiBase) {
			return cfg.apiBase.replace(/\/?$/, '/') + 'stripe/webhook';
		}
		return (global.location.origin || '') + '/wp-json/bookready/v1/stripe/webhook';
	}

	function connectClientFieldHtml(stripe) {
		if (stripe.connect_client_id_locked) {
			return (
				'<p class="br-notice br-notice--info">' +
				'Stripe Connect client ID is set network-wide. Save your secret key below, then use Connect with Stripe.' +
				'</p>'
			);
		}

		return (
			'<div class="br-field"><label for="br-connect-client">Stripe Connect client ID</label>' +
			'<input id="br-connect-client" type="text" name="connect_client_id" class="br-input-mono" value="' +
			UI.escapeHtml(stripe.connect_client_id || '') +
			'" placeholder="ca_…" autocomplete="off" spellcheck="false" />' +
			'<p class="br-field-hint">Stripe Dashboard → Connect → Settings → Integration → Client ID (<code>ca_</code>…).</p>' +
			'</div>'
		);
	}

	function pageHtml(settings, stripe) {
		settings = settings || {};
		stripe = stripe || {};
		var modes = settings.payment_modes || [];
		var isConnected = !!stripe.connected;
		var connectAvailable = !!stripe.connect_available;
		var connectNotice = connectAvailable
			? ''
			: '<p class="br-notice br-notice--warn">Enter your Stripe Connect client ID in the form below and save, or set <code>BOOKREADY_STRIPE_CONNECT_CLIENT_ID</code> in wp-config.php.</p>';
		var connectDisabled =
			connectAvailable && stripe.secret_key_configured ? '' : ' disabled';
		var statusBadge = isConnected
			? '<span class="br-badge br-badge--confirmed">Connected</span>'
			: '<span class="br-badge br-badge--inactive">Not connected</span>';
		var accountNote = stripe.connected_account_id
			? '<p class="br-field-hint">Account: <code class="br-code-inline">' +
			  UI.escapeHtml(stripe.connected_account_id) +
			  '</code></p>'
			: '';

		return (
			'<div class="br-payments">' +
			'<div class="br-card br-card--section br-stripe-card">' +
			'<div class="br-card__header-row">' +
			'<h2 class="br-card__title">Stripe connection</h2>' +
			statusBadge +
			'</div>' +
			'<p class="br-card__lead">Connect your Stripe account or enter API keys manually for this site.</p>' +
			accountNote +
			connectNotice +
			'<div class="br-toolbar br-toolbar--inline">' +
			'<button type="button" class="br-btn" id="br-stripe-connect"' +
			connectDisabled +
			'>Connect with Stripe</button>' +
			'</div>' +
			'<hr class="br-divider" />' +
			'<h3 class="br-subtitle">API keys</h3>' +
			'<p class="br-field-hint">Use test keys while developing. Switch to live only when you are ready to accept real payments.</p>' +
			'<form id="br-stripe-form" class="br-form br-form--stacked">' +
			connectClientFieldHtml(stripe) +
			'<div class="br-field"><label>Mode</label>' +
			'<div class="br-radio-group">' +
			'<label class="br-radio"><input type="radio" name="stripe_mode" value="test"' +
			(stripe.mode !== 'live' ? ' checked' : '') +
			' /> Test</label>' +
			'<label class="br-radio"><input type="radio" name="stripe_mode" value="live"' +
			(stripe.mode === 'live' ? ' checked' : '') +
			' /> Live</label>' +
			'</div></div>' +
			'<div class="br-field"><label for="br-pk">Publishable key</label>' +
			'<input id="br-pk" type="text" name="publishable_key" class="br-input-mono" value="' +
			UI.escapeHtml(stripe.publishable_key || '') +
			'" placeholder="pk_test_… or pk_live_…" autocomplete="off" spellcheck="false" /></div>' +
			'<div class="br-field"><label for="br-sk">Secret key</label>' +
			'<input id="br-sk" type="password" name="secret_key" class="br-input-mono" value="" placeholder="' +
			(stripe.secret_key_configured ? '•••••••• (leave blank to keep)' : 'sk_test_… or sk_live_…') +
			'" autocomplete="new-password" spellcheck="false" />' +
			'<p class="br-field-hint">Never share your secret key. It is stored encrypted on the server.</p></div>' +
			'<div class="br-field"><label for="br-wh">Webhook secret</label>' +
			'<input id="br-wh" type="password" name="webhook_secret" class="br-input-mono" value="" placeholder="' +
			(stripe.webhook_configured ? '•••••••• (leave blank to keep)' : 'whsec_…') +
			'" autocomplete="new-password" spellcheck="false" />' +
			'<p class="br-field-hint">Webhook endpoint: <code class="br-code-inline">' +
			UI.escapeHtml(webhookUrl()) +
			'</code></p></div>' +
			'<div class="br-form-actions">' +
			'<button type="submit" class="br-btn">Save Stripe keys</button>' +
			'</div>' +
			'</form></div>' +
			'<div class="br-card br-card--section">' +
			'<h2 class="br-card__title">Payment modes</h2>' +
			'<p class="br-card__lead">Choose which payment options customers see during checkout.</p>' +
			'<form id="br-payment-modes-form" class="br-form br-form--stacked">' +
			'<div class="br-checklist br-checklist--boxed">' +
			'<label class="br-checklist__item"><input type="checkbox" name="mode_online"' +
			(modes.indexOf('online') >= 0 ? ' checked' : '') +
			' /> Online payment (full amount)</label>' +
			'<label class="br-checklist__item"><input type="checkbox" name="mode_deposit"' +
			(modes.indexOf('deposit') >= 0 ? ' checked' : '') +
			' /> Deposit payment</label>' +
			'<label class="br-checklist__item"><input type="checkbox" name="mode_offline"' +
			(modes.indexOf('offline') >= 0 ? ' checked' : '') +
			' /> Offline / pay later</label>' +
			'</div>' +
			'<div class="br-field br-deposit-pct-field"><label>Default deposit % (1–100)</label>' +
			'<input type="number" name="deposit_pct" min="1" max="100" value="' +
			UI.escapeHtml(settings.deposit_pct != null ? settings.deposit_pct : 50) +
			'" /></div>' +
			'<div class="br-form-actions">' +
			'<button type="submit" class="br-btn">Save payment modes</button>' +
			'</div>' +
			'</form></div>' +
			'<div class="br-card br-card--section">' +
			'<h2 class="br-card__title">Currency &amp; business</h2>' +
			'<p class="br-card__lead">Used on receipts, emails, and the booking checkout.</p>' +
			'<form id="br-business-form" class="br-form br-form--stacked br-form--grid">' +
			'<div class="br-field"><label>Currency</label><select name="currency">' +
			currencyOptions((settings.currency || 'USD').toUpperCase()) +
			'</select></div>' +
			'<div class="br-field"><label>Timezone</label><select name="timezone">' +
			timezoneOptions(settings.timezone || 'UTC') +
			'</select></div>' +
			'<div class="br-field br-field--full"><label>Business name</label><input type="text" name="business_name" value="' +
			UI.escapeHtml(settings.business_name || '') +
			'" placeholder="Your business name" /></div>' +
			'<div class="br-form-actions br-field--full">' +
			'<button type="submit" class="br-btn">Save business settings</button>' +
			'</div>' +
			'</form></div>' +
			'</div>'
		);
	}

	function bindForms(mainEl, reload) {
		var connectBtn = mainEl.querySelector('#br-stripe-connect');
		if (connectBtn) {
			connectBtn.addEventListener('click', function () {
				if (connectBtn.disabled) {
					UI.error(
						'Save your Stripe secret key and Connect client ID first, then try again.'
					);
					return;
				}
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
				var connectClient = stripeForm.querySelector('[name="connect_client_id"]');
				if (sk) {
					payload.secret_key = sk;
				}
				if (wh) {
					payload.webhook_secret = wh;
				}
				if (connectClient && connectClient.value.trim()) {
					payload.connect_client_id = connectClient.value.trim();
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
