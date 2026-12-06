# helixShop

An online store for training courses — a complete rewrite of myShop with Laravel.

myShop was a simple PHP shop; helixShop is the same shop, written from scratch with Laravel: secure authentication, a shopping cart, orders and ZarinPal payments, secure course downloads, and an admin panel. Everything works with real data; there are no showcase numbers, ratings, or discounts in the code.

## Stack

- PHP 8.3 — Laravel 13
- MySQL 8.4 or MariaDB 10.11+
- Inertia 3 + React 19 — Vite 7 — Tailwind 4
- Pest for testing

## Features

- **Shop:** course and category listings, search and filters (sorting, price range), course detail pages with tabs and syllabi.
- **Cart and orders:** cart kept in the session, prices always read from the database, coupons re-validated at every step, re-purchasing a course is blocked, orders are reserved for 15 minutes, and expired orders are released by the scheduler.
- **ZarinPal payments:** the gateway is separated behind a contract (Gateway); the callback reads the amount from the saved order, not from the query string; codes 100/101 mean success and are never processed twice; mismatches are logged.
- **Secure downloads:** one-time token with a sha256 hash, a signed 60-minute link, a cap of 5 downloads per enrollment, files served from a private disk, and path traversal rejected.
- **Authentication:** registration, login and logout, email verification with a signed link, remember-me with hashing and rotation on every use, 60-minute sessions, login locked after 5 failed attempts in 15 minutes.
- **Admin panel (`/admin`):** dashboard, management of products, categories, orders (viewing and cancelling unpaid orders), coupons, and users; changing a user's role is admin-only and is always recorded in `admin_audit_logs`.

## Installation and Running

Prerequisites: PHP 8.3 with the required extensions, Composer, Node 20+, MySQL 8.4 or MariaDB 10.11+.

```bash
git clone https://github.com/sinamahboub/helixShop.git
cd helixShop
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Put these in `.env`:

```env
APP_NAME=helixShop
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helixshop
DB_USERNAME=helixshop
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_LIFETIME=60

ZARINPAL_MERCHANT_ID=...
ZARINPAL_SANDBOX=false
```

`ZARINPAL_MERCHANT_ID` is a secret; it stays only in the deployment server's `.env` and is never committed. For testing with the ZarinPal sandbox, set `ZARINPAL_SANDBOX=true`.

```bash
php artisan migrate --force
npm run build
php artisan serve
```

The scheduler (releasing expired orders, every 5 minutes) via the system cron:

```cron
* * * * * cd /path/to/helixShop && php artisan schedule:run >> /dev/null 2>&1
```

## Tests

```bash
./vendor/bin/pest
```

Tests run against a separate test database (`helixshop_test`; configured in `phpunit.xml` and `.env.testing`) and never touch the real database.

## Security Notes

- Prices, discounts, and payment amounts are always computed server-side from the database; user input has no effect on the amount.
- Downloads are only for the enrollment owner, using a one-time token.
- Destructive Artisan commands such as `migrate:fresh` only run against the test database; never against the real database.
- The 60-minute session only applies when `SESSION_LIFETIME=60` is set in the deployment `.env`.

## Project Structure

```
app/
  Console/Commands/   # releasing expired orders
  Contracts/          # payment gateway contract
  Enums/              # role, order/payment status, product/coupon type
  Http/
    Controllers/      # shop, authentication, Admin/*
    Middleware/       # Inertia sharing, remember-me
    Requests/         # input validation (including Admin/*)
  Models/             # Eloquent models — 19 shop tables
  Policies/           # authorizations (admin, order owner)
  Services/           # shop, authentication, cart, ZarinPal logic
database/migrations/  # migrations for the 19 tables
resources/js/         # React pages (shop + Admin/*)
routes/               # web.php, console.php (scheduling)
tests/                # Pest tests
```

## License

MIT
