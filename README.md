# Folio Commerce

A Laravel 13 / Vue 3 / Inertia 2 commerce application implementing the core of [the project specification](COMPLETE_PROJECT_DOCUMENTATION.md). This is an implementation checkpoint, not completion of every phase or a production certification. The remaining work is recorded in section 31 of the specification.

## First-time local setup

Follow these steps in order from a fresh clone. Commands run from the repository root unless stated otherwise. The example uses `localhost:8000` and a dedicated MySQL database; change every matching host and port setting together if you use different values.

### 1. Install the prerequisites

- Git and Composer 2.
- PHP 8.3 or newer, with `pdo_mysql`, `gd` (JPEG and WebP support), `fileinfo`, `mbstring`, `openssl`, `intl`, `bcmath`, and `zip`. GD processes the theme seeder's bundled images. Install `pdo_sqlite` as well if you want to use the default in-memory SQLite test configuration.
- MySQL 8.0 (the verified local database), a MySQL client or administration tool, and a user allowed to create and alter tables in a dedicated application database.
- Node.js 24 and npm. The repository's `.nvmrc` selects Node 24; `package.json` requires at least Node 22.12. The commands below use `nvm`; install it first or select Node 24 with your own version manager.

Check the tools before installing packages:

```sh
php -v
composer --version
node -v
npm -v
php -m
```

### 2. Clone the repository and select Node

```sh
git clone <repository-url> folio-commerce
cd folio-commerce
```

With `nvm` installed, select the repository's Node version:

```sh
nvm install
nvm use
```

If you do not use `nvm`, install Node 24 by another method and confirm that `node -v` reports version 24.

### 3. Create an empty MySQL database

Connect as a MySQL administrator (`mysql -u root -p`, or your platform's equivalent) and run:

```sql
CREATE DATABASE folio_commerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'folio'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-local-password';
GRANT ALL PRIVILEGES ON folio_commerce.* TO 'folio'@'127.0.0.1';
```

Use an existing MySQL account instead if your environment manages database users. The database must be empty for a first installation. Keep test data in a separate database.

### 4. Install packages and configure `.env`

```sh
cp .env.example .env
```

Edit `.env` with the database credentials from step 3 and these local host settings:

```dotenv
APP_NAME="Folio Commerce"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=folio_commerce
DB_USERNAME=folio
DB_PASSWORD=replace-with-a-local-password

SAAS_CENTRAL_DOMAIN=localhost
SAAS_SCHEME=http
SAAS_PORT=8000
SESSION_DOMAIN=null

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
MAIL_FROM_ADDRESS=hello@example.com
```

`SAAS_CENTRAL_DOMAIN` is the hostname only: do not include `http://` or `:8000`. Store URLs use `{store-slug}.localhost:8000`; the port in `SAAS_PORT` must match the PHP server. Keep `SESSION_DOMAIN=null` so Admin, vendor, and customer cookies remain host-only. `MAIL_MAILER=log` writes development mail to `storage/logs/laravel.log`; configure a real transport only when you need delivery outside your machine. The selected database session, cache, and queue tables are created by the migrations. Other optional integrations in `.env.example` can retain their defaults for local development.

If you want a password other than the local seed default, set `DEFAULT_USERS_PASSWORD` to a value of at least 12 characters **before** running the seeder. Seeding again does not reset existing passwords.

Install the locked PHP and JavaScript dependencies, generate the application key, and discard any cached settings after editing `.env`:

```sh
composer install --no-interaction --prefer-dist
composer check-platform-reqs
npm ci --ignore-scripts
php artisan key:generate --no-interaction
php artisan config:clear --no-interaction
```

Do not commit `.env` or reuse the example database password.

### 5. Create the schema and seed a working storefront

```sh
php artisan migrate --no-interaction
php artisan db:seed --no-interaction
php artisan storage:link --no-interaction
npm run build
```

`migrate` creates the commerce, theme, session, cache, and queue tables. The default `DatabaseSeeder` runs `DefaultUsersSeeder` and `VendorStorefrontSeeder`: it registers all eight theme defaults and store types, creates the local example accounts, and publishes the **Commerce** theme for `vendor@example.com` with sample categories, products, banners, images, navigation, shipping, a coupon, and a complete homepage. The seeders are safe to rerun; they retain existing passwords, merchant edits, and the vendor's active theme. `storage:link` makes product images in `storage/app/public` available through `/storage`. The private theme media stays on the local disk and is served by application routes.

Unless you set `DEFAULT_USERS_PASSWORD` before seeding, the new local Admin, vendor, and customer accounts all use `ChangeMe!2026`.

For a database with theme definitions but no example accounts or catalog, run `php artisan db:seed --class=ThemeSeeder --no-interaction` instead of the default seeder, then create an Admin interactively with `php artisan commerce:admin owner@example.com`. The Admin command prompts for a password of at least 12 characters. New stores need an active plan configured in the Admin Panel before normal billing and onboarding.

### 6. Start the application

```sh
composer run dev
```

This starts the PHP development server on port 8000, Vite, the database queue listener, and the log viewer. In a second terminal, run the scheduler so reservation expiry, subscriptions, queued campaigns, and commerce email notifications are processed:

```sh
php artisan schedule:work
```

You can also run `php artisan serve --host=127.0.0.1 --port=8000`, `npm run dev`, and `php artisan queue:work` in separate terminals instead of `composer run dev`. Keep the scheduler running separately in either case. If you only use the built assets from step 5, the Vite process is optional until you edit frontend code.

| First-run destination | Local address |
| --- | --- |
| Admin login | `http://localhost:8000/admin/login` |
| Vendor login | `http://localhost:8000/vendor/login` |
| Demo store | `http://default-store.localhost:8000/` |
| Demo vendor dashboard | `http://default-store.localhost:8000/vendor/dashboard` |
| Demo customer login | `http://default-store.localhost:8000/login` |
| New vendor registration | `http://localhost:8000/vendor/register` |

Sign in with `admin@example.com`, `vendor@example.com`, or `customer@example.com` at their respective login pages. The seeded Admin and vendor can sign in immediately; the customer account belongs only to the demo store. If your OS or browser does not resolve `default-store.localhost`, add `127.0.0.1 default-store.localhost` to your local hosts file. Use the central hostname from `APP_URL` and `SAAS_CENTRAL_DOMAIN` for Admin and onboarding pages, and its `default-store` subdomain for the demo storefront; unrelated hosts intentionally return 404.

### 7. Verify the installation

Open the Admin login and demo store above, then check the configured routes and asset build:

```sh
php artisan route:list --except-vendor
npm run build
```

For automated tests, install `pdo_sqlite` and run `php artisan test --compact`. Without that extension, create a separate disposable MySQL database and run `DB_CONNECTION=mysql DB_DATABASE=folio_commerce_test php artisan test --compact`; never use the application database for tests because `RefreshDatabase` rebuilds the test database. The [Verification](#verification) section includes the database creation commands and formatting checks.

If a page reports a missing Vite manifest, run `npm run build` or start `npm run dev`. If images are missing, confirm that `php artisan storage:link` completed and `storage` and `bootstrap/cache` are writable. If a store subdomain returns 404, verify the store slug, `APP_URL`, `SAAS_CENTRAL_DOMAIN`, `SAAS_PORT`, and your local DNS or hosts entry.

After setup, Admins can configure active plans, vendor registration, and platform settings at `/admin/login`. New vendors register at `/vendor/register`, verify their email, and manage their store through its subdomain. Billing supports trial and offline purchase flows; an offline purchase activates after Admin approval.

Each vendor owns one store. The database enforces `UNIQUE(stores.user_id)` with required owner/type foreign keys. Vendors may invite limited staff through a dedicated invitation signup that does not provision another store; owning another store never grants access to this store. Store types and module capabilities are managed in `/admin/store-types`. Type capability edits apply immediately to existing stores; inactive types remain attached to existing stores but are hidden from new registrations.

## Hosts and login routes

Set `APP_URL` and `SAAS_CENTRAL_DOMAIN` consistently. For local development:

```dotenv
APP_URL=http://localhost:8000
SAAS_CENTRAL_DOMAIN=localhost
SAAS_SCHEME=http
SAAS_PORT=8000
```

`SAAS_CENTRAL_DOMAIN` is a hostname without a scheme, path, or port. `SAAS_PORT` is optional in production. For production set `APP_URL=https://example.com`, `SAAS_CENTRAL_DOMAIN=example.com`, `SAAS_SCHEME=https`, and leave `SAAS_PORT` empty. Run `php artisan config:clear` after configuration changes; production may rebuild configuration with `config:cache`.

| Actor | Login | Dashboard | Authentication |
| --- | --- | --- | --- |
| Admin | central host `/admin/login` | central host `/admin/dashboard` | Internal `platform` guard; active `admin` role with complete access |
| Vendor | central host `/vendor/login`, or store host `/vendor/login` | `{slug}.central-host/vendor/dashboard` | `web` guard; verified identity, ownership or explicitly assigned staff permissions |
| Customer | store host `/login` | store host `/account` | `customer` guard; account belongs to the resolved store |
| New vendor | central host `/vendor/register` | Verify email, then enter owned-store dashboard | Separate vendor account + store/type registration |

Admin and onboarding routes exist only on the central host. Public catalog routes use the store host: `/`, `/products`, `/product/{slug}`, `/cart`, `/checkout`. Unknown, reserved, nested, and unrelated hosts return 404. Draft stores in active organizations show a branded opening-soon page at their subdomain homepage; their catalog, customer login, and checkout remain private until publishing. Suspended/archived/maintenance stores and suspended organizations remain unavailable. Published restaurants use menu-specific navigation with their own live categories, dishes, prices, and branding. Vendors retain dashboard/billing/support access for recovery; suspended stores cannot be restored by the vendor.

Cookies are host-only, including the CSRF cookie. Central vendor sign-in uses a database-backed, 60-second, single-use token to establish a separate session on the store host. Storefront customer sessions do not share the central Admin session cookie. No mutable singleton tenant context is used: the resolved store lives on the current request and is cleared afterwards; background operations use explicit store/order IDs.

Store slugs use lowercase letters, digits, and internal hyphens, at most 63 characters. Common infrastructure names are reserved. Slugs and ownership are immutable in routine settings; ownership transfers and domain renames require a separately reviewed migration.

## Default accounts

```sh
php artisan db:seed --class=DefaultUsersSeeder
```

`DefaultUsersSeeder` alone creates an Admin at `admin@example.com`; in `local`/`testing`, it also creates `vendor@example.com`, its `default-store`, and `customer@example.com` for that store. Newly created local accounts use **`ChangeMe!2026`** unless you set `DEFAULT_USERS_PASSWORD` in `.env` before seeding. Set your own password for a shared development environment. Outside local/testing, a private password of at least 12 characters is required and the vendor/customer demo accounts are not created.

`DefaultUsersSeeder` does not add sample products or publish the demo storefront. Use the default `php artisan db:seed --no-interaction` command from step 5 for the complete local example. Repeated runs preserve existing passwords and store customization; conflicting existing Admin roles stop seeding. The seeder prints the account login and dashboard URLs.

## Existing data and compatibility

Before upgrading an existing installation, back up the database. The additive architecture migration creates store types and nullable ownership/type columns. It audits ownership, memberships, slugs, type references, and tenants with multiple stores before backfilling required foreign keys and adding the unique owner constraint. Existing stores map to the editable `general-store` type; their existing settings are retained. Conflicts stop the integrity migration with record IDs for manual resolution. After fixing them, rerun migrations and the read-only audit:

```sh
php artisan migrate --force --no-interaction
php artisan commerce:architecture-audit
```

An existing active Admin takes precedence during conversion. Legacy privileged accounts are converted to `admin` and disabled when redundant; if no active Admin exists, the first active legacy account is retained. Original name/role/status/permissions are saved in `architecture_admin_backups`, and conversion is audited. Passwords and historical audit records are preserved. The migration's rollback restores the recorded legacy identities; this deliberately restores the old privilege model and should accompany a code rollback. Rolling back the additive schema removes newly added classification/settings fields, so restore a tested backup or use a forward fix on a live installation.

Old `/platform/*` URLs return 404. Old central `/login` redirects to `/vendor/login`. GET `/s/{slug}/...` redirects to the store host and preserves query filters. Valid legacy signed order-access, customer-verification, and unsubscribe links are verified at their original URL and re-signed for the tenant host without extending their expiration. Old vendor `/app/stores/{id}/...` GET links require authentication and ownership before transferring to the store dashboard. Old mutation endpoints are not retained; all forms use the new routes.

## DNS, reverse proxy, and TLS

Production DNS and certificates require access to the selected domain and hosting environment. They have **not** been provisioned by a local code change. Configure apex and wildcard DNS records to the application; install a certificate covering both the apex and `*.example.com`; and use a web-server host configuration such as the following (replace the domain, socket and certificate paths):

```nginx
server {
    listen 80;
    server_name example.com *.example.com;
    return 301 https://$host$request_uri;
}
server {
    listen 443 ssl;
    server_name example.com *.example.com;
    root /path/to/folio-commerce/public;
    ssl_certificate /etc/letsencrypt/live/example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/example.com/privkey.pem;
    add_header Referrer-Policy strict-origin-when-cross-origin always;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known).* { deny all; }
}
```

Use an explicit default server that rejects unrelated hosts. Configure trusted proxies only for infrastructure you control; never accept arbitrary forwarded host headers. Set `SESSION_SECURE_COOKIE=true` in production. `*.localhost` works in Chrome in the verified local environment; other development setups may need a DNS resolver. Custom domains are a separate, unimplemented routing/TLS lifecycle even though ownership TXT verification exists.

## Working modules

- Admin: store types/capabilities, stores/vendor approval/suspension, orders and shipments across vendors, theme registry, encrypted gateway credential vault, global registration/notification settings, organizations/status, Admin accounts, plans/version snapshots, offline subscription invoices and evidence approval/rejection, platform content, vendor support, and audit history.
- Vendor: one owned-store dashboard, categories, product variants/media/private files, opening stock and reasoned adjustments, suppliers/purchase orders/partial receiving, CSV validation/import/export, customers, staff invitations, billing, store settings, shipping, taxes, coupons, review moderation, pages/blogs/FAQs, support/inbox, reports, and read-only API tokens.
- Storefront/customer: catalog search/categories, product variants, cart CRUD, server quotes, coupons, physical-only flat/unit/weight shipping, inclusive/exclusive taxes, idempotent guest/account checkout, offline/COD payments, private order access, receipts, fulfillment, returns/refunds, bounded paid downloads, addresses, wishlist, verified-purchase reviews, recovery/verification, and support.
- Marketing: opt-in newsletter audience, draft/scheduled campaigns, delivery deduplication, signed unsubscribe confirmation, and suppression checks before email delivery.
- Operational foundation: additive migrations, transaction/row-lock protected money and stock changes, immutable order snapshots and stock history, audit events, an order outbox, scheduled maintenance, and CI configuration.

Eight selectable themes—Commerce, Grocery, Fashion, Electronics, Furniture, Kids, Restaurant, and Manti—have separate seeded colors, layouts, typography, imagery, homepage sections, and sample catalogs. A store has one published theme at a time. The demo vendor's seeded catalog follows theme activation; merchant-created products and edited branding remain intact.

## Background processing

Run Laravel's scheduler in development:

```sh
php artisan schedule:work
```

In deployment, invoke `php artisan schedule:run` every minute. `commerce:maintain` expires unpaid reservations and subscriptions, materializes outbox notifications, queues scheduled campaigns, suppresses opted-out campaign recipients, and delivers up to 100 pending/failed messages per run. Configure and test the mail transport before enabling the scheduler. This implementation uses bounded scheduler batches; it does not yet supply the distributed queue/reconciliation infrastructure described in the full specification.

## Verification

```sh
npm run build
vendor/bin/pint --dirty --format agent
php artisan test --compact
```

The default PHPUnit configuration uses an isolated in-memory SQLite database. If your PHP lacks `pdo_sqlite`, create a **dedicated disposable test database** and explicitly override both connection and database, for example:

```sh
DB_CONNECTION=mysql DB_DATABASE=folio_commerce_test php artisan test --compact
```

Create the test database with the MySQL administrator account before running that command:

```sql
CREATE DATABASE folio_commerce_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON folio_commerce_test.* TO 'folio'@'127.0.0.1';
```

Never point the tests at your application database: `RefreshDatabase` rebuilds its configured test database. CI installs `pdo_sqlite`, builds assets, checks PHP formatting, runs tests, and audits Composer dependencies. The complete suite should be run after changes.

## API

Owners create expiring tokens in API access. Requests require a bearer token, an active store membership, and a store-specific `products.read` or `orders.read` ability:

```text
GET /api/v1/stores/{id}/products
GET /api/v1/stores/{id}/orders
```

Responses use Laravel resource `data`, `links`, and `meta` pagination. Sensitive payment credentials and digital storage paths are excluded. This is a read-only integration API; the complete API/app ecosystem in the specification remains future work.

## Release status

Checkout currently enables bank transfer/manual payments and COD. No online gateway is implemented or certified. Store subdomains resolve securely from the configured central suffix. Custom-domain ownership verification checks a DNS TXT proof; custom-domain routing, production DNS/TLS provisioning and monitoring still require deployment work. The Admin credential vault securely manages secrets; storing a provider key does not install or activate a payment adapter. Do not treat this repository as ready for a public production launch until the outstanding specification and release gates have been completed.
