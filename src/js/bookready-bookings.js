/**
 * Bookings list, filters, and detail panel (vanilla JS).
 */
(function (global) {
	'use strict';

	var API = global.BookReadyAPI;
	var UI = global.BookReadyUI;

	if (!API || !UI) {
		return;
	}

	var STATUSES = [
		'pending',
		'confirmed',
		'cancelled',
		'completed',
		'no_show',
		'awaiting_payment',
		'refunded',
	];

	var filters = {
		status: '',
		service_id: '',
		staff_id: '',
		date_from: '',
		date_to: '',
	};

	var services = [];
	var staffList = [];

	function loadLookups() {
		return Promise.all([
			API.get('/services', { status: 'all' }),
			API.get('/staff', { status: 'all' }),
		]).then(function (parts) {
			services = parts[0] || [];
			staffList = parts[1] || [];
		});
	}

	function filterBarHtml() {
		var statusOpts =
			'<option value="">All statuses</option>' +
			STATUSES.map(function (s) {
				return (
					'<option value="' +
					UI.escapeHtml(s) +
					'"' +
					(filters.status === s ? ' selected' : '') +
					'>' +
					UI.escapeHtml(s.replace(/_/g, ' ')) +
					'</option>'
				);
			}).join('');

		var serviceOpts =
			'<option value="">All services</option>' +
			services
				.map(function (s) {
					return (
						'<option value="' +
						UI.escapeHtml(s.id) +
						'"' +
						(filters.service_id === String(s.id) ? ' selected' : '') +
						'>' +
						UI.escapeHtml(s.name) +
						'</option>'
					);
				})
				.join('');

		var staffOpts =
			'<option value="">All staff</option>' +
			staffList
				.map(function (s) {
					return (
						'<option value="' +
						UI.escapeHtml(s.id) +
						'"' +
						(filters.staff_id === String(s.id) ? ' selected' : '') +
						'>' +
						UI.escapeHtml(s.full_name) +
						'</option>'
					);
				})
				.join('');

		return (
			'<div class="br-filters">' +
			'<select class="br-filter" data-filter="status">' +
			statusOpts +
			'</select>' +
			'<select class="br-filter" data-filter="service_id">' +
			serviceOpts +
			'</select>' +
			'<select class="br-filter" data-filter="staff_id">' +
			staffOpts +
			'</select>' +
			'<input type="date" class="br-filter" data-filter="date_from" value="' +
			UI.escapeHtml(filters.date_from) +
			'" title="From date" />' +
			'<input type="date" class="br-filter" data-filter="date_to" value="' +
			UI.escapeHtml(filters.date_to) +
			'" title="To date" />' +
			'<button type="button" class="br-btn br-btn--ghost" id="br-clear-filters">Clear</button>' +
			'</div>'
		);
	}

	function bindFilters(container, reload) {
		container.querySelectorAll('.br-filter').forEach(function (el) {
			el.addEventListener('change', function () {
				var key = el.getAttribute('data-filter');
				filters[key] = el.value;
				reload();
			});
		});
		var clear = container.querySelector('#br-clear-filters');
		if (clear) {
			clear.addEventListener('click', function () {
				filters = { status: '', service_id: '', staff_id: '', date_from: '', date_to: '' };
				reload();
			});
		}
	}

	function detailHtml(b) {
		var depositBlock =
			b.payment_mode === 'deposit'
				? '<p><strong>Amount paid:</strong> ' +
				  UI.formatMoney(b.amount_paid) +
				  '<br><strong>Amount due:</strong> ' +
				  UI.formatMoney(b.amount_due) +
				  '</p>'
				: '';

		var statusOpts = STATUSES.map(function (s) {
			return (
				'<option value="' +
				UI.escapeHtml(s) +
				'"' +
				(b.status === s ? ' selected' : '') +
				'>' +
				UI.escapeHtml(s.replace(/_/g, ' ')) +
				'</option>'
			);
		}).join('');

		var refundBtn = b.can_refund
			? '<button type="button" class="br-btn br-btn--danger" id="br-refund-booking">Refund via Stripe</button>'
			: '';

		return (
			'<div class="br-detail-grid">' +
			'<p><strong>ID:</strong> #' +
			UI.escapeHtml(b.id) +
			'</p>' +
			'<p><strong>Customer:</strong> ' +
			UI.escapeHtml(b.customer_name) +
			'<br><span class="br-muted">' +
			UI.escapeHtml(b.customer_email || '') +
			(b.customer_phone ? ' · ' + UI.escapeHtml(b.customer_phone) : '') +
			'</span></p>' +
			'<p><strong>Service:</strong> ' +
			UI.escapeHtml(b.service_name || 'Service #' + b.service_id) +
			'</p>' +
			'<p><strong>Staff:</strong> ' +
			UI.escapeHtml(b.staff_name || 'Staff #' + b.staff_id) +
			'</p>' +
			'<p><strong>Date & time:</strong> ' +
			UI.escapeHtml(b.booking_date) +
			' ' +
			UI.escapeHtml(b.booking_time) +
			'</p>' +
			'<p><strong>Payment mode:</strong> ' +
			UI.escapeHtml(b.payment_mode) +
			'</p>' +
			'<p><strong>Total:</strong> ' +
			UI.formatMoney(b.amount_total) +
			' · <strong>Paid:</strong> ' +
			UI.formatMoney(b.amount_paid) +
			'</p>' +
			depositBlock +
			(b.notes ? '<p><strong>Notes:</strong> ' + UI.escapeHtml(b.notes) + '</p>' : '') +
			'<div class="br-field"><label>Change status</label>' +
			'<select id="br-booking-status">' +
			statusOpts +
			'</select></div>' +
			'<div class="br-detail-actions">' +
			'<button type="button" class="br-btn" id="br-save-booking-status">Update status</button> ' +
			refundBtn +
			'</div>' +
			'</div>'
		);
	}

	function openDetail(bookingId, onUpdated) {
		API.get('/bookings/' + bookingId).then(function (b) {
			UI.openSlideOver('Booking #' + b.id, detailHtml(b), function () {
				return Promise.resolve();
			});

			window.setTimeout(function () {
				var backdrop = document.querySelector('.br-slideover-backdrop');
				if (!backdrop) {
					return;
				}
				var saveBtn = backdrop.querySelector('.br-slideover-save');
				if (saveBtn) {
					saveBtn.style.display = 'none';
				}

				var statusBtn = backdrop.querySelector('#br-save-booking-status');
				if (statusBtn) {
					statusBtn.addEventListener('click', function () {
						var status = backdrop.querySelector('#br-booking-status').value;
						statusBtn.disabled = true;
						API.put('/bookings/' + bookingId + '/status', { status: status })
							.then(function () {
								UI.success('Status updated.');
								if (onUpdated) {
									onUpdated();
								}
								openDetail(bookingId, onUpdated);
							})
							.catch(function (err) {
								UI.error(err.message);
							})
							.finally(function () {
								statusBtn.disabled = false;
							});
					});
				}

				var refundBtn = backdrop.querySelector('#br-refund-booking');
				if (refundBtn) {
					refundBtn.addEventListener('click', function () {
						if (!UI.confirm('Issue a full Stripe refund for this booking?')) {
							return;
						}
						refundBtn.disabled = true;
						API.post('/bookings/' + bookingId + '/refund', {})
							.then(function () {
								UI.success('Refund processed.');
								if (onUpdated) {
									onUpdated();
								}
								openDetail(bookingId, onUpdated);
							})
							.catch(function (err) {
								UI.error(err.message);
							})
							.finally(function () {
								refundBtn.disabled = false;
							});
					});
				}
			}, 0);
		});
	}

	function render(mainEl) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">Bookings</h1>' +
			'<p class="br-loading">Loading…</p>';

		function load() {
			loadLookups().then(function () {
				var query = {};
				Object.keys(filters).forEach(function (k) {
					if (filters[k]) {
						query[k] = filters[k];
					}
				});

				mainEl.innerHTML =
					'<h1 class="br-page-title">Bookings</h1>' +
					'<div class="br-toolbar"><button type="button" class="br-btn br-btn--ghost br-refresh">Refresh</button></div>' +
					filterBarHtml() +
					'<p class="br-loading">Loading bookings…</p>';

				bindFilters(mainEl, load);
				mainEl.querySelector('.br-refresh').addEventListener('click', load);

				API.get('/bookings', query)
					.then(function (items) {
						items = items || [];
						if (!items.length) {
							var loading = mainEl.querySelector('.br-loading');
							if (loading) {
								loading.textContent = 'No bookings match your filters.';
								loading.className = 'br-empty';
							}
							return;
						}

						var rows = items
							.map(function (b) {
								return (
									'<tr data-id="' +
									UI.escapeHtml(b.id) +
									'">' +
									'<td>#' +
									UI.escapeHtml(b.id) +
									'</td>' +
									'<td>' +
									UI.escapeHtml(b.customer_name) +
									'</td>' +
									'<td>' +
									UI.escapeHtml(b.service_name || '—') +
									'</td>' +
									'<td>' +
									UI.escapeHtml(b.staff_name || '—') +
									'</td>' +
									'<td>' +
									UI.escapeHtml(b.booking_date) +
									' ' +
									UI.escapeHtml(b.booking_time) +
									'</td>' +
									'<td>' +
									UI.statusBadge(b.status) +
									'</td>' +
									'<td>' +
									UI.escapeHtml(b.payment_mode) +
									'</td>' +
									'<td>' +
									UI.formatMoney(b.amount_total) +
									'</td>' +
									'<td class="br-actions">' +
									'<button type="button" class="br-btn-link" data-action="view">View</button> ' +
									'<button type="button" class="br-btn-link" data-action="status">Status</button>' +
									(b.can_refund
										? ' <button type="button" class="br-btn-link" data-action="refund">Refund</button>'
										: '') +
									'</td></tr>'
								);
							})
							.join('');

						var loadingEl = mainEl.querySelector('.br-loading');
						if (loadingEl) {
							loadingEl.outerHTML =
								'<div class="br-card"><table class="br-table"><thead><tr>' +
								'<th>ID</th><th>Customer</th><th>Service</th><th>Staff</th><th>Date & Time</th><th>Status</th><th>Payment</th><th>Amount</th><th>Actions</th>' +
								'</tr></thead><tbody>' +
								rows +
								'</tbody></table></div>';
						}

						mainEl.querySelectorAll('tbody tr[data-id]').forEach(function (row) {
							var id = parseInt(row.getAttribute('data-id'), 10);
							row.querySelectorAll('[data-action]').forEach(function (btn) {
								btn.addEventListener('click', function () {
									var action = btn.getAttribute('data-action');
									if (action === 'view' || action === 'status') {
										openDetail(id, load);
									} else if (action === 'refund') {
										if (!UI.confirm('Issue a Stripe refund for booking #' + id + '?')) {
											return;
										}
										API.post('/bookings/' + id + '/refund', {})
											.then(function () {
												UI.success('Refund processed.');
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
						var loading = mainEl.querySelector('.br-loading');
						if (loading) {
							loading.outerHTML =
								'<p class="br-error">' + UI.escapeHtml(err.message) + '</p>';
						}
					});
			});
		}

		load();
	}

	global.BookReadyBookings = { render: render };
})(window);
