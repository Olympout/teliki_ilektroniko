# Phase 9 — Custom Vendor Dashboard

**Goal:** Αντικατάσταση της generic εμφάνισης του Dokan vendor dashboard με ένα custom-styled, brand-aligned dashboard που χρησιμοποιεί τα design tokens του project (forest green + warm yellow + cream) και προσθέτει αξία πέρα από το stock UX (expiry alerts widget, branded sparkline, premium tier chip).

**Tools:** Claude Code

**Sub-step approach:** 6 deliveries με feedback gate σε κάθε ένα — ίδιο pattern με Phases 4, 5, 7, 8.

---

## Why custom dashboard (read before starting)

Το stock Dokan dashboard έχει 3 προβλήματα:
1. **Visual style inconsistent με το brand.** Η default εμφάνιση είναι generic admin-like. Το Phase 5 step 2 έβαλε CSS skin πάνω από αυτό, αλλά μένουν purple residues στο React-rendered Overview balance (decisions log αναφέρει).
2. **Default widgets are bland.** Big-counter widget δείχνει 4 αριθμούς χωρίς context (no trend arrows, no urgency signals, no quick actions).
3. **No expiry-aware features.** Το core domain (food expiry) δεν αντικατοπτρίζεται στο dashboard — δεν υπάρχει προτεραιοποιημένο widget "products expiring soon".

**Better path:** Override τα Dokan dashboard templates μέσα στο child theme (όπως ήδη κάνεις για `dokan/store-header.php`). Δεν χτίζουμε από το μηδέν — αξιοποιούμε τη Dokan data plumbing (sidebar nav, orders queries, withdraw flow) και αλλάζουμε μόνο το presentation layer + προσθέτουμε ένα custom expiry-alerts widget.

**Στο scope:**
- Overview page redesign (sidebar, stat cards, recent orders, sales chart, expiry alerts widget)
- Sidebar nav restyle με tier badge + premium upgrade pill για non-premium vendors
- Products list page styling (γρήγορα expiry filters)

**Εκτός scope (Phase 10+):**
- Custom checkout flow στο vendor product-edit (παραμένει stock)
- Settings page redesign (ήδη styled με CSS skin από Phase 5)
- Orders detail page (παραμένει stock — δεν χρειάζεται redesign σε pre-launch)
- Mobile native app

---

## Decisions to lock in before Claude Code starts

| Decision | Choice για Phase 9 | Why |
|---|---|---|
| **Approach** | Dokan template overrides μέσα στο `themes/foodmarket-child/dokan/dashboard/` | Pattern ήδη χρησιμοποιείται (store-header.php) |
| **New widget** | Custom "Expiry Alerts" — προϊόντα που λήγουν σε ≤2 ημέρες | Core domain reflection |
| **Sales chart library** | Vanilla JS bar chart (όχι Chart.js) | Trivial code, μηδενικό external dependency |
| **Data fetching** | Reuse Dokan/WC built-in queries (no custom SQL) | Single source of truth |
| **Premium tier chip placement** | Sidebar header, πάνω από nav | Visibility + consistency με store-header chip |
| **Empty states** | Friendly illustrations + CTA buttons (όχι κενά placeholders) | Πρώτη εντύπωση για νέους vendors |
| **Responsive breakpoint** | 768px — sidebar collapses σε hamburger | Mobile-first vendor reality |
| **Theme version** | 0.9.0 (από 0.8.6) | Major UX change |

---

## Sub-step 1 — Foundation: Sidebar + Dashboard Wrapper

**Goal:** Ριζική αλλαγή του sidebar (έξω από τη React-rendered version) + branded wrapper που τυλίγει όλα τα dashboard pages. Καμία λειτουργική αλλαγή — μόνο visual scaffold.

### Tasks

1. Create override: `dokan/dashboard/new-dashboard.php` — αντιγραφή του Dokan core file ως βάση
2. Wrap το main content σε `<div class="fm-dash-shell">` + 2-column grid (sidebar | main)
3. Override sidebar μέσω `dokan_get_dashboard_nav` filter (ήδη χρησιμοποιείται στο Phase 8 για upgrade-premium):
   - Tier chip πάνω από το nav (SAVER / SMART / PRO / NONE — με tier-specific χρώματα όπως στα badges του Phase 8)
   - Premium CTA card στο τέλος του sidebar (όπως στο mockup) — μόνο για non-premium vendors
   - Refactor nav items με Tabler icons (αν δεν χρησιμοποιεί ήδη)
4. Hide React-rendered widget bundle (`dokan-react-frontend`) όταν είμαστε στο new dashboard, μέσω `wp_dequeue_script` conditionally στο `dokan_is_seller_dashboard()` && dashboard root URL
5. CSS scaffold στο `assets/css/dokan.css`:
   - `.fm-dash-shell` (grid layout)
   - `.fm-dash-sidebar` (αντικαθιστά το `.dokan-dash-sidebar`)
   - `.fm-dash-main` (content wrapper)

### Done When
- Vendor login → /dashboard/ → βλέπει νέο sidebar με tier chip + custom branded styling
- Όλα τα Dokan dashboard subpages (orders, products, withdraw) εμφανίζονται μέσα στο νέο wrapper
- Premium vendors βλέπουν τη σωστή tier chip (SAVER blue, SMART purple, PRO gold) — non-premium βλέπουν το "Become Premium" CTA card
- React purple residue δεν είναι ορατό
- Mobile responsive: sidebar collapses σε hamburger στα <768px

### Files touched
- `dokan/dashboard/new-dashboard.php` (new override)
- `inc/premium.php` (extend με νέο helper για tier-specific chip styling)
- `assets/css/dokan.css` (+120 lines για `.fm-dash-shell` block)
- `style.css` (version 0.8.6 → 0.9.0)
- `functions.php` (dequeue React bundle conditionally)

---

## Sub-step 2 — Stat Cards (Big-Counter Widget)

**Goal:** Αντικατάσταση του Dokan big-counter widget με 4 branded stat cards (Sales today, Active products, Pending orders, Balance) που περιλαμβάνουν trend indicators και CTAs.

### Tasks

1. Override: `dokan/dashboard/big-counter-widget.php`
2. Compute 4 metrics:
   - **Sales today**: `dokan_get_seller_earnings_by_order` filtered by date(current_time) (today)
   - **Active products**: `wp_count_posts` per vendor where status=publish
   - **Pending orders**: WC orders με status=processing assigned σε αυτόν τον vendor
   - **Balance**: `dokan_get_seller_balance($vendor_id)`
3. Trend computation για "Sales today":
   - Σύγκριση με χθεσινό total
   - Επιστροφή `+12%` / `-5%` με αντίστοιχο colored arrow icon
4. Στο "Active products" card, sub-line: "X λήγουν σύντομα" αν υπάρχουν products με expiry ≤ 3 days
5. Στο "Balance" card, inline link "Request withdrawal" → `/dashboard/withdraw/`
6. CSS: `.fm-stat-card` block — white bg, 1px border, border-radius 12px, Space Grotesk number, sora label

### Done When
- 4 cards rendering με σωστά live data
- Trend percentage σωστό (verify με χειροκίνητο SQL: total today vs yesterday)
- "Λήγουν σύντομα" count ταιριάζει με το expiry-logic helper
- Withdrawal link routes σωστά
- Mobile: 4 cards stack σε 2x2 grid κάτω από 768px

### Files touched
- `dokan/dashboard/big-counter-widget.php` (new)
- `assets/css/dokan.css` (+80 lines)
- `inc/dashboard-widgets.php` (new — helper functions για data fetching)

---

## Sub-step 3 — Recent Orders + Sales Sparkline

**Goal:** Δύο widgets side-by-side κάτω από τα stat cards. Recent orders (1.4fr) + Sales 7-day bar chart (1fr).

### Tasks

1. Override: `dokan/dashboard/orders-widget.php`
2. Recent orders widget:
   - Latest 5 orders του vendor (`dokan_get_seller_orders` με limit=5)
   - Κάθε order σαν row: #ID chip → προϊόν title + customer + relative time → amount + status chip
   - Click row → goes to `/dashboard/orders/?order_id=X`
   - "View all" link στην κορυφή
3. Override: `dokan/dashboard/sales-chart-widget.php`
4. Sales sparkline:
   - 7 bars, 1 per day τις τελευταίες 7 μέρες
   - Χρώμα: forest green default, yellow accent για τη μέρα με το peak sales
   - Hover tooltip με ακριβές ποσό
   - "Σύνολο 7 ημερών: €X.XX" header
5. Data fetch helper στο `inc/dashboard-widgets.php`:
   ```php
   foodmarket_get_vendor_sales_last_n_days( $vendor_id, $days = 7 )
   // returns [ 'mon' => 45.20, 'tue' => 62.00, ... ]
   ```

### Done When
- Recent orders widget δείχνει τα τελευταία 5 με σωστά data
- Order row click → routes σωστά στο order detail
- Sales chart renders με ορατά bars
- Peak bar χρωματίζεται κίτρινο
- Tooltip on hover δείχνει ποσό
- Total label ίσο με sum(7 bars)

### Files touched
- `dokan/dashboard/orders-widget.php` (new)
- `dokan/dashboard/sales-chart-widget.php` (new)
- `inc/dashboard-widgets.php` (extend με sales aggregator)
- `assets/css/dokan.css` (+100 lines: `.fm-orders-widget`, `.fm-sales-chart`)
- `assets/js/dashboard.js` (new — chart tooltips, ~60 lines)

---

## Sub-step 4 — Expiry Alerts Widget (NEW custom feature)

**Goal:** Νέο widget που δεν υπάρχει στο stock Dokan — δείχνει στον vendor όλα τα προϊόντα που λήγουν εντός 2 ημερών. Domain-specific feature που διαφοροποιεί το dashboard.

### Tasks

1. Νέο widget που registers μέσω `dokan_dashboard_widgets` filter:
   - Slug: `expiry-alerts`
   - Title: "Expiry Alerts"
2. Widget template `dokan/dashboard/expiry-alerts-widget.php`:
   - Header: yellow badge "EXPIRY ALERTS" + count
   - Grid 3 columns με expiring products
   - Κάθε card: product title + days-until-expiry pill (color-coded: red ≤1 day, orange 2-3 days)
   - Border-left χρωματίζει σύμφωνα με urgency
3. Data fetch:
   - Query products with `_foodmarket_expiry_date` ≤ today + 2 days, για αυτόν τον vendor
   - Order by expiry ascending
   - Cap στα 6 results
4. Click product → vendor product-edit page (όχι customer single product) → να μπορεί να ενημερώσει expiry
5. Αν δεν υπάρχουν expiring products: empty state με "✓ Όλα τα προϊόντα σου είναι σε καλή κατάσταση"

### Done When
- Widget εμφανίζεται κάτω από το recent orders + chart section
- Mostly products with near-expiry dates appear εδώ (verify με test products στο vendor1)
- Click ανοίγει το vendor product-edit
- Empty state εμφανίζεται όταν δεν υπάρχουν

### Files touched
- `dokan/dashboard/expiry-alerts-widget.php` (new)
- `inc/dashboard-widgets.php` (extend με expiry query)
- `assets/css/dokan.css` (+60 lines)

---

## Sub-step 5 — Products List Page Restyle

**Goal:** Restyle του `/dashboard/products/` page — δείχνει vendor's products με quick-glance expiry indicators και bulk actions.

### Tasks

1. Override: `dokan/products/products.php` (or whatever Dokan uses for products list)
2. Add expiry column με color-coded badge ανά row (critical/soon/normal/expired)
3. Sort by expiry default (closest to expiry στην κορυφή)
4. Filter chips στην κορυφή: All / Expiring soon / Active / Out of stock
5. Row hover: subtle background highlight
6. Action buttons: Edit / Duplicate / Delete with confirm

### Done When
- Vendor βλέπει products με βάση closeness to expiry
- Filter chips λειτουργούν με JS (χωρίς reload)
- Expiry badges αντικατοπτρίζουν τη σωστή urgency

### Files touched
- `dokan/products/products.php` (new override)
- `assets/css/dokan.css` (+80 lines)
- `assets/js/dashboard.js` (extend με filter logic)

---

## Sub-step 6 — Mobile Responsive + Smoke Test

**Goal:** Confirm ότι όλα δουλεύουν σε mobile + end-to-end testing.

### Tasks

1. Audit responsive layout σε 4 widths: 1280px, 1024px, 768px, 375px
2. Sidebar:
   - <768px: hamburger toggle, slide-out drawer
   - Tier chip + premium CTA παραμένουν στο drawer
3. Stat cards: 4 cols → 2x2 → 1 col stacks
4. Recent orders + chart: side-by-side → stacked
5. Expiry alerts: 3 cols → 2 → 1
6. Smoke test:
   - Login ως vendor1 (none tier) → check premium CTA visible
   - Login ως vendor3 (smart tier) → check smart chip + no commission discount notice
   - Login ως coffeefactory (pro tier) → check pro chip με χρυσό
   - Place test order, verify recent orders updates
   - Verify chart με 7 days mock data
   - Verify expiry alerts widget με products που έχουν critical/soon expiry
7. Write decisions log entry — "Phase 9 — Custom Vendor Dashboard"
8. Update `docs/architecture.md` με τα νέα files και CSS classes
9. Bump `style.css` version σε 0.9.0

### Done When
- Όλα τα 4 widths δουλεύουν χωρίς overflow ή layout breaks
- Όλες οι 4 tier states render σωστά
- Smoke test 8 cases pass
- Decisions log entry written
- `docs/architecture.md` updated

### Files touched
- `assets/css/dokan.css` (+150 lines για responsive breakpoints)
- `docs/decisions-log.md` (new entry)
- `docs/architecture.md` (extend file structure tree + CSS class list)
- `style.css` (version bump → 0.9.0)

---

## Phase 9 — Done When (rollup)

- [ ] Step 1: Sidebar + wrapper με tier chip
- [ ] Step 2: 4 stat cards με live data + trends
- [ ] Step 3: Recent orders + sales sparkline
- [ ] Step 4: Expiry alerts widget (NEW domain feature)
- [ ] Step 5: Products list page restyle
- [ ] Step 6: Mobile responsive + smoke test + docs

---

## Phase 9 — Files Touched (summary)

**New:**
- `dokan/dashboard/new-dashboard.php`
- `dokan/dashboard/big-counter-widget.php`
- `dokan/dashboard/orders-widget.php`
- `dokan/dashboard/sales-chart-widget.php`
- `dokan/dashboard/expiry-alerts-widget.php`
- `dokan/products/products.php`
- `inc/dashboard-widgets.php` (data fetchers + helpers)
- `assets/js/dashboard.js`

**Modified:**
- `inc/premium.php` (tier chip helper)
- `assets/css/dokan.css` (+~600 lines για όλα τα widgets + responsive)
- `style.css` (0.8.6 → 0.9.0)
- `functions.php` (dequeue React bundle conditionally + load dashboard-widgets module)

**Documentation:**
- `docs/decisions-log.md` (new entry)
- `docs/architecture.md` (file structure + CSS classes)

---

## Brand identity reminder

Σε όλο το dashboard:
- Primary: `#004F37` (forest green) — buttons, headings, stat numbers, chart bars
- Accent: `#F4C242` (warm yellow) — peak chart bar, CTA highlights, premium chip
- Cream: `#FAF6EE` — page bg
- White: `#FFFFFF` — card surfaces
- Borders: `#E4DECC` (cream-tinted)
- Text muted: `#6B7763`

Tier badges (από Phase 8):
- SAVER: blue ramp
- SMART: purple ramp  
- PRO: gold gradient (`#F4C242` to `#E8843D`)

Typography:
- Headings + numbers: Space Grotesk
- Body + labels: Sora
