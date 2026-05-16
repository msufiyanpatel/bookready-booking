import { createApi } from '../lib/api.js';
import { escapeHtml, formatMoney, buildBookingUrl } from '../lib/utils.js';

export function initServiceSelector(root, cfg) {
	const api = createApi(cfg);
	const category = (root.getAttribute('data-category') || '').trim();
	const bookingUrl = (cfg.bookingPageUrl || '').trim();
	const hasBookingUrl = bookingUrl.length > 0;

	if (!hasBookingUrl) {
		console.warn(
			'[BookReady] bookingPageUrl is not set. Add a [bookready_booking] page or configure BookReadyPublic.bookingPageUrl.'
		);
	}

	root.innerHTML =
		'<p class="bookready-loading">Loading services…</p>';

	const query = category ? { category } : undefined;

	api
		.get('/services', query)
		.then((services) => {
			const list = services || [];

			if (!list.length) {
				root.innerHTML =
					'<p class="bookready-empty">No services found' +
					(category ? ' in this category.' : '.') +
					'</p>';
				return;
			}

			const cards = list
				.map((service) => {
					const img = service.service_image
						? '<img class="bookready-service-card__image" src="' +
							escapeHtml(service.service_image) +
							'" alt="" loading="lazy" />'
						: '<div class="bookready-service-card__image bookready-service-card__image--placeholder" aria-hidden="true"></div>';

					const categoryTag = service.category
						? '<span class="bookready-tag">' +
							escapeHtml(service.category) +
							'</span>'
						: '';

					const bookParams = hasBookingUrl
						? ' data-service-id="' + escapeHtml(String(service.id)) + '"'
						: '';
					const bookDisabled = hasBookingUrl ? '' : ' disabled';

					return (
						'<article class="bookready-service-card">' +
						img +
						'<div class="bookready-service-card__body">' +
						'<div class="bookready-service-card__tags">' +
						categoryTag +
						'<span class="bookready-badge">' +
						escapeHtml(String(service.duration)) +
						' min</span></div>' +
						'<h3 class="bookready-service-card__title">' +
						escapeHtml(service.name) +
						'</h3>' +
						'<p class="bookready-service-card__price">From ' +
						escapeHtml(formatMoney(service.base_price, cfg.currency)) +
						'</p>' +
						'<button type="button" class="bookready-btn bookready-btn--primary bookready-service-card__book"' +
						bookParams +
						bookDisabled +
						'>Book Now</button>' +
						'</div></article>'
					);
				})
				.join('');

			root.innerHTML =
				'<div class="bookready-service-grid">' + cards + '</div>';

			root.querySelectorAll('.bookready-service-card__book').forEach((btn) => {
				btn.addEventListener('click', () => {
					if (!hasBookingUrl) {
						return;
					}
					const id = btn.getAttribute('data-service-id');
					window.location.href = buildBookingUrl(bookingUrl, {
						service_id: id,
						bookready_service: id,
					});
				});
			});
		})
		.catch((err) => {
			root.innerHTML =
				'<p class="bookready-error">' + escapeHtml(err.message) + '</p>';
		});
}
