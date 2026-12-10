# GMFS Pemesanan Mandiri — Laravel app

This folder is the whole application (Laravel 13 + Blade). Setup, accounts and the demo script are in
the repository [`README.md`](../README.md); project rules are in [`AGENTS.md`](../AGENTS.md) and the
plan in [`docs/PLAN.md`](../docs/PLAN.md).

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000
php artisan test
```
