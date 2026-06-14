# Food Marketplace — Claude Build Guide

Multi-vendor WooCommerce marketplace where vendors sell near-expiry products at discounted prices. Full custom PHP/CSS/JS in a child theme — no page builder.

**Stack:** WordPress (LocalWP) · Hello Elementor (blank canvas) · `foodmarket-child` (all real work happens here) · WooCommerce · Dokan Lite · WC Stripe Gateway

**Status (2026-05-28):** All 8 phases complete. Theme **v0.8.7** — pre-launch ready, with premium tiers + AI Smart Discount live, plus a shop city filter for the demo.

| Phase | Status |
|---|---|
| 1. Foundation | ✓ done |
| 2. Child theme & structure | ✓ done |
| 3. Custom product fields | ✓ done (refactored — see decisions log) |
| 4. Design & templates | ✓ done |
| 5. Vendor experience | ✓ done |
| 6. Payments | ✓ done (pivoted to WC Stripe Gateway) |
| 7. Polish & launch | ✓ done |
| 8. Premium tiers + AI Smart Discount | ✓ done (billing deferred to a later phase) |

---

## Before the Exam Demo

⚠️ At the start of any demo-prep session, first ask the user what's still outstanding, then work through the remaining items together before the run-through. Known item so far:

- [ ] **Switch at least two vendors to real, reachable email addresses.** The seed vendors currently use throwaway addresses (`vendor1@example.test`, `vendor2@example.test`, …) that go nowhere. Now that mail actually sends via Brevo SMTP, pointing a couple of vendors at real inboxes lets the demo show genuine order / vendor-notification emails arriving live instead of silently disappearing.

Done so far:

- [x] **Product expiry dates re-spread for the 2026-06-15 demo** so the urgency tiers (critical / soon / normal) all show on the day — see the expiry mapping in the demo notes.
- [x] **Location made functional on the shop** (theme v0.8.7): product cards show the vendor city, and a city filter sits beside the urgency chips. Seed cities spread across Athens / Patras / Thessaloniki so the filter has variety. Full rationale in `docs/decisions-log.md` (2026-05-28).

---

## Ground Rules

- Always work inside the child theme (`wp-content/themes/foodmarket-child/`) — never edit the parent theme directly
- Use WP-CLI for all plugin/theme/user management
- Verify each change before moving on — never assume something works
- Keep code modular: one file per concern
- Report errors immediately with suggested fixes

---

## Pre-Launch Action Items

Not blockers — can ship without — but worth doing before pointing a real domain:

- [ ] Fill `[HOSTING PROVIDER]` placeholder in Privacy Policy (post 3)
- [ ] Replace fake VAT `EL999999999` with real registered VAT when incorporated
- [ ] Rotate Stripe test keys → live keys (`pk_live_*` / `sk_live_*`); disable test mode in `woocommerce_stripe_settings`
- [ ] Set up a production email path. Dev uses Mailpit (port 10000) which only *traps* mail — nothing reaches real inboxes. For launch, connect a transactional SMTP service (e.g. Brevo ~300/day, SendGrid ~100/day, or Resend ~3k/mo — all have permanent free tiers; Amazon SES is cheapest at scale) via WP Mail SMTP or the provider's plugin, then add SPF/DKIM DNS records for the sending domain so mail isn't flagged as spam. $0 to start; only pay once volume exceeds the free cap
- [ ] Disable COD ("Cash on pickup") in production if real online payments cover all use cases
- [x] `wp plugin deactivate woocommerce-payments` (drops ~3MB of inactive code) — done 2026-06-03 to fix slow page loads; cut homepage TTFB ~1190ms → ~891ms
- [ ] Optional: install Wordfence + WP Super Cache once on real public host with real traffic
- [ ] Clean up legacy empty `dokan-templates/` folder (real Dokan overrides live in `dokan/`)
- [ ] Replace dev `ANTHROPIC_API_KEY` in `wp-config.php` with a production key (separate from any other project so usage shows up cleanly in the Anthropic dashboard)
- [ ] Review tier pricing (Saver €99 / Smart €79 / Pro €149) with stakeholder before opening self-serve billing. Risk: if Saver outsells Pro 2:1 the platform loses money on premium — raise Saver to €119 or trim its commission discount to 8% to protect margin
- [ ] Decide whether to grandfather Phase 8 manual-activation vendors with early-bird pricing when self-serve billing ships (lifetime discount vs. one-time credit vs. no special treatment)
- [ ] Run `wp rewrite flush` once on production after the theme activates so `/dashboard/upgrade-premium/` resolves (one-time, only matters on first deploy)
- [ ] Make the expired-product auto-disable reliable in production. The `foodmarket_disable_expired_products` daily cron (in `inc/expiry-disable.php`) drafts expired products + emails the vendor, but **WP-Cron only fires on site traffic** — on a quiet site expired items can linger. For launch, set `define( 'DISABLE_WP_CRON', true )` and add a real system cron hitting `wp-cron.php` (or `wp cron event run --due-now`) every ~15 min. Note: WC's `style_inline()` is intentionally NOT used in that email (its CSS inliner hard-crashes the Local PHP build); re-test the email render on the production host

---

## Dev Environment

- `wp` and `mysql` shims at `C:\Users\andre\.local\bin\` — call WP-CLI / MySQL against this Local site from any cwd. `wp-cli.phar` lives in the same dir.
- **Email routes through Brevo SMTP** (WP Mail SMTP plugin → `smtp-relay.brevo.com:587`, TLS; free tier 300 emails/day). All `wp_mail()` — WooCommerce order emails, password resets, vendor notices — now sends as **real email to real recipients**. From is force-set to the Brevo-verified sender `smartfoodsrescue@gmail.com` ("Smart Food Rescue"); SMTP login is `acd4ca001@smtp-brevo.com` (Brevo's relay login, *not* the From address). Credentials live only in the WP Mail SMTP options — the SMTP key is not in the repo.
  - ⚠️ Because WP Mail SMTP is active, **Mailpit no longer intercepts mail** — anything the site sends actually goes out. Avoid bulk-firing test emails (300/day cap). To trap mail locally again, deactivate WP Mail SMTP (`wp plugin deactivate wp-mail-smtp`) and Local routes back to Mailpit at port 10000.
  - Deliverability caveat: From is a `@gmail.com` address sent via Brevo, so Gmail's DMARC may flag it as spam / show "via brevo.com". Fine for dev/demo; the production fix is a verified sending domain + DKIM (see Pre-Launch Action Items).
- Persistent Claude tool allowlist (read-only Chrome MCP tools for visual verification) in `.claude/settings.json`.
- Dev plugins active: **Query Monitor** + **User Switching**. Disable Query Monitor when not debugging — it slows Dokan admin.

---

## Detail Docs (read on demand)

These live in `docs/` and are NOT auto-loaded — read them when relevant to the task at hand:

- **`docs/architecture.md`** — design tokens (CSS vars), file structure, public PHP/JS APIs, stored meta keys, email branding, Stripe settings. Read this for any template, style, or contract-level work.
- **`docs/seed-data.md`** — test accounts, demo products, vendor → URL mapping, legal page IDs, plugin state. Read this when running flow tests or seeding a fresh environment.
- **`docs/wp-cli.md`** — common WP-CLI commands, Mailpit API, email re-fire pattern, performance notes.
- **`docs/decisions-log.md`** — chronological "why we did X" log. Read this when something looks unusual or you're about to change it.
- **`docs/phases-detail.md`** — archival Phase 1–7 breakdown with tasks and acceptance criteria.
- **`docs/phase-8-ai-vendor-tools.md`** — archival spec for Phase 8 (Premium tiers + AI Smart Discount). Phase delivered as theme v0.8.6 on 2026-05-27 — read this for the design rationale behind the tier model and AI feature; for what was actually built and why, see `docs/decisions-log.md`.
- **`docs/review-2026-06.md`** — code-review findings (2026-06-03) and the fixes applied in theme **v0.8.8**. Most important: the premium commission discount was inert under Dokan 5.0.3 and now sets modern vendor commission meta — see the doc before touching `inc/premium.php` commission logic.
