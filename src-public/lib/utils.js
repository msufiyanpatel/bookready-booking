export function escapeHtml(text) {
	const d = document.createElement('div');
	d.textContent = text == null ? '' : String(text);
	return d.innerHTML;
}

export function formatMoney(amount, currency) {
	const n = Number(amount) || 0;
	try {
		return new Intl.NumberFormat(undefined, {
			style: 'currency',
			currency: currency || 'USD',
		}).format(n);
	} catch (e) {
		return (currency || 'USD') + ' ' + n.toFixed(2);
	}
}

export function parseQueryServiceId() {
	const params = new URLSearchParams(window.location.search);
	const id = parseInt(
		params.get('service_id') || params.get('bookready_service') || '0',
		10
	);
	return id > 0 ? id : 0;
}

export function parseQueryStaffId() {
	const params = new URLSearchParams(window.location.search);
	const id = parseInt(params.get('staff_id') || '0', 10);
	return id > 0 ? id : 0;
}

/**
 * Build booking page URL with query params.
 */
export function buildBookingUrl(baseUrl, params) {
	if (!baseUrl) {
		return '';
	}
	try {
		const url = new URL(baseUrl, window.location.origin);
		Object.keys(params || {}).forEach((key) => {
			const val = params[key];
			if (val !== undefined && val !== null && val !== '') {
				url.searchParams.set(key, String(val));
			}
		});
		return url.toString();
	} catch (e) {
		const sep = baseUrl.indexOf('?') >= 0 ? '&' : '?';
		const qs = Object.keys(params || {})
			.filter((k) => params[k] != null && params[k] !== '')
			.map((k) => encodeURIComponent(k) + '=' + encodeURIComponent(String(params[k])))
			.join('&');
		return qs ? baseUrl + sep + qs : baseUrl;
	}
}

export function getInitials(name) {
	return String(name || '')
		.trim()
		.split(/\s+/)
		.filter(Boolean)
		.map((part) => part.charAt(0))
		.join('')
		.slice(0, 2)
		.toUpperCase();
}

export function getServicePrice(service, staff) {
	if (!service) {
		return 0;
	}
	let price = Number(service.base_price) || 0;
	if (staff) {
		if (staff.link_price_override != null && staff.link_price_override !== '') {
			price = Number(staff.link_price_override);
		} else if (staff.price_override != null && staff.price_override !== '') {
			price = Number(staff.price_override);
		}
	}
	return price;
}

export function formatDateLabel(dateStr) {
	if (!dateStr) {
		return '';
	}
	const [y, m, d] = dateStr.split('-').map(Number);
	const dt = new Date(y, m - 1, d);
	return dt.toLocaleDateString(undefined, {
		weekday: 'long',
		year: 'numeric',
		month: 'long',
		day: 'numeric',
	});
}

export function formatTimeLabel(timeStr) {
	if (!timeStr) {
		return '';
	}
	const [h, min] = timeStr.split(':').map(Number);
	const dt = new Date();
	dt.setHours(h, min || 0, 0, 0);
	return dt.toLocaleTimeString(undefined, {
		hour: 'numeric',
		minute: '2-digit',
	});
}

export function downloadIcs(event) {
	const uid =
		'bookready-' + event.id + '@' + (window.location.hostname || 'bookready');
	const stamp = new Date()
		.toISOString()
		.replace(/[-:]/g, '')
		.split('.')[0] + 'Z';
	const start = event.start.replace(/[-:]/g, '').split('.')[0] + 'Z';
	const end = event.end.replace(/[-:]/g, '').split('.')[0] + 'Z';

	const lines = [
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//BookReady//Booking//EN',
		'BEGIN:VEVENT',
		'UID:' + uid,
		'DTSTAMP:' + stamp,
		'DTSTART:' + start,
		'DTEND:' + end,
		'SUMMARY:' + (event.title || 'Appointment'),
		'DESCRIPTION:' + (event.description || '').replace(/\n/g, '\\n'),
		'LOCATION:' + (event.location || ''),
		'END:VEVENT',
		'END:VCALENDAR',
	];

	const blob = new Blob([lines.join('\r\n')], { type: 'text/calendar' });
	const url = URL.createObjectURL(blob);
	const a = document.createElement('a');
	a.href = url;
	a.download = 'booking-' + event.id + '.ics';
	document.body.appendChild(a);
	a.click();
	document.body.removeChild(a);
	URL.revokeObjectURL(url);
}

export function toIcsUtc(dateStr, timeStr, durationMin) {
	const [y, m, d] = dateStr.split('-').map(Number);
	const [hh, mm] = timeStr.split(':').map(Number);
	const start = new Date(Date.UTC(y, m - 1, d, hh, mm || 0, 0));
	const end = new Date(start.getTime() + (durationMin || 60) * 60000);
	const fmt = (dt) =>
		dt.toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';
	return { start: fmt(start), end: fmt(end) };
}
