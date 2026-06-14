# Decisions Log

Chronological "why we did X this way" log. Use this when you need to understand the reasoning behind a current state — especially when something looks unusual or you're about to change it.

---

## 2026-05-24 — Foundation choices

- Wiped previous Astra/Spectra setup; pivoted to Hello Elementor + custom child theme build.
- Chose Hello Elementor as base theme for blank canvas.
- Chose Dokan Lite over WCFM for simplicity.
- Going full custom templates — no page builder.
- Design reference: Too Good To Go (https://www.toogoodtogo.com/en-us).
- Locked palette: primary `#004F37` (deep forest green), accent `#F4C242` (warm yellow), background `#FAF6EE` (cream). Type: Space Grotesk + Sora.
- Disabled WC's "Coming Soon" mode (default-on for new WC installs; was hiding the shop behind a splash page).
- Sub-stepped Phase 4 into 6 incremental deliveries with feedback gates rather than one big batch.
- Added two dev plugins outside the official stack: **Query Monitor** (debug SQL/hooks/notices) and **User Switching** (jump between admin/vendor/customer accounts during testing). Both active.

### Phase 3 price model refactor

Dropped custom `_foodmarket_original_price` and `_foodmarket_discount_percentage` postmeta — vendor's "Original Price" maps directly to WC's `_regular_price`, "Discount %" is a UI input that auto-fills WC's `_sale_price` via `assets/js/discount-calc.js`. Stored meta is now just `_foodmarket_expiry_date`. Single source of truth (regular/sale) + native WC strikethrough on shop & product pages.

### Phase 4 step 4 — single product layout

Kept WC's `woocommerce_after_single_product_summary` hook intact below the fold so default tabs (description, additional info) and related products keep rendering without rewriting them. Custom layout only owns the above-the-fold grid (gallery + info column). Countdown targets end-of-day local time (`23:59:59` on the expiry date), not midnight, so the day a product is set to expire still reads as "X hours left" instead of already-expired.

---

## 2026-05-25 — Phase 1–4 debug pass + fixes (theme v0.3.4)

- **Checkout grid bug:** `form.checkout` is a 2-col grid but its 3 children (`#customer_details`, `#order_review_heading`, `#order_review`) flowed as 1-1-2 (review dropped under billing form). Pinned children to explicit `grid-column`/`grid-row` so the heading + review stack in column 2; customer details span both rows of column 1.
- **WC `.button.alt` showed up purple (#7F54B3):** our `#place_order` and `.checkout-button` rules set layout but not `background-color`, so WC's hard-coded purple won. Added a global `.button.alt` override (no `!important` needed once specificity was right) in `assets/css/woocommerce.css`. Affects "Add to cart" (single product), "Proceed to checkout" (cart), "Place order" (checkout).
- **Categories:** all 6 seeded products were `Uncategorized` (showed in breadcrumb + meta). Created `Bakery / Prepared Meals / Pantry` term IDs 16/17/18 and assigned products via `wp post term set`.
- **Drafts published:** Privacy Policy (post 3) and Refunds & Returns (post 10) were `draft`, so footer links 404'd for logged-out users — published as stubs (real content comes in Phase 7).
- **`countdown.js` now conditional** (`is_product()` only) — it was enqueued on every page but only `single-product.php` includes the template.
- **Autocomplete a11y warning** on cart/checkout: added `woocommerce_form_field_args` filter for `coupon_code` + a JS backfill in `main.js` that sets `autocomplete="off"` on any text/email/tel input missing one (covers WC's raw-HTML coupon input on `cart.php`).

### Phase 5 sub-stepped

Phase 5 broken into 5 deliveries (registration form → dashboard skin → vendor store page → end-to-end flow test → email notifications), each with its own feedback gate. Same pattern that worked for Phase 4.

---

## 2026-05-25 — Phase 5 step 1: vendor registration fields (theme v0.4.0)

- **"Business name" judgment call:** Dokan's built-in "Shop Name" field already covers the business-name role and saves to `dokan_store_name`. Adding a separate "Business Name" field would have duplicated it. Skipped the extra field; if a relabel is wanted later it's a one-line template tweak.
- **City field:** added as a single lightweight text input (`name="foodmarket_vendor_city"`) rather than turning on Dokan's `enabled_address_on_reg` option, which would have added 7 fields (street_1, street_2, city, zip, country, state) — too heavy for v1 signup. Saves to dedicated user meta `_foodmarket_vendor_city`, decoupled from Dokan's address array so future templates can read it without traversing `dokan_profile_settings`.
- **Food Category field:** dynamic `<select>` populated by `get_terms( 'product_cat', hide_empty: false )` with the default "Uncategorized" term excluded via `get_option('default_product_cat')`. Going dynamic (vs hardcoding term IDs 16/17/18) means adding a 4th category in admin later auto-appears on the registration form. Single-select for v1 — vendors who sell across categories (Olive Table → Pantry + Prepared Meals) pick their dominant one. Stored as a term ID in `_foodmarket_vendor_category`.
- **Validation:** plugs into Dokan's existing `dokan_seller_registration_required_fields` filter (handles empty case + uses Dokan's existing error-display path) plus an extra `woocommerce_registration_errors` check that confirms the submitted category is a real `product_cat` term — defends against POST manipulation.
- **Save hook:** `dokan_new_seller_created` — fires inside `Registration::save_vendor_info()` which has already nonce-verified + role-checked the request, so POST is trusted by the time our action runs.
- **Enqueue:** `dokan.css` now also loads on `is_account_page() && ! is_user_logged_in()` (i.e. when the WC register form is rendering). Previously only loaded on dashboard/store pages.
- **Files touched:** `inc/vendor-registration.php` (new), `inc/vendor-helpers.php` (helpers), `assets/css/dokan.css` (form styling), `functions.php` (module loader + enqueue), `style.css` (version bump 0.3.4 → 0.4.0).

---

## 2026-05-25 — Phase 5 step 2: Dokan dashboard skin (theme v0.4.5)

- **Token collision with Dokan:** `dokan-tailwind.css` redeclares `--color-primary` (purple `#7047eb`) on `:root` inside `@layer theme`. Even though our `:root` is non-layered (and therefore should win), the actual blocker was a chain of related Dokan vars (`--color-dokan-btn`, `--primary`, `--dokan-sidebar-background-color`) plus an `!important` rule on `:is(.pui-root, .dokan-layout) .dokan-btn`. Re-asserting our brand colors at the `body.dokan-dashboard, body.dokan-layout` level (higher in the cascade than `:root`) overrides ALL of these in one block — no `!important` arms race needed.
- **Scope:** styles live in `assets/css/dokan.css`, gated by `dokan_is_seller_dashboard() || dokan_is_store_page()` (already wired in functions.php) so they don't bleed onto shop / cart / checkout. Registration-form block stayed scoped to `.woocommerce-account:not(.logged-in)` — unchanged.
- **Selectors targeted:** `.dokan-dash-sidebar ul.dokan-dashboard-menu` (incl. `li.active`, `:hover`, submenu); `.dashboard-widget` cards + `.big-counter`, `.orders` widget; `.dokan-product-edit` form (`.dokan-form-control`, `.dokan-input-group-addon`, `.dokan-feat-image-upload`, gallery thumbs); `.dokan-btn` + `.dokan-btn-theme` (both base and tag-qualified variants); orders/products table (`.dokan-table`, `.dokan-orders-area`); status-filter chips; pagination. Foodmarket fields block (`.foodmarket-fields-header`) styled as uppercase green section header on product-edit.
- **JS verification:** vendor1 → product 16 (Sourdough) — confirmed 4 binding cases pass: discount→sale, regular→sale via discount, sale→discount recalc, sale≥regular→discount blank. All three input IDs (`_regular_price`, `_sale_price`, `_foodmarket_discount_percentage`) emitted by Dokan's `dokan_post_input_box` + our custom field block.
- **Known cosmetic leftover:** the "Balance: € 0.00" amount inside the React-rendered Overview widget still reads in purple (it's drawn by Dokan's React frontend bundle from `dokan-react-frontend.css`, not the legacy `style.css`). Low priority — the rest of the dashboard is on-brand.
- **Files touched:** `assets/css/dokan.css` (+330 lines), `style.css` (version 0.4.0 → 0.4.5 across iterations).

---

## 2026-05-25 — Phase 5 step 3: vendor store page (theme v0.5.1)

- **Layout choice:** dropped Dokan's left/right sidebar layout in favor of a single-column hero + product grid. Sidebar adds noise without adding value while vendor catalogs are small (≤10 products). The store URL still routes through Dokan's permalink rewrite — only the rendered markup changed.
- **Override path gotcha:** Dokan's `dokan_get_template_part()` resolves child-theme overrides at `yourtheme/dokan/<slug>.php` — NOT `yourtheme/dokan-templates/<slug>.php`. The Phase 2 scaffold mis-created a `dokan-templates/` folder that was never used; the actual overrides live in `dokan/`. Leaving the empty `dokan-templates/` for now; can clean up later.
- **Banner detection:** `$store_user->get_banner()` returns Dokan's default placeholder image URL when nothing is uploaded, not an empty string. Switched to `$store_user->get_banner_id()` (returns 0 when un-set) so our `assets/img/` fallback fires correctly. Reuses the same vendor → image mapping (keyed by `user_login`) as the homepage vendor showcase for consistency.
- **Store name display:** `$store_user->get_shop_name()` reads `dokan_profile_settings.store_name`, NOT `dokan_store_name`. The WP-CLI-seeded vendors (vendor1/2/3 + coffeefactory) only had `dokan_store_name` set, so their store pages rendered with blank h1. Backfilled `dokan_profile_settings.store_name` + `_foodmarket_vendor_city` + `_foodmarket_vendor_category` for all four — saving these values is now what the registration form does for new vendors (Phase 5 step 1), so this was a one-off correction for the seed data.
- **Vendor city/category assignments:** vendor1 → Athens / Bakery; vendor2 → Athens / Prepared Meals; vendor3 → Thessaloniki / Pantry; coffee-factory → Athens / Pantry.
- **Coffee Factory URL:** user_login is `coffeefactory` but `user_nicename` is `coffee-factory` (auto-hyphenated by WP on creation). Dokan generates store URLs from `user_nicename`, so the slug is `/store/coffee-factory/` not `/store/coffeefactory/`. Updated the Credentials.md note implicitly (URL pattern is `/store/<user_nicename>/`).
- **Seed vendor slug rename:** vendor1/2/3 had user_nicename matching their login (e.g. `vendor1`), so the store URL was `/store/vendor1/` — jarring next to a hero reading "Sunrise Bakery". Renamed via `wp_update_user( user_nicename )`: vendor1 → `sunrise-bakery`, vendor2 → `green-bowl-cafe`, vendor3 → `olive-table`. Flushed rewrites. user_login stayed the same (still log in as `vendor1`, password `SmartFood!2026`) — only the public URL slug changed. Homepage vendor cards regenerated correct URLs automatically (they call `dokan_get_store_url($vendor->ID)`). Old slugs return clean 404s.
- **Hidden cruft:** Dokan injects a "Products / search / sort" filter widget between the hero and grid via `dokan_store_profile_frame_after`. Hidden with `.fm-store .dokan-store-products-filter-area { display:none }` — vendor catalogs are too small to need filtering. Re-enable if/when catalogs grow past ~20 products.
- **Tabs preserved:** Dokan's `dokan_after_store_tabs` action still fires inside our `<nav class="fm-store-tabs">` so any pro tab plugins (reviews, t&c, etc.) keep hooking in.
- **Files touched:** `dokan/store.php` (new), `dokan/store-header.php` (new), `assets/css/dokan.css` (+150 lines for `.fm-store` block), style.css (0.4.5 → 0.5.1).

---

## 2026-05-25 — Phase 5 step 4: end-to-end vendor flow test

- **Full chain validated:** registration form → user record (with city/category meta) → vendor onboarding wizard skip → product-edit form → discount-calc binding → publish → shop archive (urgency badge correct) → single-product → cart → checkout → order placed → vendor dashboard sees order with correct commission split.
- **COD enabled for dev:** WooPayments isn't configured yet (Phase 6), and the checkout had zero payment methods. Enabled WC's built-in "Cash on Delivery" gateway and renamed it "Cash on pickup" to fit the marketplace model. Settings stored in `woocommerce_cod_settings` option — Phase 6 should disable COD once WooPayments is live.
- **Two seed-data gaps surfaced (not blockers, but worth knowing):**
  1. **Product status defaults to `pending`** even though Dokan's `new_seller_enable_selling: on` is set. Phase 1's notes said vendors can publish directly — that's only half-true. New-vendor *selling* is enabled but new-*product* status defaults to "Pending Review". Toggle is at admin → Dokan → Settings → "Vendor New Product status" (`new_vendor_product_status` option). Left as pending-review for now since a real moderation gate is useful at launch; if friction is too high we can flip it.
  2. **Vendor's selected Food Category does not auto-tag new products.** Vendor picks "Bakery" at registration → product still saves as "Uncategorized" unless they explicitly pick a category at product-creation. Backfilling with `wp post term set` for this test. Worth considering an auto-tag in custom-fields.php for Phase 5 polish: when a vendor creates a product with no category, default to their `_foodmarket_vendor_category`.
- **MCP fill quirk on the registration form:** Dokan's JS auto-generates the Shop URL slug from Shop Name; MCP `fill()` on that field appended onto the auto-fill instead of replacing, producing `athens-pastriesathens-pastries`. Corrected via `wp user update --user_nicename=`. Not a real-user issue (humans don't programmatically `fill` form fields), but worth noting for future automated flow tests.
- **Test artifacts left in the DB:** user 8 `athens.pastries` (Athens Pastries) at `/store/athens-pastries/`, product 37 "Baklava box (4 pieces)", order 38 (Processing, €7.80). Keep as fixture data — useful for future Phase 5/6 testing.

---

## 2026-05-26 — Phase 5 step 5: email notifications (options-only)

- **Approach:** rebranded all WC + Dokan transactional emails by updating 5 `wp_options` — no PHP templates touched. WC's modern (2024+) email design is already clean (white card, no purple banner), so we only needed to swap the accent colour from WC's hard-coded purple `#8526ff` → our `#004F37`, plus cream page bg + brand footer. Affects every email class registered in `WC()->mailer()`, including all 12+ Dokan emails (Dokan reuses WC's templates).
- **Options set:** `woocommerce_email_base_color=#004F37`, `woocommerce_email_background_color=#FAF6EE`, `woocommerce_email_body_background_color=#FFFFFF`, `woocommerce_email_text_color=#1A201D`, `woocommerce_email_footer_text=Smart Food Rescue --- rescuing good food across Greece. {site_title} | {site_url}`.
- **Plain-text fallback:** automatic via WC's multipart MIME — `WC_Email::email_type` defaults to `html` which sends both. Verified on all 3 baseline emails (admin new order, customer completed, Dokan vendor new order) — text part is 950–1180 chars, formatted with header lines, links in `( url )` form, ready for clients that drop HTML.
- **Dev environment:** Mailpit on port 10000 (LocalWP toggle) catches all outgoing mail. LocalWP auto-configures `wp_mail()` → Mailpit SMTP, no plugin needed. Mailpit API at `/api/v1/messages` (list) + `/api/v1/message/{ID}` (full HTML+text) is useful for programmatic email inspection during dev. Clear inbox: `curl -X DELETE http://localhost:10000/api/v1/messages`.
- **Two gotchas surfaced during audit:**
  1. **`WC_Email_New_Order` won't re-fire on the same order** — WC stores `_new_order_email_sent` meta and short-circuits in `trigger()` unless the filter `woocommerce_new_order_email_allows_resend` returns true. The admin "Resend new order notification" dropdown action hits the same guard. To re-test admin order emails during dev: `add_filter('woocommerce_new_order_email_allows_resend', '__return_true');` then trigger. Don't bother trying to delete the meta — HPOS storage made `$order->delete_meta_data()` no-op in our tests, the filter is the supported path.
  2. **Dokan vendor email key is `Dokan_Email_New_Order`** in `WC()->mailer()->get_emails()` — NOT the namespaced class name `WeDevs\Dokan\Emails\VendorNewOrder` that the file declares. Dokan registers it under the legacy ID via `WC_Email::$id`. Same for the 11 other Dokan emails (`Dokan_Email_Completed_Order`, `Dokan_Email_New_Seller`, etc).
- **Why no logo:** we don't have a logo file yet. WC's `woocommerce_email_header_image` option accepts a URL when we do; current text-only wordmark ("Smart Food Rescue" in our green) is fine for v1. Phase 4 step 7 (site header logo) is the same blocker — we'll address both when a logo lands.
- **Why no custom header bar:** considered adding a green band above the WC default header via `woocommerce_email_header` hook, but the recolour alone reads as "branded" enough — adding a custom header would mean maintaining HTML email markup (table-based layouts, inline styles, dozens of email-client quirks) for marginal visual gain. Defer until we have a logo to anchor it.

---

## 2026-05-26 — Phase 6: payments (pivoted WooPayments → WC Stripe Gateway)

- **Why we pivoted:** WooPayments' setup wizard insists on a WordPress.com OAuth connect step + KYC ("Submit for verification") even for sandbox mode. WP.com OAuth callbacks don't work reliably on `.local` domains (no public URL for callback). Standalone `woocommerce-gateway-stripe` plugin takes just a `pk_test_*` / `sk_test_*` keypair from any free Stripe account, no OAuth, no KYC, test cards work in minutes. For our "manual payouts" model (chosen below) WooPayments adds zero functional value over plain Stripe Gateway — they both deliver the same outcome: customer charges land in the platform Stripe account, vendor payouts happen via Dokan's Withdraw flow.
- **Architectural choice — manual payouts:** Dokan **Lite** doesn't support automatic vendor split via Stripe Connect (that's a Dokan Pro + Stripe Connect Addon feature ≈€149/yr). For v1 we go with the manual model: all customer money flows to platform Stripe account, Dokan tracks per-order commission split (10% platform / 90% vendor) in `wp_dokan_orders`, vendors request payouts via `/dashboard/withdraw/`, admin approves them in wp-admin → Dokan → Withdraw, payout happens off-platform (bank transfer / PayPal manually). If/when the marketplace scales, upgrade to Dokan Pro + Stripe Connect for true automation. WooPayments left installed but unconfigured — can deactivate later in Phase 7 cleanup.
- **Stripe Gateway config:** stored in `woocommerce_stripe_settings` option. Fields set via WP-CLI: `enabled=yes`, `testmode=yes`, `test_publishable_key=pk_test_…`, `test_secret_key=sk_test_…`, `title='Credit/Debit Card'`, `description='Pay securely with your card.'`. Test keys are in the user's Stripe dashboard at https://dashboard.stripe.com/test/apikeys — rotate before any real launch.
- **Sub-gateway cleanup:** WC Stripe Gateway auto-enables several EU bank methods on activation (Klarna BNPL, EPS Austrian banking, Bancontact Belgian). Disabled all three via `woocommerce_{id}_settings.enabled='no'` to keep checkout clean — just Card + Cash on pickup. Re-enable individually in WC → Settings → Payments if a market needs them.
- **`dokan_withdraw` option was completely empty out of the box** — Dokan defaults this lazily on admin's first visit to Dokan → Settings → Withdraw, but neither I nor the user had clicked that screen, so vendors saw "Balance: 0,00 €" even with commission rows in `wp_dokan_orders`. Set sensible defaults via WP-CLI: `withdraw_methods => [paypal, bank]`, `withdraw_limit => 10` (€), `withdraw_order_status => [wc-completed]`, `exclude_cod_payment => ''`, `hide_withdraw_option => 'off'`. **Important:** the `withdraw_order_status` array is what gates the balance calculation — Dokan only counts orders in these statuses toward withdrawable balance. We left it at `wc-completed` only (NOT `wc-processing`) so that the money doesn't "count" until the vendor confirms delivery. This protects against refund chargebacks on processing orders.
- **End-to-end test passed:** order #39 (Test Customer → Coffee Factory vendor). Customer paid €8.40 via test card 4242 4242 4242 4242, Stripe charge `ch_3TbH5lB550Qfy0SB1pNl8oug` succeeded, commission split exactly 10/90 (`order_total=8.40`, `net_amount=7.56`, platform=`0.84`). Vendor saw balance update after order marked Completed (admin promoted from Processing → Completed manually for the test; production flow would have vendor mark Completed when food is picked up). Vendor set up PayPal payment method, requested €7.56 withdrawal at €0 min, admin approved in wp-admin → Dokan → Withdraw, balance returned to €0. Withdraw min restored to €10 for production-realistic behavior.
- **Test artifacts:** order #39 (Completed, €8.40, vendor 7 Coffee Factory, Stripe `ch_3TbH5l…`); withdraw #1 (vendor 7, €7.56, PayPal, approved). Keep as fixture data.
- **Files touched:** none (all changes are `wp_options`). Plugins: installed `woocommerce-gateway-stripe` (10.7.0). WooPayments stays installed but unconfigured.
- **Two side-notes surfaced during testing:**
  1. **WC's "Coming Soon" mode self-re-enables.** We disabled it back in Phase 1, but a later WC update flipped `woocommerce_coming_soon` back to `'yes'` (Phase 1's onboarding nag re-armed itself). Set back to `'no'`. Worth a recurring sanity-check during Phase 7 — if it flips again, consider a `pre_option_woocommerce_coming_soon` filter in `functions.php` to pin it off until launch.
  2. **Dokan admin screens are sluggish on local.** User flagged "einai poli argo" (very slow) on the Dokan → Withdraw approval screen. Likely a combo of Query Monitor overhead + Dokan loading vendor metadata + LocalWP's bundled PHP. Not a blocker but consider disabling Query Monitor (`wp plugin deactivate query-monitor`) when not actively debugging.
- **Phase 7 implications:** when WC Stripe Gateway runs against real `pk_live_*` / `sk_live_*` keys, the gateway fires a few extra customer-facing emails (3DS confirmation, payment receipt). Existing rebranded WC email styling (Phase 5 step 5) applies automatically — no follow-up needed. Also: COD ("Cash on pickup") is still enabled alongside Card — that's intentional and on-brand (some customers prefer cash at pickup); revisit at launch only if it adds checkout friction.

---

## 2026-05-26 — Phase 7: polish & launch prep (theme v0.5.1 → v0.7.2)

Sub-stepped 5 ways like Phases 4 + 5.

### Step 1 — Housekeeping

Pinned WC's "Coming Soon" mode off via `pre_option_woocommerce_coming_soon` filter in `functions.php`. This option keeps re-enabling itself after WC updates (happened in Phase 1 and again before Phase 6); filter makes it impossible for the option to read as `'yes'` regardless of DB state. Skipped the more aggressive launch-day items (file editing lock, Wordfence, cache plugin, dev-plugin deactivation) — those are production-host concerns, not dev-time. Listed in "Pre-launch action items" in CLAUDE.md.

### Step 2 — Legal pages

Wrote 4 full pages: Privacy Policy (post 3, updated stub), Refunds & Returns (post 10, updated stub), Terms & Conditions (new post 42), Vendor Agreement (new post 43). Deleted WP's default Sample Page (post 2). All content uses GDPR-aware structure, Greek jurisdiction, 24h refund window for perishables, 10% commission terms, vendor food-safety indemnification. Placeholders filled: `[BUSINESS NAME]` → "Smart Food Rescue", `[ADDRESS]` → "Athens, Greece", `[VAT NUMBER]` → fake `EL999999999`, `[CONTACT EMAIL]` → andreas.olymbios@gmail.com. **`[HOSTING PROVIDER]` left as placeholder** (not chosen yet). Footer link block in `footer.php` expanded from 3 links → 5 (added T&Cs + Vendor Agreement). Disclaimer in italics at top of Privacy Policy + T&Cs + Vendor Agreement: "template, review with legal counsel before production".

### Step 3 — SEO (Yoast)

Installed `wordpress-seo` (v27.6). Skipped Yoast's setup wizard, configured via direct option writes:

- Homepage title: "Smart Food Rescue — Rescue near-expiry food across Greece"
- Shop archive title (per-page override on post 6): "Rescue Deals — Near-expiry food at discount — Smart Food Rescue"
- Single product title: `%%title%% — %%sitename%%` (originally included `%%ct_dokan_vendor%%` but that variable doesn't exist; dropped)
- Author archives + date archives noindexed (avoid competing with Dokan store pages)
- Attachment pages disabled (redirect to media file)
- Sitemap at `/sitemap_index.xml` with 5 sub-sitemaps (post, page, product, category, product_cat). Author sitemap correctly absent.
- Yoast `metadesc-home-wpseo` uses single `%` (not `%%` — Yoast template engine has no escape for literal `%` in metadesc, so just write it directly).
- `wpseo_dismiss_configuration_workout_notice` set to true to suppress the wizard nag.

### Step 4 — Performance

Audited and concluded the defaults are already production-quality — no new code. Image assets in `assets/img/` are all ≤16KB (user pre-optimised). WC + WP generate proper `srcset`, `width`/`height` attributes (no CLS), `loading="lazy"` on below-the-fold, `decoding="async"`, `fetchpriority="high"` on LCP image, WebP placeholder format. Skipped: minification (not enough code to matter, would add build complexity), cache plugin (no real traffic on LocalWP), CDN (out of scope). Reconsider all 3 when a real host + real traffic land.

### Step 5 — Smoke test + cart UI polish

Ran 17-URL accessibility check (all 200 or expected 30x redirects), footer link audit, robots.txt + sitemap verification, PHP error log skim (only deprecated-hook warnings from WC/Dokan internals, not our code), Mailpit transport check (11 accumulated messages). Then visual pass surfaced two issues:

- **Stripe Gateway auto-enabled express checkout** (Amazon Pay yellow button + green "Pay with Link" button on every product page). Disabled all of it via `woocommerce_stripe_settings.express_checkout = 'no'`, emptied `amazon_pay_button_locations`, restricted `upe_checkout_experience_accepted_payments` to `['card']` only. Plain "Add to cart" + Card checkout flow now.
- **Cart row had useless empty "remove" column** + tiny thumbnails. Did a template override (`woocommerce/cart/cart.php`) to delete the `<th>` and `<td class="product-remove">` entirely, then moved the remove link inside the thumbnail cell as an absolutely-positioned overlay icon (24×24 white circle, top-right of thumbnail, X is an inline SVG). Thumbnail upsized 72→84px with rounded corners + soft green-tinted drop shadow + hover lift. X overlay turns red on hover with a scale-up. Updated `colspan` on the cart actions row from 6 → 5 to match the new column count. ~80 lines of CSS in `woocommerce.css` for the `.fm-cart-thumb` block. This is the first cart template override — went from "CSS-only restyling on stock markup" to "markup + style ownership" for the cart specifically.

### Final state

- Final theme version: 0.7.2 (was 0.5.1 entering Phase 7). Three bumps: 0.7.0 (housekeeping + legal + SEO + perf), 0.7.1 (cart image fix attempt), 0.7.2 (cart UI redesign with overlay X).
- **Files touched in Phase 7:**
  - `functions.php` — coming-soon filter
  - `footer.php` — 5 legal links (was 3)
  - `style.css` — version bumps
  - `assets/css/woocommerce.css` — `.fm-cart-thumb` block (~80 lines added)
  - `woocommerce/cart/cart.php` — NEW override (markup restructure: removed product-remove column, moved X into thumbnail as overlay)
  - 4 legal page posts (3, 10, 42, 43) — content
  - Sample Page (post 2) — deleted
  - `dokan-templates/` legacy folder — still there as known cruft, not cleaned (would need its own decisions entry to confirm safe-to-delete)
- **Options touched:**
  - `woocommerce_coming_soon` → `'no'` (and pinned via filter)
  - `wpseo`, `wpseo_titles`, `wpseo_social` — Yoast config
  - `_yoast_wpseo_title`/`_yoast_wpseo_metadesc` postmeta on Shop page (post 6)
  - `woocommerce_stripe_settings` — disabled `express_checkout`, `amazon_pay_button_locations`, restricted UPE to card only
- **Plugins installed Phase 7:** `wordpress-seo` (Yoast v27.6).

---

## 2026-05-27 — Phase 8: Premium tiers + AI Smart Discount (theme v0.7.2 → v0.8.6)

Sub-stepped 5 ways like Phases 4 / 5 / 7. Goal: 3-tier premium membership (Saver €99, Smart €79, Pro €149) where the AI Smart Discount feature is the only buildable "product" — commission discount and badge are config flags, billing is deferred (manual admin tier assignment for now, Stripe Subscriptions slated for a future phase).

### Architecture choice — single-enum tier vs. binary premium flag

Spec proposed `_foodmarket_premium_tier` as a 4-value enum (`none`/`saver`/`smart`/`pro`) rather than a boolean `_foodmarket_is_premium`. Reason: the AI capability and the commission-discount capability are independently sold — Saver gets commission but no AI; Smart gets AI but no commission discount. A binary flag would have forced a second field or a bitmask later. The enum keeps the data model honest and queries simple (`wp user list --meta_value=pro`).

### Sub-step 1 — AI infrastructure (`inc/ai-helpers.php`)

- Single helper `foodmarket_call_anthropic($system, $user, $args = [])` returns the shape `['ok' => bool, 'text' => string, 'error' => string|null]`. Defaults: `claude-haiku-4-5`, `max_tokens=512`, `temperature=0.3`. HTTP via `wp_remote_post`, no Guzzle dependency.
- Rate limiting split into two helpers: `foodmarket_ai_rate_check( $user_id, $limit = 50 )` returns whether the user is under their daily quota (read-only), and `foodmarket_ai_rate_increment( $user_id )` bumps the counter — call sites only increment on a successful API call so failed calls don't burn quota. Transient key is `foodmarket_ai_calls_<uid>_<YYYYMMDD>` (UTC), TTL clamps to next UTC midnight (deterministic daily rollover, not a 24h sliding window).
- Health-check WP-CLI command registered idiomatically as `wp foodmarket ai ping` (spec wrote `wp foodmarket:ai:ping` with colons — that works too via WP_CLI but space-subcommand is more idiomatic, and `wp` accepts it directly). Ping does NOT increment the rate counter — admin diagnostics shouldn't burn quota.
- Missing `ANTHROPIC_API_KEY` constant returns a clean error, no PHP warning. Verified by calling the helper with no constant defined.
- Real ping (`wp foodmarket ai ping`) returned `pong` in 1301ms after `define('ANTHROPIC_API_KEY', ...)` was added to `wp-config.php`.

### Sub-step 2 — Premium tier system (`inc/premium.php`)

- 4 helpers: `foodmarket_get_premium_tier`, `foodmarket_is_premium_vendor`, `foodmarket_tier_has_ai`, `foodmarket_tier_has_commission_discount`. The latter two are pure functions over the enum and used in capability + filter callbacks below.
- Capability `foodmarket_ai_tools` granted via `user_has_cap` filter — NOT by mutating roles. This keeps WordPress's `wp_roles` option untouched (so deactivating the theme cleanly removes the capability) and works seamlessly with `current_user_can()` / `user_can($id, $cap)`.
- Commission discount via `dokan_get_seller_percentage` filter. Returns 93 (vendor keeps 93%, platform takes 7%) when the product owner's tier is `saver` or `pro`; falls through to the default 90% otherwise. Seller is derived from `get_post($product_id)->post_author` since the filter doesn't pass `$seller_id` directly. Verified via `apply_filters()` for all 4 tier states; real-order test left for browser-level smoke.
- Admin UI: section "Foodmarket — Premium Tier" added to user-edit pages (`show_user_profile` + `edit_user_profile`) — visible only when the displayed user has the `seller` role. Save hook validates the enum + `current_user_can('edit_users')` guard so non-admins can't change their own tier even via crafted POST.
- Bulk action on `users.php` exposes 4 actions ("Assign tier: None/Saver/Smart/Pro") gated by the same admin capability.
- Dashboard chip ("PREMIUM · {TIER}") hooked into `dokan_dashboard_content_inside_before`. Tier-specific colors: Saver `#1565C0` (Material blue), Smart `#6B46C1` (deep violet — picked specifically distinct from Dokan-Tailwind's existing purple `#7047eb` to avoid visual confusion), Pro gold gradient `#F4C242 → #D49A1C` matching `--color-accent`.

### Sub-step 3 — Smart Discount Suggestions (`inc/ai-pricing.php` + `assets/js/ai-pricing.js`)

- AJAX endpoint `wp_ajax_foodmarket_ai_suggest_discount`: nonce-protected, capability-gated (`foodmarket_ai_tools`), rate-limit-gated.
- Prompt template renders the product context plus two computed signals: the vendor's own historical avg discount in this category (last 10 published products) and the marketplace-wide avg discount at this urgency level (50-product sample, bucketed critical/soon/normal). When data is sparse the prompt sends `unknown` instead of `0` so the AI gets a clean signal rather than a misleading number.
- JSON parse is tolerant of code fences (Haiku may wrap responses in ```json blocks) and surrounding prose. Discount % clamped to 0–99 server-side even if the AI returns out-of-range (defense in depth — the prompt asks for 10–70).
- Cache key is per-user-per-product (`foodmarket_ai_sugg_<uid>_<md5(product_id|title|price|date|category)>`) with 24h TTL. Different vendors get different suggestions for the same product because the vendor's avg is in the prompt — sharing a cache across vendors would be wrong. Marketplace avg cached at the bucket level (3 transients max, 1h TTL).
- Frontend panel hooked into `dokan_product_edit_after_pricing` at priority 5 so it renders BEFORE `custom-fields.php`'s "Foodmarket Fields" header (default priority 10). Smart/Pro see the active panel; None/Saver see an upgrade card. JS dispatches both `input` AND `change` events on the Discount field so `discount-calc.js` recomputes Sale Price correctly.
- Verified one live call: vendor3 (smart) + product 16 (Sourdough, expiry +1d, €5.00) returned `{"discount_pct":40,"reasoning":"Bakery items expire quickly; 40% discount aligns with marketplace urgency standards while maintaining vendor viability."}`. Second call with identical params returned `cached:true` instantly. Dev API cost: ~$0.0007 total across all Sub-step 3 verification.

### Sub-step 4 — Upgrade CTA + 3-tier landing page

- Dokan subpage `/dashboard/upgrade-premium/` registered via the `dokan_query_var_filter` + `dokan_load_custom_template` pair. Adding a new query var requires `wp rewrite flush` once — if the URL 404s on a fresh activation, that's the cause.
- Sidebar nav entry is tier-aware: `None` sees "✨ Become Premium", `Saver`/`Smart` see "✨ Upgrade to Pro", `Pro` sees no entry at all. Same tier-aware logic on the dashboard banner (full-width yellow gradient with 7-day dismiss).
- Landing page is markup-owned (`template-parts/upgrade-cta.php`): hero, 3-card grid with Pro card carrying a "Best value" gold ribbon + gradient background + gold CTA, value-math accordions (`<details>`), activation form (Name/Email/Plan are readonly, only note is freeform), and FAQ. Mobile breakpoint at 880px stacks the cards with Pro surfacing first (`order: -1`).
- Form is intentionally NOT a Stripe Checkout — Phase 8 has no billing. Submission stores 3 usermeta (`_foodmarket_premium_interest` timestamp, `_foodmarket_premium_interest_tier`, `_foodmarket_premium_interest_note`) and fires an admin email. The flow is framed as B2B "activation request — our team activates within 24 hours" — honest about the manual backend while reading as production-grade SaaS, not as beta/coming-soon. No "Q3 2026", "early-bird", or "Notify me when billing launches" language anywhere user-facing.
- Tier CTAs use `?tier=<saver|smart|pro>` query arg so deep links from the AI panel upgrade card (Saver → "Upgrade to Pro to unlock AI" pre-tags `tier=pro`) land on the form already configured for the right plan.

### Sub-step 5 — Smoke test + docs

End-to-end programmatic smoke test passed all 7 cases (tier listing, capability matrix, commission filter, rate-limit gate, cache hit, interest persistence, admin email). Manual browser checks for visual / Mailpit / real-order paths handed off to the user.

### Cosmetic fix discovered during Sub-step 4 (vendor flagged via screenshot)

`<select>` fields on the Dokan dashboard were vertically clipping descenders (the "p" in "Publish" was getting cut at the bottom). Cause: Dokan's `style.css` pins `select.dokan-form-control { height: 35px }` but our shared input/select rule sets `padding: 0.6rem 0.85rem` + `font-size: 0.95rem` + `line-height: 1.4` which requires ~42px of vertical room. Fix in `assets/css/dokan.css`: override with `height: auto !important; min-height: 2.5rem; line-height: 1.4 !important;` plus a custom SVG chevron via `background-image` (with `appearance: none`) so the native arrow doesn't eat into right-padding and the box can grow to fit. Body-level scope (`body.dokan-dashboard select`, etc.) + `!important` on geometry-critical properties wins the specificity war against the `dokan-tailwind.css` cascade. Earlier targeted fix (`.dokan-product-edit-form select`) didn't apply on this user's page because of cascade ordering — broadened selector is needed regardless.

### Files touched in Phase 8

**New:**
- `inc/ai-helpers.php` (~150 lines) — Anthropic API client + rate limit + WP-CLI ping
- `inc/premium.php` (~195 lines) — tier system + capability + commission filter + admin UI
- `inc/ai-pricing.php` (~265 lines) — Smart Discount AJAX endpoint + Dokan panel
- `inc/upgrade-cta.php` (~205 lines) — landing page subpage + banner + dismiss AJAX + interest handler
- `template-parts/upgrade-cta.php` (~165 lines) — landing page markup
- `template-parts/upgrade-banner.php` (~25 lines) — dismissable banner partial
- `assets/js/ai-pricing.js` (~140 lines) — AI panel client
- `assets/js/upgrade-cta.js` (~75 lines) — dismiss + tier-CTA-to-form coupling

**Modified:**
- `functions.php` — 4 new modules in the loader array
- `assets/css/dokan.css` — +475 lines: tier chips, AI panel + upgrade variant, banner, landing page (3-card grid + ribbon + accordions + form + FAQ), select chevron fix
- `style.css` — version bumped through 0.8.2 → 0.8.3 → 0.8.4 → 0.8.5 → 0.8.6 (one bump per sub-step)
- `wp-config.php` — user added `define('ANTHROPIC_API_KEY', 'sk-ant-...')`

**Plugins:** none. No template overrides beyond what was already in Dokan/WC scope.

### Why this isn't a Stripe Subscriptions build

The Anthropic API + tier capability + commission filter could be paid for via Stripe Subscriptions today, but we deliberately deferred:

1. **Validate demand first.** If interest signals come in lopsided (e.g., Saver outsells Pro 2:1) the platform actually loses money on premium — that flips the pricing math. The interest form gathers exactly that signal before we build billing.
2. **Stripe Connect for vendor splits is a Dokan Pro feature** (€149/yr). Dokan Lite + our manual payout model already covers commission. Adding Stripe Subscriptions for the marketplace's OWN tier revenue is a separate code path that's not the bottleneck right now.
3. The manual activation flow ("our team activates within 24 hours") is genuinely fine for ≤10 paying vendors. Beyond that the friction starts to compound, and that's the right moment to build self-serve checkout.

### Pre-launch action items added to CLAUDE.md

- [ ] Replace dev Anthropic API key with a production key on the production `wp-config.php`. Use a separate key from any other project so usage shows up cleanly in the Anthropic dashboard.
- [ ] Review tier pricing (Saver €99 / Smart €79 / Pro €149) with stakeholder before opening billing. Risk flag from spec: if Saver outsells Pro 2:1, raise Saver to €119 or trim its commission discount to 8% to protect platform margin.
- [ ] Decide whether to grandfather Phase 8 manual-activation vendors with early-bird pricing when self-serve billing ships (lifetime discount vs. one-time credit vs. no special treatment).
- [ ] Run `wp rewrite flush` once on production after the theme activates so `/dashboard/upgrade-premium/` resolves (one-time, only matters on first deploy).


---

## 2026-05-28 — Shop city filter + card location (theme v0.8.7)

Demo-prep work to make vendor **location** functional rather than decorative on the shop.

- **Product cards now show the vendor city** (`📍 City`) under the store name. `content-product.php` reads `foodmarket_get_vendor_city( author )` and also stamps a `data-fm-city` attribute on the `<li>` card.
- **City filter on the shop archive** — a `<select>` next to the existing urgency chips. Implemented **client-side**, mirroring the urgency filter: the dropdown is populated by JS from the distinct `data-fm-city` values present on the page, and `main.js` now AND-combines urgency + city when showing/hiding cards. Chose client-side over a `pre_get_posts` author-meta query for consistency with the urgency filter and because city lives in *user* meta (awkward to join against a product query). Trade-off: only filters the products on the current page — fine at this catalogue size, same limitation the urgency filter already had.
- The city control stays `hidden` until JS finds **more than one** city, so it never renders as a useless single-option dropdown (progressive enhancement — no JS, no broken control).
- **Seed data:** moved Coffee Factory (vendor 7) from Athens → Patras so the 5 visible products span Athens / Patras / Thessaloniki and the filter has real variety to demo.
- **Known limit:** city is free-text vendor meta, so reliable filtering depends on clean data. Fine for the seeded demo; productionising would mean normalising to a controlled list (dropdown or taxonomy) before any "near me" / distance feature.
