/* Foodmarket countdown timer.
 * Looks for [data-fm-expiry="YYYY-MM-DD"] containers and live-updates the
 * inner [data-fm-unit] cells once a second. Treats expiry as end-of-day local time.
 */
(function () {
	'use strict';

	function parseExpiry(value) {
		// "YYYY-MM-DD" → Date at 23:59:59 local time on that day.
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
		if (!m) return null;
		return new Date(+m[1], +m[2] - 1, +m[3], 23, 59, 59, 999);
	}

	function pad(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function tick(node, target) {
		var diff = target.getTime() - Date.now();
		if (diff <= 0) {
			node.classList.add('is-expired');
			var units = node.querySelectorAll('[data-fm-unit]');
			for (var i = 0; i < units.length; i++) units[i].textContent = '00';
			return false;
		}
		var totalSec = Math.floor(diff / 1000);
		var days     = Math.floor(totalSec / 86400);
		var hours    = Math.floor((totalSec % 86400) / 3600);
		var minutes  = Math.floor((totalSec % 3600) / 60);
		var seconds  = totalSec % 60;

		setUnit(node, 'days',    days);
		setUnit(node, 'hours',   pad(hours));
		setUnit(node, 'minutes', pad(minutes));
		setUnit(node, 'seconds', pad(seconds));
		return true;
	}

	function setUnit(node, name, value) {
		var el = node.querySelector('[data-fm-unit="' + name + '"]');
		if (el) el.textContent = value;
	}

	function init() {
		var nodes = document.querySelectorAll('[data-fm-expiry]');
		nodes.forEach(function (node) {
			var target = parseExpiry(node.getAttribute('data-fm-expiry'));
			if (!target) return;
			if (tick(node, target) === false) return;
			var id = setInterval(function () {
				if (tick(node, target) === false) clearInterval(id);
			}, 1000);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
