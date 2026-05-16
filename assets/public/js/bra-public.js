(function () {
	var root = document.getElementById('bra-booking-root');
	if (!root || typeof braPublic === 'undefined') return;

	root.innerHTML =
		'<p>Booking widget for site ' +
		String(braPublic.blogId) +
		'. Connect your booking API here.</p>';
})();
