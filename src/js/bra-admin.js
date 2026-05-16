(function () {
	'use strict';

	if (typeof braAdmin === 'undefined') {
		return;
	}

	var tabs = document.querySelectorAll('.bra-tab');
	var panels = {
		overview: document.getElementById('bra-panel-overview'),
		services: document.getElementById('bra-panel-services'),
		staff: document.getElementById('bra-panel-staff'),
	};

	function switchTab(tabName) {
		tabs.forEach(function (tab) {
			var isActive = tab.getAttribute('data-tab') === tabName;
			tab.classList.toggle('is-active', isActive);
			tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
		});

		Object.keys(panels).forEach(function (key) {
			var panel = panels[key];
			if (!panel) {
				return;
			}
			var show = key === tabName;
			panel.classList.toggle('is-active', show);
			panel.hidden = !show;
		});

		if (tabName === 'services') {
			loadServices();
		} else if (tabName === 'staff') {
			loadStaff();
		}
	}

	function apiRequest(path) {
		return fetch(braAdmin.apiUrl + path, {
			method: 'GET',
			headers: {
				'X-WP-Nonce': braAdmin.nonce,
			},
			credentials: 'same-origin',
		}).then(function (response) {
			return response.json().then(function (body) {
				if (!response.ok) {
					var msg =
						(body && body.message) ||
						(body && body.data && body.data.message) ||
						'Request failed';
					throw new Error(msg);
				}
				return body && body.success ? body.data : body;
			});
		});
	}

	function renderList(container, items, emptyMessage, rowFn) {
		if (!container) {
			return;
		}

		if (!items || !items.length) {
			container.innerHTML = '<p class="bra-list__empty">' + emptyMessage + '</p>';
			return;
		}

		var html = '<table class="widefat striped bra-table"><thead><tr>';
		html += rowFn.headers;
		html += '</tr></thead><tbody>';

		items.forEach(function (item) {
			html += '<tr>' + rowFn.row(item) + '</tr>';
		});

		html += '</tbody></table>';
		container.innerHTML = html;
	}

	function loadServices() {
		var container = document.getElementById('bra-services-list');
		if (!container) {
			return;
		}

		container.innerHTML = '<p class="bra-list__loading">' + (braAdmin.strings.loading || 'Loading…') + '</p>';

		apiRequest('/services')
			.then(function (items) {
				if (Array.isArray(items)) {
					renderList(
						container,
						items,
						braAdmin.strings.noServices,
						{
							headers:
								'<th>Name</th><th>Category</th><th>Duration</th><th>Price</th>',
							row: function (s) {
								return (
									'<td>' +
									escapeHtml(s.name || '') +
									'</td><td>' +
									escapeHtml(s.category || '—') +
									'</td><td>' +
									escapeHtml(String(s.duration || 0)) +
									' min</td><td>' +
									escapeHtml(String(s.base_price || '0')) +
									'</td>'
								);
							},
						}
					);
					return;
				}

				container.innerHTML =
					'<p class="bra-list__empty">' + braAdmin.strings.noServices + '</p>';
			})
			.catch(function (err) {
				container.innerHTML =
					'<p class="bra-list__error">' +
					escapeHtml((err && err.message) || braAdmin.strings.apiUnavailable) +
					'</p>';
			});
	}

	function loadStaff() {
		var container = document.getElementById('bra-staff-list');
		if (!container) {
			return;
		}

		container.innerHTML = '<p class="bra-list__loading">' + (braAdmin.strings.loading || 'Loading…') + '</p>';

		apiRequest('/staff')
			.then(function (items) {
				if (Array.isArray(items)) {
					renderList(
						container,
						items,
						braAdmin.strings.noStaff,
						{
							headers: '<th>Name</th><th>Email</th><th>Role</th>',
							row: function (s) {
								return (
									'<td>' +
									escapeHtml(s.full_name || '') +
									'</td><td>' +
									escapeHtml(s.email || '—') +
									'</td><td>' +
									escapeHtml(s.role_title || '—') +
									'</td>'
								);
							},
						}
					);
					return;
				}

				container.innerHTML =
					'<p class="bra-list__empty">' + braAdmin.strings.noStaff + '</p>';
			})
			.catch(function (err) {
				container.innerHTML =
					'<p class="bra-list__error">' +
					escapeHtml((err && err.message) || braAdmin.strings.apiUnavailable) +
					'</p>';
			});
	}

	function escapeHtml(text) {
		var div = document.createElement('div');
		div.textContent = text;
		return div.innerHTML;
	}

	tabs.forEach(function (tab) {
		tab.addEventListener('click', function () {
			switchTab(tab.getAttribute('data-tab'));
		});
	});

	var refreshServices = document.getElementById('bra-refresh-services');
	if (refreshServices) {
		refreshServices.addEventListener('click', loadServices);
	}

	var refreshStaff = document.getElementById('bra-refresh-staff');
	if (refreshStaff) {
		refreshStaff.addEventListener('click', loadStaff);
	}
})();
