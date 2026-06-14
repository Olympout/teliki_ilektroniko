# Architecture Reference

Active design tokens, file structure, and public PHP/JS APIs of the `foodmarket-child` theme. Read this when working on templates, styles, or anything that touches the theme's contracts.

---

## Design Reference

**Too Good To Go** (https://www.toogoodtogo.com/en-us) — deep forest green primary, warm cream background, generously rounded cards, bold geometric headings, yellow accent for urgency / discount chips.

## CSS Variables (locked — `themes/foodmarket-child/style.css`)

```css
:root {
  --color-primary:      #004F37;   /* deep forest green — buttons, vendor name, normal expiry */
  --color-primary-dark: #00321F;   /* hover / active */
  --color-accent:       #F4C242;   /* warm yellow — discount chip */
  --color-background:   #FAF6EE;   /* warm cream — page bg */
  --color-surface:      #FFFFFF;   /* cards */
  --color-text:         #1A201D;
  --color-text-muted:   #6B7763;
  --color-critical:     #D6443D;   /* expires 1–2 days */
  --color-soon:         #E8843D;   /* expires 3–5 days */
  --color-normal:       #004F37;   /* expires 6+ days (= primary) */
  --font-heading: 'Space Grotesk', system-ui, sans-serif;
  --font-body:    'Sora',          system-ui, sans-serif;
  --radius:       16px;
  --radius-sm:    8px;
  --radius-pill:  999px;
  --shadow:       0 6px 24px rgba(0, 80, 60, 0.08);
  --shadow-hover: 0 12px 32px rgba(0, 80, 60, 0.14);
}
```

## Expiry Badge Logic (`template-parts/expiry-badge.php`)

- Critical (1-2 days): red badge, pulsing animation
- Soon (3-5 days): orange badge
- Normal (6+ days): green badge
- Show days remaining prominently on card

---

## Theme File Structure

```
foodmarket-child/
├── style.css
├── functions.php
├── index.php
├── header.php
├── footer.php
├── front-page.php
├── woocommerce/
│   ├── archive-product.php       ← shop / listing page
│   ├── single-product.php        ← product detail page
│   ├── content-product.php       ← product card
│   └── cart/
│       └── cart.php              ← cart override (custom thumbnail + overlay X)
├── dokan/                        ← Dokan overrides live HERE (not dokan-templates/)
│   ├── store.php
│   └── store-header.php
├── dokan-templates/              ← LEGACY empty folder — not used by Dokan (see decisions log)
├── template-parts/
│   ├── expiry-badge.php
│   ├── vendor-card.php
│   └── countdown-timer.php
├── assets/
│   ├── css/
│   │   ├── main.css
│   │   ├── home.css
│   │   ├── woocommerce.css
│   │   └── dokan.css
│   ├── js/
│   │   ├── main.js               ← sticky CTA, autocomplete a11y backfill
│   │   ├── countdown.js          ← only enqueued on is_product()
│   │   └── discount-calc.js      ← three-way binding on product-edit form
│   └── img/                      ← vendor banners + product photos (all ≤16KB)
└── inc/
    ├── custom-fields.php          ← expiry date field + sale_price fallback
    ├── expiry-logic.php           ← badge / urgency calculations
    ├── vendor-helpers.php         ← city / category helpers
    ├── vendor-registration.php    ← registration field hooks
    ├── ai-helpers.php             ← Anthropic API client + rate limit (Phase 8)
    ├── premium.php                ← tier system + commission filter + dashboard chip (Phase 8)
    ├── ai-pricing.php             ← Smart Discount AJAX endpoint + Dokan panel (Phase 8)
    └── upgrade-cta.php            ← /dashboard/upgrade-premium/ subpage + banner (Phase 8)
```

**Enqueue order (`functions.php`):** Google Fonts → child stylesheet → main.css → conditional WC/Dokan stylesheets. HPOS compatibility declared. `inc/*` modules auto-loaded.

**`dokan.css` is gated by:** `dokan_is_seller_dashboard() || dokan_is_store_page() || (is_account_page() && ! is_user_logged_in())`.

---

## Public PHP API (used by templates)

```php
foodmarket_get_expiry_status( $product_id )
// returns ['level' => critical|soon|normal|expired|null, 'days' => int|null, 'label' => string]

foodmarket_get_expiry_date( $product_id )
foodmarket_days_until_expiry( $product_id )
foodmarket_get_discount_percentage( $product_id )

foodmarket_get_vendor_city( $user_id )       // string
foodmarket_get_vendor_category( $user_id )   // WP_Term|null

// Phase 8 — premium tiers (inc/premium.php)
foodmarket_get_premium_tier( $user_id = null )         // 'none' | 'saver' | 'smart' | 'pro'
foodmarket_is_premium_vendor( $user_id = null )        // bool — tier != 'none'
foodmarket_tier_has_ai( $tier )                        // bool — 'smart' or 'pro'
foodmarket_tier_has_commission_discount( $tier )       // bool — 'saver' or 'pro'
foodmarket_tier_label( $tier )                         // human label

// Phase 8 — Anthropic API client (inc/ai-helpers.php)
foodmarket_call_anthropic( $system, $user, $args = [] )
// returns ['ok' => bool, 'text' => string, 'error' => string|null]
// $args keys: model (default 'claude-haiku-4-5'), max_tokens (512), temperature (0.3), timeout (15)

foodmarket_ai_rate_check( $user_id = 0, $limit = 0 )   // bool — true if under daily limit
foodmarket_ai_rate_increment( $user_id = 0 )           // int — new count (call only on success)
foodmarket_ai_rate_key( $user_id )                     // string — transient key

// Capabilities
current_user_can( 'foodmarket_ai_tools' )              // granted to sellers on smart + pro tiers
```

## WP-CLI commands (Phase 8)

- `wp foodmarket ai ping [--model=<model>]` — health check against Anthropic; prints round-trip time + response. Does NOT increment the rate counter.

## AJAX endpoints (Phase 8)

| Action | Nonce key | Capability | Endpoint URL |
|---|---|---|---|
| `foodmarket_ai_suggest_discount` | `_wpnonce` against `foodmarket_ai_suggest` | `foodmarket_ai_tools` | `admin-ajax.php` |
| `foodmarket_dismiss_upgrade_banner` | `_wpnonce` against `foodmarket_upgrade_dismiss` | seller role | `admin-ajax.php` |

## Phase 8 — Dokan subpage

URL: `/dashboard/upgrade-premium/` (registered via `dokan_query_var_filter`; requires `wp rewrite flush` once after theme activation).

## Stored Meta Keys

| Meta key | Where | Notes |
|---|---|---|
| `_foodmarket_expiry_date` | postmeta (product) | The ONLY custom price/expiry meta — `Y-m-d` |
| `_regular_price` | postmeta (product) | Native WC — used as "original" price |
| `_sale_price` | postmeta (product) | Native WC — computed from regular × (1 − discount/100) |
| `_foodmarket_vendor_city` | usermeta | Single text input from registration |
| `_foodmarket_vendor_category` | usermeta | `product_cat` term ID |
| `dokan_profile_settings.store_name` | usermeta (serialized) | Source of truth for `$store_user->get_shop_name()` |
| `_foodmarket_premium_tier` | usermeta | Phase 8 — enum: `none`/`saver`/`smart`/`pro` |
| `_foodmarket_premium_tier_set_at` | usermeta | Phase 8 — MySQL datetime, last tier change |
| `_foodmarket_premium_interest` | usermeta | Phase 8 — MySQL datetime, last activation request |
| `_foodmarket_premium_interest_tier` | usermeta | Phase 8 — enum: `saver`/`smart`/`pro` |
| `_foodmarket_premium_interest_note` | usermeta | Phase 8 — free-text note |
| `_foodmarket_premium_banner_dismissed_at` | usermeta | Phase 8 — MySQL datetime, 7-day re-show TTL |

**Important:** there is NO `_foodmarket_original_price` or `_foodmarket_discount_percentage` postmeta — both are derived from WC's native regular/sale fields. The "Discount %" field on the product-edit form is a UI input only, bound by `discount-calc.js`.

---

## Discount Calc Binding (`assets/js/discount-calc.js`)

Three-way bind on the product-edit form. Three input IDs participate:

- `_regular_price`
- `_sale_price`
- `_foodmarket_discount_percentage`

Cases covered:
1. discount → sale (sale = regular × (1 − discount/100))
2. regular → sale via existing discount
3. sale → discount recalc
4. sale ≥ regular → discount blank

Server-side fallback in `inc/custom-fields.php` computes `sale_price` if JS doesn't run.

---

## Cart Override (`woocommerce/cart/cart.php`)

First template that owns markup (not just CSS). Changes from WC default:

- `<th>` and `<td class="product-remove">` deleted entirely
- Remove link moved inside the thumbnail cell as absolutely-positioned overlay icon
- 24×24 white circle, top-right, inline SVG X
- `colspan` on cart actions row: 6 → 5
- Hover: X turns red and scales up
- Thumbnail: 72→84px, rounded corners, soft green-tinted drop shadow, hover lift

CSS in `assets/css/woocommerce.css` under `.fm-cart-thumb` block (~80 lines).

---

## Email Branding (options-only, no template overrides)

```
woocommerce_email_base_color            = #004F37
woocommerce_email_background_color      = #FAF6EE
woocommerce_email_body_background_color = #FFFFFF
woocommerce_email_text_color            = #1A201D
woocommerce_email_footer_text           = Smart Food Rescue --- rescuing good food across Greece. {site_title} | {site_url}
```

Affects every email registered in `WC()->mailer()` including all 12+ Dokan emails. Plain-text fallback is automatic via multipart MIME.

## Dokan Withdraw Defaults (`dokan_withdraw` option)

```
withdraw_methods       => [paypal, bank]
withdraw_limit         => 10          // € minimum
withdraw_order_status  => [wc-completed]   // NOT processing — protects against refund chargebacks
exclude_cod_payment    => ''
hide_withdraw_option   => 'off'
```

## Stripe Settings (`woocommerce_stripe_settings`)

Test mode keys are in the user's Stripe dashboard at https://dashboard.stripe.com/test/apikeys. Express checkout (Amazon Pay, Link) disabled, UPE restricted to card only. Rotate to `pk_live_*` / `sk_live_*` before launch.
