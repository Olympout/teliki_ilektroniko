/* Upgrade banner + landing page interactions (Phase 8 Sub-step 4).
 * - Dashboard banner: clicking X dismisses for 7 days (AJAX → usermeta).
 * - Landing page: clicking a tier card CTA sets the hidden tier input,
 *   updates the visible tier label, and smooth-scrolls to the form. */
(function () {
	'use strict';

	function initBanner() {
		var banner = document.querySelector('[data-fm-upgrade-banner]');
		if (!banner) return;
		var dismiss = banner.querySelector('[data-fm-upgrade-dismiss]');
		if (!dismiss) return;
		dismiss.addEventListener('click', function (e) {
			e.preventDefault();
			if (typeof fmUpgrade === 'undefined') {
				banner.style.display = 'none';
				return;
			}
			var body = new URLSearchParams();
			body.set('action', 'foodmarket_dismiss_upgrade_banner');
			body.set('_wpnonce', fmUpgrade.dismiss_nonce);
			fetch(fmUpgrade.ajax_url, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'content-type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			}).then(function () {
				banner.style.display = 'none';
			}).catch(function () {
				// Hide locally even if request failed — silent UX, will re-show on next page.
				banner.style.display = 'none';
			});
		});
	}

	function initTierCtas() {
		var ctas = document.querySelectorAll('[data-fm-tier-cta]');
		if (!ctas.length) return;

		var tierInput  = document.getElementById('foodmarket_interest_tier');
		var tierDisplay = document.querySelector('[data-fm-tier-display]');
		var form       = document.getElementById('fm-interest-form');
		var labels     = { saver: 'Saver', smart: 'Smart', pro: 'Pro' };

		ctas.forEach(function (btn) {
			if (btn.disabled) return;
			btn.addEventListener('click', function () {
				var tier = btn.getAttribute('data-fm-tier-cta');
				if (!tier) return;
				if (tierInput) tierInput.value = tier;
				if (tierDisplay) tierDisplay.value = labels[tier] || tier;
				if (form) {
					form.scrollIntoView({ behavior: 'smooth', block: 'start' });
					form.classList.add('is-flash');
					setTimeout(function () { form.classList.remove('is-flash'); }, 1200);
				}
			});
		});
	}

	function init() {
		initBanner();
		initTierCtas();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
