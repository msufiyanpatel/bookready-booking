/**
 * BookReady REST API client (vanilla JS).
 */
(function (global) {
	'use strict';

	function getConfig() {
		return global.BookReadyAdmin || global.braAdmin || null;
	}

	function buildUrl(path, query) {
		var cfg = getConfig();
		if (!cfg || !cfg.apiBase) {
			throw new Error('BookReadyAdmin is not configured.');
		}
		var base = cfg.apiBase.replace(/\/?$/, '/');
		var url = base + String(path || '').replace(/^\//, '');
		if (query && typeof query === 'object') {
			var parts = [];
			Object.keys(query).forEach(function (key) {
				if (query[key] !== undefined && query[key] !== null && query[key] !== '') {
					parts.push(encodeURIComponent(key) + '=' + encodeURIComponent(String(query[key])));
				}
			});
			if (parts.length) {
				url += (url.indexOf('?') >= 0 ? '&' : '?') + parts.join('&');
			}
		}
		return url;
	}

	function request(method, path, data, query) {
		var cfg = getConfig();
		var options = {
			method: method || 'GET',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce,
			},
			credentials: 'same-origin',
		};

		if (data && method !== 'GET') {
			options.body = JSON.stringify(data);
		}

		return fetch(buildUrl(path, query), options).then(function (res) {
			return res.json().then(function (body) {
				if (!res.ok) {
					var msg = (body && body.message) || 'Request failed';
					throw new Error(msg);
				}
				return body && body.success !== undefined ? body.data : body;
			});
		});
	}

	global.BookReadyAPI = {
		get: function (path, query) {
			return request('GET', path, null, query);
		},
		post: function (path, data, query) {
			return request('POST', path, data, query);
		},
		put: function (path, data, query) {
			return request('PUT', path, data, query);
		},
		delete: function (path, query) {
			return request('DELETE', path, null, query);
		},
	};
})(window);
