/**
 * BookReady admin SPA — vanilla JS with hash routing (no React).
 */
(function () {
	'use strict';

	if (
		typeof BookReadyAdmin === 'undefined' ||
		typeof BookReadyAPI === 'undefined' ||
		typeof BookReadyUI === 'undefined'
	) {
		return;
	}

	var root = document.getElementById('bookready-admin-root');
	if (!root) {
		return;
	}

	var ICONS = {
		dashboard:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>',
		services:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>',
		staff:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
		hours:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
		bookings:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
		payments:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
		coupons:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
		notifications:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
		settings:
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
	};

	var NAV = [
		{ id: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
		{ id: 'services', label: 'Services', icon: 'services' },
		{ id: 'staff', label: 'Staff', icon: 'staff' },
		{ id: 'hours', label: 'Working hours', icon: 'hours' },
		{ id: 'bookings', label: 'Bookings', icon: 'bookings' },
		{ id: 'payments', label: 'Payments', icon: 'payments' },
		{ id: 'coupons', label: 'Coupons', icon: 'coupons' },
		{ id: 'notifications', label: 'Notifications', icon: 'notifications' },
		{ id: 'settings', label: 'Settings', icon: 'settings' },
	];

	var mainEl;
	var lastRoute = 'dashboard';

	function escapeHtml(t) {
		var d = document.createElement('div');
		d.textContent = t == null ? '' : String(t);
		return d.innerHTML;
	}

	function badge(status) {
		var s = (status || 'pending').replace(/\s/g, '_');
		return (
			'<span class="br-badge br-badge--' +
			escapeHtml(s) +
			'">' +
			escapeHtml(status) +
			'</span>'
		);
	}

	function shell() {
		var navHtml = NAV.map(function (item) {
			return (
				'<button type="button" class="br-nav-item" data-route="' +
				item.id +
				'" href="#/' +
				item.id +
				'">' +
				(ICONS[item.icon] || '') +
				'<span>' +
				escapeHtml(item.label) +
				'</span></button>'
			);
		}).join('');

		root.innerHTML =
			'<div class="br-app">' +
			'<aside class="br-sidebar">' +
			'<div class="br-sidebar__brand">BookReady</div>' +
			'<nav class="br-sidebar__nav">' +
			navHtml +
			'</nav></aside>' +
			'<main class="br-main" id="br-main-content"></main>' +
			'</div>';

		mainEl = root.querySelector('#br-main-content');

		root.querySelectorAll('.br-nav-item').forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				navigate(btn.getAttribute('data-route'));
			});
		});
	}

	function setActiveNav(route) {
		root.querySelectorAll('.br-nav-item').forEach(function (btn) {
			btn.classList.toggle('is-active', btn.getAttribute('data-route') === route);
		});
	}

	function getRoute() {
		var hash = window.location.hash.replace(/^#\/?/, '') || 'dashboard';
		return hash.split('/')[0] || 'dashboard';
	}

	function navigate(route) {
		var current = getRoute();
		if (
			current === 'settings' &&
			route !== 'settings' &&
			window.BookReadySettings &&
			typeof window.BookReadySettings.confirmLeave === 'function' &&
			!window.BookReadySettings.confirmLeave()
		) {
			return;
		}
		window.location.hash = '#/' + route;
		render(route);
	}

	function render(route) {
		lastRoute = route;
		setActiveNav(route);

		if (!mainEl) {
			return;
		}

		switch (route) {
			case 'dashboard':
				renderDashboard();
				break;
			case 'services':
				if (window.BookReadyServices) {
					window.BookReadyServices.render(mainEl);
				} else {
					renderPlaceholder('Services', 'Services module failed to load.');
				}
				break;
			case 'staff':
				if (window.BookReadyStaff) {
					window.BookReadyStaff.render(mainEl);
				} else {
					renderPlaceholder('Staff', 'Staff module failed to load.');
				}
				break;
			case 'hours':
				if (window.BookReadyStaff && window.BookReadyStaff.renderHours) {
					window.BookReadyStaff.renderHours(mainEl);
				} else {
					renderPlaceholder('Working hours', 'Staff module failed to load.');
				}
				break;
			case 'bookings':
				if (window.BookReadyBookings) {
					window.BookReadyBookings.render(mainEl);
				} else {
					renderPlaceholder('Bookings', 'Bookings module failed to load.');
				}
				break;
			case 'payments':
				if (window.BookReadyPayments) {
					window.BookReadyPayments.render(mainEl);
				} else {
					renderPlaceholder('Payments', 'Payments module failed to load.');
				}
				break;
			case 'coupons':
				if (window.BookReadyCoupons) {
					window.BookReadyCoupons.render(mainEl);
				} else {
					renderPlaceholder('Coupons', 'Coupons module failed to load.');
				}
				break;
			case 'notifications':
				if (window.BookReadyNotifications) {
					window.BookReadyNotifications.render(mainEl);
				} else {
					renderPlaceholder('Notifications', 'Notifications module failed to load.');
				}
				break;
			case 'settings':
				if (window.BookReadySettings) {
					window.BookReadySettings.render(mainEl);
				} else {
					renderPlaceholder('Settings', 'Settings module failed to load.');
				}
				break;
			default:
				renderDashboard();
		}
	}

	function renderDashboard() {
		mainEl.innerHTML =
			'<h1 class="br-page-title">Dashboard</h1><p class="br-loading">Loading dashboard…</p>';

		BookReadyAPI.get('/dashboard/stats')
			.then(function (stats) {
				var currency = stats.currency || BookReadyAdmin.currency || 'USD';
				var recent = stats.recent_bookings || [];

				var rows = recent.length
					? recent
							.map(function (b) {
								return (
									'<tr><td>' +
									escapeHtml(b.customer_name) +
									'</td><td>' +
									escapeHtml(b.service_name || '—') +
									'</td><td>' +
									escapeHtml(b.booking_date) +
									' ' +
									escapeHtml(b.booking_time || '') +
									'</td><td>' +
									badge(b.status) +
									'</td><td>' +
									escapeHtml(currency) +
									' ' +
									escapeHtml(Number(b.amount).toFixed(2)) +
									'</td></tr>'
								);
							})
							.join('')
					: '<tr><td colspan="5" class="br-empty">No bookings yet.</td></tr>';

				mainEl.innerHTML =
					'<h1 class="br-page-title">Dashboard</h1>' +
					'<div class="br-stats">' +
					'<div class="br-stat-card"><div class="br-stat-card__label">Total Bookings</div><div class="br-stat-card__value">' +
					escapeHtml(stats.total_bookings) +
					'</div></div>' +
					'<div class="br-stat-card"><div class="br-stat-card__label">Revenue This Month</div><div class="br-stat-card__value">' +
					escapeHtml(currency) +
					' ' +
					escapeHtml(Number(stats.revenue_this_month).toFixed(2)) +
					'</div></div>' +
					'<div class="br-stat-card"><div class="br-stat-card__label">Pending Bookings</div><div class="br-stat-card__value">' +
					escapeHtml(stats.pending_count) +
					'</div></div>' +
					'<div class="br-stat-card"><div class="br-stat-card__label">Active Staff</div><div class="br-stat-card__value">' +
					escapeHtml(stats.active_staff) +
					'</div></div>' +
					'</div>' +
					'<div class="br-card"><h2 class="br-card__title">Recent Bookings</h2>' +
					'<table class="br-table"><thead><tr><th>Customer</th><th>Service</th><th>Date</th><th>Status</th><th>Amount</th></tr></thead><tbody>' +
					rows +
					'</tbody></table></div>';
			})
			.catch(function (err) {
				mainEl.innerHTML =
					'<h1 class="br-page-title">Dashboard</h1><p class="br-error">' +
					escapeHtml(err.message) +
					'</p>';
			});
	}

	function renderListPage(title, path, columns) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">' +
			escapeHtml(title) +
			'</h1><div class="br-toolbar"><button type="button" class="br-btn br-refresh">Refresh</button></div><p class="br-loading">Loading…</p>';

		function load() {
			var box = mainEl.querySelector('.br-loading') || mainEl;
			BookReadyAPI.get(path)
				.then(function (items) {
					if (!items || !items.length) {
						mainEl.querySelector('.br-toolbar').insertAdjacentHTML(
							'afterend',
							'<p class="br-empty">No records found.</p>'
						);
						var loading = mainEl.querySelector('.br-loading');
						if (loading) {
							loading.remove();
						}
						return;
					}
					var head = columns.map(function (c) {
						return '<th>' + escapeHtml(c.label) + '</th>';
					}).join('');
					var body = items
						.map(function (row) {
							return (
								'<tr>' +
								columns
									.map(function (c) {
										return '<td>' + c.cell(row) + '</td>';
									})
									.join('') +
								'</tr>'
							);
						})
						.join('');
					mainEl.innerHTML =
						'<h1 class="br-page-title">' +
						escapeHtml(title) +
						'</h1><div class="br-toolbar"><button type="button" class="br-btn br-refresh">Refresh</button></div>' +
						'<div class="br-card"><table class="br-table"><thead><tr>' +
						head +
						'</tr></thead><tbody>' +
						body +
						'</tbody></table></div>';
					mainEl.querySelector('.br-refresh').addEventListener('click', load);
				})
				.catch(function (err) {
					mainEl.innerHTML =
						'<h1 class="br-page-title">' +
						escapeHtml(title) +
						'</h1><p class="br-error">' +
						escapeHtml(err.message) +
						'</p>';
				});
		}

		mainEl.querySelector('.br-refresh').addEventListener('click', load);
		load();
	}

	function renderPlaceholder(title, desc) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">' +
			escapeHtml(title) +
			'</h1><div class="br-card"><p>' +
			escapeHtml(desc) +
			'</p><p class="br-muted">Coming soon.</p></div>';
	}

	shell();
	window.addEventListener('hashchange', function () {
		var route = getRoute();
		if (
			lastRoute === 'settings' &&
			route !== 'settings' &&
			window.BookReadySettings &&
			typeof window.BookReadySettings.confirmLeave === 'function' &&
			!window.BookReadySettings.confirmLeave()
		) {
			window.location.hash = '#/settings';
			return;
		}
		render(route);
	});

	if (!window.location.hash) {
		window.location.hash = '#/dashboard';
	}
	render(getRoute());
})();
