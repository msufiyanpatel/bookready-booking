import { initWizard } from './wizard.js';
import { initServiceSelector } from './widgets/service-selector.js';
import { initStaffSelector } from './widgets/staff-selector.js';

function boot() {
	const cfg = window.BookReadyPublic;

	if (!cfg) {
		return;
	}

	const bookingRoot = document.getElementById('bookready-booking-root');
	const serviceRoot = document.getElementById('bookready-service-selector');
	const staffRoot = document.getElementById('bookready-staff-selector');

	if (bookingRoot) {
		initWizard(bookingRoot, cfg);
	}

	if (serviceRoot) {
		initServiceSelector(serviceRoot, cfg);
	}

	if (staffRoot) {
		initStaffSelector(staffRoot, cfg);
	}
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', boot);
} else {
	boot();
}
