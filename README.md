# GMFS Pemesanan Mandiri

Rancang Bangun Sistem Pemesanan Mandiri Berbasis Web pada Gajah Mada Food Street Menggunakan Metode
Prototyping.

The thesis prototype for a pujasera with 13 gerai and a drinks bar run by the manager. Customers
open the web app from the QR code on their table (or a tablet at the venue), put items from several
gerai in one cart and pay once: **QRIS through Midtrans sandbox** or **cash confirmed by the
cashier**. The order is split per gerai and forwarded with the table number only after payment.
Each gerai sees only its own orders and revenue; the manager sees the 80:20 revenue share per gerai,
with the bar listed apart.

- App: Laravel 13 full-stack (Blade), PHP 8.5, in `backend/`. No frontend build step.
- Database: PostgreSQL 17 (Tabel III-1 of the manuscript); SQLite works for a quick local run.
- Payments: Midtrans Core API (QRIS, sandbox) and cashier-confirmed cash.
- Tests: 143 tests / 927 assertions (`cd backend && php artisan test`).
- Laravel only: no React, no Livewire (decision 11 Dec 2026). The October React prototype is in
  git history.

Docs: [`docs/PLAN.md`](docs/PLAN.md) (plan from the manuscript) · [`docs/PRD.md`](docs/PRD.md) ·
[`docs/BSD.md`](docs/BSD.md) · [`docs/API.md`](docs/API.md) · [`docs/EVIDENCE.md`](docs/EVIDENCE.md) ·
[`docs/devlog/`](docs/devlog/README.md)

## 1. Prerequisites

- PHP 8.3+ (8.5 used) with `pdo_sqlite` or `pdo_pgsql`, and Composer 2
- Optional: PostgreSQL 17, a Midtrans sandbox account, a `cacert.pem` bundle on Windows (section 4)

## 2. Run it

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000   # 0.0.0.0 so phones on the same Wi-Fi can open it
php artisan schedule:work                        # second shell: expiry, stock release, Midtrans reconciliation
```

Useful settings in `backend/.env`:

```dotenv
DB_CONNECTION=sqlite              # or pgsql with DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxx
MIDTRANS_BASE_URL=https://api.sandbox.midtrans.com
CHECKOUT_TTL_MINUTES=15           # QRIS window
CASH_CHECKOUT_TTL_MINUTES=30      # cash window, provisional until K-19
TABLE_COUNT=40                    # tables with a QR code, provisional until the field count
SHARED_IDLE_SECONDS=120           # shared kiosk or tablet: ask, then return to the start page; 0 = off
RECAP_DAY_START_HOUR=0            # hour a recap day changes; 5 keeps one night (17.00 to 03.00) on one date
PLATFORM_FEE_PERCENT=20
```

### Pages

| Who | Open |
| --- | --- |
| Pelanggan | `http://<host>:8000/meja/12` (what the table QR encodes) or `/` to type the table |
| Kasir | `/masuk` as `kasir@example.com` |
| Penyewa gerai | `/masuk` as `<gerai-slug>@example.com`, e.g. `chicken-panic@example.com` |
| Pengelola | `/masuk` as `pengelola@example.com` |

All seeded passwords are `password`.

Keep `php artisan schedule:work` running during demos and UAT: an unpaid order holds its
ingredients until `checkouts:expire` gives them back, so without the scheduler abandoned orders
make items show "Habis".

Gerai manage their own menu, add-ons and ingredient stock (`/gerai/menu`, `/gerai/addon`,
`/gerai/bahan`). The pengelola has a summary, the revenue-share recap, order history with CSV
export, a read-only view of every gerai's menu and stock, and pages for gerai, staff accounts and
categories. Demo scenario in the seed data: at *Rayan Kebab* the cheese stock is 0, so *Kebab
Keju* and the *Keju* add-on show "Habis" while *Kebab Sapi* can still be ordered (with *Telur*);
restock the cheese at `/gerai/bahan` as `rayan-kebab@example.com` and both become available. The 13 gerai names come from the
GMFS cashier receipt; menus and prices are samples, not the real menus, until the menu boards are
collected in the field (PLAN P0-02). Print one QR code per table pointing to `/meja/{n}`.

## 3. Midtrans sandbox

1. Create/log in to a Midtrans sandbox account and copy the **Server Key** and **Client Key** from
   *Settings → Access Keys* into `backend/.env`.
2. In *Settings → Configuration*, set the **Payment Notification URL** to
   `https://<your-tunnel-host>/api/v1/payments/midtrans/notification`.
3. Start the tunnel and keep it running while demoing:

   ```bash
   ngrok http 8000
   # or
   cloudflared tunnel --url http://localhost:8000
   ```

4. Pay a generated QRIS code with any sandbox QRIS simulator. Midtrans delivers the notification to
   the tunnel; the app verifies `signature_key`, marks the checkout paid, and splits it.

Without a tunnel the notification cannot reach a laptop, but the payment is still picked up: the
customer's **"Saya sudah bayar, cek status"** button and the scheduled `payments:reconcile` both ask
Midtrans Get Status and go through the same handler. Without sandbox keys at all, use the CLI
harness in section 5.

Security notes:

- The server key lives only in `backend/.env`. It never reaches the browser and is never committed.
- Every notification is checked with `SHA512(order_id + status_code + gross_amount + server_key)`.
- Pages never contain the raw gateway response or the Midtrans QR URL; the QR image is proxied
  through `/api/v1/checkouts/{reference}/qris`.

## 4. Windows / local PHP TLS fix

If a charge fails with `cURL error 60: SSL certificate ... unable to get local issuer certificate`,
your PHP has no CA bundle configured. Fix it in one of two ways:

1. Download `https://curl.se/ca/cacert.pem`, then either
   - set `curl.cainfo=C:\path\to\cacert.pem` and `openssl.cafile=C:\path\to\cacert.pem` in
     `php.ini`, or
   - set `MIDTRANS_CA_BUNDLE=C:\path\to\cacert.pem` in `backend/.env`. The gateway passes it to
     Guzzle as the `verify` option, and ignores it when the file does not exist.

The same fix applies to `payments:reconcile`, which calls the Get Status API.

## 5. Demo script (the four UAT scenarios)

1. **Pelanggan** opens `/meja/12`, adds items from two gerai (e.g. *Chicken Panic* and
   *Rayan Kebab*), checks the review page ("Anda memesan dari 2 gerai"), and chooses:
   - **Tunai di kasir**: the page shows the order code, the total and the deadline;
   - **QRIS**: the page shows the QR. With sandbox keys, pay it in the Midtrans simulator and press
     "cek status". Without keys the page says QRIS is unavailable and offers cash for the same order; to
     demo QRIS offline, take the reference from the page address and run:

     ```bash
     php artisan payments:demo-charge <reference>   # pending attempt, no network call
     php artisan payments:simulate <reference>      # signed Midtrans-shaped notification
     ```
2. **Kasir** (`/kasir`) finds the code or table and presses **Konfirmasi lunas**. Pressing it again
   changes nothing.
3. **Gerai** (`/gerai`) sees only its own part of the order with the table number and presses
   **Mulai siapkan**; its revenue for the week is below, order by order under **Pendapatan**.
4. **Pengelola** (`/pengelola`) reads sales per gerai with the 80:20 share for the chosen period;
   the bar appears separately without a share.

### CLI commands

| Command | Purpose |
| --- | --- |
| `php artisan checkouts:expire` | Expire unpaid checkouts past `expires_at`, cancel their gerai orders |
| `php artisan payments:reconcile` | Get Status for pending QRIS attempts older than 2 minutes |
| `php artisan payments:demo-charge <reference>` | Offline demo: pending QRIS attempt without calling Midtrans |
| `php artisan payments:simulate <reference> [--outcome=settlement\|expire\|deny\|cancel]` | Signed, Midtrans-shaped notification through the real handler |

## 6. Tests

```bash
cd backend
php artisan test                # whole suite
php artisan test --filter=PaymentNotificationTest
vendor/bin/pint app config database routes tests   # formatting
```

| Suite | Covers |
| --- | --- |
| `CheckoutFlowTest` | Split at checkout for two and three tenants, idempotency key replay, 409 on a different cart, gateway failure retry, queue blocked before payment |
| `PaymentNotificationTest` | Paid split (including Rp 1 and odd amounts), replayed notifications, invalid signature, amount mismatch, late payment, already-paid, unknown order, expiry, reconciliation, forged-then-genuine delivery |
| `TenantIsolationTest` | Manager scoping, guessed IDs (`403`), operator read-only access, guest `401`, QR proxy |
| `SettlementTest` | 80/20 stored split, unpaid excluded, date filter, totals reconcile |
| `CatalogAndSeederTest` | 13 tenants, manager per tenant, integer rupiah prices, unknown product rejected |

Mutation sensitivity (does removing a safeguard actually break a test?):

```bash
cd backend
php scripts/mutation-check.php          # 12 of 13 mutations killed, M2 explained
php scripts/mutation-check.php --only=M4
```

The harness patches one safeguard at a time, runs the test that should catch it, prints the failure
line, and restores the file. The results are recorded in [`docs/EVIDENCE.md`](docs/EVIDENCE.md).

Concurrency evidence (same `Idempotency-Key` in parallel, replayed notifications) needs a running
PostgreSQL-backed server:

```bash
cd backend
php artisan serve --port=8000
# in another shell
php scripts/break-it.php http://127.0.0.1:8000 50
php scripts/stock-race.php http://127.0.0.1:8000 40 <productId-with-recipe>
```

The harness picks two products from different tenants if no ids are passed, fires N parallel
requests at both the checkout and the notification endpoint, then asserts the invariants against
the database.

One `php artisan serve` process handles one request at a time on Windows
(`PHP_CLI_SERVER_WORKERS` does not work there), so a single port serialises the requests. For real
parallelism, start several ports and pass them comma-separated:

```bash
cd backend
php artisan serve --port=8000
php artisan serve --port=8001
php artisan serve --port=8002
php artisan serve --port=8003
# in another shell
php scripts/break-it.php \
  http://127.0.0.1:8000,http://127.0.0.1:8001,http://127.0.0.1:8002,http://127.0.0.1:8003 100
```

On Linux/macOS you can instead raise the worker count with
`PHP_CLI_SERVER_WORKERS=8 php artisan serve --port=8000`. The PHP build needs `pdo_pgsql` enabled
(uncomment `extension=pdo_pgsql` in `php.ini`). SQLite only proves correctness, not concurrency: it
serialises writers.

Recorded runs (PostgreSQL 17.6, four processes, N = 50 and 100) and a single-process control run are
in [`docs/EVIDENCE.md`](docs/EVIDENCE.md) section 4. The suite itself also passes unchanged on
PostgreSQL (`docs/EVIDENCE.md` section 2.1).

## 7. Repository structure

```
backend/
  routes/web.php                 Blade pages: pelanggan, kasir, gerai, pengelola, login
  routes/api.php                 /api/v1 (Midtrans notification, QR proxy, legacy JSON API)
  app/Http/Controllers/Web/      CustomerController, CashierController, TenantDashboardController,
                                 ManagerDashboardController, AuthController
  app/Services/                  CartService, CheckoutService, PaymentService (QRIS + cash),
                                 SettlementService, MidtransGateway
  app/Console/Commands/          checkouts:expire, payments:reconcile, payments:demo-charge,
                                 payments:simulate
  resources/views/               pelanggan/*, staf/*, layouts/app
  public/css/app.css             the only stylesheet
  public/js/app.js               small plain JavaScript: cart and status updates without a page reload
  database/seeders/              13 gerai + bar, staff accounts
  scripts/                       break-it.php, mutation-check.php
  tests/                         143 tests / 927 assertions
docs/                            PLAN, PRD, BSD, API, EVIDENCE, BACKLOG, devlog
scripts/devlog-measure.sh        per-commit measurement for the devlog
```

## 8. Known limitations

- **Sandbox only.** No production keys, no money moves to gerai accounts.
- **Placeholder data.** Gerai, menus, table count and the cash window are provisional until the
  field observation and decision K-19.
- **No refund handling.** A late payment is recorded as `late_payment` and left for manual handling.
- **Concurrency evidence needs PostgreSQL and several server processes** (see `docs/EVIDENCE.md`).
- **No kitchen lifecycle beyond `queued`.** Delivery to the table stays manual (Batasan 2).
- **Single-node scheduler.** `schedule:work` or a cron entry is assumed.
