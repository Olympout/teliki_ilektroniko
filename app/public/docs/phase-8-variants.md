# Phase 8 — Three Variant Plans (historical — decision made)

> **DECISION (2026-05-27):** Instead of picking one plan, all 3 are offered as separate tiers so vendors self-select. See `docs/phase-8-ai-vendor-tools.md` for the active 3-tier spec (Saver / Smart / Pro). This doc is kept as historical decision rationale.

Three alternative scoping plans for the Premium Vendor tier at **€150/month**. Pick one before kicking off Sub-step 1 in `docs/phase-8-ai-vendor-tools.md`. The main spec will then be refined to match.

All three variants share the same foundation:
- Premium flag (`_foodmarket_premium` usermeta) + admin toggle + bulk action
- "Become a Premium Vendor" CTA placements (dashboard banner + sidebar entry)
- Landing page at `/dashboard/upgrade-premium/` describing the privileges
- Interest form (no billing yet — Phase 9)
- Premium badge on store + product cards

The variants differ only in **what the premium tier unlocks**.

---

## Plan A — Commission Reduction Only

### What premium unlocks
- **Reduced commission: 10% → 7%** on every sale
- Premium badge (yellow chip on store + product cards)
- Optional: priority support (process-only, no code)

### Vendor value math
| Monthly gross | Old commission (10%) | New commission (7%) | Saved | Net after €150 sub |
|---|---|---|---|---|
| €1,500 | €150 | €105 | €45 | **−€105 (loss)** |
| €3,000 | €300 | €210 | €90 | **−€60 (loss)** |
| €5,000 | €500 | €350 | €150 | **€0 (break-even)** |
| €8,000 | €800 | €560 | €240 | **+€90 profit** |
| €12,000 | €1,200 | €840 | €360 | **+€210 profit** |

**Conclusion:** only attractive to vendors above €5K/mo gross. Below that, premium loses them money.

### Platform value math
At 10 paying premium vendors averaging €5K/mo:
- Sub revenue: 10 × €150 = **€1,500/mo**
- Lost commission: 10 × €5,000 × 3% = **€1,500/mo**
- **Net: €0** — exactly break-even before any operational cost

Platform only wins if (a) premium vendors INCREASE their gross because they're more committed, or (b) premium attracts vendors who wouldn't have joined the platform otherwise.

### Build scope
**3 sub-steps** (smallest of the three plans):
1. **Premium flag system** — usermeta, capability, admin toggle, bulk action, badge — same as variant B/C
2. **Commission filter** — `dokan_get_seller_percentage` filter that reads `_foodmarket_premium` and returns 7 instead of 10. ~15 lines of PHP. Verify on real test order.
3. **Upgrade CTA + landing page** — same as variant B/C minus AI-related copy

### Files touched
**New:**
- `inc/premium.php` (flag + capability + commission filter)
- `inc/upgrade-cta.php`
- `template-parts/upgrade-cta.php`
- `template-parts/upgrade-banner.php`

**Modified:**
- `functions.php` (load 2 new modules)
- `assets/css/dokan.css` (+260 lines: badge + banner + page + pill)
- `style.css` (0.7.2 → 0.8.0)

**No AI integration. No Anthropic API key needed. No JS work.**

### Pros
- Simplest to ship — maybe a week of work
- Deterministic, no API failures, no rate limiting headaches
- Easy to explain to vendors ("save 3% commission")
- Reversible — flip a flag, vendor reverts to 10%

### Cons
- **Zero differentiation.** Any marketplace can do tiered commission.
- **Platform takes the hit financially.** Sub revenue offsets commission loss only at scale.
- **No "wow" feature** to drive vendor signups or PR
- Doesn't address vendors' actual pain point (pricing guesswork)

### When this variant makes sense
You already have vendors begging for commission discounts. Premium is a customer-retention tool, not a growth tool.

---

## Plan B — AI Smart Discount Only

### What premium unlocks
- **AI Smart Discount Suggestions** on every product (Anthropic Haiku-backed)
- Premium badge (yellow chip on store + product cards)
- Commission stays at 10% for everyone

### Vendor value math
Different value model — there's no direct euro saving. The AI's value comes from:
- **Sell-through gains** (vendor sells 80% of near-expiry stock instead of 60% = real €€ recovered from waste)
- **Time savings** (vendor doesn't agonize over pricing)
- **Confidence** (vendor trusts a recommendation more than their own guess on slow days)

Hard to put a precise euro number on it. For a bakery rescuing €500/week of would-otherwise-be-waste:
- 20% better sell-through = +€100/week recovered = €400/month
- At €150/month subscription = **€250/month net upside** if AI delivers as promised

**Risk:** if the AI doesn't visibly improve sell-through, vendor churns within 2 months.

### Platform value math
At 10 paying premium vendors:
- Sub revenue: 10 × €150 = **€1,500/mo**
- AI API cost: ~€10/mo total (Haiku is cheap)
- Commission stays at 10% — no offset
- **Net: ~€1,490/mo pure margin**

Way better margin than Plan A for the platform.

### Build scope
**5 sub-steps** (current main spec):
1. AI infrastructure (helper + rate limit + WP-CLI ping)
2. Premium flag system
3. Smart Discount Suggestions feature (the AI work)
4. Upgrade CTA + landing page
5. Smoke test + decisions log

### Files touched
**New:**
- `inc/ai-helpers.php`
- `inc/premium.php`
- `inc/ai-pricing.php`
- `inc/upgrade-cta.php`
- `template-parts/upgrade-cta.php`
- `template-parts/upgrade-banner.php`
- `assets/js/ai-pricing.js`

**Modified:**
- `functions.php` (load 4 new modules + WP-CLI command)
- `assets/css/dokan.css` (+305 lines)
- `style.css` (0.7.2 → 0.8.0)
- `wp-config.php` (user adds `ANTHROPIC_API_KEY`)

### Pros
- **Differentiated product.** "AI-powered pricing for food rescue" is a strong tagline.
- **High platform margin** — sub revenue is mostly pure margin
- **Real vendor pain point solved** (pricing guesswork)
- Foundation for Phase 10 expansion (more AI features) is already laid

### Cons
- **Hard sell at €150/month.** Vendor doing €1500/mo gross sees no direct euro saving — they need to trust that AI will improve their sell-through.
- AI integration adds complexity (API key management, rate limiting, error handling, prompt quality, drift)
- Vendor expectations management — AI is "smart" but not magic; bad suggestions will erode trust
- Requires Anthropic API key + ongoing API costs (trivial, ~€10/mo, but operational)

### When this variant makes sense
You believe vendors' #1 problem is pricing, not commission. You want a differentiated story and platform margin over short-term vendor acquisition.

---

## Plan C — Both: AI + Commission Reduction

### What premium unlocks
- **AI Smart Discount Suggestions** (from Plan B)
- **Reduced commission: 10% → 7%** (from Plan A)
- Premium badge
- Optional: priority support, featured placement

### Vendor value math
Combines both value streams:
- Direct savings from commission reduction (works for €5K+/mo vendors)
- Indirect gains from AI sell-through improvement (works for everyone)

| Monthly gross | Commission saved | + AI uplift (est. 10% sell-through gain) | Net after €150 sub |
|---|---|---|---|
| €1,500 | €45 | ~€50 | **−€55** |
| €3,000 | €90 | ~€100 | **+€40** |
| €5,000 | €150 | ~€170 | **+€170** |
| €8,000 | €240 | ~€270 | **+€360** |

**Conclusion:** attractive from ~€2,500/mo gross upward — meaningfully lower threshold than Plan A's €5K break-even.

### Platform value math
At 10 paying premium vendors averaging €5K/mo:
- Sub revenue: 10 × €150 = **€1,500/mo**
- Lost commission: 10 × €5,000 × 3% = **€1,500/mo**
- AI API cost: ~€10/mo
- **Net: −€10/mo** (effectively break-even)

Same financial trap as Plan A: platform doesn't actually profit from the subscription unless premium vendors increase their gross above the baseline. With AI in the bundle, increased gross is more plausible (better sell-through = more orders), but it's an assumption.

### Build scope
**5 sub-steps** — same as Plan B, with one addition to Sub-step 2:
- Plan B Sub-step 2 (Premium flag system) **+ commission filter** (~15 extra lines of PHP, same module)

Total work: ~5% more than Plan B.

### Files touched
Same as Plan B, with one extra block in `inc/premium.php` for the `dokan_get_seller_percentage` filter.

### Pros
- **Strongest value prop** of the three — works for both small and large vendors
- Easy to market: "save commission AND get AI tools"
- Reasonable conversion threshold (~€2,500/mo gross)

### Cons
- **Worst platform economics** — sub revenue and commission loss roughly cancel, net margin near zero pre-AI-cost
- Locks in commission discount that's hard to roll back if economics don't work
- Marginal extra build complexity (~15 lines)

### When this variant makes sense
You want the strongest acquisition story and are willing to accept break-even platform economics in year 1 to build vendor base and lock in retention. You believe vendor LTV will exceed acquisition cost long-term.

### Variant C-lite (alternative)
To fix the platform economics:
- Smaller commission reduction (10% → 9%) — platform gives up 1%, not 3%
- OR: cap the commission reduction at the first €X/mo of gross
- OR: raise subscription to €200-€250/mo to absorb the commission gap

Worth considering before locking in C as-is.

---

## Side-by-side Summary

| Dimension | Plan A (Commission) | Plan B (AI) | Plan C (Both) |
|---|---|---|---|
| **Premium includes** | 7% commission + badge | AI suggestions + badge | Both + badge |
| **Build sub-steps** | 3 | 5 | 5 |
| **New files** | 4 | 7 | 7 |
| **New plugins** | 0 | 0 | 0 |
| **External API** | None | Anthropic | Anthropic |
| **Time estimate** | ~1 week | ~2 weeks | ~2 weeks |
| **Vendor break-even** | €5K/mo gross | Soft (sell-through dependent) | ~€2.5K/mo gross |
| **Platform margin / sub** | €0 (offset by commission) | ~€140 (mostly pure) | ~€0 (offset by commission) |
| **Differentiation** | Low | High | High |
| **Reversibility** | Easy | Easy | Medium (commission promise hard to revoke) |
| **Risk** | Low | Medium (AI quality) | Medium-high (AI + commission lock-in) |

---

## Recommendation

**Start with Plan B (AI only).** Reasons:

1. **Highest platform margin** — the subscription actually makes money. You can reinvest into more AI features (Phase 10).
2. **Strongest differentiation** — "AI-powered pricing for food rescue marketplace" is a unique story no competitor has. Commission discounts are commoditized.
3. **Reversible** — if vendors hate the AI or churn, you turn it off and refund. With a commission discount in the bundle, you've made an implicit promise that's harder to walk back.
4. **Tests the willingness-to-pay for AI specifically** — gives you real signal on whether AI is the right product direction. If Plan C works, you won't know whether vendors paid for AI or commission savings.

**If conversion is slow after 60 days** (e.g., <3 paying vendors after 10+ interest signals), add the commission reduction as a "limited-time bonus" — convert to Plan C. That gives you a natural promotional moment AND preserves optionality.

**Don't start with Plan A.** Commission-only premium is undifferentiated, financially break-even at best, and doesn't solve vendors' real pain. If pricing pressure forces you there, do it as a non-premium policy change, not as a subscription product.

---

## How to lock in your choice

1. Tell me which plan (A / B / C / C-lite) you want and I'll refine `docs/phase-8-ai-vendor-tools.md` to match.
2. The decisions table in that doc will be updated to reflect your choice.
3. Optional perks (featured placement, priority support, etc.) — decide whether to include in the landing page copy.
4. Once locked in, feed the refined Phase 8 doc to Claude Code and start Sub-step 1.
