import { escapeHtml } from '../lib/utils.js';

const STEPS = [
	{ id: 1, label: 'Service' },
	{ id: 2, label: 'Staff' },
	{ id: 3, label: 'Date & time' },
	{ id: 4, label: 'Details' },
	{ id: 5, label: 'Coupon' },
	{ id: 6, label: 'Payment' },
	{ id: 7, label: 'Done' },
];

export function renderStepIndicator(currentStep) {
	return (
		'<nav class="br-wizard-steps" aria-label="Booking progress">' +
		STEPS.map((s) => {
			const done = s.id < currentStep;
			const active = s.id === currentStep;
			return (
				'<div class="br-wizard-step' +
				(done ? ' is-done' : '') +
				(active ? ' is-active' : '') +
				'" data-step="' +
				s.id +
				'">' +
				'<span class="br-wizard-step__num">' +
				(done ? '✓' : String(s.id)) +
				'</span>' +
				'<span class="br-wizard-step__label">' +
				escapeHtml(s.label) +
				'</span></div>'
			);
		}).join('') +
		'</nav>'
	);
}

export { STEPS };
