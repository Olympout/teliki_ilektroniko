# Seed & Test Data

Test accounts, vendor mapping, demo products. Use this when running flow tests or seeding a fresh environment.

---

## Test Accounts

All passwords: `SmartFood!2026`.

| Role | Login | Tier (Phase 8) | Notes |
|---|---|---|---|
| admin | admin | — | Full admin access |
| seller (vendor 1) | vendor1 | **none** | **Sunrise Bakery** — Athens / Bakery — slug `/store/sunrise-bakery/` |
| seller (vendor 2) | vendor2 | **saver** | **Green Bowl Cafe** — Athens / Prepared Meals — slug `/store/green-bowl-cafe/` |
| seller (vendor 3) | vendor3 | **smart** | **Olive Table** — Thessaloniki / Pantry — slug `/store/olive-table/` |
| seller | coffeefactory | **pro** | **Coffee Factory** — Patras / Pantry — slug `/store/coffee-factory/` |
| seller (flow test) | athens.pastries | none | **Athens Pastries** — registered via real form — `athens.pastries@test.com` — slug `/store/athens-pastries/` |
| customer | customer1 | — | |
| customer | customer2 | — | |

**Tier mapping (Phase 8):** assigned via `_foodmarket_premium_tier` usermeta so the 4 visible tier states (none / saver / smart / pro) all have a fixture vendor for quick browser testing. Verify with `wp user list --meta_key=_foodmarket_premium_tier --fields=user_login,_foodmarket_premium_tier`.

**URL pattern:** store URLs come from `user_nicename` (auto-hyphenated by WP), NOT `user_login`. To rename a store URL, use `wp user update --user_nicename=...` then `wp rewrite flush`.

**All seed vendors backfilled with:** `dokan_profile_settings.store_name` (the actual source of truth for the H1), `_foodmarket_vendor_city`, `_foodmarket_vendor_category`. New vendors via the registration form get these set automatically.

---

## Seeded Demo Products

| ID | Vendor | Product | Regular | Sale | Expiry | Urgency |
|---|---|---|---|---|---|---|
| 16 | Sunrise Bakery | Sourdough loaf | €5.00 | €2.50 | +1 day | critical |
| 17 | Sunrise Bakery | Croissant 6-pack | €7.00 | €4.20 | +4 days | soon |
| 18 | Green Bowl Cafe | Mediterranean salad bowl | €8.50 | €5.90 | +2 days | critical |
| 19 | Green Bowl Cafe | Vegan wrap | €6.50 | €3.90 | +1 day | critical |
| 20 | Olive Table | Tzatziki dip 250g | €9.00 | €6.50 | +3 days | soon |
| 21 | Olive Table | Tomato pasta jar | €4.50 | €3.20 | +30 days | normal |

All products have real food photos in `assets/img/`.

## Product Categories

| Term ID | Category |
|---|---|
| 16 | Bakery |
| 17 | Prepared Meals |
| 18 | Pantry |

(All 6 seed products were originally `Uncategorized`; backfilled via `wp post term set` during the 2026-05-25 debug pass.)

**Known seed-data behavior:** vendor's selected Food Category does NOT auto-tag new products. If a vendor picks "Bakery" at registration, products still save as `Uncategorized` unless they pick a category at creation. Possible Phase 5 polish: default to `_foodmarket_vendor_category` when no category is chosen.

---

## Test Fixtures Left in DB

Keep these — useful for future testing:

- **User 8** `athens.pastries` (Athens Pastries) at `/store/athens-pastries/`
- **Product 37** "Baklava box (4 pieces)" — €12 → −35% → €7.80
- **Order 38** — Processing, €7.80, Cash on pickup
- **Order 39** — Completed, €8.40, vendor 7 Coffee Factory, Stripe `ch_3TbH5lB550Qfy0SB1pNl8oug` (end-to-end payment test)
- **Withdraw #1** — vendor 7, €7.56, PayPal, approved

## Legal Pages (post IDs)

| Post ID | Title |
|---|---|
| 3 | Privacy Policy |
| 6 | Shop (WC archive) |
| 10 | Refunds & Returns |
| 42 | Terms & Conditions |
| 43 | Vendor Agreement |

Post 2 (default "Sample Page") deleted.

## Plugin State

Active dev plugins (outside the official stack):

- **Query Monitor** — debug SQL/hooks/notices. Disable when not debugging — slows Dokan admin.
- **User Switching** — jump between admin/vendor/customer accounts during testing.

Installed: `woocommerce-gateway-stripe` (10.7.0), `wordpress-seo` (Yoast v27.6). WooPayments left installed but unconfigured — slated for deactivation in launch cleanup.
