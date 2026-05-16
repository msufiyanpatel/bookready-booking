/**
 * Staff CRUD with availability & blocked dates (vanilla JS).
 */
(function (global) {
	'use strict';

	var API = global.BookReadyAPI;
	var UI = global.BookReadyUI;

	if (!API || !UI) {
		return;
	}

	var WEEKDAYS = [
		{ id: 1, label: 'Monday' },
		{ id: 2, label: 'Tuesday' },
		{ id: 3, label: 'Wednesday' },
		{ id: 4, label: 'Thursday' },
		{ id: 5, label: 'Friday' },
		{ id: 6, label: 'Saturday' },
		{ id: 0, label: 'Sunday' },
	];

	var allServices = [];

	function loadServices() {
		return API.get('/services', { status: 'all' }).then(function (items) {
			allServices = items || [];
		});
	}

	function serviceChecklistHtml(selectedIds) {
		selectedIds = selectedIds || [];
		if (!allServices.length) {
			return '<p class="br-muted">No services yet.</p>';
		}
		return (
			'<div class="br-checklist">' +
			allServices
				.map(function (s) {
					var checked = selectedIds.indexOf(s.id) >= 0 ? ' checked' : '';
					return (
						'<label class="br-checklist__item">' +
						'<input type="checkbox" name="service_ids" value="' +
						UI.escapeHtml(s.id) +
						'"' +
						checked +
						' /> ' +
						UI.escapeHtml(s.name) +
						'</label>'
					);
				})
				.join('') +
			'</div>'
		);
	}

	function availabilityHtml(availability) {
		availability = availability || [];
		var byDay = {};
		availability.forEach(function (slot) {
			byDay[slot.day_of_week] = slot;
		});

		return (
			'<div class="br-hours">' +
			WEEKDAYS.map(function (day) {
				var slot = byDay[day.id];
				var enabled = !!slot;
				var start = slot ? String(slot.start_time).substring(0, 5) : '09:00';
				var end = slot ? String(slot.end_time).substring(0, 5) : '17:00';
				return (
					'<div class="br-hours__row" data-day="' +
					day.id +
					'">' +
					'<label class="br-hours__toggle">' +
					'<input type="checkbox" class="br-day-enabled"' +
					(enabled ? ' checked' : '') +
					' /> ' +
					UI.escapeHtml(day.label) +
					'</label>' +
					'<input type="time" class="br-day-start" value="' +
					UI.escapeHtml(start) +
					'" ' +
					(enabled ? '' : 'disabled') +
					' />' +
					'<span>–</span>' +
					'<input type="time" class="br-day-end" value="' +
					UI.escapeHtml(end) +
					'" ' +
					(enabled ? '' : 'disabled') +
					' />' +
					'</div>'
				);
			}).join('') +
			'</div>'
		);
	}

	function blockedDatesHtml(blocked) {
		blocked = blocked || [];
		var list =
			blocked.length === 0
				? '<p class="br-muted">No blocked dates.</p>'
				: '<ul class="br-blocked-list">' +
				  blocked
						.map(function (b) {
							return (
								'<li data-block-id="' +
								UI.escapeHtml(b.id) +
								'">' +
								'<span>' +
								UI.escapeHtml(b.date_from) +
								' → ' +
								UI.escapeHtml(b.date_to) +
								'</span>' +
								(b.reason ? ' <em>' + UI.escapeHtml(b.reason) + '</em>' : '') +
								' <button type="button" class="br-btn-link br-blocked-remove">Remove</button>' +
								'</li>'
							);
						})
						.join('') +
				  '</ul>';

		return (
			list +
			'<div class="br-blocked-add">' +
			'<h4>Add blocked range</h4>' +
			'<div class="br-field-row">' +
			'<div class="br-field"><label>From</label><input type="date" name="block_from" /></div>' +
			'<div class="br-field"><label>To</label><input type="date" name="block_to" /></div>' +
			'</div>' +
			'<div class="br-field"><label>Reason</label><input type="text" name="block_reason" placeholder="Optional" /></div>' +
			'<button type="button" class="br-btn br-btn--ghost" id="br-add-blocked">Add blocked dates</button>' +
			'</div>'
		);
	}

	function profilePanelHtml(staff) {
		staff = staff || {};
		var serviceIds = (staff.services || []).map(function (s) {
			return s.id;
		});

		return (
			'<form class="br-form" id="br-staff-form">' +
			'<div class="br-field"><label>Full name *</label><input type="text" name="full_name" required value="' +
			UI.escapeHtml(staff.full_name || '') +
			'" /></div>' +
			'<div class="br-field-row">' +
			'<div class="br-field"><label>Email</label><input type="email" name="email" value="' +
			UI.escapeHtml(staff.email || '') +
			'" /></div>' +
			'<div class="br-field"><label>Role / title</label><input type="text" name="role_title" value="' +
			UI.escapeHtml(staff.role_title || '') +
			'" /></div>' +
			'</div>' +
			'<div class="br-field"><label>Bio</label><textarea name="bio" rows="3">' +
			UI.escapeHtml(staff.bio || '') +
			'</textarea></div>' +
			'<div class="br-field br-media-field">' +
			'<label>Photo URL</label>' +
			'<div class="br-media-row">' +
			'<input type="url" name="photo" value="' +
			UI.escapeHtml(staff.photo || '') +
			'" placeholder="https://…" />' +
			'<button type="button" class="br-btn br-btn--ghost br-media-pick">Media library</button>' +
			'</div>' +
			'<div class="br-media-preview"></div>' +
			'</div>' +
			'<div class="br-field"><label>Assigned services</label>' +
			serviceChecklistHtml(serviceIds) +
			'</div>' +
			'<div class="br-field"><label>Price override (optional)</label><input type="number" name="price_override" min="0" step="0.01" value="' +
			UI.escapeHtml(staff.price_override != null ? staff.price_override : '') +
			'" /></div>' +
			'<div class="br-field"><label>Status</label>' +
			'<label class="br-toggle"><input type="checkbox" name="status_active"' +
			(staff.status !== 'inactive' ? ' checked' : '') +
			' /> Active</label></div>' +
			'</form>'
		);
	}

	function staffSlideHtml(staff, availability, blocked, activeTab) {
		staff = staff || {};
		activeTab = activeTab || 'profile';
		var hasId = !!staff.id;
		var tabs = [
			{ id: 'profile', label: 'Profile' },
			{ id: 'hours', label: 'Working hours' },
			{ id: 'blocked', label: 'Blocked dates' },
		];

		var tabNav = tabs
			.map(function (tab) {
				var disabled = tab.id !== 'profile' && !hasId;
				return (
					'<button type="button" class="br-tab' +
					(activeTab === tab.id ? ' is-active' : '') +
					'" data-tab="' +
					tab.id +
					'"' +
					(disabled ? ' disabled' : '') +
					'>' +
					UI.escapeHtml(tab.label) +
					'</button>'
				);
			})
			.join('');

		var hoursPanel = hasId
			? '<p class="br-field-hint">Enable days and set start/end times. These control bookable slots on the public calendar.</p>' +
			  availabilityHtml(availability)
			: '<p class="br-notice br-notice--info">Save the profile tab first, then set working hours here.</p>';

		var blockedPanel = hasId
			? '<div id="br-blocked-wrap">' + blockedDatesHtml(blocked) + '</div>'
			: '<p class="br-notice br-notice--info">Save the profile tab first, then manage blocked dates here.</p>';

		return (
			'<div class="br-staff-slide" data-staff-id="' +
			UI.escapeHtml(hasId ? staff.id : '') +
			'">' +
			'<div class="br-tabs" role="tablist">' +
			tabNav +
			'</div>' +
			'<div class="br-tab-panels">' +
			'<div class="br-tab-panel' +
			(activeTab === 'profile' ? ' is-active' : '') +
			'" data-panel="profile">' +
			profilePanelHtml(staff) +
			'</div>' +
			'<div class="br-tab-panel' +
			(activeTab === 'hours' ? ' is-active' : '') +
			'" data-panel="hours">' +
			hoursPanel +
			'</div>' +
			'<div class="br-tab-panel' +
			(activeTab === 'blocked' ? ' is-active' : '') +
			'" data-panel="blocked">' +
			blockedPanel +
			'</div>' +
			'</div></div>'
		);
	}

	function getActiveStaffTab(backdrop) {
		var active = backdrop.querySelector('.br-tab.is-active');
		return active ? active.getAttribute('data-tab') : 'profile';
	}

	function setStaffSlideTab(backdrop, tabId) {
		backdrop.querySelectorAll('.br-tab').forEach(function (btn) {
			btn.classList.toggle('is-active', btn.getAttribute('data-tab') === tabId);
		});
		backdrop.querySelectorAll('.br-tab-panel').forEach(function (panel) {
			panel.classList.toggle('is-active', panel.getAttribute('data-panel') === tabId);
		});
		var saveBtn = backdrop.querySelector('.br-slideover-save');
		if (saveBtn) {
			if (tabId === 'hours') {
				saveBtn.textContent = 'Save working hours';
			} else if (tabId === 'blocked') {
				saveBtn.textContent = 'Done';
			} else {
				saveBtn.textContent = 'Save';
			}
		}
	}

	function bindStaffTabs(backdrop, ctx) {
		backdrop.querySelectorAll('.br-tab').forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (btn.disabled) {
					UI.error('Save the profile tab first.');
					return;
				}
				setStaffSlideTab(backdrop, btn.getAttribute('data-tab'));
			});
		});
		setStaffSlideTab(backdrop, ctx.activeTab || 'profile');
	}

	function mountStaffSlide(backdrop, ctx) {
		var media = backdrop.querySelector('.br-media-field');
		if (media) {
			UI.bindMediaPicker(media, '[name="photo"]', '.br-media-preview');
		}
		bindStaffTabs(backdrop, ctx);
		bindHoursToggle(backdrop);

		if (ctx.staff && ctx.staff.id) {
			function reloadBlocked() {
				API.get('/staff/' + ctx.staff.id + '/blocked-dates').then(function (list) {
					var wrap = backdrop.querySelector('#br-blocked-wrap');
					if (wrap) {
						wrap.innerHTML = blockedDatesHtml(list);
						bindBlockedDates(backdrop, ctx.staff.id, reloadBlocked);
					}
				});
			}
			bindBlockedDates(backdrop, ctx.staff.id, reloadBlocked);
		}
	}

	function refreshStaffSlide(backdrop, staff, availability, blocked, activeTab, ctx) {
		var body = backdrop.querySelector('.br-slideover__body');
		if (!body) {
			return;
		}
		ctx.staff = staff;
		ctx.activeTab = activeTab;
		body.innerHTML = staffSlideHtml(staff, availability, blocked, activeTab);
		mountStaffSlide(backdrop, ctx);
	}

	function loadStaffBundle(staffId) {
		if (!staffId) {
			return Promise.resolve({ staff: {}, availability: [], blocked: [] });
		}
		return Promise.all([
			API.get('/staff/' + staffId),
			API.get('/staff/' + staffId + '/availability'),
			API.get('/staff/' + staffId + '/blocked-dates'),
		]).then(function (parts) {
			var data = parts[0];
			data.services = data.services || [];
			return { staff: data, availability: parts[1] || [], blocked: parts[2] || [] };
		});
	}

	function readStaffForm(backdrop) {
		var form = backdrop.querySelector('#br-staff-form');
		if (!form) {
			throw new Error('Profile form not found.');
		}
		var serviceIds = [];
		form.querySelectorAll('input[name="service_ids"]:checked').forEach(function (cb) {
			serviceIds.push(parseInt(cb.value, 10));
		});
		var po = form.querySelector('[name="price_override"]').value;
		return {
			payload: {
				full_name: form.querySelector('[name="full_name"]').value.trim(),
				email: form.querySelector('[name="email"]').value.trim(),
				role_title: form.querySelector('[name="role_title"]').value.trim(),
				bio: form.querySelector('[name="bio"]').value.trim(),
				photo: form.querySelector('[name="photo"]').value.trim(),
				price_override: po === '' ? null : parseFloat(po),
				status: form.querySelector('[name="status_active"]').checked ? 'active' : 'inactive',
			},
			serviceIds: serviceIds,
		};
	}

	function readSchedule(backdrop) {
		var schedule = [];
		backdrop.querySelectorAll('.br-hours__row').forEach(function (row) {
			if (!row.querySelector('.br-day-enabled').checked) {
				return;
			}
			schedule.push({
				day_of_week: parseInt(row.getAttribute('data-day'), 10),
				start_time: row.querySelector('.br-day-start').value,
				end_time: row.querySelector('.br-day-end').value,
			});
		});
		return schedule;
	}

	function bindHoursToggle(backdrop) {
		backdrop.querySelectorAll('.br-hours__row').forEach(function (row) {
			var enabled = row.querySelector('.br-day-enabled');
			var start = row.querySelector('.br-day-start');
			var end = row.querySelector('.br-day-end');
			enabled.addEventListener('change', function () {
				start.disabled = !enabled.checked;
				end.disabled = !enabled.checked;
			});
		});
	}

	function bindBlockedDates(backdrop, staffId, reloadBlocked) {
		var wrap = backdrop.querySelector('#br-blocked-wrap');
		if (!wrap || !staffId) {
			return;
		}

		wrap.querySelectorAll('.br-blocked-remove').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var li = btn.closest('li');
				var blockId = parseInt(li.getAttribute('data-block-id'), 10);
				if (!UI.confirm('Remove this blocked date range?')) {
					return;
				}
				API.delete('/staff/' + staffId + '/blocked-dates/' + blockId)
					.then(function () {
						UI.success('Blocked dates removed.');
						reloadBlocked();
					})
					.catch(function (err) {
						UI.error(err.message);
					});
			});
		});

		var addBtn = wrap.querySelector('#br-add-blocked');
		if (addBtn) {
			addBtn.addEventListener('click', function () {
				var from = wrap.querySelector('[name="block_from"]').value;
				var to = wrap.querySelector('[name="block_to"]').value;
				var reason = wrap.querySelector('[name="block_reason"]').value.trim();
				if (!from || !to) {
					UI.error('Please set from and to dates.');
					return;
				}
				addBtn.disabled = true;
				API.post('/staff/' + staffId + '/blocked-dates', {
					date_from: from,
					date_to: to,
					reason: reason,
				})
					.then(function () {
						UI.success('Blocked dates added.');
						reloadBlocked();
					})
					.catch(function (err) {
						UI.error(err.message);
					})
					.finally(function () {
						addBtn.disabled = false;
					});
			});
		}
	}

	function saveStaffSlide(backdrop, ctx) {
		var tab = getActiveStaffTab(backdrop);
		var staffId = ctx.staff && ctx.staff.id;

		if (tab === 'blocked') {
			return Promise.resolve();
		}

		if (tab === 'hours') {
			if (!staffId) {
				throw new Error('Save the profile tab first.');
			}
			return API.post('/staff/' + staffId + '/availability', {
				schedule: readSchedule(backdrop),
			}).then(function () {
				UI.success('Working hours saved.');
				if (ctx.onDone) {
					ctx.onDone();
				}
			});
		}

		var parsed = readStaffForm(backdrop);
		if (!parsed.payload.full_name) {
			throw new Error('Full name is required.');
		}

		var savePromise = staffId
			? API.put('/staff/' + staffId, parsed.payload)
			: API.post('/staff', parsed.payload);

		return savePromise.then(function (saved) {
			var id = staffId || saved.id;
			if (!id) {
				throw new Error('Could not save staff member.');
			}
			return API.post('/staff/' + id + '/services', { service_ids: parsed.serviceIds }).then(function () {
				if (staffId) {
					UI.success('Staff updated.');
					if (ctx.onDone) {
						ctx.onDone();
					}
					return;
				}
				UI.success('Staff created. Set working hours on the next tab.');
				return loadStaffBundle(id).then(function (bundle) {
					refreshStaffSlide(backdrop, bundle.staff, bundle.availability, bundle.blocked, 'hours', ctx);
					return { stayOpen: true };
				});
			});
		});
	}

	function openForm(mainEl, staff, onDone, options) {
		options = options || {};
		var activeTab = options.tab || 'profile';
		var staffId = staff && staff.id;

		Promise.all([loadServices(), loadStaffBundle(staffId)])
			.then(function (parts) {
				var bundle = parts[1];
				var ctx = {
					staff: bundle.staff,
					activeTab: activeTab,
					onDone: onDone,
					mainEl: mainEl,
				};
				var html = staffSlideHtml(bundle.staff, bundle.availability, bundle.blocked, activeTab);
				var title = staffId ? 'Edit staff' : 'Add staff';

				UI.openSlideOver(title, html, function (backdrop) {
					return saveStaffSlide(backdrop, ctx);
				});

				window.setTimeout(function () {
					var backdrop = document.querySelector('.br-slideover-backdrop');
					if (backdrop) {
						mountStaffSlide(backdrop, ctx);
					}
				}, 0);
			})
			.catch(function (err) {
				UI.error(err.message);
			});
	}

	function serviceTags(services) {
		if (!services || !services.length) {
			return '<span class="br-muted">—</span>';
		}
		return services
			.map(function (s) {
				return '<span class="br-tag">' + UI.escapeHtml(s.name) + '</span>';
			})
			.join(' ');
	}

	function renderHours(mainEl) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">Working hours</h1>' +
			'<p class="br-card__lead">Select a staff member to edit their weekly schedule.</p>' +
			'<div class="br-card br-card--section">' +
			'<div class="br-field"><label for="br-hours-staff-select">Staff member</label>' +
			'<select id="br-hours-staff-select" class="br-select-staff"><option value="">Loading…</option></select></div>' +
			'<div id="br-hours-editor"><p class="br-muted">Choose a staff member above.</p></div>' +
			'<div class="br-form-actions" id="br-hours-actions" hidden>' +
			'<button type="button" class="br-btn" id="br-save-hours">Save working hours</button>' +
			'</div></div>';

		var select = mainEl.querySelector('#br-hours-staff-select');
		var editor = mainEl.querySelector('#br-hours-editor');
		var actions = mainEl.querySelector('#br-hours-actions');
		var saveBtn = mainEl.querySelector('#br-save-hours');

		API.get('/staff', { status: 'all' })
			.then(function (items) {
				items = items || [];
				if (!items.length) {
					select.innerHTML = '<option value="">No staff yet</option>';
					editor.innerHTML = '<p class="br-empty">Add staff members first.</p>';
					return;
				}
				select.innerHTML =
					'<option value="">— Select staff —</option>' +
					items
						.map(function (s) {
							return (
								'<option value="' +
								UI.escapeHtml(s.id) +
								'">' +
								UI.escapeHtml(s.full_name) +
								'</option>'
							);
						})
						.join('');
			})
			.catch(function (err) {
				UI.error(err.message);
			});

		function loadEditor(staffId) {
			if (!staffId) {
				editor.innerHTML = '<p class="br-muted">Choose a staff member above.</p>';
				actions.hidden = true;
				return;
			}
			editor.innerHTML = '<p class="br-loading">Loading schedule…</p>';
			API.get('/staff/' + staffId + '/availability')
				.then(function (availability) {
					editor.innerHTML = availabilityHtml(availability || []);
					bindHoursToggle(mainEl);
					actions.hidden = false;
				})
				.catch(function (err) {
					editor.innerHTML = '<p class="br-error">' + UI.escapeHtml(err.message) + '</p>';
				});
		}

		select.addEventListener('change', function () {
			loadEditor(select.value);
		});

		saveBtn.addEventListener('click', function () {
			var staffId = select.value;
			if (!staffId) {
				UI.error('Select a staff member first.');
				return;
			}
			saveBtn.disabled = true;
			API.post('/staff/' + staffId + '/availability', { schedule: readSchedule(mainEl) })
				.then(function () {
					UI.success('Working hours saved.');
				})
				.catch(function (err) {
					UI.error(err.message);
				})
				.finally(function () {
					saveBtn.disabled = false;
				});
		});
	}

	function render(mainEl) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">Staff</h1>' +
			'<div class="br-toolbar">' +
			'<button type="button" class="br-btn" id="br-add-staff">Add Staff</button>' +
			'<button type="button" class="br-btn br-btn--ghost br-refresh">Refresh</button>' +
			'</div>' +
			'<p class="br-loading">Loading staff…</p>';

		function load() {
			API.get('/staff', { status: 'all', with_services: 1 })
				.then(function (items) {
					items = items || [];
					if (!items.length) {
						mainEl.innerHTML =
							'<h1 class="br-page-title">Staff</h1>' +
							'<div class="br-toolbar"><button type="button" class="br-btn" id="br-add-staff">Add Staff</button></div>' +
							'<p class="br-empty">No staff yet.</p>';
						bindToolbar(mainEl, load);
						return;
					}

					var rows = items
						.map(function (s) {
							var photo = s.photo
								? '<img class="br-thumb br-thumb--round" src="' + UI.escapeHtml(s.photo) + '" alt="" />'
								: '<span class="br-thumb br-thumb--round br-thumb--empty">—</span>';
							return (
								'<tr data-id="' +
								UI.escapeHtml(s.id) +
								'">' +
								'<td>' +
								photo +
								'</td>' +
								'<td><strong>' +
								UI.escapeHtml(s.full_name) +
								'</strong></td>' +
								'<td>' +
								UI.escapeHtml(s.role_title || '—') +
								'</td>' +
								'<td class="br-tags-cell">' +
								serviceTags(s.services) +
								'</td>' +
								'<td>' +
								UI.statusBadge(s.status) +
								'</td>' +
								'<td class="br-actions">' +
								'<button type="button" class="br-btn-link" data-action="edit">Edit</button> ' +
								'<button type="button" class="br-btn-link" data-action="hours">Hours</button> ' +
								'<button type="button" class="br-btn-link" data-action="toggle">' +
								(s.status === 'active' ? 'Deactivate' : 'Activate') +
								'</button> ' +
								'<button type="button" class="br-btn-link br-btn-link--danger" data-action="delete">Delete</button>' +
								'</td></tr>'
							);
						})
						.join('');

					mainEl.innerHTML =
						'<h1 class="br-page-title">Staff</h1>' +
						'<div class="br-toolbar">' +
						'<button type="button" class="br-btn" id="br-add-staff">Add Staff</button>' +
						'<button type="button" class="br-btn br-btn--ghost br-refresh">Refresh</button>' +
						'</div>' +
						'<div class="br-card"><table class="br-table"><thead><tr>' +
						'<th>Photo</th><th>Name</th><th>Title</th><th>Services</th><th>Status</th><th>Actions</th>' +
						'</tr></thead><tbody>' +
						rows +
						'</tbody></table></div>';

					bindToolbar(mainEl, load);
					bindRows(mainEl, items, load);
				})
				.catch(function (err) {
					mainEl.innerHTML =
						'<h1 class="br-page-title">Staff</h1><p class="br-error">' + UI.escapeHtml(err.message) + '</p>';
				});
		}

		function bindToolbar(el, reload) {
			var add = el.querySelector('#br-add-staff');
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
				var member = items.find(function (s) {
					return s.id === id;
				});
				row.querySelectorAll('[data-action]').forEach(function (btn) {
					btn.addEventListener('click', function () {
						var action = btn.getAttribute('data-action');
						if (action === 'edit') {
							openForm(el, member, reload);
						} else if (action === 'hours') {
							openForm(el, member, reload, { tab: 'hours' });
						} else if (action === 'toggle') {
							var next = member.status === 'active' ? 'inactive' : 'active';
							API.put('/staff/' + id, { status: next })
								.then(function () {
									UI.success('Status updated.');
									reload();
								})
								.catch(function (err) {
									UI.error(err.message);
								});
						} else if (action === 'delete') {
							if (!UI.confirm('Delete this staff member? They will be marked inactive.')) {
								return;
							}
							API.delete('/staff/' + id)
								.then(function () {
									UI.success('Staff deleted.');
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

	global.BookReadyStaff = { render: render, renderHours: renderHours };
})(window);
