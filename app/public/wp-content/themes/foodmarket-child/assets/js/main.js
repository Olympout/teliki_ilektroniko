/* Foodmarket — main JS.
 *
 * Currently: urgency-chip filtering on the shop archive. Pure DOM, no framework.
 */
(function () {
	'use strict';

	function initShopFilters() {
		var chips = document.querySelectorAll('.fm-filter-chip');
		var cards = document.querySelectorAll('.fm-card[data-fm-urgency]');
		if (!cards.length) {
			return;
		}

		var emptyMsg = document.getElementById('fm-shop-empty');
		var citySelect = document.getElementById('fm-city-filter');
		var cityWrap = document.getElementById('fm-shop-location');

		var activeUrgency = 'all';
		var activeCity = 'all';

		function applyFilters() {
			var visible = 0;
			cards.forEach(function (card) {
				var u = card.getAttribute('data-fm-urgency') || 'none';
				var c = card.getAttribute('data-fm-city') || '';
				var match = (activeUrgency === 'all' || u === activeUrgency)
					&& (activeCity === 'all' || c === activeCity);
				card.style.display = match ? '' : 'none';
				if (match) visible++;
			});
			if (emptyMsg) {
				if (visible === 0) {
					emptyMsg.removeAttribute('hidden');
				} else {
					emptyMsg.setAttribute('hidden', '');
				}
			}
		}

		// Populate the city dropdown from the cities present on the page.
		if (citySelect) {
			var seen = {};
			var cities = [];
			cards.forEach(function (card) {
				var c = (card.getAttribute('data-fm-city') || '').trim();
				if (c && !seen[c]) {
					seen[c] = true;
					cities.push(c);
				}
			});
			cities.sort();
			cities.forEach(function (c) {
				var opt = document.createElement('option');
				opt.value = c;
				opt.textContent = c;
				citySelect.appendChild(opt);
			});
			// Only reveal the control when there's more than one city to choose.
			if (cities.length > 1 && cityWrap) {
				cityWrap.removeAttribute('hidden');
			}
			citySelect.addEventListener('change', function () {
				activeCity = citySelect.value || 'all';
				applyFilters();
			});
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function () {
				chips.forEach(function (c) { c.classList.remove('is-active'); });
				chip.classList.add('is-active');
				activeUrgency = chip.getAttribute('data-fm-filter') || 'all';
				applyFilters();
			});
		});

		// Honour a ?fm=<level> deep-link (e.g. the footer "Expiring soon" link →
		// ?fm=critical) by activating the matching chip on load.
		try {
			var wanted = new URLSearchParams(window.location.search).get('fm');
			if (wanted) {
				var preset = Array.prototype.find.call(chips, function (c) {
					return c.getAttribute('data-fm-filter') === wanted;
				});
				if (preset) preset.click();
			}
		} catch (e) { /* no URLSearchParams — ignore */ }
	}

	function initStickyCart() {
		var bar = document.getElementById('fm-sticky-cart');
		if (!bar) return;
		var targetSel = bar.getAttribute('data-target');
		var target = targetSel ? document.querySelector(targetSel) : null;
		if (!target) return;

		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					bar.setAttribute('hidden', '');
					bar.classList.remove('is-visible');
				} else {
					bar.removeAttribute('hidden');
					// Next frame so the transition runs.
					requestAnimationFrame(function () { bar.classList.add('is-visible'); });
				}
			});
		}, { threshold: 0, rootMargin: '0px 0px -80px 0px' });

		io.observe(target);

		var btn = bar.querySelector('[data-fm-sticky-add]');
		if (btn) {
			btn.addEventListener('click', function () {
				var mainBtn = target.querySelector('button[type="submit"], input[type="submit"], .single_add_to_cart_button');
				if (mainBtn) {
					mainBtn.click();
				} else {
					target.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
			});
		}
	}

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function initNavToggle() {
		var toggle = document.querySelector('[data-fm-nav-toggle]');
		var nav    = document.getElementById('fm-primary-nav');
		if (!toggle || !nav) return;
		toggle.addEventListener('click', function () {
			var open = nav.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	// WC's cart.php and a few other templates emit <input>s without an
	// autocomplete attribute, which Chrome flags as an a11y issue. Backfill
	// a sensible default on any text-like input that lacks one.
	function initAutocompleteBackfill() {
		var sel = 'input[type="text"]:not([autocomplete]), input[type="email"]:not([autocomplete]), input[type="tel"]:not([autocomplete])';
		document.querySelectorAll(sel).forEach(function (el) {
			el.setAttribute('autocomplete', 'off');
		});
	}

	ready(initShopFilters);
	ready(initStickyCart);
	ready(initNavToggle);
	ready(initAutocompleteBackfill);
})();
