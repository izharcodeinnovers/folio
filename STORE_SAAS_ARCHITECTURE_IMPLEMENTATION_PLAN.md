# Store SaaS — Admin, Vendor, Store Types & Subdomain Architecture

**Document type:** Implementation specification and task checklist  
**Suggested project location:** `/saas/STORE_SAAS_ARCHITECTURE_IMPLEMENTATION_PLAN.md`  
**Stack:** Laravel + Vue 3 + Inertia.js + MySQL  
**Scope:** Replace the Super Admin/Platform model with one full-access Admin panel; introduce vendor registration, dynamic store types, strict store ownership, and isolated subdomain-based storefronts.

> **Status:** Application architecture implemented and migrated on the local MySQL database. See section 16 for code, verification, compatibility decisions, and outstanding infrastructure prerequisites. Production wildcard DNS/TLS, staging deployment, and release monitoring have not been provisioned or certified.

---

## 1. Goals and Non-Negotiable Requirements

- [x] Remove the **Super Admin** account type, permissions, interfaces, routes, labels, tests, and default seed record.
- [x] Keep a single **Admin** role with complete access to SaaS-wide management features.
- [x] Replace public-facing `/platform/*` URLs with `/admin/*`, including login and dashboard.
- [x] Add a dedicated **vendor registration and store-creation flow**, independent from customer registration.
- [x] Allow a vendor to choose a dynamically managed **store type** (restaurant, general store, eCommerce, grocery, etc.).
- [x] Implement fully dynamic database-backed CRUD for all relevant Admin and Vendor modules.
- [x] Enforce **one owned store per vendor account** in the database and the application; do not rely on UI-only restrictions.
- [x] Save every store's owner using a `user_id` foreign key and its selected type using a `store_type_id` foreign key.
- [x] Give each store a unique slug and corresponding subdomain such as `freshmart.example.com`.
- [x] Resolve the active store securely from the request host, and isolate each store's data and public pages.
- [x] Build consistent, visually polished, accessible, and responsive Admin, Vendor, registration, and storefront interfaces.
- [x] Migrate existing accounts, stores, memberships, and URLs safely, without silently deleting data.

### Out of scope for this architecture change

- Replacing unrelated, working eCommerce modules without reason.
- Requiring a custom domain for launch; custom domains can be added later.
- Assuming actual DNS/TLS production setup is complete simply because Laravel routes exist.
- Adding a new Super Admin under another name.

---

## 2. Roles, Authentication, and Permissions

| Actor | Model / account source | Authentication guard | Scope | Capabilities |
|---|---|---|---|---|
| Admin | Existing `PlatformAdmin` (rename class only if justified) | Existing `platform` guard may remain internally; optionally refactor to `admin` | All tenants and platform settings | Full SaaS administration |
| Vendor / Store owner | `User` | `web` | Only the vendor's owned store | Manage store, products, orders, customers, settings, etc. |
| Customer | Existing `Customer` | Existing `customer` guard | Only the current store | Browse, purchase, manage own orders and profile |
| Store staff (optional future extension) | `User` + `TenantMembership` | `web` | Assigned store with limited permissions | Role-specific store operations |

**Key distinction:** Removing `/platform` from URLs does not itself require renaming the underlying Laravel `platform` authentication guard or database table. Keep internal names temporarily if they support a safe migration; rename them only after evaluating every dependency.

### 2.1 Admin access

- [x] Only `role = admin` is recognized as a platform-wide administrator.
- [x] Admin can view all stores, vendor accounts, subscriptions, store types, orders (as authorized by the platform policy), billing, platform configurations, reports, audit logs, and global settings.
- [x] Remove any `super_admin` checks and explicitly map old checks to the Admin's approved capabilities.
- [x] Block Admin URLs to customers and vendors; block Vendor routes to unauthenticated users and other vendors.
- [x] Use guard-aware middleware and authorization policies; avoid granting accidental permissions across guards.
- [x] Require CSRF protection, secure password hashing, request throttling, session rotation on login, and logout invalidation.

### 2.2 Default account seeding

- [x] Update `Database\Seeders\DefaultUsersSeeder` to create **one default Admin**, not a Super Admin.
- [x] Preserve existing Admin passwords when rerunning (`firstOrCreate` or carefully validated equivalent).
- [x] Never silently change the role of an existing account if it conflicts with the expected role.
- [x] Read the seed password from `DEFAULT_USERS_PASSWORD` and prohibit publicly known fallback passwords in non-local environments.
- [x] Vendor and Customer demo seed accounts may remain for **local/testing** only, if required.
- [x] If a demo vendor is created, provision exactly one owned store and a Customer associated with that store.
- [x] Display the updated routes at the end of the seeder.

### 2.3 Existing Super Admin data

- [x] Identify all `PlatformAdmin` rows with the old `super_admin` role.
- [x] Prepare a **reviewed migration/conversion strategy** (convert designated account to `admin`, disable redundant accounts, or require manual resolution).
- [x] Ensure there is no accidental duplicate privileged account and no loss of audit history.
- [x] Make the change reversible where possible; do not hard-delete a real account as an automatic side effect.

---

## 3. URL and Route Design

Assume the SaaS root domain is `example.com` (replace with the configured production domain).

| Page / action | URI / URL | Notes |
|---|---|---|
| Marketing website | `http://saas.test/` | Public SaaS homepage |
| Admin login | `http://saas.test/admin/login` | Admin guard only |
| Admin dashboard | `http://saas.test/admin/dashboard` | Full platform management |
| Store type manager | `http://saas.test/admin/store-types` | Admin CRUD |
| All stores | `http://saas.test/admin/stores` | Admin listing/actions |
| Vendor onboarding | `http://saas.test/vendor/register` | Dedicated vendor + store registration |
| Vendor sign-in (recommended) | `http://saas.test/vendor/login` | Discover and redirect to owned-store dashboard |
| Vendor dashboard | `https://freshmart.example.com/vendor/dashboard` | Resolved store + verified owner |
| Store homepage | `https://freshmart.example.com/` | Store-specific storefront |
| Store catalog | `https://freshmart.example.com/products` | Store-specific products |
| Store customer login | `https://freshmart.example.com/login` | Customer guard scoped to store |
| Store customer account | `https://freshmart.example.com/account` | Customer's account for this store |

**Required route changes**

- [x] Change existing `platform.login` and `platform.dashboard` named routes to `admin.login` and `admin.dashboard` (or add temporary aliases with tested redirects).
- [x] Replace links and redirects in Laravel, Vue, Inertia, notifications, emails, seeders, tests, navigation, and documentation.
- [x] Explicitly restrict `/admin/*` to the configured **central domain**; reject `/admin/*` as a tenant storefront route.
- [x] For existing `/platform/*` URLs, decide whether to return `404` or temporarily redirect (301/302) to `/admin/*` without exposing privileged content; remove them after the migration window.
- [x] Keep root-domain, Admin, Vendor onboarding, store subdomain, API, and customer-auth route groups separate.

---

## 4. Data Model and Relationships

Build on existing models and migrations. The current project may already contain `Tenant`, `Store`, `TenantMembership`, `PlatformAdmin`, and `Customer`; extend these instead of duplicating tables.

### 4.1 Entity relationship overview

```mermaid
erDiagram
    USERS ||--o| STORES : owns
    STORE_TYPES ||--o{ STORES : classifies
    TENANTS ||--o{ STORES : contains_if_existing_architecture
    STORES ||--o{ CUSTOMERS : serves
    STORES ||--o{ PRODUCTS : lists
    STORES ||--o{ ORDERS : receives
    USERS ||--o{ TENANT_MEMBERSHIPS : may_hold
    TENANTS ||--o{ TENANT_MEMBERSHIPS : has
    STORES ||--o{ STORE_DOMAINS : may_have
```

`TENANTS`, `TENANT_MEMBERSHIPS`, and `STORE_DOMAINS` are conditional upon the current app model or planned future custom-domain support. Preserve existing tenant mapping and customer ownership semantics.

### 4.2 `users` table / `User` model

- The vendor account is an ordinary authenticated `User` with vendor/owner authorization via the store relation or its verified owner membership.
- Keep existing fields, indexes, authentication conventions, and verification flow.
- Eloquent relationship:

```php
public function store(): HasOne
{
    return $this->hasOne(Store::class, 'user_id');
}
```

- [x] Disallow registering the same email twice according to the existing user authentication policy.
- [x] Before opening store creation, show an explanatory message and a dashboard link if `$user->store` already exists.

### 4.3 `store_types` table / `StoreType` model

Create this table **only if an equivalent store-category table does not already exist**.

| Column | Suggested type | Rule |
|---|---|---|
| `id` | big integer PK | Primary key |
| `name` | varchar(120) | Required |
| `slug` | varchar(120) | Unique, required |
| `description` | text nullable | Admin-editable |
| `icon` | varchar(100) nullable | Safe icon identifier |
| `features` | json nullable | Typed, validated feature settings |
| `is_active` | boolean | Default true |
| `sort_order` | unsigned integer | Default 0 |
| `created_at`, `updated_at` | timestamps | Laravel-managed |
| `deleted_at` | timestamp nullable | Optional soft deletion, if required |

Relationships:

```php
public function stores(): HasMany
{
    return $this->hasMany(Store::class);
}
```

- [x] Admin can create, list, view, edit, activate/deactivate, reorder, and safely archive store types.
- [x] Do not physically delete a type that is used by existing stores; instead deactivate/archive it or require a deliberate migration.
- [x] Display only active store types to new vendors; retain inactive types for existing stores.
- [x] Seed editable starter types: `restaurant`, `general-store`, `ecommerce`, `grocery`, `fashion`, `electronics`.
- [x] Make store-type features dynamic; validate `features` against an explicit feature schema instead of trusting arbitrary client-side JSON.

### 4.4 `stores` table / `Store` model

Extend the existing `stores` table with these fields if they do not already exist:

| Column | Suggested type | Rule |
|---|---|---|
| `id` | PK | Existing key type preserved |
| `user_id` | foreign key to `users.id` | **Required + UNIQUE** for one owned store per user |
| `store_type_id` | foreign key to `store_types.id` | Required after backfill |
| `name` | varchar(160) | Required store name |
| `slug` | varchar(100) | **Unique**, normalized for DNS subdomain label |
| `status` | enum/string | e.g. `pending`, `active`, `suspended` |
| `tenant_id` | existing FK (if present) | Preserve existing tenancy associations |
| `settings` | json nullable | Validate and scope to store |
| `created_at`, `updated_at` | timestamps | Laravel-managed |

Indexes and constraints:

```text
UNIQUE(stores.user_id)
UNIQUE(stores.slug)
FOREIGN KEY(stores.user_id) REFERENCES users(id)
FOREIGN KEY(stores.store_type_id) REFERENCES store_types(id)
```

- [x] Choose safe referential delete behavior (usually `RESTRICT` for owners/types with financial or historical records, or a documented soft-delete lifecycle).
- [x] Backfill existing stores **before** enabling `NOT NULL` and `UNIQUE` constraints.
- [x] Detect duplicate owner assignments, duplicate slugs, missing owners, invalid type assignments, and tenants with multiple stores; produce a resolution report instead of forcing destructive changes.
- [x] Use a single consistent owner relationship: `Store::belongsTo(User::class, 'user_id')`.
- [x] Preserve/align existing `Store::belongsTo(Tenant::class)` if tenancy is represented separately.

Relationships:

```php
public function owner(): BelongsTo
{
    return $this->belongsTo(User::class, 'user_id');
}

public function storeType(): BelongsTo
{
    return $this->belongsTo(StoreType::class);
}
```

Store-scoped relationships (adapt to real model names):

```php
public function products(): HasMany
{
    return $this->hasMany(Product::class);
}

public function customers(): HasMany
{
    return $this->hasMany(Customer::class);
}

public function orders(): HasMany
{
    return $this->hasMany(Order::class);
}
```

### 4.5 Customers and store memberships

- [x] Preserve `customers.store_id` and enforce valid foreign keys if the current architecture uses store-scoped customer accounts.
- [x] Ensure the same email can be handled correctly across stores according to the application's customer-identity strategy; uniqueness may be `(store_id, email)` rather than global.
- [x] Existing `TenantMembership` must be consistent with the owner. The vendor's membership must be `owner` and `active`.
- [x] Prevent a person from creating a second owned store even if they have memberships elsewhere.
- [x] If the business rule means **one affiliation total** (not just one *owned* store), document and enforce that stronger constraint explicitly before implementing staff accounts.

---

## 5. Domain and Subdomain Architecture

### 5.1 Slug generation

Examples:

```text
"Fresh Mart"   -> freshmart.example.com
"Food Corner"  -> foodcorner.example.com
"Fashion Hub"  -> fashionhub.example.com
```

Slug rules:

- [x] Normalize names to a lowercase, ASCII-compatible DNS label.
- [x] Allow only `a-z`, `0-9`, and internal hyphens; no leading/trailing hyphens; maximum 63 characters per DNS label.
- [x] Choose a documented slug convention. For example, `Fresh Mart` can become `freshmart` if you remove spaces, or `fresh-mart` if you convert them to hyphens. Be consistent.
- [x] Reserve names such as `www`, `admin`, `api`, `mail`, `app`, `support`, and `static`.
- [x] Check uniqueness case-insensitively and enforce uniqueness at the **database** level.
- [x] On collision, return a useful validation message or offer safe alternatives, e.g. `freshmart2`, without overriding another store.
- [x] Treat slug changes as a domain migration; do not unexpectedly break existing links, emails, callbacks, or SEO.

### 5.2 Resolve store from request host

- [x] Create middleware such as `ResolveStoreFromSubdomain`.
- [x] Read the validated `Host` header through Laravel's request APIs, with correct trusted-host/trusted-proxy settings.
- [x] Allow only approved platform suffixes, e.g. `*.example.com`; reject unrelated/forged hosts.
- [x] Exclude the apex domain (`example.com`) and reserved subdomains from tenant lookup.
- [x] Resolve the slug to exactly one active store; reject unknown or suspended stores with an appropriate response.
- [x] Bind the resolved Store (and existing Tenant if applicable) as **request-scoped context**.
- [x] Use that store context in all customer/storefront queries, model lookups, policies, and API handlers.
- [x] Clear tenant context across jobs, queue workers, tests, and long-running workers to prevent cross-request data leakage.
- [x] Create a tenant-safe URL helper/service for links in emails, invoices, and notifications.

### 5.3 Infrastructure prerequisites

- [ ] Configure wildcard DNS (`*.example.com`) to resolve to the application.
- [ ] Configure the reverse proxy / web server to accept the wildcard host.
- [ ] Configure wildcard TLS certificate and HTTPS redirects.
- [x] Set session/cookie domain and SameSite behavior deliberately; separate Admin sessions from store/customer sessions where practical.
- [ ] Test signup, login, logout, CSRF, OAuth/payment redirects (if any), and cookie scoping across subdomains.
- [x] Support local development via a suitable test domain (`*.localhost` only if your local network/browser setup resolves it, or a development DNS service).

### 5.4 Future custom domains

Optional later model: `StoreDomain` with `store_id`, `hostname` (unique), `is_primary`, `verification_status`, and verification details. Verify ownership, provide TLS, enforce canonical redirects, and never route an unverified claimed domain to a tenant.

---

## 6. Vendor Registration and Store Provisioning

### 6.1 Registration form UI

Create a **separate Vendor Registration** page using Vue 3 + Inertia.js.

**Account fields:** Vendor name, email, password, confirm password; other optional approved contact information.

**Store fields:** Store name, proposed subdomain (live preview), store type selector, optional description, logo (optional and validated), address/contact fields where appropriate.

- [x] Display store-type cards dynamically from active `store_types` records.
- [x] Cards include icon, description, and feature highlights.
- [x] Visually show selected state; keyboard and screen-reader accessible.
- [x] Show domain preview: `yourstore.example.com`.
- [x] Validate everything server-side, not only in Vue.
- [x] Add loading, success, error, and duplicate-store states with clear messaging.

### 6.2 Validation rules

- [x] Vendor email: required, normalized, unique according to User table rules.
- [x] Password: confirmed, strong, hashed by Laravel model/cast or password service.
- [x] Store name: required, length-limited, safe to display.
- [x] Store type: required and must reference an active type.
- [x] Slug: valid, not reserved, unique, valid DNS label.
- [x] Avoid client-provided `user_id`, `tenant_id`, `owner` role, or privileged settings; derive server-side.
- [x] Throttle registration and use bot/abuse defenses as appropriate.

### 6.3 Provisioning algorithm

1. Validate account, store details, type, and unique slug.
2. If the user is already authenticated, confirm they do **not** own a store.
3. Start a database transaction.
4. Create or securely identify the Vendor `User`; verify the ownership/signup state.
5. Call/refactor existing `ProvisionTenant` so it creates the necessary tenant and **exactly one Store**.
6. Persist `stores.user_id`, `stores.store_type_id`, `stores.slug`, store status, and existing tenant relations.
7. Create/validate the `TenantMembership` owner record (if membership architecture is in use).
8. Initialize allowed feature settings from the selected Store Type.
9. Commit; perform external side effects (welcome emails, analytics, billing setup) with **after-commit** jobs/events.
10. Redirect to verified vendor onboarding or the new store dashboard subdomain.

**Concurrency requirement:** Service-level `exists()` checks are insufficient. Catch unique-key violations on `stores.user_id` and `stores.slug` and return safe validation errors. Idempotency/retry behavior must not create a second store or orphan records.

---

## 7. Dynamic Store-Type Features

| Store type | Baseline modules | Type-specific modules / examples |
|---|---|---|
| Restaurant | Dashboard, products/menu, orders, customers, settings | Menu categories, modifiers, opening hours, delivery/pickup, tables (optional) |
| General Store | Dashboard, products, inventory, orders, customers | Units, local delivery, simple inventory |
| eCommerce | Catalog, inventory, orders, customers, promotions | Variants, shipping, returns, coupons |
| Grocery | Products, inventory, orders | Weight/quantity units, delivery slots, expiry tracking (if needed) |
| Fashion | Products, inventory, orders | Size/color variants, collections |
| Electronics | Products, inventory, orders | Specs, warranty info, serial tracking (optional) |

- [x] Persist base capabilities as validated configuration, not hardcoded role logic in Vue.
- [x] Compute effective permissions from Admin policy + vendor ownership + active store type/features + subscription plan (if applicable).
- [x] Protect backend routes and actions for disabled modules; hiding a menu is **not** authorization.
- [x] Let Admin edit the type's default capabilities and decide whether changes affect existing stores automatically or by an explicit rollout/migration.
- [x] Make adding a new store type possible through Admin CRUD without code changes for the generic type information; truly new specialized workflows may still require code.

---

## 8. Admin Panel Features

**Entry:** `/admin/login` → `/admin/dashboard`

### 8.1 Platform dashboard

- [x] Total vendors, active stores, suspended stores, customers, orders, sales and subscription KPIs.
- [x] Date-range filters, exportable reports, useful graphs, recent activity.
- [x] Real database queries and correctly scoped analytics; no static demo cards in production.

### 8.2 Vendor management

- [x] Dynamic vendor listing, search, filters, pagination and detail pages.
- [x] Review/approve/suspend vendors with clear audit trail.
- [x] View the vendor's single owned store and store type.
- [x] Allow safe account recovery and password reset flows; never display plaintext passwords.

### 8.3 Store management

- [x] List, view, edit permitted settings, activate/suspend, archive, and safely transfer ownership if supported.
- [x] Filter by store type, status, registration date, vendor.
- [x] Show full subdomain and links to public store.
- [x] Prevent duplicate slugs and duplicate owner assignment on Admin updates.
- [x] Preserve historical orders and invoices for archived stores according to retention policy.

### 8.4 Store-type management

- [x] List, create, edit, view, activate/deactivate, sort, and safe archive.
- [x] Editable capabilities, images/icons, names and descriptions.
- [x] Show number of stores per type; prevent destructive deletion in use.

### 8.5 Other SaaS-wide modules

- [x] Subscription plans and billing administration (when part of the existing project).
- [x] Payment gateway and platform settings with encrypted secrets.
- [x] Global policies and operational reports.
- [x] Audit logs, security events, support and notification settings.

---

## 9. Vendor Panel Features

**Entry:** `https://{store-slug}.example.com/vendor/dashboard` after owner authorization.

### 9.1 Core modules

- [x] Dashboard with store-specific KPIs and analytics.
- [x] Store profile: name, branding, descriptions, contact information, location and policies.
- [x] Product/catalog CRUD and store-specific categories.
- [x] Inventory/stock tracking and adjustments.
- [x] Orders: list, detail, status updates, refunds/returns where supported.
- [x] Customer directory and store-scoped customer information.
- [x] Taxes, shipping/delivery, payment settings as allowed by plan and type.
- [x] Discounts, coupons, banners and marketing settings where enabled.
- [x] Storefront themes/content management where available.
- [x] Store subscription, usage, billing history, invoices and upgrade actions when enabled.
- [x] Profile, password, notifications, and account security settings.

### 9.2 Authorization requirements

- [x] Every controller, query, form request, service, and job verifies `store_id`/tenant ownership.
- [x] A vendor may view/edit **only** the store belonging to their authenticated user.
- [x] Do not trust hidden `store_id` or `user_id` form fields; use server-resolved context.
- [x] Prevent direct ID guessing and cross-store export, download, upload, and media access.
- [x] Vendor cannot access `/admin` or another vendor's subdomain management functions.

---

## 10. Customer Storefront

- [x] Serve public storefront from the resolved subdomain.
- [x] Show the correct store name, logo, colors, navigation, products/menu, catalog filters, and policies.
- [x] Allow store-scoped customer registration/login, address book, cart, checkout, payment, order history, and profile where those modules exist.
- [x] Keep sessions, carts, prices, coupons, uploaded files, and orders isolated by store.
- [x] Enforce storefront visibility and purchasing rules for suspended stores.
- [x] Show a useful 404 for unknown slugs and a safe suspended/unavailable page for inactive stores.

---

## 11. Laravel and Vue / Inertia Implementation Map

Suggested structure; adapt to actual app architecture before creating classes:

```text
app/
  Http/
    Controllers/
      Admin/
        Auth/
        DashboardController.php
        StoreController.php
        StoreTypeController.php
        VendorController.php
      Vendor/
        Auth/
        RegistrationController.php
        DashboardController.php
        StoreSettingsController.php
      Storefront/
        HomeController.php
    Middleware/
      ResolveStoreFromSubdomain.php
      EnsureAdmin.php
      EnsureStoreOwner.php
    Requests/
      Admin/
        StoreTypeRequest.php
        StoreRequest.php
      Vendor/
        RegisterVendorRequest.php
        UpdateStoreRequest.php
  Models/
    PlatformAdmin.php          # existing, internal name optional to change
    User.php
    Store.php                  # existing
    StoreType.php              # new
    Customer.php               # existing
    Tenant.php                 # preserve if existing
    TenantMembership.php       # preserve if existing
  Policies/
    StorePolicy.php
    StoreTypePolicy.php
    ProductPolicy.php
    OrderPolicy.php
  Services/
    ProvisionTenant.php       # extend existing rather than duplicate
    GenerateStoreSlug.php
    StoreContext.php
    StoreFeatureService.php
  Support/
    StoreUrl.php
resources/js/
  Layouts/
    AdminLayout.vue
    VendorLayout.vue
    StorefrontLayout.vue
  Pages/
    Admin/
      Auth/Login.vue
      Dashboard.vue
      Stores/Index.vue
      Stores/Edit.vue
      StoreTypes/Index.vue
      StoreTypes/Create.vue
      StoreTypes/Edit.vue
    Vendor/
      Auth/Register.vue
      Auth/Login.vue
      Dashboard.vue
      Store/Settings.vue
    Storefront/
      Home.vue
      Products/Index.vue
      Account/
routes/
  web.php                      # or separate domain/feature route files
  admin.php                    # optional
  vendor.php                   # optional
  storefront.php               # optional
database/
  migrations/
    *_create_store_types_table.php
    *_add_store_owner_and_type_to_stores_table.php
  seeders/
    DefaultUsersSeeder.php
    StoreTypeSeeder.php
```

### Inertia implementation details

- [x] Use reusable Vue components: responsive shell, navigation, drawer, cards, tables, inputs, selects, badges, dialogs and toast messages.
- [x] Use Laravel Form Requests for validation and policies for authorization.
- [x] Use Inertia forms with pending state and field-level server validation.
- [x] Support filtering, sorting, and pagination through URL query parameters.
- [x] Share only current-user and current-store information that is safe to expose in page props.
- [x] Add meaningful empty, loading, error, access-denied, and offline states.
- [ ] Use consistent design tokens, responsive typography, accessible color contrast, focus states, mobile navigation, and keyboard-friendly controls.

---

## 12. Migration and Compatibility Strategy

**Never run a destructive migration on existing production data without a backup and a tested rollback plan.**

### Phase A: Audit

- [x] Inspect `/saas/COMPLETE_PROJECT_DOCUMENTATION.md` and actual migrations/models/services/routes before changing anything.
- [x] Inventory references to `super_admin`, `/platform`, `platform.*` routes, `ProvisionTenant`, `TenantMembership`, Store columns and domain generation.
- [x] Measure existing owner/store relations and identify invalid or duplicate data.

### Phase B: Additive schema

- [x] Create `store_types` and seed initial types.
- [x] Add initially nullable `stores.user_id` and `stores.store_type_id` where necessary.
- [x] Backfill records from the existing tenant/member owner relationship.
- [x] Assign a valid store type to every legacy store using explicit mapping or Admin review.
- [x] Normalize/check existing store slugs and reserved names.

### Phase C: Enforce integrity

- [x] Resolve all duplicate owners/slugs before unique indexes.
- [x] Add foreign keys, unique constraints, and non-null requirements as appropriate.
- [x] Add concurrency-safe provisioning logic and ownership policies.

### Phase D: Update routes and UI

- [x] Implement `/admin/*` and update named route references.
- [x] Remove Super Admin UI and rewrite role-related checks.
- [x] Implement vendor registration, store-type picker, unique subdomain display and redirects.
- [x] Add domain middleware and store-context isolation.

### Phase E: Infrastructure and release

- [ ] Configure DNS, TLS, reverse proxy, trusted hosts, cookies and queue context.
- [ ] Run migrations on staging with a production-like snapshot.
- [ ] Perform security checks and automated tests.
- [ ] Deploy with monitored redirects, error handling and rollback procedures.
- [x] Update the main project documentation and relevant onboarding links.

---

## 13. Test Plan / Acceptance Criteria

### Authentication and Admin

- [x] Seeder creates an Admin with full intended access and does not create a Super Admin.
- [x] `GET /admin/login` displays Admin login on the central host.
- [x] Authenticated Admin can visit `/admin/dashboard`.
- [x] Vendors/customers cannot enter Admin pages or call Admin APIs.
- [x] Old `/platform` route behavior matches the documented migration decision.

### Store ownership

- [x] Vendor can register and create one store successfully.
- [x] Existing vendor with one owned store cannot create a second store, including via direct POST/API requests.
- [x] Two concurrent create attempts cannot produce two stores for one owner.
- [x] Admin cannot accidentally assign the same owner to multiple stores.
- [x] All Store records have valid owner and type foreign keys after migration.

### Store types

- [x] Store-type listing and CRUD are backed by MySQL, not static Vue data.
- [x] Inactive types are hidden during registration but remain usable by stores that already have them.
- [x] Types in use cannot be destructively removed.
- [x] Type-specific features appear only when enabled and are enforced in backend authorization.

### Domains and isolation

- [x] `freshmart.example.com` loads only the Fresh Mart store.
- [x] `foodcorner.example.com` loads only the Food Corner store.
- [x] `admin.example.com`, `www.example.com`, arbitrary external hosts, and unknown slugs cannot impersonate a store.
- [x] Vendor A cannot access or mutate Vendor B's products/orders/settings by changing IDs or Host headers.
- [x] Customers, carts, orders and uploads do not leak across stores.
- [x] Suspended stores cannot take new orders unless explicitly allowed by documented policy.

### UX and reliability

- [ ] Registration, CRUD, filtering, searching, pagination and edit forms work on desktop, tablet and mobile.
- [x] Validation errors are actionable and persist correct field values.
- [x] Buttons show loading state; destructive actions require confirmation.
- [x] Email links, password reset links and payment callback URLs use intended domain/host.
- [x] Background jobs correctly restore and clear tenant context.

---

## 14. Definition of Done

This architecture change is complete only when:

1. One **Admin** role owns full platform access; Super Admin is absent from active product behavior.
2. Admin signs in through `/admin/login` and operates through `/admin/*`.
3. A new vendor registers through a dedicated form and selects an active, database-managed store type.
4. The vendor owns **no more than one** store, enforced by a unique `stores.user_id` constraint.
5. Each store has an owner, store type, unique slug and valid tenant mapping.
6. The store is accessible through `https://{store-slug}.example.com` with working DNS and HTTPS.
7. Admin, Vendor, and Customer operations are correctly authenticated, authorized, and tenant-scoped.
8. Store types, store metadata and supported operational modules use real database CRUD.
9. Admin/Vendor/customer interfaces are attractive, responsive, accessible, and free of dead-end actions.
10. Migrations, tests, seeders, security checks and documentation have been updated and verified in staging.

---

## 15. Implementation Guidance for the Development Agent

> Analyze the current Laravel + Vue 3 + Inertia.js application and its main `/saas/COMPLETE_PROJECT_DOCUMENTATION.md` before making edits. Implement the changes described here in incremental, testable phases. Prefer updating existing models and services over introducing duplicate tenancy structures. Do not perform destructive data migrations without a verified mapping and backup. The implementation must use MySQL-backed dynamic CRUD, valid Eloquent relationships, guard-aware policies, secure subdomain resolution, one-store-per-owner constraints, and responsive UI. After each phase, run applicable migrations, feature tests, and frontend checks; document any incomplete external prerequisites such as wildcard DNS or TLS.

---

## 16. Implemented architecture and verification

- `StoreType`, `Store`, and `User` now expose the owner/type/store relationships. Three additive migrations provide type defaults, audited administrator conversion, ownership backfill/constraints, one-time vendor sign-in tokens, and global settings. Existing owner, tenant, membership, store settings, and historical commerce data are retained. Invalid mappings block integrity enforcement and are reported by `commerce:architecture-audit`.
- `/admin/*` is central-host only. The internal `platform` guard/table/class names are deliberately retained. Only active `admin` accounts receive SaaS-wide access. There is no active legacy privileged role or delegated Admin permission tier. The final active Admin cannot be disabled through account CRUD.
- Existing active Admin accounts take precedence. Redundant legacy privileged accounts are converted and disabled, with original values saved in `architecture_admin_backups` and conversion audit records. No accounts are deleted. Rollback restores the prior privilege model; pair it with the old code or use a forward correction.
- `/vendor/register` transactionally creates the account, chosen active type, organization, owner membership, and exactly one store. Existing owners see their dashboard link and cannot create another store. Unique constraints protect direct and concurrent writes; provisioning is idempotent under the owner row lock. Vendor email is verified before workspace access.
- Store types support dynamic create/read/update/archive, search, sorting, pagination, store counts, activation, and a strict boolean capability schema. Capability changes apply immediately to existing stores. Archiving preserves attached stores and capabilities. Specialized restaurant/grocery/serial workflows remain optional examples, not newly supplied commerce subsystems.
- Store subdomains serve all existing storefront, customer, and vendor modules. Host validation rejects unrelated/reserved/nested hosts. Model bindings and existing policies enforce store scope. Draft stores in active organizations have a public opening-soon homepage without catalog/customer/checkout access. Suspended/archived/maintenance storefronts and suspended organizations remain unavailable; vendor billing/support remain accessible for recovery. Published restaurants render menu-specific navigation and their own catalog data. Store type capabilities restrict both backend actions and visible navigation, intersecting optional subscription feature settings and existing subscription quotas.
- Host-only session/CSRF cookies keep browsers' central and store sessions separate. Central vendor login creates a hashed, short-lived, one-use database token bound to the target store. Store context exists only on the current request and is cleared in middleware; background tasks use explicit store/order identities rather than a shared tenant singleton.
- Admin has database-backed vendor/store listings, filters and detail pages, approval/suspension/archive controls with reasons/audits, vendor recovery, currency-separated sales reports/CSV exports, dashboard date filters, global branding/registration controls, queued-notification pause, and an encrypted provider credential vault. Credential storage does not implement or activate the online payment integrations excluded from this architecture change.
- Default seeding creates one Admin; vendor/customer accounts exist only in local/testing and retain existing credentials. The default draft store must be configured and published before customer login. Slugs and ownership are immutable in normal settings; transfers/domain changes require a separate reviewed migration.
- Legacy `/platform/*` returns 404. Central `/login` redirects to vendor login; old public paths redirect to store hosts. Legacy signed order/customer/unsubscribe URLs are verified and re-signed without extending expiration. Authenticated legacy vendor GET URLs transfer only authorized identities to their dashboard. Old mutation routes are retired.
- PHP feature tests and a production frontend build exercise the architecture locally. Browser checks use a separate disposable MySQL database. These are evidence of local behavior, not a production security/accessibility audit or staging-release certification.

Outstanding external prerequisites: choose and configure the production apex/wildcard DNS records, reverse-proxy hosts, wildcard TLS certificate, controlled trusted proxies, secure cookies, mail transport, staging snapshot/rollback rehearsal, and monitored rollout. README contains the environment settings and a web-server example. No domain, hosting account, certificate, or production target was supplied for this task, so those infrastructure gates remain open.

Final local verification: **108 passing tests / 658 assertions**, PHP formatting, production asset compilation, and `git diff --check`. Real Chrome checks passed for Admin login/type creation/store listing, mobile onboarding, vendor subdomain session transfer, product navigation, guest checkout/order confirmation, and customer registration/account access. There were no JavaScript exceptions or horizontal overflow in these checked screens. Cookies were separate for central and tenant hosts. Migration rollback/reapplication was rehearsed twice on the disposable database, preserving stores/passwords and correctly restoring/converting legacy administrator state. Invited staff register without owning a store, then verify their email and accept scoped access; a regression test covers this compatibility flow.

Storefront availability follow-up: draft subdomains now return a branded opening-soon homepage while unpublished catalog/customer/checkout routes remain private. Restaurant store types use menu-specific labels for their published catalog. Live Nginx/Valet checks verified both registered subdomains, central Admin login, tenant Vendor login, unknown-store rejection, and blocked draft checkout. The latest isolated regression suite passed **116 tests / 765 assertions**; the production asset build and desktop/mobile restaurant browser checks passed.
