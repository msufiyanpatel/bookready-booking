/**
 * Services CRUD (vanilla JS).
 */
(function (global) {
	'use strict';

	var API = global.BookReadyAPI;
	var UI = global.BookReadyUI;

	if (!API || !UI) {
		return;
	}

	var depositEnabled = false;
	var allStaff = [];

	function loadSettings() {
		return API.get('/settings').then(function (s) {
			depositEnabled = !!(s && s.deposit_enabled);
		}).catch(function () {
			depositEnabled = false;
		});
	}

	function loadStaffOptions() {
		return API.get('/staff', { status: 'all' }).then(function (items) {
			allStaff = items || [];
		});
	}

	function staffChecklistHtml(selectedIds) {
		selectedIds = selectedIds || [];
		if (!allStaff.length) {
			return '<p class="br-muted">No staff members yet.</p>';
		}
		return (
			'<div class="br-checklist">' +
			allStaff
				.map(function (s) {
					var checked = selectedIds.indexOf(s.id) >= 0 ? ' checked' : '';
					return (
						'<label class="br-checklist__item">' +
						'<input type="checkbox" name="staff_ids" value="' +
						UI.escapeHtml(s.id) +
						'"' +
						checked +
						' /> ' +
						UI.escapeHtml(s.full_name) +
						'</label>'
					);
				})
				.join('') +
			'</div>'
		);
	}

	function formHtml(service, categories) {
		service = service || {};
		var selectedStaff = service.assigned_staff || [];
		var catList = (categories || [])
			.map(function (c) {
				return '<option value="' + UI.escapeHtml(c) + '">';
			})
			.join('');

		var depositField = depositEnabled
			? '<div class="br-field"><label>Deposit %</label><input type="number" name="deposit_pct" min="0" max="100" step="0.01" value="' +
			  UI.escapeHtml(service.deposit_pct != null ? service.deposit_pct : '') +
			  '" /></div>'
			: '';

		return (
			'<form class="br-form" id="br-service-form">' +
			'<div class="br-field"><label>Service name *</label><input type="text" name="name" required value="' +
			UI.escapeHtml(service.name || '') +
			'" /></div>' +
			'<div class="br-field"><label>Description</label><textarea name="description" rows="3">' +
			UI.escapeHtml(service.description || '') +
			'</textarea></div>' +
			'<div class="br-field"><label>Category</label><input type="text" name="category" list="br-categories" value="' +
			UI.escapeHtml(service.category || '') +
			'" /><datalist id="br-categories">' +
			catList +
			'</datalist></div>' +
			'<div class="br-field-row">' +
			'<div class="br-field"><label>Duration (min)</label><input type="number" name="duration" min="1" value="' +
			UI.escapeHtml(service.duration || 60) +
			'" /></div>' +
			'<div class="br-field"><label>Base price</label><input type="number" name="base_price" min="0" step="0.01" value="' +
			UI.escapeHtml(service.base_price != null ? service.base_price : 0) +
			'" /></div>' +
			'</div>' +
			'<div class="br-field"><label>Pricing type</label>' +
			'<div class="br-radio-group">' +
			'<label class="br-radio"><input type="radio" name="pricing_type" value="fixed"' +
			(service.pricing_type !== 'variable' ? ' checked' : '') +
			' /> Fixed</label>' +
			'<label class="br-radio"><input type="radio" name="pricing_type" value="variable"' +
			(service.pricing_type === 'variable' ? ' checked' : '') +
			' /> Variable</label>' +
			'</div></div>' +
			depositField +
			'<div class="br-field"><label>Assigned staff</label>' +
			staffChecklistHtml(selectedStaff) +
			'</div>' +
			'<div class="br-field br-media-field">' +
			'<label>Service image URL</label>' +
			'<div class="br-media-row">' +
			'<input type="url" name="service_image" value="' +
			UI.escapeHtml(service.service_image || '') +
			'" placeholder="https://…" />' +
			'<button type="button" class="br-btn br-btn--ghost br-media-pick">Media library</button>' +
			'</div>' +
			'<div class="br-media-preview"></div>' +
			'</div>' +
			'<div class="br-field"><label>Status</label>' +
			'<label class="br-toggle"><input type="checkbox" name="status_active"' +
			(service.status !== 'inactive' ? ' checked' : '') +
			' /> Active</label></div>' +
			'</form>'
		);
	}

	function readForm(backdrop) {
		var form = backdrop.querySelector('#br-service-form');
		var staffIds = [];
		form.querySelectorAll('input[name="staff_ids"]:checked').forEach(function (cb) {
			staffIds.push(parseInt(cb.value, 10));
		});
		var pricing = form.querySelector('input[name="pricing_type"]:checked');
		var payload = {
			name: form.querySelector('[name="name"]').value.trim(),
			description: form.querySelector('[name="description"]').value.trim(),
			category: form.querySelector('[name="category"]').value.trim(),
			duration: parseInt(form.querySelector('[name="duration"]').value, 10) || 0,
			base_price: parseFloat(form.querySelector('[name="base_price"]').value) || 0,
			pricing_type: pricing ? pricing.value : 'fixed',
			service_image: form.querySelector('[name="service_image"]').value.trim(),
			status: form.querySelector('[name="status_active"]').checked ? 'active' : 'inactive',
		};
		if (depositEnabled) {
			var dep = form.querySelector('[name="deposit_pct"]');
			payload.deposit_pct = dep && dep.value !== '' ? parseFloat(dep.value) : null;
		}
		return { payload: payload, staffIds: staffIds };
	}

	function uniqueCategories(services) {
		var map = {};
		(services || []).forEach(function (s) {
			if (s.category) {
				map[s.category] = true;
			}
		});
		return Object.keys(map).sort();
	}

	function openForm(mainEl, service, onDone) {
		var isEdit = !!(service && service.id);
		Promise.all([
			loadSettings(),
			loadStaffOptions(),
			isEdit
				? API.get('/services/' + service.id).then(function (full) {
						return API.get('/services/' + service.id + '/staff').then(function (staff) {
							full.assigned_staff = (staff || []).map(function (s) {
								return s.id;
							});
							return full;
						});
				  })
				: Promise.resolve(service || {}),
			API.get('/services', { status: 'all' }),
		])
			.then(function (results) {
				var data = results[2];
				var categories = uniqueCategories(results[3]);
				var html = formHtml(data, categories);
				UI.openSlideOver(isEdit ? 'Edit service' : 'Add service', html, function (backdrop) {
					var parsed = readForm(backdrop);
					if (!parsed.payload.name) {
						throw new Error('Service name is required.');
					}
					var savePromise = isEdit
						? API.put('/services/' + service.id, parsed.payload)
						: API.post('/services', parsed.payload);
					return savePromise.then(function (saved) {
						var id = isEdit ? service.id : saved.id;
						return API.post('/services/' + id + '/staff', { staff_ids: parsed.staffIds }).then(function () {
							UI.success(isEdit ? 'Service updated.' : 'Service created.');
							if (onDone) {
								onDone();
							}
						});
					});
				});
				window.setTimeout(function () {
					var backdrop = document.querySelector('.br-slideover-backdrop');
					if (backdrop) {
						UI.bindMediaPicker(backdrop.querySelector('.br-media-field'), '[name="service_image"]', '.br-media-preview');
					}
				}, 0);
			})
			.catch(function (err) {
				UI.error(err.message);
			});
	}

	function render(mainEl) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">Services</h1>' +
			'<div class="br-toolbar">' +
			'<button type="button" class="br-btn" id="br-add-service">Add New Service</button>' +
			'<button type="button" class="br-btn br-btn--ghost br-refresh">Refresh</button>' +
			'</div>' +
			'<p class="br-loading">Loading services…</p>';

		function load() {
			Promise.all([loadSettings(), API.get('/services', { status: 'all', with_staff: 1 })])
				.then(function (results) {
					var items = results[1] || [];
					if (!items.length) {
						mainEl.innerHTML =
							'<h1 class="br-page-title">Services</h1>' +
							'<div class="br-toolbar"><button type="button" class="br-btn" id="br-add-service">Add New Service</button></div>' +
							'<p class="br-empty">No services yet.</p>';
						bindToolbar(mainEl, load);
						return;
					}

					var rows = items
						.map(function (s) {
							var img = s.service_image
								? '<img class="br-thumb" src="' + UI.escapeHtml(s.service_image) + '" alt="" />'
								: '<span class="br-thumb br-thumb--empty">—</span>';
							return (
								'<tr data-id="' +
								UI.escapeHtml(s.id) +
								'">' +
								'<td>' +
								img +
								'</td>' +
								'<td><strong>' +
								UI.escapeHtml(s.name) +
								'</strong></td>' +
								'<td>' +
								UI.escapeHtml(s.category || '—') +
								'</td>' +
								'<td>' +
								UI.escapeHtml(s.duration) +
								' min</td>' +
								'<td>' +
								UI.formatMoney(s.base_price) +
								'</td>' +
								'<td>' +
								UI.escapeHtml(s.pricing_type) +
								'</td>' +
								'<td>' +
								UI.statusBadge(s.status) +
								'</td>' +
								'<td class="br-actions">' +
								'<button type="button" class="br-btn-link" data-action="edit">Edit</button> ' +
								'<button type="button" class="br-btn-link" data-action="toggle">' +
								(s.status === 'active' ? 'Deactivate' : 'Activate') +
								'</button> ' +
								'<button type="button" class="br-btn-link br-btn-link--danger" data-action="delete">Delete</button>' +
								'</td></tr>'
							);
						})
						.join('');

					mainEl.innerHTML =
						'<h1 class="br-page-title">Services</h1>' +
						'<div class="br-toolbar">' +
						'<button type="button" class="br-btn" id="br-add-service">Add New Service</button>' +
						'<button type="button" class="br-btn br-btn--ghost br-refresh">Refresh</button>' +
						'</div>' +
						'<div class="br-card"><table class="br-table"><thead><tr>' +
						'<th>Image</th><th>Name</th><th>Category</th><th>Duration</th><th>Base Price</th><th>Pricing</th><th>Status</th><th>Actions</th>' +
						'</tr></thead><tbody>' +
						rows +
						'</tbody></table></div>';

					bindToolbar(mainEl, load);
					bindRows(mainEl, items, load);
				})
				.catch(function (err) {
					mainEl.innerHTML =
						'<h1 class="br-page-title">Services</h1><p class="br-error">' + UI.escapeHtml(err.message) + '</p>';
				});
		}

		function bindToolbar(el, reload) {
			var add = el.querySelector('#br-add-service');
			if (add) {
				add.addEventListener('click', function () {
					openForm(el, null, reload);
				});
			}
			var ref = el.querySelector('.br-refresh');
			if (ref) {
				ref.addEventListener('click', reload);
			}
		}

		function bindRows(el, items, reload) {
			el.querySelectorAll('tbody tr[data-id]').forEach(function (row) {
				var id = parseInt(row.getAttribute('data-id'), 10);
				var service = items.find(function (s) {
					return s.id === id;
				});
				row.querySelectorAll('[data-action]').forEach(function (btn) {
					btn.addEventListener('click', function () {
						var action = btn.getAttribute('data-action');
						if (action === 'edit') {
							openForm(el, service, reload);
						} else if (action === 'toggle') {
							var next = service.status === 'active' ? 'inactive' : 'active';
							API.put('/services/' + id, { status: next })
								.then(function () {
									UI.success('Status updated.');
									reload();
								})
								.catch(function (err) {
									UI.error(err.message);
								});
						} else if (action === 'delete') {
							if (!UI.confirm('Delete this service? It will be marked inactive.')) {
								return;
							}
							API.delete('/services/' + id)
								.then(function () {
									UI.success('Service deleted.');
									reload();
								})
								.catch(function (err) {
									UI.error(err.message);
								});
						}
					});
				});
			});
		}

		load();
	}

	global.BookReadyServices = { render: render };
})(window);
