# GMFS Pemesanan Mandiri — Product Requirements

Status: Blade prototype for all four roles, checked against the final proposal manuscript of
18 Dec 2026 (`docs/PLAN.md` sections 1 and 2.3). Last updated: December 26, 2026.

## 1. Problem and scope

GMFS is a pujasera with 13 independent gerai and a drinks bar run by the manager, sharing one
seating area and one central cashier. Ordering happens at each gerai and is not linked to payment,
so customers queue twice, orders can be served before they are paid, and the 80:20 revenue share
is compiled by hand from cashier receipts.

This project builds a **web-based self-order system** (pemesanan mandiri): the customer opens it
from the QR code on the table or from a tablet, builds one cart across gerai, and pays once with
QRIS or with cash at the cashier. The system splits the order per gerai and forwards it with the
table number only after payment. Each gerai sees only its own orders and revenue. The manager sees
the 80:20 revenue share per gerai for a chosen period; the bar is reported without a share.

The deliverable is a working prototype plus measured evidence, not a production payment system.

## 2. Actors

| Actor | Authenticated | Can do |
| --- | --- | --- |
| Pelanggan (customer) | No | Open `/meja/{n}`, browse the catalog, build a cross-gerai cart, choose QRIS or cash, follow the status per gerai |
| Kasir (cashier) | Yes (session, role `cashier`) | Find a cash order by code or table and confirm the payment once |
| Penyewa gerai (tenant manager) | Yes (session, role `tenant_manager`, `tenant_id` bound) | See only their own paid orders with table number, move a paid order to the preparation queue, see their own revenue per period |
| Pengelola (operator) | Yes (session, role `operator`) | Read the recap per gerai with the 80:20 share for a chosen period, the bar listed apart |
| Midtrans | No (signature-verified) | Deliver HTTP payment notifications |
| Scheduler | No (CLI) | Expire stale checkouts, reconcile attempts that never received a notification |

## 3. Stack

- Laravel 13 full-stack, PHP 8.5: Blade pages for all roles, session auth, one CSS file
  (`backend/public/css/app.css`), no frontend build. The JSON API under `/api/v1` remains for the
  Midtrans notification, the QR image proxy, and the October endpoints still covered by tests.
- No separate frontend, no React or Livewire (decision 11 Dec 2026). The October React SPA is in
  git history.
- Database: PostgreSQL 16+ for real runs and for concurrency evidence. The automated test suite
  defaults to in-memory SQLite for speed and is re-run on PostgreSQL before release; concurrency
  tests must run on PostgreSQL because SQLite serialises writers and would hide the race. PostgreSQL
  17.6 has been used for both (see `EVIDENCE.md` sections 2.1 and 4).
- Payments: **Midtrans Core API for QRIS** (sandbox) and **cash confirmed by the cashier**.
- Runs from the development machine during UAT (no deployment stage in the thesis); a VPS is
  deliver-more only (DM-07).

## 4. Business rules

1. A cart may contain products from any number of tenants.
2. The server is the only authority for price, line total, grand total and tenant identity. The
   client sends `product_id` and `quantity` only.
3. Money is an integer number of rupiah everywhere: request, response, database column, and
   settlement. No floats, no cents.
4. The checkout is created as a parent row with `status = unpaid`, and the per-tenant child orders
   are created **at checkout time**, also `unpaid`. Splitting is a structural property of the
   checkout, not a side effect of the webhook.
5. A tenant order may move to `queued` only after the payment is confirmed and `paid_at` is set.
   Payment is confirmed only by a signature-valid Midtrans notification, by reconciliation through
   Get Status (scheduled, or the customer's "cek status" button), or by the cashier confirming a
   cash checkout. Gateway events never settle a cash attempt.
5a. (DM-24) An unpaid QRIS checkout without an open QR may switch to cash: same checkout, items and stock,
    a new cash window and one pending cash attempt. It is refused while a QR is pending, so one order
    cannot be paid twice.
6. Duplicate, replayed, delayed or out-of-order payment events must have at most one effect: one
   paid checkout, exactly one tenant order per tenant, one settlement value per tenant order.
7. A checkout that has passed `expires_at` can never become paid. A payment that arrives after the
   window is recorded as `late_payment` for the audit trail and does not move money. The window is
   15 minutes for QRIS and `CASH_CHECKOUT_TTL_MINUTES` (provisional 30, decision K-19) for cash.
8. Tenant isolation is enforced server-side: a tenant manager can never read or change another
   tenant's order, even by guessing the numeric ID. The response is `403`.
9. Only the operator reads the cross-gerai recap. A gerai reads only its own revenue, through a
   query that starts from `visibleTo()`.
10. Settlement split is **80% tenant / 20% platform**, computed in whole rupiah with
    `intdiv(total × 20, 100)` for the fee and the remainder for the tenant, so the two parts always
    sum exactly to the order total. The split is stored when the payment is confirmed and is never
    recomputed on read. Gerai with `revenue_share_applies = false` (the manager's bar) store a fee
    of 0 and appear apart from the 80:20 totals.
11. No refunds, no payouts, no tax handling, no delivery fee. The prototype records what each
    tenant is owed; it does not move money to them.
12. Payment methods are QRIS (Midtrans sandbox) and cash at the cashier. Cards are out of scope
    (K-26).
13. Every checkout carries the table number; each gerai sees it with its order.
13a. The bar is never counted as a gerai: the UI says "13 gerai dan bar minuman" (Batasan 1).
13b. A recap day runs from `RECAP_DAY_START_HOUR` to the same hour the next day. The recap, the order
    history, the pengelola summary and the gerai revenue all use it. It only groups; stored amounts
    never change. The value is provisional until the cashier supervisor says when the POS day closes.
13c. The recap lists every active gerai, also those with no sale in the period. Paid orders in the
    order history follow the payment time, the same clock as the recap.
13d. A browser keeps links to its own last orders (at most 5, 6 hours) in the server session, so the
    payment status can be reopened from the menu. Opening another table clears them. With something in the cart the page
    asks first: take the cart along or start a new order.
13e. (DM-21) A device where the table was typed on `/` is shared: "Mulai pesan" starts empty, the order page
    offers "Selesai, untuk pelanggan berikutnya", and on screens from 700 px wide it returns to `/` after
    `SHARED_IDLE_SECONDS` plus a 20-second question. A phone that scanned the table QR is never reset.
13f. A line can never be raised above what the stock allows; the page says how many are left.
13g. Staff search: a number (or "meja 9") matches that table only, anything else matches the order code.
    The pengelola's code search covers every date.

## 5. State machines

**Checkout** (`checkouts.status`)

```
unpaid ──settlement/capture+accept──> paid      (terminal for money)
   │
   ├──expires_at passed / expire event──> expired
   └──explicit cancellation──────────────> cancelled   (reserved, not exposed in the MVP UI)
```

Transitions are monotonic: once `paid`, a later `settlement` is answered `already_paid` and changes
nothing.

**Payment attempt** (`payment_attempts.status`)

```
pending ──settlement/capture──> settled
   ├──deny────────────────────> denied
   ├──cancel──────────────────> cancelled
   ├──expire──────────────────> expired
   ├──failure─────────────────> failed
   └──replaced by a new attempt> cancelled
```

**Tenant order** (`tenant_orders.status`)

```
unpaid ──payment confirmed──> paid ──tenant action──> queued
   └──checkout expired/cancelled──> cancelled
```

The longer kitchen lifecycle (`preparing`, `ready`, `collected`) from the original handover draft
was deliberately dropped: it adds UI states the thesis does not test. `queued` is the terminal
state in the MVP.

## 6. Data model

Global tables:

- `tenants` — gerai (`name`, `slug`, `is_active`, `revenue_share_applies`).
- `users` — `role` (`operator` | `tenant_manager` | `cashier`), nullable `tenant_id`, password
  (session login), hashed `api_token` (legacy API).
- `checkouts` — `reference` (UUID, public), `order_code` (short, shown to the cashier),
  `idempotency_key` (unique), `request_hash` (items + payment method + table), `total_amount`,
  `payment_method` (`qris` | `cash`), `table_number`, `status`, `expires_at`, `paid_at`.
- `checkout_items` — price/name snapshot per line: `product_id`, `tenant_id`, `outlet_id`,
  `product_name`, `unit_price`, `quantity`, `line_total`.
- `payment_attempts` — one row per QRIS charge, or the single cash attempt of a cash checkout
  (`gateway = cash`, `gateway_order_id = CASH-…`): `attempt_no`, `gateway_order_id` (unique),
  `status`, `amount`, `qr_string`, `qr_image_url`, `expires_at`, `settled_at`, `confirmed_by`
  (cashier), raw `gateway_response`.
- `payment_notifications` — the audit log: `gateway_order_id`, `transaction_status`,
  `status_code`, `fraud_status`, `signature_key`, `signature_valid`, `outcome`, `payload`,
  `processed_at`, unique on
  `(gateway_order_id, transaction_status, status_code, signature_key)`.

Tenant-owned tables:

- `outlets` — one or more per tenant.
- `products` — publicly readable, owned by one tenant and one outlet; `price` integer rupiah.
- `tenant_orders` — child order: `public_code` (unique, e.g. `GMFS-7K2QX9`), `total_amount`,
  `tenant_share_amount`, `platform_fee_amount`, `status`, `paid_at`, `queued_at`,
  unique on `(checkout_id, tenant_id)`.

The unique `(checkout_id, tenant_id)` index is the structural guarantee that a duplicated
notification cannot split a checkout twice; the row lock in `PaymentService::markPaid()` is the
runtime guarantee that two simultaneous notifications cannot both win.

## 7. Web pages and API modules

Web pages (Blade, `routes/web.php`):

| Role | Pages |
| --- | --- |
| Pelanggan | `/` (type table; `?ganti=1` corrects it and keeps the cart), `/meja/{n}` (table QR), `/menu?kategori=&cari=`, `/menu/{product}` (add-on picker), `/menu/{product}/foto`, `/pesanan/baru`, `/pesanan/{reference}` (+ `POST /tunai`), `POST /selesai` |
| Staf | `/masuk`, `/keluar` |
| Kasir | `/kasir`, `POST /kasir/{reference}/konfirmasi` |
| Gerai | `/gerai` (orders), `/gerai/pendapatan` (statement, + `/ekspor` CSV), `/gerai/menu`, `/gerai/addon`, `/gerai/bahan` (+ `/riwayat`) |
| Pengelola | `/pengelola` (summary), `/pengelola/bagi-hasil` (+ `/ekspor` CSV, print), `/pengelola/bagi-hasil/{tenant}` (statement of one gerai, + `/ekspor`), `/pengelola/pesanan` (+ `/ekspor` CSV, `/{checkout}` one order), `/pengelola/menu` (read-only), `/pengelola/gerai`, `/pengelola/akun`, `/pengelola/kategori` |

JSON API (`/api/v1`, legacy except the notification and QR proxy):

| Module | Endpoints |
| --- | --- |
| Catalog | `GET /catalog/tenants`, `GET /catalog/tenants/{tenant}/products` |
| Cart quote | `POST /cart/quote` |
| Checkout | `POST /checkouts` (requires `Idempotency-Key`), `GET /checkouts/{reference}` |
| Payment | `POST /checkouts/{reference}/payment-attempts`, `GET /checkouts/{reference}/qris`, `POST /payments/midtrans/notification` |
| Tenant orders (auth) | `GET /tenant/orders`, `GET /tenant/orders/{id}`, `POST /tenant/orders/{id}/queue-preparation` |
| Settlement (auth, operator) | `GET /operator/settlements?from=&to=` |

Full request/response examples are in [`API.md`](API.md).

## 8. Acceptance criteria

- [x] A cart mixing tenants produces one checkout with one child order per tenant.
- [x] Child orders are `unpaid` at creation and cannot enter the kitchen queue before payment.
- [x] A signature-valid `settlement` notification marks the checkout `paid` and each child order
      `paid`, storing the 80/20 split.
- [x] Replaying the same notification three times yields one paid state, one notification row, and
      one split.
- [x] An invalid signature changes no state and is stored with `signature_valid = false`.
- [x] A `gross_amount` mismatch is flagged, not paid.
- [x] An expired checkout cannot become paid.
- [x] A lost notification is repaired by `payments:reconcile` through Get Status.
- [x] A duplicate `Idempotency-Key` with a different cart returns `409`.
- [x] The same `Idempotency-Key` with the same cart returns the original checkout and does not
      create a second charge.
- [x] Cross-tenant reads and queue actions return `403`; guests get `401`.
- [x] The settlement report reconciles: `tenant_share + platform_fee = gross` for every row and in
      total.
- [x] A cart mixing three tenants produces three child orders whose subtotals sum to the checkout.
- [x] The 80/20 split is whole rupiah for edge amounts (Rp 1, 7,777, 33,333, 50,001) and never
      loses a rupiah to rounding.
- [x] Seeder creates 13 revenue-share gerai + 1 bar, one account per gerai, one cashier and one
      manager.
- [x] Removing a safeguard breaks the test that is supposed to catch it: 12 of 13 mutations killed,
      with the survivor explained in [`EVIDENCE.md`](EVIDENCE.md).
- [x] A cash checkout gets one pending cash attempt; the cashier's confirmation pays and splits it
      once, a second confirmation returns `already_paid`, and an expired cash checkout is refused.
- [x] A signed gateway event cannot settle a cash attempt; a cash checkout cannot open a QRIS attempt.
- [x] A bar order keeps its whole amount and stays out of the 80:20 totals.
- [x] A second settlement event does not rewrite an already settled QRIS attempt.
- [x] The four Tabel III-4 scenarios run through the web pages, including gerai isolation (403)
      and role guards.
- [x] Daily and weekly recaps start at `RECAP_DAY_START_HOUR` WIB (default 00:00, app timezone
      Asia/Jakarta); with 5, a payment at 04:59 counts for the night before and one at 05:00 does not.
- [x] A cart left idle on a shared tablet is emptied after `CART_IDLE_MINUTES`.
- [x] Burger (now kebab in the seed) + empty cheese add-on: the add-on is refused and greyed out, the burger stays
      orderable; stock is taken once, summed across lines, rolled back when short, and given back
      once on expiry; gerai can only change their own menu, add-ons and stock.
- [x] Pengelola: summary, order history with CSV export (formula cells escaped), gerai and
      account management (no self-lockout, never the last pengelola), categories.
- [x] Menu, home and review pages say "13 gerai dan bar minuman"; the recap shows zero rows and
      exports the same numbers as CSV; the statement of one gerai adds up to its row; error pages and form errors are in Indonesian.
- [x] All of the above is covered by the automated suite (143 tests, 927 assertions).

## 9. Evaluation

Per iteration: black-box testing against the SRS (four techniques, percentage of requirements
passing, first round and after fixes), then scenario-based UAT with a short interview:
5 pelanggan + 1 kasir (iteration 1), 3 gerai + 1 pengelola (iteration 2). Details and acceptance
criteria: `docs/PLAN.md` sections 9 and 10.

## 10. Non-goals

- Production payment settlement, refunds, chargebacks, payouts to tenants.
- Customer accounts, loyalty, delivery, printers, kitchen display hardware. (Ingredient inventory
  was added on 11 Dec 2026 as deliver-more; see section 11.)
- Schema-per-tenant or database-per-tenant isolation (documented as a rejected alternative).
- Microservices, Kubernetes, message brokers.
- A waiting-line board (dropped from scope to keep the thesis testable).

## 11. Menu management and ingredient stock (deliver more, 11 Dec 2026)

Not promised in Bab III; reported in Bab IV as an addition. Authority over a menu stays with its
gerai; the pengelola only views menus and manages gerai, accounts and categories.

Rules:

14. A menu item may have a recipe (ingredient use per portion, whole numbers in the ingredient's
    unit: gram, ml, pcs, porsi). An item without a recipe has no stock limit.
15. Add-ons are extras a gerai offers on chosen items, each with its own price and recipe. The server
    accepts an add-on only if that gerai offers it on that item. The add-on price is part of the line
    total, so the 80:20 split includes it. An empty add-on is shown as habis and cannot be chosen; the
    item stays orderable without it.
16. Stock is taken when the checkout is created, in the same transaction: needs are summed per
    ingredient across the cart, rows are locked in id order, and a short ingredient rolls back the
    whole checkout with a message naming the item or add-on. Stock is given back once when the
    checkout expires unpaid. A paid checkout keeps it. Every change is a ledger row
    (`inventory_movements`: pesanan, batal, restok, koreksi) with user and note.
16a. A menu price is at least Rp 1 and a recipe line needs both an ingredient and an amount. A category in use
    is deleted only together with a replacement for its menu items.
17. Menu items, add-ons, ingredients, gerai and accounts are archived or deactivated, never
    deleted, so orders and the recap stay intact. Turning revenue sharing on or off for a gerai only
    affects payments confirmed afterwards.

18. (DM-18, 26 Dec 2026) A gerai may upload one photo per menu item: JPG, PNG or WebP, 200 to 4096
    pixels. The server decodes it and stores a new JPEG of at most 800 pixels on the private disk;
    `/menu/{product}/foto` serves it. Replacing or removing a photo deletes the old file.
19. Everything outside the manuscript is marked: `docs/PLAN.md` section 10b, the asterisk "fitur tambahan" on
    staff pages (`MARK_ADDITIONAL_FEATURES`), and comments in the code.

Tables: `categories`, `ingredients`, `product_ingredients`, `addons`, `addon_ingredients`,
`addon_product`, `checkout_item_addons`, `inventory_movements`; `products.category_id`,
`products.description`, `products.is_available`, `products.photo_path`, `checkout_items.addons_amount`, `users.is_active`.

Stock locking is backed by a PostgreSQL 17.9 race run on four server processes (EVIDENCE 4.0b):
40 and 100 parallel checkouts for 10 and 20 portions gave exactly 10 and 20 successes, stock never
below 0, ledger consistent.

