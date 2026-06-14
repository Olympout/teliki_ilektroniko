# Phases Archive (1–7)

Full build history. All phases are complete (theme v0.7.2). Read this when you need to understand what was built, in what order, with what tasks and acceptance criteria. For "why" decisions, see `docs/decisions-log.md`.

---

## Phase 1 — Foundation

**Goal:** Clean working WordPress install with all core plugins configured and verified.

**Tools:** Claude Code + WP-CLI

### Tasks
1. Install and activate: WooCommerce, Dokan Lite, Hello Elementor, WooPayments
2. Configure WooCommerce: currency, country, shipping, tax, permalinks
3. Configure Dokan: vendor registration on, 10% default commission, vendors can publish directly
4. Create test accounts: 1 admin, 3 vendors, 2 customers
5. Ensure all WooCommerce pages exist: Shop, Cart, Checkout, My Account, Vendor Dashboard
6. Set permalinks to Post Name

### Done When
- [x] All plugins active, no conflicts
- [x] Vendor can register and access dashboard
- [x] WooCommerce pages all exist and load
- [x] Test accounts created and working
- [x] Permalinks correct

**Outcome:** WC + Dokan Lite + WooPayments active. Locale EUR/Greece. Permalinks `/%postname%/`. Test users: admin + vendor1/2/3 (Sunrise Bakery, Green Bowl Cafe, Olive Table — pre-approved sellers) + customer1/2. All passwords `SmartFood!2026`. WC "Coming Soon" mode disabled. Dokan: 10% admin commission, `new_seller_enable_selling: on`.

---

## Phase 2 — Child Theme & Structure

**Goal:** Set up the custom child theme scaffold that all future work lives in.

**Tools:** Claude Code

### Tasks
1. Create child theme folder: `/wp-content/themes/foodmarket-child/`
2. Create `style.css` with theme header and CSS variables (colors, fonts, spacing)
3. Create `functions.php` — enqueue styles, register menus, add theme supports
4. Create folder structure (see `docs/architecture.md`)
5. Activate child theme
6. Verify site loads correctly with child theme active

### Done When
- [x] Child theme active
- [x] Folder structure in place
- [x] CSS variables defined (ready for design phase)
- [x] functions.php enqueuing correctly
- [x] No PHP errors

**Outcome:** `wp-content/themes/foodmarket-child/` scaffolded with the full tree from the spec. WC override folders left empty until Phase 4 fills them with real content (avoided dead pass-through stubs). `functions.php` enqueues: Google Fonts → child stylesheet → main.css → conditional WC/Dokan stylesheets. HPOS compatibility declared. `inc/*` modules auto-loaded.

---

## Phase 3 — Custom Product Fields

**Goal:** Add expiry date, original price, and discount fields to WooCommerce products.

**Tools:** Claude Code

### Tasks
1. In `inc/custom-fields.php` add these fields to the product edit screen:
   - Expiry Date (date picker)
   - Original Price (before discount)
   - Discount Percentage (auto-calculated or manual)
2. Save and retrieve field values correctly
3. In `inc/expiry-logic.php` write logic that:
   - Calculates days until expiry
   - Returns urgency level: `critical` (1-2 days), `soon` (3-5 days), `normal` (6+ days)
   - Returns badge label: "Expires Tomorrow", "Expires in 3 days", etc.
4. Make fields available to Dokan vendors (not just admins)
5. Add sample products to test vendors with various expiry dates

### Done When
- [x] Fields appear in product editor for admin and vendors
- [x] Values save and display correctly
- [x] Expiry logic returns correct urgency levels
- [x] Sample products created with expiry data

**Outcome (after refactor):** Vendor enters **Regular Price** (= original) + **Discount %** in their Dokan dashboard. `assets/js/discount-calc.js` provides three-way binding (regular ⇄ discount ⇄ sale). Server-side fallback in `inc/custom-fields.php` computes `sale_price = regular × (1 − discount/100)` even if JS doesn't run. WC's native `<del>` / `<ins>` markup gives strikethrough on shop + product pages for free — no custom price-html override needed.

Public API and stored meta documented in `docs/architecture.md`. Seeded products in `docs/seed-data.md`.

---

## Phase 4 — Design & Templates

**Goal:** Build all frontend templates matching the target design reference.

**Tools:** Claude Code (primary) + Claude in Chrome (visual verification)

Design reference, CSS variables, and expiry badge logic documented in `docs/architecture.md`.

### Templates Built (in order)

1. **[x] Product Card** — `woocommerce/content-product.php` — vendor name → title → struck/current price → expiry pill; `-X%` yellow chip top-right of image
2. **[x] Shop/Archive page** — `woocommerce/archive-product.php` — green gradient hero ("Rescue Deals" + subtitle), urgency filter chips (All / Critical / Soon / Normal) with live JS filtering, styled WC sort dropdown
3. **[x] Single Product page** — `woocommerce/single-product.php` + `template-parts/countdown-timer.php` + `assets/js/countdown.js`; sticky CTA controller in `assets/js/main.js`
4. **[x] Homepage** — `front-page.php` + `assets/css/home.css`; vendor banner image filenames mapped by `user_login` in the template
5. **[x] Vendor Profile page** — covered in Phase 5 step 3
6. **[x] Cart & Checkout** — styled to match overall design
7. **[x] Header** — `.fm-header` already in place from earlier scaffold
8. **[x] Footer** — `.fm-footer` already in place; expanded to 5 legal links in Phase 7

### Phase 4 sub-step rollup

- **Step 1:** CSS vars, base.css, product-card override (`woocommerce/content-product.php`), expiry-badge template part
- **Step 2:** card feedback iteration (real product photos uploaded, swapped Olive oil → Tzatziki, salad expiry adjusted)
- **Step 3:** shop archive layout (`woocommerce/archive-product.php` — green gradient hero, urgency filter chips, styled sort dropdown, JS chip filtering by `data-fm-urgency`)
- **Step 4:** single product page (`woocommerce/single-product.php` — 2-col gallery+info grid, vendor link to Dokan store, expiry badge, struck/current price, live countdown timer with days/hrs/min/sec, quantity + add-to-cart, sticky CTA bar via IntersectionObserver, native WC tabs + related products preserved below)
- **Step 5:** homepage (`front-page.php` + `assets/css/home.css` — hero with yellow accent, featured deals grid sorted closest-expiry, vendor showcase with real banner images from `assets/img/`, how-it-works 3-step, vendor signup CTA)
- **Step 6:** header / footer / cart / checkout styling (header `.fm-header` + footer `.fm-footer` already in place; cart and checkout patched during the 5/25 debug pass — see `docs/decisions-log.md`)

### Done When
- [x] All pages render correctly
- [x] Expiry badges showing correct colors and labels
- [x] Mobile responsive
- [x] No console errors
- [x] Matches design reference closely

---

## Phase 5 — Vendor Experience

**Goal:** Vendors can register, manage products, and track orders smoothly.

**Tools:** Claude Code + Claude in Chrome (testing vendor flow)

### Sub-steps (in order)

1. **[x] Registration form** — City + Food Category fields, validated server-side, persisted to user meta, styled to match design tokens. (`inc/vendor-registration.php`, `inc/vendor-helpers.php`, `assets/css/dokan.css`)
2. **[x] Dokan dashboard skin** — sidebar nav, dashboard widgets, product-add screen, orders table restyled with our tokens. `discount-calc.js` three-way binding (Regular ⇄ Discount % ⇄ Sale) verified on vendor product-edit. (`assets/css/dokan.css`, style.css 0.4.5)
3. **[x] Vendor store page** — `dokan/store.php` + `dokan/store-header.php` overrides. Hero banner + name + city/category/rating chips, then a grid reusing `content-product.php`. Verified on /store/vendor1, /store/vendor2, /store/vendor3, /store/coffee-factory. (`dokan/store.php`, `dokan/store-header.php`, `assets/css/dokan.css`, style.css 0.5.1)
4. **[x] Vendor flow test** — end-to-end: registered Athens Pastries (`athens.pastries@test.com`, login: athens.pastries, password: SmartFood!2026) → added "Baklava box (4 pieces)" (€12 → −35% → €7.80, expires +4 days) with discount-calc.js auto-filling sale price → confirmed `urgency=soon` badge + "Expires in 4 days" on shop archive → placed order #38 as customer1 (Cash on pickup) → confirmed vendor sees order with €7.02 earning (90% after 10% commission) in their styled orders table.
5. **[x] Email notifications** — recoloured all WC + Dokan transactional emails via WP options (no template overrides). Base color `#004F37`, page bg `#FAF6EE`, body bg `#FFFFFF`, text `#1A201D`, custom footer text. Plain-text fallback auto-generated by WC, verified on all 3 emails. WP-CLI fire pattern documented in `docs/wp-cli.md`.

### Done When
- [x] Vendor registration works end to end
- [x] Vendor dashboard styled
- [x] Vendor can add/edit products with expiry fields
- [x] Vendor store page looks good
- [x] Order notifications working

---

## Phase 6 — Payments

**Goal:** Customers can pay, vendors receive their cut automatically.

**Tools:** Claude in Chrome (initial WooPayments attempt) + Claude Code (final WC Stripe Gateway config)

### Tasks
1. Configure WooPayments (Stripe under the hood) — **pivoted to WC Stripe Gateway, see `docs/decisions-log.md` 2026-05-26**
2. Set up Dokan vendor payouts:
   - Platform keeps 10% commission
   - Vendor receives 90% (manual payout via Dokan Withdraw — Dokan Lite limitation)
3. Test full purchase flow with test cards
4. Configure payout schedule (manual approve for v1)

### Stripe Test Cards
- Success: `4242 4242 4242 4242`
- Decline: `4000 0000 0000 0002`

### Done When
- [x] Test purchase completes successfully
- [x] Commission split calculated correctly
- [x] Vendor payout triggered
- [x] Order confirmation emails sent

**Outcome:** order #39 (Coffee Factory vendor) — €8.40 charge → 10/90 split (€0.84 platform / €7.56 vendor) → vendor withdraw approved manually.

---

## Phase 7 — Polish & Launch Prep

**Goal:** Performance, SEO basics, and pre-launch checklist.

**Tools:** Claude Code

### Tasks
1. Performance:
   - Minify CSS/JS — deferred (defaults OK)
   - Add lazy loading to product images — already native via WC
   - Install WP Super Cache or LiteSpeed Cache — deferred to real host
2. SEO basics:
   - Install Yoast SEO (free) — done
   - Set meta titles for shop, homepage, product pages — done
3. Security:
   - Install Wordfence (free) — deferred to real host
   - Disable file editing in wp-admin — deferred to real host
   - Strong passwords on all accounts — done
4. Legal pages (Claude wrote content):
   - Privacy Policy — done (post 3)
   - Terms & Conditions — done (post 42)
   - Refunds & Returns — done (post 10)
   - Vendor Agreement — done (post 43)
5. Final checklist:
   - [x] All pages load without errors (smoke-tested via curl: 17/17 URLs OK; visual pass: cart/checkout/single product/legal pages clean)
   - [ ] Mobile tested on real device *(skipped on user request)*
   - [x] Checkout flow tested end to end (order #39, Stripe test card, 10/90 commission split)
   - [x] Vendor flow tested end to end (order ack → balance → withdraw req → admin approve → balance zero)
   - [x] Emails all sending correctly (Mailpit-verified all 3 transactional emails; rebranded)
   - [ ] Site backed up *(deferred until production host chosen)*
   - [ ] Ready to point domain *(see pre-launch action items in CLAUDE.md)*

Full Phase 7 sub-step rollup in `docs/decisions-log.md`.
