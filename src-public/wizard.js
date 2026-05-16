import { createApi } from './lib/api.js';
import {
	escapeHtml,
	formatMoney,
	parseQueryServiceId,
	parseQueryStaffId,
	getServicePrice,
	formatDateLabel,
	formatTimeLabel,
	downloadIcs,
	toIcsUtc,
} from './lib/utils.js';
import { createCalendar } from './lib/calendar.js';
import { mountCardElement, unmountCard, confirmPayment } from './lib/stripe.js';
import { renderStepIndicator } from './components/step-indicator.js';

const STEP_LABELS = [
	'Choose a service',
	'Choose staff',
	'Pick date & time',
	'Your details',
	'Coupon code',
	'Payment',
	'Booking confirmed',
];

export function initWizard(root, cfg) {
	const api = createApi(cfg);
	let config = {
		payment_modes: cfg.paymentModes || ['online', 'offline'],
		deposit_pct: 50,
		currency: cfg.currency || 'USD',
		business_name: '',
		offline_instructions:
			'Please pay when you arrive for your appointment.',
		min_advance_booking_hours: 1,
		max_advance_booking_days: 90,
		stripe_publishable_key: cfg.stripePublicKey || '',
	};

	const state = {
		step: 1,
		loading: false,
		error: '',
		services: [],
		staffList: [],
		slots: [],
		slotsLoading: false,
		service: null,
		staff: null,
		skippedStaffStep: false,
		date: '',
		time: '',
		customer: { name: '', email: '', phone: '', notes: '' },
		coupon: null,
		couponCode: '',
		couponError: '',
		paymentMode: '',
		booking: null,
	};

	let calendarWidget = null;
	let cardMounted = false;

	function currency() {
		return config.currency || cfg.currency || 'USD';
	}

	function subtotal() {
		return getServicePrice(state.service, state.staff);
	}

	function discountAmount() {
		if (!state.coupon || !state.coupon.valid) {
			return 0;
		}
		return Number(state.coupon.discount_amount) || 0;
	}

	function totalAfterCoupon() {
		const base = subtotal();
		if (state.coupon && state.coupon.valid) {
			return Number(state.coupon.final_amount) ?? base - discountAmount();
		}
		return base;
	}

	function chargeAmount(mode) {
		const total = totalAfterCoupon();
		if (mode === 'deposit') {
			const pct =
				state.service && state.service.deposit_pct != null
					? Number(state.service.deposit_pct)
					: Number(config.deposit_pct) || 50;
			return Math.round(total * (pct / 100) * 100) / 100;
		}
		return total;
	}

	function setError(msg) {
		state.error = msg || '';
	}

	function setLoading(on) {
		state.loading = !!on;
	}

	function goToStep(step) {
		state.step = Math.max(1, Math.min(7, step));
		state.error = '';
		if (state.step !== 6) {
			unmountCard();
			cardMounted = false;
		}
		render();
	}

	function goBack() {
		if (state.step <= 1) {
			return;
		}
		if (state.step === 3 && state.skippedStaffStep) {
			goToStep(1);
			return;
		}
		goToStep(state.step - 1);
	}

	function isDateDisabled(dateStr) {
		const [y, m, d] = dateStr.split('-').map(Number);
		const day = new Date(y, m - 1, d);
		const today = new Date();
		today.setHours(0, 0, 0, 0);

		const minHours = Number(config.min_advance_booking_hours) || 0;
		const minDate = new Date();
		minDate.setHours(minDate.getHours() + minHours, 0, 0, 0);
		if (day < new Date(minDate.getFullYear(), minDate.getMonth(), minDate.getDate())) {
			return true;
		}

		const maxDays = Number(config.max_advance_booking_days) || 90;
		const maxDate = new Date(today);
		maxDate.setDate(maxDate.getDate() + maxDays);
		if (day > maxDate) {
			return true;
		}

		return false;
	}

	async function loadConfig() {
		try {
			const data = await api.get('/public/config');
			config = { ...config, ...data };
			if (data.stripe_publishable_key) {
				cfg.stripePublicKey = data.stripe_publishable_key;
			}
			if (data.currency) {
				cfg.currency = data.currency;
			}
		} catch (e) {
			/* use localized defaults */
		}
	}

	async function loadServices() {
		setLoading(true);
		setError('');
		try {
			state.services = (await api.get('/services')) || [];
			const pre =
				parseInt(root.getAttribute('data-service-id'), 10) ||
				cfg.preselectedService ||
				parseQueryServiceId();
			if (pre) {
				const found = state.services.find((s) => s.id === pre);
				if (found) {
					selectService(found, true);
					return;
				}
			}
		} catch (err) {
			setError(err.message);
		} finally {
			setLoading(false);
			render();
		}
	}

	function selectService(service, autoAdvance) {
		state.service = service;
		state.staff = null;
		state.staffList = [];
		state.date = '';
		state.time = '';
		state.coupon = null;
		state.couponCode = '';
		loadStaff(!!autoAdvance);
	}

	async function loadStaff(autoAdvance) {
		if (!state.service) {
			return;
		}
		setLoading(true);
		setError('');
		try {
			state.staffList =
				(await api.get('/services/' + state.service.id + '/staff')) || [];

			const preStaffId = parseQueryStaffId();
			if (preStaffId) {
				const preStaff = state.staffList.find((s) => s.id === preStaffId);
				if (preStaff) {
					state.staff = preStaff;
					state.skippedStaffStep = true;
					goToStep(3);
					return;
				}
			}

			if (state.staffList.length === 1) {
				state.staff = state.staffList[0];
				state.skippedStaffStep = true;
				goToStep(3);
			} else if (!state.staffList.length) {
				setError('No staff available for this service.');
				state.skippedStaffStep = false;
				goToStep(2);
			} else {
				state.skippedStaffStep = false;
				if (autoAdvance) {
					goToStep(2);
				} else {
					goToStep(2);
				}
			}
		} catch (err) {
			setError(err.message);
		} finally {
			setLoading(false);
			render();
		}
	}

	function selectStaff(member) {
		state.staff = member;
		state.date = '';
		state.time = '';
		goToStep(3);
	}

	async function loadSlots() {
		if (!state.service || !state.staff || !state.date) {
			return;
		}
		state.slotsLoading = true;
		state.slots = [];
		renderSlotsOnly();
		try {
			const data = await api.get('/availability', {
				service_id: state.service.id,
				staff_id: state.staff.id,
				date: state.date,
			});
			state.slots = data.slots || [];
		} catch (err) {
			setError(err.message);
		} finally {
			state.slotsLoading = false;
			render();
		}
	}

	function renderSlotsOnly() {
		const el = root.querySelector('[data-slots]');
		if (el) {
			el.innerHTML = renderSlotsHtml();
		}
	}

	function renderSlotsHtml() {
		if (state.slotsLoading) {
			return '<p class="br-muted">Loading times…</p>';
		}
		if (!state.date) {
			return '<p class="br-muted">Select a date to see available times.</p>';
		}
		if (!state.slots.length) {
			return '<p class="br-muted">No slots available for this date.</p>';
		}
		return (
			'<div class="br-slot-grid">' +
			state.slots
				.map((slot) => {
					const avail = slot.available;
					const sel = state.time === slot.time;
					return (
						'<button type="button" class="br-slot' +
						(avail ? '' : ' is-unavailable') +
						(sel ? ' is-selected' : '') +
						'" data-time="' +
						escapeHtml(slot.time) +
						'"' +
						(avail ? '' : ' disabled') +
						'>' +
						escapeHtml(formatTimeLabel(slot.time)) +
						'</button>'
					);
				})
				.join('') +
			'</div>'
		);
	}

	async function applyCoupon() {
		const code = state.couponCode.trim();
		if (!code) {
			state.couponError = 'Enter a coupon code.';
			render();
			return;
		}
		setLoading(true);
		state.couponError = '';
		try {
			const result = await api.post('/coupons/validate', {
				code,
				service_id: state.service.id,
				amount: subtotal(),
			});
			if (!result.valid) {
				state.coupon = null;
				state.couponError = result.message || 'Invalid coupon code.';
			} else {
				state.coupon = result;
				state.couponCode = code;
			}
		} catch (err) {
			state.couponError = err.message;
		} finally {
			setLoading(false);
			render();
		}
	}

	function removeCoupon() {
		state.coupon = null;
		state.couponCode = '';
		state.couponError = '';
		render();
	}

	function defaultPaymentMode() {
		const modes = config.payment_modes || [];
		return modes[0] || 'offline';
	}

	async function submitBooking() {
		setLoading(true);
		setError('');
		const mode = state.paymentMode || defaultPaymentMode();
		const payload = {
			service_id: state.service.id,
			staff_id: state.staff.id,
			booking_date: state.date,
			booking_time: state.time,
			customer_name: state.customer.name.trim(),
			customer_email: state.customer.email.trim(),
			customer_phone: state.customer.phone.trim(),
			notes: state.customer.notes.trim(),
			payment_mode: mode,
			website: root.querySelector('[name="website"]')
				? root.querySelector('[name="website"]').value
				: '',
		};
		if (state.coupon && state.coupon.valid) {
			payload.coupon_code = state.couponCode;
		}

		try {
			const booking = await api.post('/bookings', payload);
			state.booking = booking;

			if (
				booking.client_secret &&
				(mode === 'online' || mode === 'deposit')
			) {
				const key =
					config.stripe_publishable_key || cfg.stripePublicKey;
				await confirmPayment(key, booking.client_secret);
			}

			goToStep(7);
		} catch (err) {
			setError(err.message);
		} finally {
			setLoading(false);
			render();
		}
	}

	function toolbarHtml() {
		if (state.step >= 7) {
			return '';
		}
		const back =
			state.step > 1
				? '<button type="button" class="br-btn br-btn--ghost" data-action="back">Back</button>'
				: '';
		return '<div class="br-wizard-toolbar">' + back + '</div>';
	}

	function renderServiceCards() {
		if (!state.services.length) {
			return '<p class="br-muted">No services are available right now.</p>';
		}
		return (
			'<div class="br-card-grid">' +
			state.services
				.map((s) => {
					const img = s.service_image
						? '<img class="br-card__img" src="' +
							escapeHtml(s.service_image) +
							'" alt="" loading="lazy" />'
						: '<div class="br-card__img br-card__img--placeholder"></div>';
					return (
						'<button type="button" class="br-select-card" data-service-id="' +
						s.id +
						'">' +
						img +
						'<div class="br-select-card__body">' +
						'<h3 class="br-select-card__title">' +
						escapeHtml(s.name) +
						'</h3>' +
						(s.description
							? '<p class="br-select-card__desc">' +
								escapeHtml(s.description) +
								'</p>'
							: '') +
						'<p class="br-select-card__meta">' +
						escapeHtml(String(s.duration)) +
						' min · from ' +
						escapeHtml(formatMoney(s.base_price, currency())) +
						'</p></div></button>'
					);
				})
				.join('') +
			'</div>'
		);
	}

	function renderStaffCards() {
		if (!state.staffList.length) {
			return '<p class="br-muted">No staff members for this service.</p>';
		}
		const base = Number(state.service.base_price) || 0;
		return (
			'<div class="br-card-grid">' +
			state.staffList
				.map((s) => {
					let priceLabel = '';
					const price = getServicePrice(state.service, s);
					if (price !== base) {
						priceLabel =
							'<p class="br-select-card__meta">' +
							escapeHtml(formatMoney(price, currency())) +
							'</p>';
					}
					const img = s.photo
						? '<img class="br-card__img br-card__img--round" src="' +
							escapeHtml(s.photo) +
							'" alt="" loading="lazy" />'
						: '<div class="br-card__img br-card__img--round br-card__img--placeholder"></div>';
					return (
						'<button type="button" class="br-select-card" data-staff-id="' +
						s.id +
						'">' +
						img +
						'<div class="br-select-card__body">' +
						'<h3 class="br-select-card__title">' +
						escapeHtml(s.full_name) +
						'</h3>' +
						(s.role_title
							? '<p class="br-select-card__desc">' +
								escapeHtml(s.role_title) +
								'</p>'
							: '') +
						priceLabel +
						'</div></button>'
					);
				})
				.join('') +
			'</div>'
		);
	}

	function renderStepBody() {
		switch (state.step) {
			case 1:
				return renderServiceCards();
			case 2:
				return renderStaffCards();
			case 3:
				return (
					'<div class="br-datetime">' +
					'<div class="br-datetime__cal" data-calendar></div>' +
					'<div class="br-datetime__slots"><h3 class="br-subheading">Available times</h3><div data-slots>' +
					renderSlotsHtml() +
					'</div>' +
					(state.date && state.time
						? '<button type="button" class="br-btn br-btn--block" data-action="datetime-continue">Continue</button>'
						: '') +
					'</div></div>'
				);
			case 4:
				return (
					'<form class="br-form" data-form="customer" novalidate>' +
					'<input type="text" name="website" class="br-honeypot" tabindex="-1" autocomplete="off" />' +
					'<label class="br-field"><span>Full name *</span><input type="text" name="name" required value="' +
					escapeHtml(state.customer.name) +
					'" /></label>' +
					'<label class="br-field"><span>Email *</span><input type="email" name="email" required value="' +
					escapeHtml(state.customer.email) +
					'" /></label>' +
					'<label class="br-field"><span>Phone</span><input type="tel" name="phone" value="' +
					escapeHtml(state.customer.phone) +
					'" /></label>' +
					'<label class="br-field"><span>Notes</span><textarea name="notes" rows="3">' +
					escapeHtml(state.customer.notes) +
					'</textarea></label>' +
					'<button type="submit" class="br-btn br-btn--block">Continue</button>' +
					'</form>'
				);
			case 5:
				return (
					'<div class="br-coupon">' +
					(state.coupon && state.coupon.valid
						? '<div class="br-coupon-applied">' +
							'<p>Coupon <strong>' +
							escapeHtml(state.couponCode) +
							'</strong> applied. You save ' +
							escapeHtml(formatMoney(discountAmount(), currency())) +
							'.</p>' +
							'<p class="br-coupon-total">New total: <strong>' +
							escapeHtml(formatMoney(totalAfterCoupon(), currency())) +
							'</strong></p>' +
							'<button type="button" class="br-btn br-btn--ghost" data-action="remove-coupon">Remove coupon</button>' +
							'<button type="button" class="br-btn br-btn--block" data-action="coupon-continue">Continue to payment</button>' +
							'</div>'
						: '<form class="br-form" data-form="coupon">' +
							'<label class="br-field"><span>Coupon code</span><input type="text" name="code" value="' +
							escapeHtml(state.couponCode) +
							'" /></label>' +
							(state.couponError
								? '<p class="br-error">' + escapeHtml(state.couponError) + '</p>'
								: '') +
							'<button type="submit" class="br-btn">Apply</button>' +
							'</form>' +
							'<button type="button" class="br-link-btn" data-action="skip-coupon">Continue without coupon</button>') +
					'</div>'
				);
			case 6: {
				const modes = config.payment_modes || ['offline'];
				const mode = state.paymentMode || defaultPaymentMode();
				const needsStripe =
					(mode === 'online' || mode === 'deposit') &&
					(config.stripe_publishable_key || cfg.stripePublicKey);
				const modeLabels = {
					online: 'Pay in full online',
					deposit: 'Pay deposit online (' + (config.deposit_pct || 50) + '%)',
					offline: 'Pay later / at appointment',
				};
				return (
					'<div class="br-payment">' +
					renderSummary() +
					'<fieldset class="br-field"><legend>Payment method</legend>' +
					modes
						.map((m) => {
							return (
								'<label class="br-radio-row">' +
								'<input type="radio" name="payment_mode" value="' +
								escapeHtml(m) +
								'"' +
								(mode === m ? ' checked' : '') +
								' /> ' +
								escapeHtml(modeLabels[m] || m) +
								(m === 'deposit' || m === 'online'
									? ' — ' +
										escapeHtml(formatMoney(chargeAmount(m), currency()))
									: '') +
								'</label>'
							);
						})
						.join('') +
					'</fieldset>' +
					(needsStripe
						? '<div class="br-stripe-wrap"><label>Card details</label><div id="br-stripe-card"></div></div>'
						: '') +
					'<button type="button" class="br-btn br-btn--block" data-action="pay"' +
					(state.loading ? ' disabled' : '') +
					'>' +
					(state.loading ? 'Processing…' : 'Complete booking') +
					'</button></div>'
				);
			}
			case 7: {
				const b = state.booking || {};
				const paid = Number(b.amount_paid) || Number(b.charge_amount) || 0;
				const offline = (b.payment_mode || state.paymentMode) === 'offline';
				return (
					'<div class="br-confirmation">' +
					'<div class="br-confirmation__icon" aria-hidden="true">✓</div>' +
					'<h2>Thank you, ' +
					escapeHtml(state.customer.name) +
					'!</h2>' +
					'<p class="br-muted">Your booking is confirmed.</p>' +
					'<dl class="br-summary-dl">' +
					'<dt>Booking ID</dt><dd>#' +
					escapeHtml(String(b.id || '—')) +
					'</dd>' +
					'<dt>Service</dt><dd>' +
					escapeHtml(state.service.name) +
					'</dd>' +
					'<dt>Staff</dt><dd>' +
					escapeHtml(state.staff.full_name) +
					'</dd>' +
					'<dt>Date</dt><dd>' +
					escapeHtml(formatDateLabel(state.date)) +
					'</dd>' +
					'<dt>Time</dt><dd>' +
					escapeHtml(formatTimeLabel(state.time)) +
					'</dd>' +
					'<dt>Amount paid</dt><dd>' +
					escapeHtml(formatMoney(paid, currency())) +
					'</dd>' +
					'</dl>' +
					(offline
						? '<div class="br-offline-note"><strong>Payment instructions</strong><p>' +
							escapeHtml(config.offline_instructions) +
							'</p></div>'
						: '') +
					'<button type="button" class="br-btn" data-action="add-calendar">Add to calendar</button>' +
					'</div>'
				);
			}
			default:
				return '';
		}
	}

	function renderSummary() {
		return (
			'<div class="br-order-summary">' +
			'<h3 class="br-subheading">Order summary</h3>' +
			'<ul class="br-summary-list">' +
			'<li><span>Service</span><span>' +
			escapeHtml(state.service.name) +
			'</span></li>' +
			'<li><span>Staff</span><span>' +
			escapeHtml(state.staff.full_name) +
			'</span></li>' +
			'<li><span>When</span><span>' +
			escapeHtml(formatDateLabel(state.date)) +
			' · ' +
			escapeHtml(formatTimeLabel(state.time)) +
			'</span></li>' +
			'<li><span>Subtotal</span><span>' +
			escapeHtml(formatMoney(subtotal(), currency())) +
			'</span></li>' +
			(discountAmount() > 0
				? '<li class="br-summary-discount"><span>Discount</span><span>-' +
					escapeHtml(formatMoney(discountAmount(), currency())) +
					'</span></li>'
				: '') +
			'<li class="br-summary-total"><span>Total</span><span>' +
			escapeHtml(formatMoney(totalAfterCoupon(), currency())) +
			'</span></li>' +
			'</ul></div>'
		);
	}

	function render() {
		const loadingBlock = state.loading
			? '<div class="br-wizard-loading" aria-live="polite"><span class="br-spinner"></span> Loading…</div>'
			: '';
		const errorBlock = state.error
			? '<div class="br-error-banner" role="alert">' + escapeHtml(state.error) + '</div>'
			: '';

		root.innerHTML =
			'<div class="br-wizard">' +
			renderStepIndicator(state.step) +
			'<div class="br-wizard-panel">' +
			'<h2 class="br-wizard-title">' +
			escapeHtml(STEP_LABELS[state.step - 1] || '') +
			'</h2>' +
			errorBlock +
			loadingBlock +
			'<div class="br-wizard-body" data-body>' +
			(state.loading && state.step === 1 ? '' : renderStepBody()) +
			'</div>' +
			toolbarHtml() +
			'</div></div>';

		bindEvents();
	}

	function bindEvents() {
		root.querySelector('[data-action="back"]')?.addEventListener('click', goBack);

		root.querySelectorAll('[data-service-id]').forEach((btn) => {
			btn.addEventListener('click', () => {
				const id = parseInt(btn.getAttribute('data-service-id'), 10);
				const s = state.services.find((x) => x.id === id);
				if (s) {
					selectService(s, false);
				}
			});
		});

		root.querySelectorAll('[data-staff-id]').forEach((btn) => {
			btn.addEventListener('click', () => {
				const id = parseInt(btn.getAttribute('data-staff-id'), 10);
				const s = state.staffList.find((x) => x.id === id);
				if (s) {
					selectStaff(s);
				}
			});
		});

		const calEl = root.querySelector('[data-calendar]');
		if (calEl && state.step === 3) {
			calendarWidget = createCalendar(calEl, {
				selectedDate: state.date,
				isDateDisabled,
				onSelect: (dateStr) => {
					state.date = dateStr;
					state.time = '';
					loadSlots();
				},
			});
		}

		root.querySelectorAll('.br-slot[data-time]').forEach((btn) => {
			btn.addEventListener('click', () => {
				state.time = btn.getAttribute('data-time');
				render();
			});
		});

		root.querySelector('[data-action="datetime-continue"]')?.addEventListener('click', () => {
			if (state.date && state.time) {
				goToStep(4);
			}
		});

		const custForm = root.querySelector('[data-form="customer"]');
		if (custForm) {
			custForm.addEventListener('submit', (e) => {
				e.preventDefault();
				if (!custForm.reportValidity()) {
					return;
				}
				const hp = custForm.querySelector('[name="website"]');
				if (hp && hp.value) {
					setError('Unable to submit. Please try again.');
					render();
					return;
				}
				state.customer.name = custForm.querySelector('[name="name"]').value;
				state.customer.email = custForm.querySelector('[name="email"]').value;
				state.customer.phone = custForm.querySelector('[name="phone"]').value;
				state.customer.notes = custForm.querySelector('[name="notes"]').value;
				goToStep(5);
			});
		}

		const couponForm = root.querySelector('[data-form="coupon"]');
		if (couponForm) {
			couponForm.addEventListener('submit', (e) => {
				e.preventDefault();
				state.couponCode = couponForm.querySelector('[name="code"]').value;
				applyCoupon();
			});
		}

		root.querySelector('[data-action="skip-coupon"]')?.addEventListener('click', () => {
			state.coupon = null;
			goToStep(6);
		});
		root.querySelector('[data-action="coupon-continue"]')?.addEventListener('click', () =>
			goToStep(6)
		);
		root.querySelector('[data-action="remove-coupon"]')?.addEventListener('click', removeCoupon);

		root.querySelectorAll('[name="payment_mode"]').forEach((radio) => {
			radio.addEventListener('change', () => {
				state.paymentMode = radio.value;
				cardMounted = false;
				unmountCard();
				render();
			});
		});

		if (state.step === 6 && !cardMounted) {
			const mode = state.paymentMode || defaultPaymentMode();
			if (mode === 'online' || mode === 'deposit') {
				const key = config.stripe_publishable_key || cfg.stripePublicKey;
				const cardEl = root.querySelector('#br-stripe-card');
				if (key && cardEl) {
					mountCardElement(key, cardEl).then(() => {
						cardMounted = true;
					});
				}
			}
		}

		root.querySelector('[data-action="pay"]')?.addEventListener('click', () => {
			const mode =
				root.querySelector('[name="payment_mode"]:checked')?.value ||
				defaultPaymentMode();
			state.paymentMode = mode;
			submitBooking();
		});

		root.querySelector('[data-action="add-calendar"]')?.addEventListener('click', () => {
			const b = state.booking;
			if (!b || !state.service) {
				return;
			}
			const ics = toIcsUtc(
				state.date,
				state.time,
				state.service.duration || 60
			);
			downloadIcs({
				id: b.id,
				title: state.service.name + ' — ' + config.business_name,
				description:
					'Booking #' +
					b.id +
					' with ' +
					state.staff.full_name,
				location: config.business_name || '',
				start: ics.start,
				end: ics.end,
			});
		});
	}

	async function start() {
		root.innerHTML =
			'<div class="br-wizard"><p class="br-muted">Loading booking…</p></div>';
		await loadConfig();
		state.paymentMode = defaultPaymentMode();
		await loadServices();
	}

	start();
}
