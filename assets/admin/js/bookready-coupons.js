/**
 * Coupons CRUD (vanilla JS).
 */
(function (global) {
	'use strict';

	var API = global.BookReadyAPI;
	var UI = global.BookReadyUI;

	if (!API || !UI) {
		return;
	}

	var allServices = [];

	function loadServices() {
		return API.get('/services', { status: 'all' }).then(function (items) {
			allServices = items || [];
		});
	}

	function parseServiceIds(raw) {
		if (!raw) {
			return [];
		}
		if (Array.isArray(raw)) {
			return raw.map(function (id) {
				return parseInt(id, 10);
			});
		}
		return String(raw)
			.split(',')
			.map(function (s) {
				return parseInt(s.trim(), 10);
			})
			.filter(Boolean);
	}

	function serviceLabel(raw) {
		var ids = parseServiceIds(raw);
		if (!ids.length) {
			return 'All services';
		}
		return ids
			.map(function (id) {
				var s = allServices.find(function (x) {
					return x.id === id;
				});
				return s ? s.name : '#' + id;
			})
			.join(', ');
	}

	function generateCode() {
		var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		var code = '';
		for (var i = 0; i < 8; i++) {
			code += chars.charAt(Math.floor(Math.random() * chars.length));
		}
		return code;
	}

	function formHtml(coupon) {
		coupon = coupon || {};
		var selectedIds = parseServiceIds(coupon.service_ids);
		var allServicesChecked = !selectedIds.length;

		var serviceChecks = allServices
			.map(function (s) {
				var checked = selectedIds.indexOf(s.id) >= 0 ? ' checked' : '';
				return (
					'<label class="br-checklist__item br-service-item"' +
					(allServicesChecked ? ' style="display:none"' : '') +
					'>' +
					'<input type="checkbox" name="service_ids" value="' +
					UI.escapeHtml(s.id) +
					'"' +
					checked +
					' /> ' +
					UI.escapeHtml(s.name) +
					'</label>'
				);
			})
			.join('');

		return (
			'<form class="br-form" id="br-coupon-form">' +
			'<div class="br-field"><label>Coupon code *</label>' +
			'<div class="br-media-row">' +
			'<input type="text" name="code" required value="' +
			UI.escapeHtml(coupon.code || '') +
			'" />' +
			'<button type="button" class="br-btn br-btn--ghost" id="br-gen-code">Generate</button>' +
			'</div></div>' +
			'<div class="br-field"><label>Discount type</label>' +
			'<label class="br-radio"><input type="radio" name="discount_type" value="percentage"' +
			(coupon.discount_type !== 'fixed' ? ' checked' : '') +
			' /> Percentage</label> ' +
			'<label class="br-radio"><input type="radio" name="discount_type" value="fixed"' +
			(coupon.discount_type === 'fixed' ? ' checked' : '') +
			' /> Fixed amount</label></div>' +
			'<div class="br-field"><label>Discount value</label><input type="number" name="discount_value" min="0" step="0.01" value="' +
			UI.escapeHtml(coupon.discount_value != null ? coupon.discount_value : 10) +
			'" /></div>' +
			'<label class="br-checklist__item"><input type="checkbox" name="all_services"' +
			(allServicesChecked ? ' checked' : '') +
			' id="br-all-services" /> All services</label>' +
			'<div class="br-field"><label>Applicable services</label><div class="br-checklist" id="br-coupon-services">' +
			serviceChecks +
			'</div></div>' +
			'<div class="br-field"><label>Minimum order (optional)</label><input type="number" name="min_order_value" min="0" step="0.01" value="' +
			UI.escapeHtml(coupon.min_order_value != null ? coupon.min_order_value : '') +
			'" /></div>' +
			'<div class="br-field-row">' +
			'<div class="br-field"><label>Usage limit</label><input type="number" name="usage_limit" min="0" value="' +
			UI.escapeHtml(coupon.usage_limit != null ? coupon.usage_limit : '') +
			'" placeholder="Unlimited" /></div>' +
			'<div class="br-field"><label>Per customer</label><input type="number" name="per_customer_limit" min="1" value="' +
			UI.escapeHtml(coupon.per_customer_limit != null ? coupon.per_customer_limit : 1) +
			'" /></div>' +
			'</div>' +
			'<div class="br-field"><label>Expiry date</label><input type="date" name="expiry_date" value="' +
			UI.escapeHtml(coupon.expiry_date || '') +
			'" /></div>' +
			'<div class="br-field"><label>Status</label>' +
			'<label class="br-toggle"><input type="checkbox" name="status_active"' +
			(coupon.status !== 'inactive' ? ' checked' : '') +
			' /> Active</label></div>' +
			'</form>'
		);
	}

	function readForm(backdrop) {
		var form = backdrop.querySelector('#br-coupon-form');
		var allSvcs = form.querySelector('#br-all-services').checked;
		var serviceIds = [];
		if (!allSvcs) {
			form.querySelectorAll('input[name="service_ids"]:checked').forEach(function (cb) {
				serviceIds.push(parseInt(cb.value, 10));
			});
		}
		var dtype = form.querySelector('input[name="discount_type"]:checked');
		var minOrder = form.querySelector('[name="min_order_value"]').value;
		var usageLimit = form.querySelector('[name="usage_limit"]').value;
		var expiry = form.querySelector('[name="expiry_date"]').value;

		return {
			code: form.querySelector('[name="code"]').value.trim().toUpperCase(),
			discount_type: dtype ? dtype.value : 'percentage',
			discount_value: parseFloat(form.querySelector('[name="discount_value"]').value) || 0,
			service_ids: serviceIds,
			min_order_value: minOrder === '' ? null : parseFloat(minOrder),
			usage_limit: usageLimit === '' ? null : parseInt(usageLimit, 10),
			per_customer_limit: parseInt(form.querySelector('[name="per_customer_limit"]').value, 10) || 1,
			expiry_date: expiry || null,
			status: form.querySelector('[name="status_active"]').checked ? 'active' : 'inactive',
		};
	}

	function bindFormExtras(backdrop) {
		var gen = backdrop.querySelector('#br-gen-code');
		if (gen) {
			gen.addEventListener('click', function () {
				backdrop.querySelector('[name="code"]').value = generateCode();
			});
		}
		var allCb = backdrop.querySelector('#br-all-services');
		if (allCb) {
			allCb.addEventListener('change', function () {
				backdrop.querySelectorAll('.br-service-item').forEach(function (el) {
					el.style.display = allCb.checked ? 'none' : 'block';
				});
			});
		}
	}

	function openForm(coupon, onDone) {
		var isEdit = !!(coupon && coupon.id);
		loadServices().then(function () {
			var html = formHtml(coupon);
			UI.openSlideOver(isEdit ? 'Edit coupon' : 'Add coupon', html, function (backdrop) {
				var payload = readForm(backdrop);
				if (!payload.code) {
					throw new Error('Coupon code is required.');
				}
				if (isEdit) {
					return API.put('/coupons/' + coupon.id, payload).then(function () {
						UI.success('Coupon updated.');
						if (onDone) {
							onDone();
						}
					});
				}
				return API.post('/coupons', payload).then(function () {
					UI.success('Coupon created.');
					if (onDone) {
						onDone();
					}
				});
			});
			window.setTimeout(function () {
				var backdrop = document.querySelector('.br-slideover-backdrop');
				if (backdrop) {
					bindFormExtras(backdrop);
				}
			}, 0);
		});
	}

	function render(mainEl) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">Coupons</h1><p class="br-loading">Loading…</p>';

		function load() {
			Promise.all([loadServices(), API.get('/coupons', { status: 'all' })])
				.then(function (parts) {
					var items = parts[1] || [];
					if (!items.length) {
						mainEl.innerHTML =
							'<h1 class="br-page-title">Coupons</h1>' +
							'<div class="br-toolbar"><button type="button" class="br-btn" id="br-add-coupon">Add Coupon</button></div>' +
							'<p class="br-empty">No coupons yet.</p>';
						mainEl.querySelector('#br-add-coupon').addEventListener('click', function () {
							openForm(null, load);
						});
						return;
					}

					var rows = items
						.map(function (c) {
							var usage =
								UI.escapeHtml(c.usage_count) +
								' / ' +
								(c.usage_limit != null ? UI.escapeHtml(c.usage_limit) : '∞');
							var val =
								c.discount_type === 'percentage'
									? UI.escapeHtml(c.discount_value) + '%'
									: UI.formatMoney(c.discount_value);
							return (
								'<tr data-id="' +
								UI.escapeHtml(c.id) +
								'">' +
								'<td><code>' +
								UI.escapeHtml(c.code) +
								'</code></td>' +
								'<td>' +
								UI.escapeHtml(c.discount_type) +
								'</td>' +
								'<td>' +
								val +
								'</td>' +
								'<td>' +
								UI.escapeHtml(serviceLabel(c.service_ids)) +
								'</td>' +
								'<td>' +
								usage +
								'</td>' +
								'<td>' +
								UI.escapeHtml(c.expiry_date || '—') +
								'</td>' +
								'<td>' +
								UI.statusBadge(c.status) +
								'</td>' +
								'<td class="br-actions">' +
								'<button type="button" class="br-btn-link" data-action="edit">Edit</button> ' +
								'<button type="button" class="br-btn-link br-btn-link--danger" data-action="delete">Delete</button>' +
								'</td></tr>'
							);
						})
						.join('');

					mainEl.innerHTML =
						'<h1 class="br-page-title">Coupons</h1>' +
						'<div class="br-toolbar">' +
						'<button type="button" class="br-btn" id="br-add-coupon">Add Coupon</button>' +
						'<button type="button" class="br-btn br-btn--ghost br-refresh">Refresh</button>' +
						'</div>' +
						'<div class="br-card"><table class="br-table"><thead><tr>' +
						'<th>Code</th><th>Type</th><th>Value</th><th>Services</th><th>Usage</th><th>Expiry</th><th>Status</th><th>Actions</th>' +
						'</tr></thead><tbody>' +
						rows +
						'</tbody></table></div>';

					mainEl.querySelector('#br-add-coupon').addEventListener('click', function () {
						openForm(null, load);
					});
					mainEl.querySelector('.br-refresh').addEventListener('click', load);

					mainEl.querySelectorAll('tbody tr[data-id]').forEach(function (row) {
						var id = parseInt(row.getAttribute('data-id'), 10);
						var coupon = items.find(function (c) {
							return c.id === id;
						});
						row.querySelectorAll('[data-action]').forEach(function (btn) {
							btn.addEventListener('click', function () {
								if (btn.getAttribute('data-action') === 'edit') {
									openForm(coupon, load);
								} else if (
									btn.getAttribute('data-action') === 'delete' &&
									UI.confirm('Deactivate coupon ' + coupon.code + '?')
								) {
									API.delete('/coupons/' + id)
										.then(function () {
											UI.success('Coupon deactivated.');
											load();
										})
										.catch(function (err) {
											UI.error(err.message);
										});
								}
							});
						});
					});
				})
				.catch(function (err) {
					mainEl.innerHTML =
						'<h1 class="br-page-title">Coupons</h1><p class="br-error">' +
						UI.escapeHtml(err.message) +
						'</p>';
				});
		}

		load();
	}

	global.BookReadyCoupons = { render: render };
})(window);
