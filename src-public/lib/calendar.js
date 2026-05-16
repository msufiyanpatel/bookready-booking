import { escapeHtml } from './utils.js';

/**
 * Simple month calendar; calls onSelect(dateStr) with YYYY-MM-DD.
 */
export function createCalendar(container, options) {
	const { onSelect, isDateDisabled, selectedDate } = options;
	let viewYear;
	let viewMonth;

	function pad(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function toDateStr(y, m, d) {
		return y + '-' + pad(m + 1) + '-' + pad(d);
	}

	function render() {
		const first = new Date(viewYear, viewMonth, 1);
		const startDay = first.getDay();
		const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
		const monthLabel = first.toLocaleDateString(undefined, {
			month: 'long',
			year: 'numeric',
		});

		let cells = '';
		for (let i = 0; i < startDay; i++) {
			cells += '<button type="button" class="br-cal-day br-cal-day--empty" disabled></button>';
		}
		for (let day = 1; day <= daysInMonth; day++) {
			const dateStr = toDateStr(viewYear, viewMonth, day);
			const disabled = isDateDisabled ? isDateDisabled(dateStr) : false;
			const selected = selectedDate === dateStr;
			cells +=
				'<button type="button" class="br-cal-day' +
				(selected ? ' is-selected' : '') +
				(disabled ? ' is-disabled' : '') +
				'" data-date="' +
				escapeHtml(dateStr) +
				'"' +
				(disabled ? ' disabled' : '') +
				'>' +
				day +
				'</button>';
		}

		container.innerHTML =
			'<div class="br-cal">' +
			'<div class="br-cal__header">' +
			'<button type="button" class="br-cal__nav" data-nav="prev" aria-label="Previous month">&lsaquo;</button>' +
			'<span class="br-cal__title">' +
			escapeHtml(monthLabel) +
			'</span>' +
			'<button type="button" class="br-cal__nav" data-nav="next" aria-label="Next month">&rsaquo;</button>' +
			'</div>' +
			'<div class="br-cal__weekdays">' +
			['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']
				.map((d) => '<span>' + d + '</span>')
				.join('') +
			'</div>' +
			'<div class="br-cal__grid">' +
			cells +
			'</div></div>';

		container.querySelectorAll('[data-nav]').forEach((btn) => {
			btn.addEventListener('click', () => {
				if (btn.getAttribute('data-nav') === 'prev') {
					viewMonth -= 1;
					if (viewMonth < 0) {
						viewMonth = 11;
						viewYear -= 1;
					}
				} else {
					viewMonth += 1;
					if (viewMonth > 11) {
						viewMonth = 0;
						viewYear += 1;
					}
				}
				render();
			});
		});

		container.querySelectorAll('.br-cal-day[data-date]').forEach((btn) => {
			btn.addEventListener('click', () => {
				if (btn.disabled) {
					return;
				}
				onSelect(btn.getAttribute('data-date'));
			});
		});
	}

	const now = new Date();
	viewYear = now.getFullYear();
	viewMonth = now.getMonth();
	render();

	return {
		setSelected(dateStr) {
			options.selectedDate = dateStr;
			render();
		},
		refresh() {
			render();
		},
	};
}
