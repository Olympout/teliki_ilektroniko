# WP-CLI & Local Dev Cheatsheet

Common commands for working against this LocalWP site. `wp` and `mysql` shims are in `C:\Users\andre\.local\bin\` — callable from any cwd.

---

## Basics

```bash
# Sanity check
wp --info

# List active plugins
wp plugin list --status=active

# Install + activate
wp plugin install dokan-lite --activate

# Create a user (role=seller for vendors)
wp user create vendor1 vendor1@test.com --role=seller --user_pass=SmartFood!2026

# Flush rewrites (after permalink / nicename changes)
wp rewrite flush

# Export DB
wp db export backup.sql

# Surface PHP errors live
wp --debug
```

---

## Common Operations

```bash
# Assign a product to a category
wp post term set <post_id> product_cat <term_id>

# Rename a vendor's public URL slug (store URL comes from user_nicename)
wp user update <user_id> --user_nicename=sunrise-bakery
wp rewrite flush

# Update a serialized option (pass JSON, WP-CLI handles serialization)
wp option update woocommerce_stripe_settings '{"enabled":"yes","testmode":"yes",...}' --format=json

# Toggle WC "Coming Soon" off (re-enables itself on WC updates — pinned via filter in functions.php)
wp option update woocommerce_coming_soon no
```

---

## Email Testing (Mailpit at port 10000)

LocalWP auto-routes `wp_mail()` → Mailpit. No plugin needed.

```bash
# List captured messages
curl http://localhost:10000/api/v1/messages

# Read one message (HTML + text parts)
curl http://localhost:10000/api/v1/message/<ID>

# Clear inbox
curl -X DELETE http://localhost:10000/api/v1/messages
```

### Re-firing `WC_Email_New_Order` on the same order

WC short-circuits via `_new_order_email_sent` meta. The supported path is the resend filter, not deleting meta (HPOS makes meta-delete no-op):

```bash
wp eval "add_filter('woocommerce_new_order_email_allows_resend', '__return_true'); WC()->mailer()->get_emails()['WC_Email_New_Order']->trigger(<order_id>, wc_get_order(<order_id>));"
```

### Dokan email keys

Dokan registers under legacy IDs in `WC()->mailer()->get_emails()`, NOT the namespaced class names. Examples:

- `Dokan_Email_New_Order`
- `Dokan_Email_Completed_Order`
- `Dokan_Email_New_Seller`

(There are 12+ Dokan email classes — list them at runtime with `wp eval "print_r(array_keys(WC()->mailer()->get_emails()));"`)

---

## Performance Notes

Audited during Phase 7 — defaults are already production-quality on the asset side:

- Images in `assets/img/` all ≤16KB (pre-optimised by user)
- WC + WP generate `srcset`, explicit `width`/`height` (no CLS), `loading="lazy"` below-the-fold, `decoding="async"`, `fetchpriority="high"` on LCP image
- WebP placeholder format

Deferred to launch (not LocalWP): minification, cache plugin, CDN, Wordfence.

---

## Allowlist

Persistent Claude tool allowlist (read-only Chrome MCP tools used during Phase 4 visual verification) lives at `.claude/settings.json`.
