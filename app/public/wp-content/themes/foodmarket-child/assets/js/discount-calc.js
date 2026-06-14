/* Three-way binding between regular_price, sale_price, and the foodmarket discount %.
 * Edit any one, the other two update. Pure DOM — no jQuery, no framework. */
(function () {
	'use strict';

	function init() {
		var regular  = document.getElementById('_regular_price');
		var sale     = document.getElementById('_sale_price');
		var discount = document.getElementById('_foodmarket_discount_percentage');

		if (!regular || !sale || !discount) {
			return;
		}

		function toNum(v) {
			var n = parseFloat(String(v == null ? '' : v).replace(',', '.'));
			return Number.isFinite(n) ? n : 0;
		}

		function applyDiscountToSale() {
			var r   = toNum(regular.value);
			var pct = toNum(discount.value);
			if (r <= 0) {
				return;
			}
			if (pct <= 0) {
				sale.value = '';
				return;
			}
			var capped = Math.min(99.99, Math.max(0, pct));
			sale.value = (r * (1 - capped / 100)).toFixed(2);
		}

		function recalcDiscountFromPrices() {
			var r = toNum(regular.value);
			var s = toNum(sale.value);
			if (r > 0 && s > 0 && s < r) {
				discount.value = String(Math.round((r - s) / r * 100));
			} else if (!s || s >= r) {
				discount.value = '';
			}
		}

		// Pre-fill discount on load if blank but a sale is already in place.
		if (!discount.value) {
			recalcDiscountFromPrices();
		}

		regular.addEventListener('input', function () {
			var pct = toNum(discount.value);
			if (pct > 0) {
				applyDiscountToSale();
			} else {
				recalcDiscountFromPrices();
			}
		});
		discount.addEventListener('input', applyDiscountToSale);
		sale.addEventListener('input', recalcDiscountFromPrices);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
