# Phase 8 — Premium Vendor Tiers + AI Smart Discount (MVP)

> **Status: ✓ Delivered 2026-05-27 — theme v0.8.6.** This doc is the original spec, kept for design rationale. For the as-built record (architectural decisions, deviations from spec, files touched) see the `2026-05-27 — Phase 8` entry in `docs/decisions-log.md`. Billing is still deferred to a later phase.

**Goal:** Launch a 3-tier premium membership where vendors can choose between a commission-only plan, an AI-tools plan, or a combined plan. Ship the AI Smart Discount Suggestions feature so the AI-bearing tiers have a real product to offer. **Validate vendor demand BEFORE building subscription/billing infrastructure** — billing deferred to Phase 9.

**Tools:** Claude Code + Anthropic API (Haiku 4.5)

**Sub-step approach:** 5 deliveries, each with its own feedback gate — same pattern that worked for Phases 4, 5, 7.

---

## Why 3 tiers (read before starting)

Different vendors have different pain points. Rather than guess which one to bundle, offer all three and let vendors self-select:

| Tier | What's included | Best for |
|---|---|---|
| **Saver** | 7% commission (vs 10% standard) + Premium badge | High-volume vendors (€5K+/mo gross) who want direct €€ savings |
| **Smart** | AI Smart Discount Suggestions + Premium badge | Small / mid vendors who struggle with pricing decisions |
| **Pro** | Both: AI + 7% commission + Premium badge + featured placement | Serious vendors who want the full stack |

**Phase 8 scope:**
- Build the tier system (data model + capability gating)
- Build the AI Smart Discount feature (the only buildable "product" — commission reduction and badge are just config flags)
- Build the landing page that lets vendors compare all 3 tiers and express interest
- NO billing yet — tier is admin-flagged manually; vendors express interest via form

**Explicitly NOT in Phase 8:**
- Photo → product listing (AI vision) — cut on user request
- Auto-translation EL↔EN — out of scope
- Sales analytics in natural language — out of scope
- Subscription billing / Stripe Checkout — deferred to Phase 9
- Featured placement (Pro tier benefit) — listed in landing page but not implemented yet; Phase 9 task

---

## Proposed Pricing (user to confirm before Step 4)

| Tier | Monthly price | Annual price (save 2 months) |
|---|---|---|
| Saver | **€99** | €990 |
| Smart | **€79** | €790 |
| Pro | **€149** | €1,490 |

**Pricing rationale:**
- **Saver €99** — break-even for vendor at ~€3,300/mo gross (vendor saves €99 in commission). Lower price than Pro because there's no AI upside.
- **Smart €79** — most accessible entry point. Targets vendors who can't yet justify Saver's commission math but still want a tool that helps.
- **Pro €149** — premium price for the bundle. Vendor at €5K/mo gross saves €150 in commission alone, making the AI effectively free. **Highest expected uptake** because it's the clear value pick.

Adjustable knobs (mark your choice in Sub-step 4):
- Could simplify by making Saver and Smart both €99
- Could push Pro to €199 if Pro economics need protection
- Could add annual prepay discount

---

## Decisions to lock in before Claude Code starts

| Decision | Choice for Phase 8 | Why |
|---|---|---|
| **Billing in Phase 8?** | No — manual admin tier assignment | Validate tier demand before billing build |
| **Data model** | Single field `_foodmarket_premium_tier` (string: `none` / `saver` / `smart` / `pro`) | Future-proof; binary flag won't carry tier info |
| **API key storage** | `wp-config.php` `define('ANTHROPIC_API_KEY', '...')` | Never in DB, never in repo |
| **Model** | `claude-haiku-4-5` | Fast, cheap (~$0.001 per suggestion) |
| **Rate limit** | 50 AI calls / vendor / day | Cheap insurance against bugs / abuse |
| **HTTP client** | `wp_remote_post()` | Native WP, no curl/Guzzle dependency |
| **Cache duration** | 24h transient per product suggestion | Prevents redundant API calls |
| **AI feature scope** | ONLY Smart Discount Suggestions | Photo→listing / translation / analytics out of scope |
| **Subscription pricing** | Saver €99 / Smart €79 / Pro €149 monthly | _User to confirm_ — display only, no billing yet |
| **Featured placement (Pro)** | Listed in landing page only — implementation deferred to Phase 9 | Don't block on this; can be sold as "coming with billing launch" |

User must provide their Anthropic API key (https://console.anthropic.com/) and add it to `wp-config.php` before Step 3.

---

## Sub-step 1 — AI Infrastructure

**Goal:** A single reusable helper that talks to the Anthropic API correctly, with rate limiting and error handling. Nothing user-facing yet.

### Tasks

1. Create `inc/ai-helpers.php` — auto-loaded via `functions.php`
2. Define helper: `foodmarket_call_anthropic( $system, $user, $args = [] )`
   - Args: `model` (default `claude-haiku-4-5`), `max_tokens` (default 512), `temperature` (default 0.3 — pricing wants determinism)
   - Returns: `['ok' => bool, 'text' => string, 'error' => string|null]`
   - Reads key from `ANTHROPIC_API_KEY` constant; returns clean error if missing
   - Uses `wp_remote_post( 'https://api.anthropic.com/v1/messages', [...] )`
   - Headers: `x-api-key`, `anthropic-version: 2023-06-01`, `content-type: application/json`
   - Body: `{ model, max_tokens, system, messages: [{role: 'user', content: $user}] }`
   - Logs errors via `error_log( '[foodmarket-ai] ' . $error )`
3. Add rate-limit helper: `foodmarket_ai_rate_check( $user_id, $limit = 50 )`
   - Stores per-user-per-day counter in transient `foodmarket_ai_calls_<user_id>_<YYYYMMDD>`
   - Increments on success only (failed calls don't count)
   - Returns `true` if under limit, `false` if over
4. Add health-check WP-CLI command: `wp foodmarket:ai:ping` — calls API with a trivial prompt, prints response

### Done When
- `wp foodmarket:ai:ping` returns a real Haiku response in under 3 seconds
- Rate limit transient increments and gates calls correctly (test by lowering limit to 2 temporarily)
- Missing/invalid API key produces a clean error, not a PHP warning

### Files touched
- `inc/ai-helpers.php` (new — ~120 lines)
- `functions.php` (load new module + register WP-CLI command if `defined('WP_CLI')`)

---

## Sub-step 2 — Premium Tier System

**Goal:** A tier-aware membership system where each seller is one of: `none`, `saver`, `smart`, or `pro`. Admin can set tier manually. Capabilities and commission discount derive from tier.

### Tasks

1. Create `inc/premium.php` — auto-loaded
2. Data model — usermeta `_foodmarket_premium_tier` (string, one of `none`/`saver`/`smart`/`pro`). Default: `none`.
3. Add helpers:
   - `foodmarket_get_premium_tier( $user_id = null )` → returns string
   - `foodmarket_is_premium_vendor( $user_id = null )` → returns true if tier != `none`
   - `foodmarket_tier_has_ai( $tier )` → `in_array($tier, ['smart', 'pro'])`
   - `foodmarket_tier_has_commission_discount( $tier )` → `in_array($tier, ['saver', 'pro'])`
4. Register custom capability `foodmarket_ai_tools`:
   - On `user_has_cap` filter: grant if `foodmarket_tier_has_ai( $tier )` AND user has `seller` role
5. **Commission discount filter** — `dokan_get_seller_percentage` filter:
   - If `foodmarket_tier_has_commission_discount( $tier )` → return 93 (vendor gets 93%, platform gets 7%)
   - Otherwise return default (90%, i.e. 10% commission)
   - **CRITICAL:** test this on a real order before locking — Dokan's commission filter has historically had edge cases
6. Admin UI hook on `edit_user_profile` + `show_user_profile` (for seller role only):
   - Section: "Foodmarket — Premium Tier"
   - Dropdown: `<select>` with options None / Saver / Smart / Pro
   - Read-only: "Tier set on" timestamp
7. Save hook on `edit_user_profile_update` + `personal_options_update`:
   - Validates tier against the 4 allowed values
   - Saves to `_foodmarket_premium_tier` + sets `_foodmarket_premium_tier_set_at` timestamp
   - Only admins can change (`current_user_can('edit_users')`)
8. Add bulk action on `users.php`:
   - "Assign tier: Saver", "Smart", "Pro", "None"
   - 4 separate actions; only visible to admins
9. Add tier badge in Dokan dashboard sidebar header:
   - Hook: `dokan_dashboard_content_inside_before`
   - Tier-specific chip: Saver = blue, Smart = purple, Pro = gold gradient
   - "PREMIUM · {TIER}" text format

### Done When
- Admin can set any seller's tier to one of None/Saver/Smart/Pro
- Bulk action works on multi-select
- `current_user_can('foodmarket_ai_tools')` returns true ONLY for Smart and Pro tiers
- A real test order placed by a Saver-tier or Pro-tier vendor shows 93/7 commission split in `wp_dokan_orders` (verify after Step 5 smoke test)
- A test order from None or Smart tier vendor stays at 90/10 split
- Dokan dashboard shows tier-specific chip for premium vendors
- Non-admin can't change tier

### Files touched
- `inc/premium.php` (new — ~280 lines: data model, helpers, capability, commission filter, admin UI, bulk actions, dashboard badge)
- `assets/css/dokan.css` (+45 lines for tier-specific badges — `.fm-tier-saver`, `.fm-tier-smart`, `.fm-tier-pro`)
- `style.css` (version bump 0.7.2 → 0.8.0)
- `functions.php` (load new module)

### Stored meta
- `_foodmarket_premium_tier` (usermeta, enum string)
- `_foodmarket_premium_tier_set_at` (usermeta, MySQL datetime)

---

## Sub-step 3 — Smart Discount Suggestions (the AI feature)

**Goal:** Smart-tier and Pro-tier vendors see a "Suggest discount" button on the product-edit form. Click → AI thinks → button fills the Discount % field with a recommendation + one-sentence rationale.

### Tasks

1. Create `inc/ai-pricing.php` — auto-loaded
2. Server-side AJAX endpoint: `wp_ajax_foodmarket_ai_suggest_discount`
   - Nonce-protected
   - Capability check: `current_user_can('foodmarket_ai_tools')` (i.e. Smart or Pro tier only)
   - Rate-limit check via Step 1 helper
   - Inputs (POST): `product_id` (optional), `title`, `category_term_id`, `regular_price`, `expiry_date`
   - Computes context: `days_until_expiry`, vendor's avg discount in this category (last 10 products), marketplace avg discount at this urgency level
   - Builds prompt (see below)
   - Calls `foodmarket_call_anthropic()`
   - Parses JSON response: `{discount_pct: int, reasoning: string}`
   - Caches result for 24h in transient
   - Returns `{success: bool, discount_pct: int, reasoning: string}` as JSON
3. Prompt template (in `inc/ai-pricing.php`):
   ```
   System: You are a pricing assistant for a near-expiry food marketplace
   in Greece. Suggest a discount percentage that maximizes sell-through
   while preserving vendor margin. Always respond in valid JSON.

   User: Product: {title}
   Category: {category_name}
   Days until expiry: {days}
   Regular price: €{regular_price}
   Vendor's historical avg discount for this category: {vendor_avg}%
   Marketplace avg discount at this urgency level: {market_avg}%

   Respond with: {"discount_pct": <integer 10-70>, "reasoning": "<one
   sentence in English, max 20 words>"}
   ```
4. Frontend on Dokan product-edit form:
   - Inject a "✨ AI Suggestion" panel above the existing "Foodmarket Fields" header
   - Visible ONLY if `current_user_can('foodmarket_ai_tools')` (Smart or Pro tier)
   - Button: "Suggest discount %"
   - On click: spinner → POST → display suggestion + "Apply" button → fills `#_foodmarket_discount_percentage` and triggers `change` event so `discount-calc.js` recomputes sale price
   - Friendly errors for rate-limit and API failures
5. For Saver-tier vendor or None-tier vendor: panel slot is replaced by a compact "AI Smart Discount — included with Smart and Pro tiers" card with a "Upgrade →" button → goes to landing page from Step 4

### Done When
- Smart-tier and Pro-tier vendors can click "Suggest discount" and see a real AI suggestion within 3 seconds
- Saver-tier vendor sees the upgrade prompt (NOT the AI panel) — important: Saver pays for premium but doesn't get AI
- None-tier vendor sees the upgrade prompt
- Applied suggestion cascades through discount-calc.js to set sale price correctly
- Cache hit on same request within 24h returns instantly
- Rate limit hit shows friendly message
- No PHP warnings or fatal errors in `wp-content/debug.log` after 5 test calls per tier

### Files touched
- `inc/ai-pricing.php` (new — ~250 lines)
- `assets/js/ai-pricing.js` (new — ~120 lines)
- `assets/css/dokan.css` (+50 lines for `.fm-ai-panel` block)

---

## Sub-step 4 — Vendor Upgrade CTA + 3-Tier Landing Page

**Goal:** Non-premium vendors see multiple, hard-to-miss "Become a Premium Vendor" entry points. Clicking any of them lands on a landing page showing **all 3 tiers side-by-side** and lets vendors express interest in their chosen tier.

### CTA placements (visible ONLY to None-tier sellers)

1. **Dashboard banner** — full-width banner at top of Dokan dashboard
   - Hook: `dokan_dashboard_content_before`
   - Yellow gradient (`--color-accent`), heading "Choose your Premium plan — AI tools, lower commission, or both"
   - "Compare plans →" button
   - Dismissable per-session (usermeta `_foodmarket_premium_banner_dismissed_at`, re-shows after 7 days)
2. **Sidebar menu item** — "✨ Become Premium" entry, top of nav
3. **Inline prompt on product-edit** — replaces AI panel slot (built in Sub-step 3)

For Saver-tier vendors: smaller "Upgrade to Pro to unlock AI" banner inside the AI panel slot — they're already premium but missing AI.

### Landing page content (`template-parts/upgrade-cta.php`)

Page slug: `/dashboard/upgrade-premium/`.

**Section 1 — Hero**
```
Smart Food Rescue Premium
Three plans. Choose what fits your business.

[Compare plans below ↓]
```

**Section 2 — 3-tier comparison cards** (responsive grid)

| Card | Saver | Smart | Pro (recommended) |
|---|---|---|---|
| **Tagline** | Lower commission | AI-powered pricing | Everything |
| **Price** | €99/month | €79/month | €149/month |
| **Reduced commission (10% → 7%)** | ✓ | ✗ | ✓ |
| **AI Smart Discount Suggestions** | ✗ | ✓ | ✓ |
| **Premium Vendor Badge** | ✓ | ✓ | ✓ |
| **Featured Placement** | ✗ | ✗ | ✓ (launching Phase 9) |
| **Priority Support** | ✗ | ✗ | ✓ |
| **CTA** | [Notify me — Saver] | [Notify me — Smart] | [Notify me — Pro] |

- Pro card has a "Best value" yellow ribbon
- Each CTA button is tier-specific and opens the interest form pre-tagged with that tier
- Below the cards: small note "Billing launches Q3 2026. Sign up now to be notified and lock in early-bird pricing."

**Section 3 — Per-tier value math** (3 mini-sections, accordions)

Saver section:
> Save 3% on every sale. Break-even at €3,300/month gross — vendors above that earn back the subscription and beyond.

Smart section:
> The AI considers your category, expiry urgency, and your past pricing to suggest the optimal discount. Saves time, reduces food waste, increases sell-through.

Pro section:
> Save on commission AND unlock AI. Best-value pick for vendors who want both immediate savings and long-term tools. Includes featured placement in shop archive (launching with billing).

**Section 4 — Interest form**
- Name + Email (pre-filled if logged in)
- Hidden field: chosen tier (set by which CTA button was clicked)
- Optional textarea: "What would convince you to subscribe?"
- Submit → stores in usermeta:
  - `_foodmarket_premium_interest` (timestamp)
  - `_foodmarket_premium_interest_tier` (string — which tier they chose)
  - `_foodmarket_premium_interest_note` (text)
- Fires admin email

**Section 5 — FAQ (4 questions)**
- "When does billing launch?" → "Once we have 10+ interested vendors across the tiers."
- "Can I switch tiers later?" → "Yes — change anytime when billing launches."
- "Will my data be used to train AI?" → "No. Each suggestion request is stateless. We don't share vendor data with Anthropic."
- "Free trial?" → "30-day free trial for early-bird signups when billing launches."

### Tasks

1. Create `inc/upgrade-cta.php` (~250 lines):
   - Dashboard subpage registration at `upgrade-premium`
   - Banner + sidebar hooks
   - Form submission handler (nonce-protected, capability-checked — i.e., only seller role can submit)
   - Dismiss AJAX endpoint
   - Admin email helper
2. Create `template-parts/upgrade-cta.php` — full landing page
3. Create `template-parts/upgrade-banner.php` — reusable banner partial
4. Style in `assets/css/dokan.css`:
   - `.fm-upgrade-banner` (~40 lines)
   - `.fm-upgrade-page` with 3-card grid (~200 lines)
   - `.fm-tier-card` with Pro variant having `.fm-tier-card--pro` accent
   - "Best value" ribbon styling
5. Banner dismiss handler

### Done When
- Non-premium seller sees the upgrade banner at top of Dokan dashboard
- Banner dismissable; re-appears after 7 days
- "✨ Become Premium" entry in Dokan sidebar
- Clicking any CTA lands on `/dashboard/upgrade-premium/`
- Landing page renders 3 tier cards side-by-side; mobile-responsive (cards stack)
- Pro card has visually distinct "Best value" ribbon
- Each tier CTA opens interest form pre-tagged with that tier
- Form submission stores interest with tier choice + fires admin email (Mailpit-verified)
- Saver-tier seller sees a smaller "Upgrade to Pro" prompt (not the full banner) — they're partially premium
- Smart-tier seller sees a smaller "Add commission discount — upgrade to Pro" prompt
- Pro-tier seller sees NO upgrade CTAs anywhere
- Admin can list interest signals broken down by tier:
  ```
  wp user list --meta_key=_foodmarket_premium_interest_tier --meta_value=pro
  ```

### Files touched
- `inc/upgrade-cta.php` (new)
- `template-parts/upgrade-cta.php` (new)
- `template-parts/upgrade-banner.php` (new)
- `assets/css/dokan.css` (+240 lines for banner + 3-tier page + ribbon + per-tier accents)

### Stored
- `_foodmarket_premium_interest` (usermeta, datetime)
- `_foodmarket_premium_interest_tier` (usermeta, enum: saver/smart/pro)
- `_foodmarket_premium_interest_note` (usermeta, text)
- `_foodmarket_premium_banner_dismissed_at` (usermeta, datetime)

---

## Sub-step 5 — Smoke Test + Feedback Gate

**Goal:** End-to-end verification across ALL 3 tiers + write decisions log entry.

### Tasks

Set up 4 test vendors (use existing seed vendors):
- vendor1 (Sunrise Bakery) → tier `none` (control)
- vendor2 (Green Bowl Cafe) → tier `saver`
- vendor3 (Olive Table) → tier `smart`
- coffeefactory → tier `pro`

Assign tiers via the admin user-edit screen (verify the dropdown works), then run these tests:

1. **None tier (vendor1):**
   - Sees upgrade banner on dashboard ✓
   - "✨ Become Premium" in sidebar ✓
   - Product-edit shows AI panel slot replaced with "Upgrade" prompt ✓
   - Landing page shows all 3 tier cards ✓
2. **Saver tier (vendor2):**
   - No big upgrade banner (already premium)
   - "PREMIUM · SAVER" badge in dashboard ✓
   - Product-edit shows compact "Upgrade to Pro for AI" prompt ✓
   - Test order: place order, verify `wp_dokan_orders` shows 93/7 split ✓
3. **Smart tier (vendor3):**
   - "PREMIUM · SMART" badge ✓
   - Product-edit shows AI panel — click "Suggest discount" → real response < 3s ✓
   - Apply suggestion → sale price updates correctly ✓
   - Test order: commission stays at 90/10 (Smart doesn't include commission discount) ✓
   - Compact "Upgrade to Pro for commission discount" prompt visible ✓
4. **Pro tier (coffeefactory):**
   - "PREMIUM · PRO" gold badge ✓
   - AI panel works ✓
   - NO upgrade prompts anywhere ✓
   - Test order: 93/7 split + AI was used ✓
5. **Rate limit test:** lower limit to 3, hit it on vendor3, confirm friendly error
6. **Cache test:** same product on vendor3 — second click instant, no API call
7. **Interest form test:** vendor1 submits interest for each tier (3 separate submissions) → 3 admin emails fired (verify in Mailpit), 3 stored entries with different tier values

WP-CLI verification:
```
wp user list --meta_key=_foodmarket_premium_tier --fields=user_login,_foodmarket_premium_tier
wp user list --meta_key=_foodmarket_premium_interest_tier --fields=user_login,_foodmarket_premium_interest_tier
```

After all tests pass:
- Restore rate limit to 50
- Write decisions log entry in `docs/decisions-log.md`
- Update `docs/architecture.md` with new APIs + meta keys
- Update `docs/seed-data.md` with the tier-assigned test vendors
- Add to "Pre-launch action items" in CLAUDE.md:
  - [ ] Add real `ANTHROPIC_API_KEY` to production `wp-config.php`
  - [ ] Review tier pricing with stakeholder before Phase 9 billing launch
  - [ ] Decide whether to grandfather Phase 8 interest-signers with early-bird pricing

### Done When
- All 7 test cases pass
- Decisions log entry written
- `style.css` version bumped to **0.8.0**
- Architecture, seed-data, CLAUDE.md updated

---

## Phase 8 — Done When (rollup)

- [x] Step 1: AI helper module + rate limit + WP-CLI health check
- [x] Step 2: Premium tier system (4-value enum) + commission filter + admin UI + dashboard badge
- [x] Step 3: Smart Discount Suggestion feature gated by AI-bearing tiers
- [x] Step 4: Vendor upgrade CTA + 3-tier landing page + tier-tagged interest form
- [x] Step 5: Smoke tested across all 4 tier states + docs updated

---

## Phase 8 — Files Touched (summary)

**New:**
- `inc/ai-helpers.php`
- `inc/premium.php` (tier system + commission filter)
- `inc/ai-pricing.php`
- `inc/upgrade-cta.php`
- `template-parts/upgrade-cta.php` (3-tier landing page)
- `template-parts/upgrade-banner.php`
- `assets/js/ai-pricing.js`

**Modified:**
- `functions.php` (load 4 new modules, register WP-CLI command)
- `assets/css/dokan.css` (+380 lines: tier badges + AI panel + banner + landing page + ribbon)
- `style.css` (version 0.7.2 → 0.8.0)
- `wp-config.php` (user adds `ANTHROPIC_API_KEY` constant)

**Plugins:** none.

**No template overrides.** No changes to WooCommerce or Dokan core templates.

---

## Phase 8 — Cost Estimate (Anthropic API)

At Haiku 4.5 pricing and ~250 input + 80 output tokens per suggestion:
- **Per suggestion:** ~$0.0005 (less than 1/10 of a cent)
- **100 vendors × 20 suggestions/month:** ~$1/month
- **1000 vendors × 20 suggestions/month:** ~$10/month

AI cost is negligible vs subscription revenue.

---

## Phase 8 — Economics Sanity Check

Assume Phase 9 launches with billing and the marketplace converts 10 vendors total across tiers, evenly split:

| Tier | Vendors | Sub revenue/mo | Avg vendor gross/mo | Commission earned/mo (vs 10% baseline) | Net platform/mo |
|---|---|---|---|---|---|
| Saver | 4 | €396 | €4,000 | €1,120 (vs €1,600 = −€480 loss) | **−€84** |
| Smart | 3 | €237 | €2,500 | €750 (no change) | **+€237** |
| Pro | 3 | €447 | €5,000 | €1,050 (vs €1,500 = −€450 loss) | **−€3** |
| **Total** | **10** | **€1,080** | — | — | **+€150/mo** |

Platform earns ~€150/mo from 10 paid vendors **on top of baseline commission**. Marginal. The win comes from:
1. **Vendor retention** — premium vendors churn less
2. **Vendor growth** — AI tools and badge may help them sell more (untested assumption)
3. **Acquisition** — clear pricing tiers attract vendors who'd otherwise have stayed on the fence

**Risk flag:** if Saver outsells Pro 2:1, the platform actually loses money on premium. Consider raising Saver to €119/mo or lowering its commission discount to 8% to protect margin.

---

# Future Phases (preview — NOT part of Phase 8)

## Phase 9 — Subscription Billing + Featured Placement

After Phase 8 validates demand (target: 10+ interest signals across tiers), build:

- Self-serve checkout for each tier (Stripe Checkout via either Paid Memberships Pro or WC Subscriptions — decision in Phase 9 kickoff)
- Tier upgrade / downgrade / cancel flow
- Featured placement query mod for Pro-tier vendors
- Grandfathering: Phase 8 manual-flagged vendors → migrated to "complimentary" billing records
- Email automations for tier changes + churn risk

Sub-step plan to be drafted at start of Phase 9.

## Phase 10 — Additional AI Features (speculative)

Only after Phase 9 converts ≥5 paying vendors and they're actively using Smart Discount:

- Bulk Discount Suggestions across the catalog
- (AI Product Listing from Photo — cut, listed for reference only)
- (Auto-translation EL↔EN — possible Tourist-market expansion)
- (Sales Analytics in NL — possible)

---

## How to feed this to Claude Code

1. Confirm the 3 pricing numbers (€99 / €79 / €149) — or substitute your own.
2. Open Claude Code in the project root.
3. Tell it: *"Διάβασε το `docs/phase-8-ai-vendor-tools.md` και ξεκίνα από το Sub-step 1. Σταμάτα μετά από κάθε sub-step για feedback gate."*
4. Confirm decisions in the "Decisions to lock in" table before Claude starts coding.
5. After each sub-step's "Done When" passes, give explicit go-ahead before moving to the next.
6. At Step 4, review the landing-page copy (tier descriptions, FAQ, pricing) before merging.
