/**
 * Email notification templates (vanilla JS).
 */
(function (global) {
	'use strict';

	var API = global.BookReadyAPI;
	var UI = global.BookReadyUI;

	if (!API || !UI) {
		return;
	}

	function eventFormHtml(tpl) {
		var reminderField = '';
		if (tpl.event === 'appointment_reminder') {
			reminderField =
				'<div class="br-field"><label>Send hours before appointment</label>' +
				'<input type="number" name="reminder_hours" min="1" max="168" value="' +
				UI.escapeHtml(tpl.reminder_hours != null ? tpl.reminder_hours : 24) +
				'" /></div>';
		}

		return (
			'<form class="br-notification-form br-form" data-event="' +
			UI.escapeHtml(tpl.event) +
			'">' +
			'<div class="br-field"><label>Recipients</label>' +
			'<span class="br-readonly-label">' +
			UI.escapeHtml(tpl.recipients || '') +
			'</span></div>' +
			'<div class="br-field"><label>Subject line</label>' +
			'<input type="text" name="subject" value="' +
			UI.escapeHtml(tpl.subject || '') +
			'" required /></div>' +
			reminderField +
			'<div class="br-field"><label>Email body (HTML)</label>' +
			'<textarea name="body_html" rows="10" class="br-textarea-code">' +
			UI.escapeHtml(tpl.body_html || '') +
			'</textarea></div>' +
			'<button type="submit" class="br-btn">Save template</button>' +
			'</form>'
		);
	}

	function variablesPanelHtml(variables) {
		var rows = (variables || [])
			.map(function (v) {
				return (
					'<tr><td><code>' +
					UI.escapeHtml(v.variable) +
					'</code></td><td>' +
					UI.escapeHtml(v.description) +
					'</td></tr>'
				);
			})
			.join('');

		return (
			'<div class="br-card br-card--section br-variables-panel">' +
			'<h2 class="br-card__title">Variables reference</h2>' +
			'<p class="br-muted">Use these placeholders in the subject or body. They are replaced when the email is sent.</p>' +
			'<table class="br-table br-table--compact"><thead><tr><th>Variable</th><th>Description</th></tr></thead><tbody>' +
			rows +
			'</tbody></table></div>'
		);
	}

	function accordionHtml(events, templates) {
		var byEvent = {};
		(templates || []).forEach(function (t) {
			byEvent[t.event] = t;
		});

		return (events || [])
			.map(function (ev, i) {
				var tpl = byEvent[ev.id] || {
					event: ev.id,
					subject: '',
					body_html: '',
					recipients: '',
					reminder_hours: 24,
				};
				if (!tpl.recipients) {
					var labels = {
						customer: 'Customer',
						admin: 'Admin',
						both: 'Customer & Admin',
					};
					tpl.recipients = labels[ev.recipients] || ev.recipients;
				}
				var open = i === 0 ? ' is-open' : '';
				return (
					'<div class="br-accordion-item' +
					open +
					'" data-event="' +
					UI.escapeHtml(ev.id) +
					'">' +
					'<button type="button" class="br-accordion__trigger" aria-expanded="' +
					(i === 0 ? 'true' : 'false') +
					'">' +
					'<span>' +
					UI.escapeHtml(ev.label) +
					'</span>' +
					'<span class="br-accordion__chevron" aria-hidden="true">▾</span>' +
					'</button>' +
					'<div class="br-accordion__panel">' +
					eventFormHtml(tpl) +
					'</div></div>'
				);
			})
			.join('');
	}

	function bindAccordion(mainEl) {
		mainEl.querySelectorAll('.br-accordion__trigger').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var item = btn.closest('.br-accordion-item');
				var isOpen = item.classList.contains('is-open');
				mainEl.querySelectorAll('.br-accordion-item').forEach(function (el) {
					el.classList.remove('is-open');
					el.querySelector('.br-accordion__trigger').setAttribute('aria-expanded', 'false');
				});
				if (!isOpen) {
					item.classList.add('is-open');
					btn.setAttribute('aria-expanded', 'true');
				}
			});
		});
	}

	function bindForms(mainEl) {
		mainEl.querySelectorAll('.br-notification-form').forEach(function (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var event = form.getAttribute('data-event');
				var payload = {
					subject: form.querySelector('[name="subject"]').value.trim(),
					body_html: form.querySelector('[name="body_html"]').value,
				};
				var hoursEl = form.querySelector('[name="reminder_hours"]');
				if (hoursEl) {
					payload.reminder_hours = parseInt(hoursEl.value, 10) || 24;
				}
				if (!payload.subject) {
					UI.error('Subject line is required.');
					return;
				}
				var btn = form.querySelector('button[type="submit"]');
				btn.disabled = true;
				API.put('/settings/notification/' + event, payload)
					.then(function () {
						UI.success('Template saved.');
					})
					.catch(function (err) {
						UI.error(err.message);
					})
					.finally(function () {
						btn.disabled = false;
					});
			});
		});
	}

	function render(mainEl) {
		mainEl.innerHTML =
			'<h1 class="br-page-title">Notifications</h1><p class="br-loading">Loading…</p>';

		API.get('/settings/notifications')
			.then(function (data) {
				mainEl.innerHTML =
					'<h1 class="br-page-title">Notifications</h1>' +
					'<div class="br-notifications-layout">' +
					'<div class="br-notifications-main">' +
					'<div class="br-accordion">' +
					accordionHtml(data.events, data.templates) +
					'</div></div>' +
					variablesPanelHtml(data.variables) +
					'</div>';

				bindAccordion(mainEl);
				bindForms(mainEl);
			})
			.catch(function (err) {
				mainEl.innerHTML =
					'<h1 class="br-page-title">Notifications</h1><p class="br-error">' +
					UI.escapeHtml(err.message) +
					'</p>';
			});
	}

	global.BookReadyNotifications = { render: render };
})(window);
