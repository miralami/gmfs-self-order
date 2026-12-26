# AGENTS.md — GMFS Pemesanan Mandiri

Project rules for any coding agent working in this repository. Read this file, then
`docs/PLAN.md` (the plan derived from the thesis proposal), `docs/PRD.md`, `docs/BSD.md` and
`docs/API.md` before changing code. `backend/AGENTS.md` contains Laravel Boost's framework
guidelines; it is subordinate to this file on project decisions.

## What this project is

The prototype for the thesis "Rancang Bangun Sistem Pemesanan Mandiri Berbasis Web dengan Metode
Prototyping" at Gajah Mada Food Street (GMFS), a pujasera with 13 gerai plus a drinks bar run by the
manager. Customers open the web app from a QR code on their table (or a tablet), put items from
several gerai in one cart, and pay once: QRIS through Midtrans sandbox, or cash confirmed by the
cashier. The order is split per gerai and forwarded with the table number only after payment.
Each gerai sees only its own orders; the manager sees the 80:20 revenue share per gerai. The
thesis manuscript lives outside this repo; `docs/PLAN.md` records what it promises.

## Layout

- `backend/` — Laravel 13, PHP 8.5. Blade pages for all four roles (`routes/web.php`,
  `app/Http/Controllers/Web`, `resources/views`, `public/css/app.css`, no build step) plus the
  original JSON API under `/api/v1` (`routes/api.php`), which also hosts the Midtrans notification.
- No separate frontend: the student chose Laravel only (11 Dec 2026), no React, no Livewire, so
  every part of the app can be explained from Laravel. The October React SPA is in git history.
- `docs/` — PLAN, PRD, BSD (design), API, EVIDENCE, devlog. Keep them true when behavior changes.
- `docs/devlog/` — PPR-04 development log: one task = one commit, prompts, per-commit measurement.
- `backend/scripts/break-it.php`, `backend/scripts/mutation-check.php` — concurrency, replay and
  mutation evidence harnesses.
- `openlib-scraper/` — unrelated user work. **Never modify or commit it.**

## Commands

```bash
# backend
cd backend
composer install
php artisan migrate:fresh --seed
php artisan serve --port=8000          # pelanggan: /meja/1 · staf: /masuk
php artisan schedule:work              # expiry + Midtrans reconciliation
php artisan test                       # all tests must stay green
vendor/bin/pint app config database routes tests
php scripts/break-it.php http://127.0.0.1:8000 50
php scripts/mutation-check.php

# per-commit measurement for the devlog (from the repo root)
bash scripts/devlog-measure.sh <TASK-ID>
```

## Non-negotiable invariants

1. **Money is integer rupiah.** Never floats, never cents. Column names: `price`, `unit_price`,
   `line_total`, `total_amount`, `tenant_share_amount`, `platform_fee_amount`, `amount`.
2. **The server owns prices, totals and gerai identity.** The browser sends product ids and
   quantities only; the cart lives in the server session.
3. **Split at checkout.** One `tenant_orders` row per `(checkout_id, tenant_id)` with a unique
   index. Never create child orders inside the notification handler or the cashier action.
4. **Payment state is monotonic.** `paid` is terminal. There are exactly two ways to `paid`:
   a Midtrans settlement (notification or reconciliation) and the cashier's cash confirmation.
   Both go through row locks and `PaymentService::settleCheckout()`; both refuse expired checkouts.
   A settled attempt is never rewritten.
   `switchToCash()` only changes the method of an unpaid QRIS checkout with no open QR (DM-24).
5. **Every payment notification is signature-verified** with
   `SHA512(order_id + status_code + gross_amount + server_key)` and `hash_equals()`. Gateway
   events and reconciliation never touch cash attempts.
6. **Duplicate deliveries must be harmless.** Keep the unique indexes on
   `(gateway_order_id, transaction_status, status_code, signature_key)` and `gateway_order_id`.
   A second cashier confirmation returns `already_paid` and writes nothing.
7. **Gerai order queries start with `visibleTo($user)`.** No `withoutGlobalScopes()`, no raw
   `DB::table` on tenant tables. Policies repeat the check. Staff pages are behind `auth` and
   `peran:<role>`; unknown roles fail closed.
8. **Revenue share is 80/20, stored at confirmation**, fee = `intdiv(total * 20, 100)`, share =
   remainder. Gerai with `revenue_share_applies = false` (the bar) store fee 0 and are reported
   apart from the 80:20 totals. Never recompute on read.
9. **Exactly one payment gateway: Midtrans.** Do not add a mock HTTP adapter or a web "simulate
   payment" button. Cash is not a gateway. Offline QRIS demos use `payments:demo-charge` +
   `payments:simulate`, which go through the real handler.
10. **Secrets stay in `backend/.env`.** Commit `.env.example`. The server key never reaches the
    browser. The tracked `.mcp.json` holds only token-free servers; a local copy with API
    tokens must be marked `git update-index --skip-worktree .mcp.json` and never committed.
11. **Stock is taken in the checkout transaction.** `InventoryService::reserve()` runs inside the
    checkout insert transaction, sums needs per ingredient, locks rows in id order and never lets
    stock go below 0; `release()` gives it back once from both expiry paths. Items without a recipe
    are unlimited. Every stock change is an `inventory_movements` row.
12. **Archive, never delete** menu items, add-ons, ingredients, gerai and accounts: orders cascade
    from them. Only the owning gerai changes its menu, add-ons and stock (gate `kelola-gerai`).

## Working agreement

- Small vertical slices: one task (ID from `docs/PLAN.md`), tests, Pint, devlog measurement, one
  commit. Log prompts in `docs/devlog/sesi-YYYY-MM-DD.md`.
- Core zones are test-first: tenancy, payment attempts, webhook and cash confirmation, state
  transitions, split, settlement, authorization. Never delete, skip or weaken a test without the
  student's explicit approval.
- Read the official Midtrans docs before touching payment code; cite the URL in a comment where the
  behavior is not obvious.
- Stay with plain Laravel + Blade + the one CSS file. Do not add a JS framework, Livewire, Inertia
  or a UI kit without the student's approval: they must be able to defend every layer.
- UI text is Indonesian and follows the manuscript's terms: pemesanan mandiri, gerai, pujasera,
  pengelola, bagi hasil. Do not call it a kiosk.
- Do not expand scope beyond `docs/PLAN.md` section 1. New ideas go to `docs/BACKLOG.md`;
  unresolved facts are questions for the student, not guesses.
- If behavior changes, update `docs/API.md` and the relevant table in `docs/PRD.md` in the same
  commit.
- Keep `docs/EVIDENCE.md` honest: a number there must be reproducible by a command in that file.
- Never commit `openlib-scraper/`, `.env`, `.mcp.json`, `vendor/`, `node_modules/`, or build output.

## Open items (ask, do not assume)

See `docs/PLAN.md` section 3: database choice (P-07), cash checkout window (K-19, default 30 min),
real gerai list and menus (P-02, P0-02), table count (default 40), who processes bar orders (PL-01),
whether to retire the legacy JSON endpoints and their tests (PL-06), Midtrans sandbox keys, and the AI-appendix question
(P-01).
