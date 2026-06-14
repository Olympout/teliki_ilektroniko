/* AI Smart Discount panel — Dokan product-edit/new form (Phase 8 Sub-step 3).
 * Reads title/regular price/expiry/category from the form, POSTs to
 * admin-ajax.php?action=foodmarket_ai_suggest_discount, then renders the
 * suggestion + an Apply button that fills #_foodmarket_discount_percentage. */
(function () {
	'use strict';

	if (typeof fmAiPricing === 'undefined') {
		return;
	}

	function init() {
		var panel = document.querySelector('[data-fm-ai-panel]');
		if (!panel) {
			return;
		}
		var trigger = panel.querySelector('[data-fm-ai-trigger]');
		var result  = panel.querySelector('[data-fm-ai-result]');
		if (!trigger || !result) {
			return;
		}
		trigger.addEventListener('click', function (e) {
			e.preventDefault();
			suggest(panel, trigger, result);
		});
	}

	function getCategoryTermId() {
		// Dokan's single-category select is usually <select name="product_cat">.
		// Pro/extended templates can use multi-select <select name="product_cat[]"> or chosen.
		var single = document.querySelector('select[name="product_cat"]');
		if (single && single.value) {
			return parseInt(single.value, 10) || 0;
		}
		var multiOpts = document.querySelectorAll('select[name="product_cat[]"] option:checked');
		if (multiOpts.length) {
			return parseInt(multiOpts[0].value, 10) || 0;
		}
		// Some Dokan layouts use radio/checkbox category lists.
		var radio = document.querySelector('input[name="product_cat"]:checked, input[name="product_cat[]"]:checked');
		if (radio) {
			return parseInt(radio.value, 10) || 0;
		}
		return 0;
	}

	function getFieldValue(id) {
		var el = document.getElementById(id);
		return el && typeof el.value === 'string' ? el.value : '';
	}

	function suggest(panel, trigger, result) {
		var title          = getFieldValue('post_title').trim();
		var regular        = parseFloat(getFieldValue('_regular_price').replace(',', '.'));
		var expiry         = getFieldValue('_foodmarket_expiry_date');
		var categoryTermId = getCategoryTermId();
		var productId      = panel.getAttribute('data-product-id') || '0';

		if (!title) {
			renderError(result, 'Please enter a product title first.');
			return;
		}
		if (!regular || regular <= 0) {
			renderError(result, 'Please enter a regular price first.');
			return;
		}
		if (!expiry) {
			renderError(result, 'Please pick an expiry date first.');
			return;
		}

		trigger.disabled    = true;
		var originalLabel   = trigger.textContent;
		trigger.textContent = 'Thinking…';
		result.hidden       = false;
		result.innerHTML    = '<div class="fm-ai-panel__spinner">Asking Claude…</div>';

		var body = new URLSearchParams();
		body.set('action', 'foodmarket_ai_suggest_discount');
		body.set('_wpnonce', fmAiPricing.nonce);
		body.set('product_id', productId);
		body.set('title', title);
		body.set('category_term_id', String(categoryTermId));
		body.set('regular_price', String(regular));
		body.set('expiry_date', expiry);

		fetch(fmAiPricing.ajax_url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'content-type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (r) {
			return r.json().then(function (j) { return { status: r.status, json: j }; })
				.catch(function () { return { status: r.status, json: null }; });
		}).then(function (res) {
			trigger.disabled    = false;
			trigger.textContent = originalLabel;
			if (res.json && res.json.success && res.json.data) {
				renderSuggestion(result, res.json.data);
			} else {
				var msg = res.json && res.json.data && res.json.data.message
					? res.json.data.message
					: 'Unexpected error (' + res.status + ').';
				renderError(result, msg);
			}
		}).catch(function () {
			trigger.disabled    = false;
			trigger.textContent = originalLabel;
			renderError(result, 'Network error. Please try again.');
		});
	}

	function renderSuggestion(result, data) {
		var pct       = parseInt(data.discount_pct, 10);
		var reasoning = data.reasoning || '';

		result.innerHTML = ''
			+ '<div class="fm-ai-panel__suggestion">'
			+   '<div class="fm-ai-panel__pct">'
			+     '<span data-fm-ai-pct></span>% off'
			+     '<span class="fm-ai-panel__cached" data-fm-ai-cached hidden>cached</span>'
			+   '</div>'
			+   '<p class="fm-ai-panel__reason" data-fm-ai-reason></p>'
			+   '<button type="button" class="dokan-btn dokan-btn-theme fm-ai-panel__apply" data-fm-ai-apply>Apply</button>'
			+ '</div>';

		result.querySelector('[data-fm-ai-pct]').textContent    = String(pct);
		result.querySelector('[data-fm-ai-reason]').textContent = reasoning;
		if (data.cached) {
			result.querySelector('[data-fm-ai-cached]').hidden = false;
		}

		var applyBtn = result.querySelector('[data-fm-ai-apply]');
		applyBtn.addEventListener('click', function () {
			var discountField = document.getElementById('_foodmarket_discount_percentage');
			if (!discountField) {
				renderError(result, 'Discount field not found on this page.');
				return;
			}
			discountField.value = String(pct);
			// discount-calc.js listens on 'input'; dispatching both is harmless.
			discountField.dispatchEvent(new Event('input',  { bubbles: true }));
			discountField.dispatchEvent(new Event('change', { bubbles: true }));
			applyBtn.textContent = 'Applied ✓';
			applyBtn.disabled    = true;
		});
	}

	function renderError(result, message) {
		result.hidden    = false;
		result.innerHTML = '<div class="fm-ai-panel__error" data-fm-ai-error></div>';
		result.querySelector('[data-fm-ai-error]').textContent = message;
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
