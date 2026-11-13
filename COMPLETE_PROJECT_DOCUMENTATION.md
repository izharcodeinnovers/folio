#  Complete SaaS eCommerce Documentation and Development Plan

> Current architecture: [STORE_SAAS_ARCHITECTURE_IMPLEMENTATION_PLAN.md](STORE_SAAS_ARCHITECTURE_IMPLEMENTATION_PLAN.md) supersedes the historical role, multi-store, and path-routing proposals below. The implemented application uses one full-access Admin role at `/admin`, one owned store per vendor, dynamic store types, and store subdomains. See section 31 and README for actual implementation and deployment status.

**Assessment date:** 25 October 2026  
**Target stack:** Laravel, Vue.js, Inertia.js  
**Purpose:** Existing feature inventory, proposed product specification, technical architecture, data design, implementation workflows, and production delivery plan.

## Contents

1. [Scope and repository baseline](#1-scope-and-repository-baseline)
2. [Existing feature inventory](#2-existing-feature-inventory)
3. [Panels, roles, and permissions](#3-panels-roles-and-permissions)
4. [Super Admin panel](#4-super-admin-panel)
5. [Admin and specialist panels](#5-admin-and-specialist-panels)
6. [Vendor panel and store management](#6-vendor-panel-and-store-management)
7. [Products and catalog](#7-products-and-catalog)
8. [Inventory and procurement](#8-inventory-and-procurement)
9. [Storefront and Customer panel](#9-storefront-and-customer-panel)
10. [Cart, pricing, checkout, and taxes](#10-cart-pricing-checkout-and-taxes)
11. [Orders, fulfillment, returns, and refunds](#11-orders-fulfillment-returns-and-refunds)
12. [Subscriptions and SaaS billing](#12-subscriptions-and-saas-billing)
13. [Payment gateways](#13-payment-gateways)
14. [Shipping and delivery](#14-shipping-and-delivery)
15. [Content, marketing, localization, and SEO](#15-content-marketing-localization-and-seo)
16. [Dashboards and reports](#16-dashboards-and-reports)
17. [Architecture and tenant isolation](#17-architecture-and-tenant-isolation)
18. [Database structure and models](#18-database-structure-and-models)
19. [Migrations and legacy conversion](#19-migrations-and-legacy-conversion)
20. [Backend implementation](#20-backend-implementation)
21. [Routes and APIs](#21-routes-and-apis)
22. [Vue and Inertia frontend](#22-vue-and-inertia-frontend)
23. [Authentication, authorization, and security](#23-authentication-authorization-and-security)
24. [Integrations, notifications, and background work](#24-integrations-notifications-and-background-work)
25. [End-to-end workflows](#25-end-to-end-workflows)
26. [Testing and acceptance criteria](#26-testing-and-acceptance-criteria)
27. [Deployment, scaling, and operations](#27-deployment-scaling-and-operations)
28. [Step-by-step implementation phases](#28-step-by-step-implementation-phases)
29. [Priorities, decisions, and release checklist](#29-priorities-decisions-and-release-checklist)
30. [Sources and documentation ownership](#30-sources-and-documentation-ownership)

## 1. Scope and repository baseline

### 1.1 Status definitions

- **Existing:** Source code, routes, models, or templates were found. This does not certify runtime correctness, provider availability, security, or production readiness.
- **Partial:** A foundation exists, but the complete target behavior requires additional implementation or verification.
- **Proposed:** Recommended new or replacement functionality. Unless explicitly identified as existing, requirements and structures in this document describe the target system.
- **Optional:** A later extension that should not delay core release.

This assessment inspected manifests, routes, representative controllers/helpers, models, migrations, views, existing plans, and test inventory. It did not inspect live customer data, execute payments, verify deployment infrastructure, or perform a full security audit. The target schema below is a design specification, not a claim about the live database.

### 1.2 Current technology and implementation

| Area | Observed baseline | Target |
|---|---|---|
| Backend | `composer.json`: Laravel `^9.0`, PHP `^8.0.2` | Supported, package-compatible Laravel/PHP combination |
| Frontend | Blade templates, legacy JavaScript, Laravel Mix 5; Vue template compiler dependency but no Vue/Inertia application found | Vue 3, Inertia, TypeScript, Vite |
| Identity | `web`, `admin`, `customer` session guards and legacy token guards | Explicit identity boundaries and scoped API access |
| Tenancy | Store-owner `User`, widespread `user_id`, username/subdomain/custom-domain routing | Separate Tenant, Store, identity and membership records |
| Billing | Package, Membership, gateway controllers, expiry jobs | Versioned plans, entitlement service, reconciliation |
| Database | Three checked-in migrations | Recovered baseline and reproducible migration history |
| API | Authenticated `/api/user` endpoint | Versioned commerce/integration APIs |
| Tests | Example feature/unit tests | Domain, security, payments, tenancy, browser and operational tests |

The [existing upgrade plan](UPGRADE_PLAN.md) targets Laravel 11. Treat its versions, package recommendations and timelines as historical input. Select a supported release using the [official Laravel support policy](https://laravel.com/docs/releases), then verify all dependency compatibility in CI before locking versions.

### 1.3 Product boundaries

1. Preserve useful existing functionality while replacing unsafe or inconsistent behavior.
2. Begin with a modular Laravel application; extract services only when measured needs justify them.
3. Separate **vendor-to-platform subscription payments** from **customer-to-store commerce payments**.
4. SaaS multi-tenancy is not automatically a multi-seller marketplace. Cross-vendor carts, commissions, escrow and payouts are separate optional scope.
5. Plan prices, quotas, launch countries, provider contracts and service levels are business configuration. Examples below are not existing commercial promises.

## 2. Existing feature inventory

### 2.1 Functional inventory and evidence

Controller paths below are relative to `app/Http/Controllers`; model names refer to `app/Models`.

| ID | Existing capability | Source evidence | Required target treatment |
|---|---|---|---|
| E01 | Landing page, pricing, themes, shop directory, contact, FAQ, about, blog, custom pages | `routes/web.php`, `Front/FrontendController` | Preserve public content and URL behavior |
| E02 | Vendor registration, verification, login, profile, reset | `User/Auth/*`, `routes/web.php` | Harden sessions/recovery and migrate UI |
| E03 | Admin authentication, profile, staff roles and permissions | `Admin/LoginController`, `RoleController`, `UserController`, `Role` | Formalize Super Admin versus delegated Admin |
| E04 | Packages, trials, limits, features, current/next memberships, payment logs | `Package`, `Membership`, `LimitCheck`, `Admin/PackageController`, `User/BuyPlanController` | Add reliable billing state and entitlement service |
| E05 | Vendor management, bans, verification status, featured stores, categories, theme assignment | `Admin/RegisterUserController`, `Admin/UserCategory` | Preserve and add audit/suspension policy |
| E06 | Custom-domain requests, subdomain administration, approvals and related emails | `Admin/CustomDomainController`, `Admin/SubdomainController`, `User/DomainController` | Add DNS/TLS lifecycle verification |
| E07 | Membership income/user charts, vendor counts, recent orders, membership summary | `Admin/DashboardController`, `User/UserController` | Extend to reconciled business metrics |
| E08 | Physical/digital products, SKU/stock, images, translated content, variations/options | `User/ItemController`, `UserItem`, variation model families | Normalize variants and secure digital delivery |
| E09 | Categories/subcategories, labels, featured/special offers, flash sales, tabs/product sliders | `routes/user.php`, catalog controllers | Preserve merchandising |
| E10 | Search, quick view, cart, comparison, wishlist, coupons, reviews | `UserFront/ShopController`, `ItemController`, `ReviewController` | Server-authoritative pricing and ownership |
| E11 | Guest/account checkout, addresses, payment instructions, offline receipts, invoices | `UserFront/UsercheckoutController`, `CustomerController`, `Common` | Reliable payment finalization/private invoices |
| E12 | All/pending/processing/completed/rejected orders, details, status changes, reports/export | `User/ItemOrderController`, `PorductOrderExport`, `UserOrder` | Add fulfillment, returns, robust refunds |
| E13 | Shipping charge CRUD and currency association, percentage tax calculation | `User/ShopSettingController`, `UserShippingCharge`, `Common::tax` | Extend flat-rate foundation and tax rules |
| E14 | Customer signup/verification/login, Google login routes, profile, billing/shipping details, orders/wishlist | `UserFront/CustomerController`, customer views | Add secure self-service lifecycle |
| E15 | Vendor customer administration, blocking, passwords, verification | `User/RegisterCustomerController` | Preserve legitimate administration with safer access controls |
| E16 | Electronics, fashion, furniture, grocery, kids and manti storefront templates | `resources/views/user-front` | Vue theme parity and versioned theme contracts |
| E17 | Header/footer/menu, sliders, banners, CTA, how-it-works, about/features, counters, testimonials, sections | `routes/user.php`, corresponding controllers/models | Consolidate validated content sections |
| E18 | Platform hero/features/process/partners/testimonials/counters/popups/menus/footer/social links | `routes/admin.php` | Preserve platform CMS separately |
| E19 | Platform/store blogs/categories, pages, FAQ, contact, newsletter subscribers/email | Admin/User content controllers | Add consent and editorial workflow |
| E20 | Languages, translation keys, RTL, dashboard language, store currencies | Admin/User LanguageController, `User/CurrencyController` | Define fallback and settlement rules |
| E21 | SEO, sitemaps, cookie notices, maintenance, preloader and not-found customization | BasicController families, `Admin/SitemapController` | Verify indexing and actual consent enforcement |
| E22 | QR generation, save/delete/bulk actions | `User/QrController`, `UserQrCode` | Preserve link QR features |
| E23 | Google login, WhatsApp, Tawk.to, Disqus, Analytics, reCAPTCHA, pixel settings | `User/PluginController` | Existing settings; live integration behavior unverified |
| E24 | Push endpoints/settings/sends, Pusher dependency, OrderPlaced event | PushController families, `OrderPlaced` | Partial notification foundation; scope channels |
| E25 | Branded mail, sender settings, order/contact/reset/subscription templates | `BasicMailer`, `MegaMailer`, mail views/jobs | Verify every path and queued context |
| E26 | Expiry/reminder jobs and daily expiration command | `SubscriptionExpiredMail`, `SubscriptionReminderMail`, `Console/Kernel` | Deduplicate and monitor scheduling |
| E27 | Multiple platform/store payment adapter controllers | `Payment/*`, `User/Payment/*` | Verify each enabled provider independently |
| E28 | Country model/migration/seeder and perfume sample-store seeder | `database/migrations`, `database/seeds` | Reference data and isolated demo data |
| E29 | Cache clearing, script configuration, demo middleware | `Admin/CacheController`, BasicController, Demo | Restrict operational powers and script injection |

### 2.2 Existing plans and implementation gaps

1. [Email plan](implementation_plan.md): helpers already render `mail.email-template` with logo/footer handling. Some proposed work is reflected in code; completion still needs all mail entry points tested.
2. [Shipping plan](shipping_charges_plan.md): flat, per-unit and per-kilogram calculations are proposed. Inspected shipping model/controller and migrations do not include `charge_type` or the planned weight migration.
3. Route references such as `User/PostController`, `User/AchievementController`, and an `Admin/ItemOrderController` reference in vendor routes lack matching controllers in the inspected inventory. The storefront Xendit success route points at YocoController. Verify and repair these before declaring route parity.
4. `ShopSettingController` update/delete loads records by ID without an owner condition in those methods. Add scoped policies and negative ownership tests; general authentication middleware is insufficient proof of ownership.
5. Several mutation routes use GET, including cart/wishlist/logout and variation deletion. Convert mutations to CSRF-protected POST/PATCH/DELETE.
6. Checked-in migrations alter `user_headers`, alter `user_item_sub_categories`, and create `countries`; they cannot create the complete database from scratch.
7. CV/service/section-related model artifacts also exist. Investigate actual usage and data during discovery rather than silently discarding apparently dormant features.

## 3. Panels, roles, and permissions

### 3.1 Definitions and panel boundaries

| Actor/panel | Responsibility |
|---|---|
| Public SaaS website | Product discovery, pricing, themes, shop directory, vendor acquisition |
| Super Admin | Platform governance, staff, plans, tenant lifecycle, platform gateways and operations |
| Admin | Delegated platform support, finance, moderation, content or operations |
| Vendor owner | Subscribed tenant, stores, staff, billing, commerce and configuration |
| Store manager/staff | Assigned store operations under granted permissions |
| Customer | Store-scoped shopping, account, orders, downloads, returns and support |
| Guest | Temporary cart and checkout with verified order-access mechanism |
| Optional partner/developer | Approved API apps and webhook subscriptions |

A tenant is a vendor organization; a store is its branded commerce site. The legacy owner `User` maps initially to one target user, tenant and store. Multi-store capability is proposed and plan-controlled. “Admin” in this document means platform staff; store managers are vendor staff.

### 3.2 Authorization model

An operation requires the correct identity/guard, active membership, tenant/store scope, resource ownership, permission, subscription entitlement, valid resource state and recent authentication where needed. UI visibility never substitutes for backend enforcement.

Example permission keys: `platform.tenants.suspend`, `platform.plans.manage`, `store.products.write`, `store.orders.fulfill`, `store.refunds.approve`, `store.customers.export`, `store.billing.manage`.

| Action | Super Admin | Platform Admin | Vendor owner | Store manager | Fulfillment staff | Customer |
|---|---|---|---|---|---|---|
| Platform roles/gateways | Yes | Explicit subset | No | No | No | No |
| Plan catalog | Yes | Billing permission | No | No | No | No |
| Subscribe/change plan | Audited support action | Assigned billing action | Own tenant | Explicit delegation | No | No |
| Suspend tenant | Yes | Explicit grant | No | No | No | No |
| Edit products | Audited support context | Audited support context | Own stores | Assigned stores | Usually read only | No |
| Fulfill orders | Controlled support context | Explicit grant | Own stores | Assigned stores | Assigned stores | No |
| Refund order | Controlled exception | Explicit authority | Own stores | Approval limits | No | Request only |
| View personal data | Need-based support | Assigned case | Own stores | Role-limited | Delivery minimum | Own data |
| Change store secrets | Privileged exception | Normally no | Recent authentication | Sensitive delegation | No | No |

### 3.3 Staff and access workflows

- Invite staff with expiring single-use tokens bound to tenant, intended role and assigned stores.
- Provide catalog editor, warehouse, finance, marketer, support and read-only roles.
- Prevent removal of the final owner or final recoverable Super Admin.
- Separate platform roles from tenant roles; changing role assignments creates audit events.
- Replace unrestricted legacy “secret login” with short-lived support impersonation: reason, original actor, visible banner, expiry, sensitive-action restrictions and audit trail.
- Require separate approval for high-value refunds/adjustments under configurable thresholds.

## 4. Super Admin panel

### 4.1 Dashboard

Show active/trial/past-due/suspended tenants, signups, subscription receipts, recurring revenue, churn, failed renewals, domain/TLS issues, queue health and support backlog. Every metric links to a permission-scoped list and has a defined date/currency basis.

### 4.2 Tenant lifecycle

Search tenants by owner/store/domain/plan/status/date. View stores, memberships, subscription history, invoices, usage, domains and audit history. Create/invite vendors, feature shops, assign categories and approve business verification where required. Suspend with a reason and explicit impact: stop new checkout while retaining appropriate billing recovery, historical order support and exports. Closure must account for outstanding finances, retention holds and data export before deletion.

### 4.3 Platform configuration

Manage plan versions, price books, trials, quotas, add-ons, promotion rules, theme catalog, languages/currencies, branding, integration availability and maintenance policy. Preview changes and show affected subscribers before applying material changes.

### 4.4 Finance and content

Manage platform gateway accounts, subscription invoices, pending offline receipts, reconciliation exceptions, failed renewals and controlled refunds. Preserve financial history through adjustments rather than overwritten totals. Manage the existing platform CMS sections, blogs/pages, FAQs, partners, popups, menus and SEO, with proposed preview/revision/scheduled publication.

### 4.5 Operations

Expose health summaries, failed jobs, domain incidents and approved retry actions. Do not expose arbitrary shell execution or unrestricted scripts through the UI. Audit access to sensitive diagnostics and exports.

## 5. Admin and specialist panels

### 5.1 Delegated platform workspaces

- **Support:** Assigned tickets, tenant diagnostics, approved impersonation, internal notes and escalation.
- **Finance:** Offline approvals, subscription invoices, reconciliation and refund approvals.
- **Moderation:** Abuse/content reports, decisions, evidence and appeal history.
- **Content:** Platform CMS without payment secrets or unrestricted customer access.
- **Operations:** Provisioning failures, failed notifications and domain events with bounded retries.

### 5.2 Proposed support system

Distinguish platform/vendor tickets from store/customer tickets. Support assignment, priority, tags, status, SLA targets, customer-visible messages, private internal notes and private scanned attachments. Never expose internal notes or another tenant's cases to customers.

### 5.3 Vendor specialist panels

Warehouse staff receive pick lists, shipments and stock movements; finance staff receive payment/refund reports; content staff receive editor pages. Implement filtered navigation and permissions over shared services, not separate copies of business logic.

## 6. Vendor panel and store management

### 6.1 Onboarding

1. Register and verify email; select a plan or eligible trial.
2. Activate entitlements after confirmed payment/approved offline settlement.
3. Provision tenant, owner membership and draft store exactly once.
4. Configure business name/address, slug, locale, timezone and base currency.
5. Select a theme, add products, configure tax/shipping, connect gateway and test checkout.
6. Publish after required readiness checks; provide signed expiring draft previews.
7. Invite staff and add stores within plan limits.

### 6.2 Settings

Manage branding, favicon, colors/typography, business/contact details, support hours, social links, invoice numbering, guest checkout, stock policy, minimum order value, returns policy, notifications, locales/currencies and store visibility. Proposed store states: draft, published, maintenance, suspended and archived. Display storage/usage and integration health alongside import/export and audit tools.

### 6.3 Domains

Preserve path-based, platform subdomain and custom-domain access. Proposed states: requested → verification_pending → verified → certificate_pending → active, plus failed/suspended/removed. Normalize and uniquely reserve hosts, block system names, prove DNS ownership, issue/renew TLS, set one canonical domain, redirect aliases and monitor renewals. Domain changes must update canonical URLs and callbacks without exposing another store's sessions.

### 6.4 Themes and page builder

Port all six existing theme families. Define versioned theme manifests with compatible section types, configuration schemas, assets and previews. Store validated content configuration rather than executable vendor templates. Support responsive/RTL layouts, locale-specific content, draft/publish, preview and revision rollback. Replace arbitrary script injection with approved integration settings.

## 7. Products and catalog

### 7.1 Product lifecycle and fields

Products move from draft to active to archived; scheduled publication is proposed. Publishing validates required content, prices, variants and fulfillment attributes.

- Identity: public ID, SKU, barcode, slug, manufacturer/vendor reference.
- Content: localized title, short/full description, media gallery, alt text and SEO.
- Classification: category/subcategory hierarchy, brands, tags, labels and collections.
- Commerce: regular/sale price, sale dates, tax class, restricted cost price, quantity limits and visibility.
- Physical: weight/unit, dimensions, shipping-required flag and fulfillment eligibility.
- Digital: private asset version, download expiry/limits and license metadata.
- Merchandising: featured, special offers, flash sales, tabs/sliders and related items.

### 7.2 Variants

Options such as size/color define valid combinations. Each sellable variant has SKU, price override, weight, stock identity and optional image. Reject duplicate combinations; use a default variant for simple products so inventory/checkout always has one sellable identity. Translations must not duplicate inventory records.

### 7.3 Imports and bulk edits

Provide CSV/XLSX mapping, dry run, row errors, duplicate-SKU policy and resumable background batches. Enforce quotas and ownership in import jobs. Bulk changes show counts, validate every selected resource and record audit summaries. Export only authorized fields and escape spreadsheet formulas.

### 7.4 Digital goods

Keep paid files outside public assets. Grant access only after authoritative payment confirmation, with ownership checks, short-lived signed URLs, download counters and revocation policy. Guests require verified email/token access. File replacement creates a version with an explicit prior-purchaser update policy.

### 7.5 Optional extensions

Bundles, gift cards, configurable/personalized items, preorder/backorder, wholesale lists and product subscriptions require distinct pricing, accounting and fulfillment rules. They are not assumed to work merely because a product accepts custom JSON.

## 8. Inventory and procurement

### 8.1 Core inventory

Existing stock/decrement code is a foundation. Introduce inventory levels and an immutable movement ledger for each store/variant/location:

- `available = on_hand - reserved`.
- Reserve atomically at order placement with unpaid-reservation expiry.
- Consume reservation and decrease on-hand once at fulfillment.
- Release once on cancellation/expiry where payment state allows.
- Restock only accepted sellable returns after inspection.
- Lock affected rows in stable order; reject overselling unless backorders are explicitly enabled.
- Record actor, quantity delta, source order/return/transfer, reason and idempotency key.

### 8.2 Operational inventory

Add low-stock thresholds/alerts, cycle counts, reasoned adjustments, damaged stock, movement history, transfers and valuation reports. Never allow unexplained direct stock overwrites. Transfers require dispatch and receipt states; return/refund events must not both restock the same quantity.

### 8.3 Advanced procurement

Later phases add suppliers, purchase orders, approval, partial receipts, discrepancies, landed costs, barcode scanning, multi-warehouse routing, lot/expiry and serial tracking. Every receiving operation creates a traceable stock movement.

## 9. Storefront and Customer panel

### 9.1 Public shopping

Preserve home sections, grid/list shop, search, categories, product detail, quick view, variants, compare, wishlist, cart, coupons, blogs, FAQs, contact and pages. Add indexed tenant-scoped filtering/pagination, useful empty states and availability messaging. Browser prices are provisional until server quote validation.

### 9.2 Customer account

Preserve signup/verification, login/recovery, Google login routes, profile, password, billing/shipping details, order history and wishlist. Proposed improvements include multiple saved addresses, session management, consent preferences, private invoice/download library, verified-purchase reviews, reorder, returns/cancellations, support and data access/deletion requests.

A customer identity is store-scoped. The same email may exist in different stores; never silently merge identities or share purchase histories between vendors.

### 9.3 Guest access

Allow guest checkout when configured. Order lookup requires a verified email challenge or expiring token, never order number alone. Attaching guest orders to a new account requires proof of ownership. Retain only data needed for fulfillment and applicable retention.

### 9.4 Accessibility

Support mobile layouts, keyboard navigation, focus states, labeled fields, accessible dialogs, error summaries and loading states. Retain cart state through recoverable errors. Payment return pages must clearly represent pending verification rather than falsely displaying paid status.

## 10. Cart, pricing, checkout, and taxes

### 10.1 Cart ownership

One cart belongs to one store, one currency and a guest/customer identity; track revision and expiry. Cart lines reference server-owned variants/quantity. On login merge, revalidate stock, prices, quantities and coupons. Cross-vendor carts are outside the core SaaS design.

### 10.2 Quote calculation

1. Resolve store/customer/currency and reload active variants/prices.
2. Validate quantities, availability and purchase eligibility.
3. Apply line and order promotions under explicit stacking rules.
4. Compute shipping for physical lines and destination.
5. Compute taxes under inclusive/exclusive and shipping-tax policy.
6. Allocate discounts/tax and rounding deterministically.
7. Persist expiring quote, snapshots, totals and cart revision/hash.
8. Revalidate before placing order; require customer acceptance of changed totals.

```text
items_net = sum(line_subtotal - allocated_discount)
amount_due = items_net + shipping_net + tax_total - eligible_credit
```

For tax-inclusive pricing extract included tax rather than adding it again. Store money as integer minor units with currency exponent; do not assume two decimal places. Exchange rates use fixed precision with source/time. Preserve price, discount, taxable base, tax and shipping snapshots in orders.

### 10.3 Promotions

Preserve coupons, special offers and flash sales. Add eligibility by dates/products/categories/customer, minimum spend, per-customer and total usage limits, currency and stacking rules. Reserve limited redemptions atomically; define release behavior for expired unpaid orders and refund behavior.

### 10.4 Taxes

Preserve existing percentage tax as a migration mode. Add tax classes, regional rates, effective dates, inclusive/exclusive pricing, shipping tax, exemptions, business identifiers and invoice breakdowns. Launch-country GST/VAT/sales-tax configuration requires market-specific review; this is a technical design, not legal advice or a claim of current compliance.

## 11. Orders, fulfillment, returns, and refunds

### 11.1 Separate states

| Aggregate | Proposed lifecycle |
|---|---|
| Order | pending_payment → confirmed → processing → completed; eligible cancellation |
| Payment attempt | created → pending → authorized → captured; failed/cancelled/expired alternatives |
| Fulfillment | unfulfilled → partial → fulfilled |
| Shipment | ready → shipped → delivered; failed/returned alternatives |
| Return | requested → approved/rejected → received → inspected → resolved |
| Refund | requested → approved → submitted → succeeded/failed |

Map legacy pending/processing/completed/rejected using actual payment and business semantics. “Completed” alone does not prove payment or delivery. Refund amounts remain separate financial records.

### 11.2 Order management

Search/filter by number/customer/date/amount/SKU/states. Show immutable line/address/tax/discount/shipping snapshots, payments, shipments, notes and audit timeline. Support partial shipments and per-line quantities, invoices/packing slips, tracking and notifications. Enforce cancellation/edit eligibility; post-payment adjustments require explicit additional-charge/refund workflow. Prefer archival to legacy financial-order deletion.

### 11.3 Returns and refunds

Customer selects eligible lines/quantity/reason. Vendor approves under return window/policy. Warehouse receives/inspects and records disposition. Finance approves remaining refundable amount with explicit tax/shipping allocation. Provider confirmation finalizes refund and credit note. An API timeout is an unknown outcome requiring lookup, not permission to issue another refund. Partial returns cannot exceed fulfilled quantities; concurrent refunds cannot exceed captured amount.

### 11.4 Disputes and review

Proposed dispute records capture evidence, deadlines and outcomes. Suspicious payment velocity can trigger review and pause fulfillment. Review state must not overwrite provider payment facts.

## 12. Subscriptions and SaaS billing

### 12.1 Existing billing foundation

`Package` includes title/slug/price/term, featured/recommended flags, trial settings, product/category/subcategory/order/blog/language/custom-page limits, status/features and SEO. `Membership` includes user/package, amount/discount/currency, method/transaction/receipt, dates, status and trial information. Current/next package management exists. Actual production plan names, prices and limits were not established from the code inspection.

### 12.2 Proposed tiers

| Illustrative tier | Intended scope |
|---|---|
| Trial | Time-limited evaluation with controlled quotas |
| Starter | Core single-store catalog, checkout, orders and basic reporting |
| Growth | Larger quotas, staff, custom domain, marketing/reports |
| Business | Multiple stores/locations, advanced inventory and API access |
| Enterprise | Negotiated limits, SSO, support and isolation options |

Prices and numerical quotas remain configurable business decisions. Support monthly/annual currency-specific prices and add-ons for storage/staff/stores/orders. A feature flag differs from a quota; enabled does not mean unlimited.

### 12.3 Lifecycle and entitlements

1. Version plans/prices so edits do not rewrite purchased or grandfathered terms.
2. States: incomplete, trialing, active, past_due, paused, cancelled, expired.
3. Store provider subscription/account reference, billing period, renewal choice and entitlement snapshot.
4. Activate paid access only after verified settlement/approved offline payment.
5. Define trial eligibility and repeated-trial controls.
6. Upgrade after confirmed proration/charge; default downgrades to period end.
7. When usage exceeds downgraded limits, preserve data and block new over-limit creation rather than deleting content.
8. Enforce quotas in controllers, services, imports and jobs using atomic counters where concurrency matters.
9. Define order quota period/unit explicitly; proposed unit is accepted orders per billing period, with documented cancellation treatment.
10. Failed renewal starts configured grace/dunning. Expiry/suspension retains appropriate recovery, export and historical order support.
11. Cancellation normally ends renewal while preserving paid access until period end.
12. Reconcile provider and local state through webhooks and scheduled checks.

### 12.4 Billing records and portal

Immutable subscription invoices/lines, payments, credits, refunds and adjustments include purchased terms, period, currency, billing identity and tax breakdown. Vendor portal provides invoice download, payment-method update, renewal preference and plan changes. Automatic renewal is offered only for providers proven to support the required recurring flow.

## 13. Payment gateways

### 13.1 Existing adapter matrix

Presence indicates controller code, not working/certified/available service.

| Provider | Platform controller | Store controller | Verification focus |
|---|---|---|---|
| Stripe | Present | Present | SDK/API, signatures, refunds, recurring flows |
| PayPal | Present | Present | Legacy REST SDK dependency; current replacement contract |
| Razorpay | Present | Present | Signatures, refunds, recurring capability separately |
| Paystack | Present | Present | Transaction verification/account currency |
| Paytm | Present | Present | Current API/product contract |
| Flutterwave | Present | Present | Authoritative transaction lookup |
| Instamojo | Present | Present | Account/API availability |
| Mollie | Present | Present | Payment and recurring capabilities |
| Mercado Pago | Present | Present | Region and settlement model |
| Authorize.Net | Present | Present | Route reachability and payment lifecycle |
| Perfect Money | Present | Present | Authenticity/reconciliation |
| MyFatoorah | Present | Present | Shared callback handling also exists |
| ToyyibPay | Present | Present | Callback status mapping |
| Midtrans | Present | Present | Additional bank notification path |
| Iyzico | Present | Present | Regional/method support |
| Xendit | Present | Present | Store success route points to Yoco; investigate |
| Yoco | Present | Present | Amount/currency/confirmation |
| PayTabs | Present | Present | Server confirmation/refunds |
| PhonePe | Present | Present | API version/signatures |
| 2Checkout | Present | Not found in store controller directory | Do not promise store support |
| Offline/manual | Management present | Management/receipts present | Settlement approval and audit |

### 13.2 Adapter and account design

Provider contract: create payment, fetch payment, verify event, capture, refund and report capabilities. Recurring billing uses a separate interface/capability. Unsupported methods fail explicitly. Store encrypted credentials per platform or store gateway account, separate sandbox/live configuration, and bind every payment attempt to the account originally used. Do not expose secrets in frontend props or logs.

### 13.3 Webhook and callback rules

Verify authenticity using provider-documented mechanisms, including raw-body signature/freshness where supported. Bind to stored account/reference; check amount, currency and merchant identity. Persist event under unique provider/account/event identity, acknowledge after durable receipt and process asynchronously. Deduplicate and tolerate out-of-order delivery. Browser return pages only display server state. Stripe documents verification and duplicate delivery in its [webhook guide](https://docs.stripe.com/webhooks).

### 13.4 Reconciliation

Use stable merchant references/idempotency keys. Multiple attempts may exist but only one winning settlement should fulfill the order unless split payments are explicitly implemented. Late duplicate capture becomes a reconciliation/refund exception. Track gross/fees/net settlement/refunds/disputes independently. Unknown outcomes require provider lookup. Receipt upload and COD selection do not equal paid status. Prefer hosted/tokenized payment collection to avoid storing card data; validate provider/compliance responsibilities before launch.

## 14. Shipping and delivery

### 14.1 Shipping model

Migrate existing charge records as flat methods. Add country/region/postcode zones, eligibility, delivery estimates, pickup, exclusions and versioned rules. Only physical shippable items contribute to quantity/weight.

| Charge type | Calculation | Required policy |
|---|---|---|
| Flat | One configured amount | Define per-order versus per-shipment behavior |
| Per unit | Rate × physical quantity | Exclude digital lines |
| Per kilogram | Rate × total physical kg | Require weight; never silently treat missing weight as free |
| Free threshold | Zero above eligible subtotal | Specify before/after discounts/tax |
| Carrier quote, optional | External package/address quote | Expiry, timeout and fallback |

Define weight rounding/increments/minimum billable weight. Persist rule version, weight, quantity and final amount in order snapshots. The quote service computes the authoritative amount for UI, payment and order; avoid independent inconsistent calculations.

### 14.2 Delivery extensions

Pickup slots, local delivery radius/postcodes, carrier labels, tracking events, collection tracking, failed delivery and return-to-origin. Deduplicate label requests and callbacks. Label creation does not imply shipment or delivery.

## 15. Content, marketing, localization, and SEO

### 15.1 CMS

Preserve platform/store pages, blogs/categories, FAQs, menus, headers/footers, sliders, banners, CTA, testimonials, counters, partners, popups, social links and additional sections. Keep platform and store ownership explicit. Proposed editorial flow includes draft/preview/scheduled publish, revisions, moderation and reusable media.

### 15.2 Marketing

Preserve newsletter lists/email, coupons, featured products and flash sales. Add consent source/version, configurable double opt-in, unsubscribe/suppression, segmentation and delivery reporting. Proposed abandoned-cart reminders obey consent/delay rules and stop after conversion. Loyalty/referrals/affiliates/gift cards are optional with dedicated fraud/accounting rules.

### 15.3 Localization and currencies

Translate content without duplicating SKU/stock, enforce one default locale and fallback, support RTL and locale-specific transactional mail. Store timestamps in UTC, display in chosen timezone. Display currency does not imply settlement support: validate gateway/currency and snapshot rate/source/time when converting.

### 15.4 SEO and analytics

Canonical URLs, localized alternates, structured product data, sitemaps, metadata, robots controls and redirects for changed slugs. Exclude private/account/cart/checkout pages from indexing. Render public content for crawlers and cache only public data. Consent must actually control nonessential Analytics/pixels; a notice alone is insufficient behavior.

## 16. Dashboards and reports

### 16.1 Platform reporting

Active tenants, trial conversion, MRR/ARR, receipts, refunds, churn, failed renewals, plan distribution, support and infrastructure. Define recurring revenue inclusion rules; exclude store sales from SaaS revenue. Report currencies separately or use documented reporting-currency conversions. Existing membership income charts must not be mislabeled as a full recurring-revenue calculation.

### 16.2 Vendor reporting

Gross sales, discounts, refunds, net sales, taxes, shipping, fees when available, orders, average order value, repeat customers, best sellers, low stock, inventory value, conversion and attribution. Define created/paid/fulfilled/refunded date basis and exclude test transactions by default. Profit estimates require valid cost/valuation data.

### 16.3 Implementation

Use scoped query services and rebuildable aggregates. Include timezone/store/currency/date filters, comparison periods and data freshness. Queue large exports, store privately, expire download links and audit access. Deduplicate event-driven aggregates with event/checkpoint identities.

## 17. Architecture and tenant isolation

### 17.1 Target system

```mermaid
flowchart TD
    Browser[Vue and Inertia panels / storefront] --> Edge[DNS TLS CDN reverse proxy]
    Edge --> Laravel[Laravel routes middleware policies]
    Laravel --> Domain[Domain actions and query services]
    Domain --> DB[(Relational database)]
    Domain --> Redis[(Redis cache sessions locks)]
    Domain --> Storage[Public media and private object storage]
    Domain --> Outbox[Transactional outbox]
    Outbox --> Jobs[Queue workers]
    Jobs --> Providers[Payment shipping mail search providers]
    Providers --> Hooks[Verified webhook ingress]
    Hooks --> Domain
    Laravel --> SSR[Public Vue SSR]
```

Inertia connects Laravel routing/controllers to Vue page responses; use the selected compatible release's [server setup instructions](https://inertiajs.com/server-side-setup). Public SSR requires a supervised rendering runtime and safe separation of browser/server code; consult [Inertia SSR](https://inertiajs.com/server-side-rendering) and [Vue SSR](https://vuejs.org/guide/scaling-up/ssr).

### 17.2 Modules

Identity, Tenancy, Billing, Store Configuration, Catalog, Pricing, Inventory, Checkout, Orders, Payments, Fulfillment, Customers, Content, Marketing, Reporting, Integrations, Support and Audit. Each module owns validation, policies, actions, events and queries. Cross-module writes use explicit services/events rather than scattered controller writes.

### 17.3 Isolation rules

1. Resolve normalized allowlisted host/path to tenant/store before querying.
2. Vendor panel store selection must match active membership.
3. Scope route binding and queries; never trust browser-supplied ownership IDs.
4. Include scope in cache, search, storage, exports, tokens, jobs and broadcast channels.
5. Global model scopes are guardrails, not replacements for policies/raw-query discipline.
6. Reset context after every long-lived worker/request, including mail/locale/gateway config.
7. Cross-tenant platform queries use explicit privileged paths and audits.
8. Host-scope storefront cookies; do not share privileged platform cookies with custom domains.

### 17.4 Scaling

Start with shared relational storage, ownership columns, composite indexes, queues, cache and object storage. Read replicas suit stale-tolerant reports, not checkout stock/payment decisions. Dedicated tenant databases and service extraction require separate routing, migration, backup and operational designs.

## 18. Database structure and models

### 18.1 Schema conventions

This is the **proposed normalized logical schema**, not a recovered live schema. Tables have primary keys and timestamps unless explicitly append-only. Store-owned aggregates carry tenant/store ownership. Enforce scope through foreign keys, scoped unique constraints and composite ownership references where practical. Use public UUID/ULID identifiers where helpful, but never rely on identifier secrecy for authorization.

Money uses integer minor units/currency, rates and weights use fixed precision, quantities use an explicit integer/decimal policy. Financial records use restricted deletion and immutable snapshots. Soft deletion does not implement privacy erasure or retention. JSON is appropriate for validated configuration/provider metadata, not a replacement for core relational ownership and money constraints.

### 18.2 Identity and tenancy tables

| Table / model | Principal fields | Relationships/constraints |
|---|---|---|
| `platform_admins` / PlatformAdmin | name, normalized email, password hash, status, MFA metadata | Unique email, separate platform identity |
| `platform_roles`, `platform_permissions`, assignment pivots | name, permission key, admin/role references | Unique keys and grants |
| `users` / User | vendor/staff name, email, hash, verified_at, status | Human identity independent of store |
| `tenants` / Tenant | name, owner_user_id, status, billing contact | Owner user; many stores/members |
| `tenant_memberships` / TenantMembership | tenant_id, user_id, role_id, status | Unique tenant/user; not billing membership |
| `tenant_roles`, `tenant_permissions`, role permission pivot | tenant scope, role/key | No cross-tenant assignment |
| `store_memberships` / StoreMembership | tenant_id, store_id, user_id, access/role | Unique store/user; user must belong to tenant |
| `invitations` / Invitation | tenant, email, role, token_hash, expires_at, accepted_at | Single-use; store assignment pivot |
| `stores` / Store | tenant_id, name, slug, status, currency, locale, timezone | Unique platform slug |
| `store_domains` / StoreDomain | tenant/store, normalized host, proof metadata, TLS/status, canonical | Globally unique host; one canonical per store enforced transactionally |
| `store_settings` / StoreSetting | tenant/store, typed key/value, version | Unique store/key; secrets separate |
| `store_locales`, `store_currencies` | store, code, enabled, default, rate policy | Unique store/code; one default |
| `countries`, `regions` | ISO code, name, country reference | Stable unique codes |
| `platform_settings` / PlatformSetting | typed key/value, version | Restricted sensitive settings |
| `audit_logs` / AuditLog | actor, impersonator, scope, action, subject, redacted change, request ID, time | Append-only; scope/time index |
| `support_sessions` / SupportSession | admin, tenant/store, reason, expiry/end | Audited impersonation |

### 18.3 Billing tables

| Table / model | Principal fields | Rules |
|---|---|---|
| `plans`, `plan_versions` | code/name/status; version/effective dates | Purchased versions immutable |
| `plan_prices` / PlanPrice | version, currency, interval, amount_minor, provider price reference | Unique version/currency/interval/provider mapping |
| `features`, `plan_entitlements` | feature key; version, enabled, limit, reset rule | Null unlimited differs from zero |
| `subscriptions` / Subscription | tenant, plan_price, gateway account, provider ref, status, trial/period/end dates | One effective base subscription enforced with lock/constraint strategy |
| `subscription_changes` | subscription, target plan, effective date, proration snapshot, status | Trace scheduled changes |
| `usage_counters`, `usage_events` | tenant/store, feature, period, quantity; event key/delta | Unique counter period; deduplicated events |
| `billing_invoices`, `billing_invoice_lines` | tenant/subscription, number, currency, totals, due/paid dates; line snapshots | Unique issuer invoice number; immutable final totals |
| `billing_payments`, `billing_refunds` | invoice/payment, account/provider ref, amount, currency, status | Separate from store payments |
| `add_ons`, `subscription_add_ons` | code, pricing/entitlement version; subscription/quantity | Purchased terms versioned |
| `billing_promotions`, `billing_promotion_redemptions` | code/eligibility/limits; tenant/invoice/state | Separate from store coupons |

### 18.4 Catalog and inventory tables

| Table / model | Principal fields | Rules |
|---|---|---|
| `products` / Product | tenant/store, type, status, tax class, brand, feature flags, published_at | Index store/status/date |
| `product_translations` | product, locale, title, slug, descriptions, SEO | Unique product/locale and store/locale/slug |
| `categories`, `category_translations`, `category_product` | store, parent, ordering; localized fields; pivot | Same-store hierarchy; prevent cycles |
| `brands`, `tags`, `product_tags`, `labels`, `product_labels` | scoped classification and pivots | Scoped uniqueness |
| `product_options`, `product_option_values`, translation tables | product/option, stable code, position, locale text | Stable option identity |
| `product_variants`, `variant_option_values` | product, SKU/barcode, combination hash, weight/dimensions; values | Unique store/SKU and product/combination |
| `product_prices` / ProductPrice | variant, currency, price/sale minor, start/end | Explicit active-price conflict policy |
| `media_assets`, `product_media` | store, disk/key, MIME, size, checksum, scan status; order/alt text | Private originals as needed, public safe derivatives |
| `digital_assets` / DigitalAsset | product/variant, media, version, download policy | Private versioned assets |
| `collections`, `collection_products`, translations | store, code, rule/type, order | Legacy tabs/highlights preserved |
| `inventory_locations` | store, name, address, active | Store/tenant ownership |
| `inventory_levels` | store, variant/location, on_hand, reserved, reorder point | Unique variant/location; nonnegative reserved |
| `inventory_reservations` | store, order line, variant/location, quantity, status, expiry | Unique operation; status/expiry index |
| `inventory_movements` | store, variant/location, delta, reason, source, actor, idempotency key | Append-only, unique operation |
| `suppliers`, `purchase_orders`, `purchase_order_lines`, `goods_receipts` | store, supplier, state, quantities/costs/receiving refs | Advanced procurement phase |
| `stock_transfers`, `stock_transfer_lines` | store, locations, state, variants/quantity | Separate dispatch/receipt ledger movements |

### 18.5 Customer and commerce tables

| Table / model | Principal fields | Rules |
|---|---|---|
| `customers` / Customer | tenant/store, email, name, hash, status, verified_at | Unique store/email; explicit guest profile policy |
| `customer_addresses` | customer, purpose, structured fields | Orders copy snapshots |
| `customer_consents` | customer/email identity, purpose/version/source, grant/revoke time | Preserve consent history |
| `carts`, `cart_lines` | store, customer/token_hash, currency, revision, expiry; variant/qty | Unique line identity; no trusted client totals |
| `checkout_quotes`, `checkout_quote_lines` | cart/revision, currency, snapshots/totals, expiry | Server-generated snapshots |
| `coupons`, `coupon_redemptions`, `promotions` | store, code/eligibility/dates/limits; customer/order/state | Unique store/code; atomic reservation |
| `orders` / Order | store, public ID, number, customer nullable, currency/totals, state summaries, placed_at | Unique store/number; store/state/date index |
| `order_lines` | order, variant reference, SKU/title/options snapshot, qty, prices/discount/tax | Survives catalog changes |
| `order_addresses`, `order_adjustments`, `order_status_events` | order snapshots; deltas; actor/from/to/reason | Immutable snapshots/history |
| `order_payments` / OrderPayment | order, gateway account, attempt/reference, amount/currency/status, idempotency key | Unique account/provider reference and operation |
| `payment_transactions` | payment, capture/void/refund type, provider ref, amount/status/time | Append financial facts |
| `refunds`, `refund_lines` | order/payment, reason, amount/status/ref; line/tax/shipping allocation | Aggregate cannot exceed eligible capture |
| `returns`, `return_lines` | order/customer, state/reason; qty/condition/resolution | Bounded by fulfilled quantity |
| `shipments`, `shipment_lines`, `shipment_events` | order, carrier/tracking/state; line/qty; provider event/time | Prevent over-fulfillment |
| `invoices`, `invoice_lines`, `credit_notes` | store/order, issuer sequence, currency/snapshots | Distinct from SaaS invoices |
| `download_entitlements`, `download_events` | order line, customer/guest proof, asset/version, expiry/limit; log | Authorization on every access |
| `wishlists`, `wishlist_items` | store/customer, product | Unique wishlist/product |
| `product_reviews` | store/customer/product, order line, rating/text/moderation | Verified-purchase and abuse controls |

### 18.6 Content, integrations and operations tables

| Domain | Tables and essential data |
|---|---|
| Shipping | `shipping_zones`, `shipping_zone_regions`, `shipping_methods`, `shipping_rate_rules`: store, region rules, charge type, currency/rate, threshold/version |
| Tax | `tax_classes`, `tax_rates`, `tax_rules`, `tax_exemptions`: scope, region, rate/mode, effective dates, exemption evidence |
| Themes/pages | `themes`, `theme_versions`, `store_theme_settings`, `pages`, `page_translations`, `page_revisions`, `page_sections`, `menus`, `menu_items`: scope, validated config, locale/publication |
| Editorial | `blog_posts`, `blog_post_translations`, `blog_categories`, `faqs`, `testimonials`, `partners`, `popups`, `social_links`: owner, locale, ordering/status |
| Section content | `content_sections`, `content_section_translations`: hero/banner/CTA/about/counter/process/feature/header/footer type and validated payload |
| Notifications | `email_templates`, `notification_preferences`, `notification_deliveries`, `push_subscriptions`: scope, channel, template, recipient, unique delivery/status |
| Marketing | `newsletter_subscribers`, `campaigns`, `campaign_deliveries`, `abandoned_cart_reminders`: consent/audience/schedule/suppression |
| Integrations | `gateway_accounts`, `integration_connections`, `integration_credentials`: explicit owner, provider, encrypted secret reference, environment/status |
| Webhooks | `webhook_events`, `webhook_endpoints`, `webhook_deliveries`: account/event/hash/state, destination/signing secret, attempts/responses |
| Reliability | `outbox_messages`, `idempotency_keys`, `failed_jobs`: event/publish state, actor/scope/operation/key/request hash/result, retry diagnostics |
| Data jobs | `import_jobs`, `import_errors`, `export_jobs`: scope, progress, private artifacts/expiry and row errors |
| Reporting | `daily_store_metrics`, `subscription_metrics`: scope, date/currency, metric version/checkpoint |
| Support | `support_tickets`, `support_messages`, `support_attachments`: platform/vendor or store/customer scope, assignment, visibility/state, scanned files |
| Privacy | `data_requests`, `retention_holds`: verified identity/scope/type, progress, hold/exclusion evidence |
| Other | `qr_codes`, `contact_messages`, `redirects`, `sitemap_runs`: scoped destination/config, workflow, old/new URL and generation state |
| Infrastructure | Framework sessions, cache, jobs, reset tokens and API-token tables for selected packages |

Shared platform/store content needs an explicit scope discriminator and consistency constraints: platform content has no tenant/store; store content requires both. Never interpret a missing tenant as universally readable private data. Prefer concrete foreign keys for financial ownership over unconstrained polymorphic payment references.

### 18.7 Relationship overview

```mermaid
erDiagram
    USER ||--o{ TENANT_MEMBERSHIP : joins
    TENANT ||--o{ TENANT_MEMBERSHIP : includes
    TENANT ||--o{ STORE : owns
    TENANT ||--o{ SUBSCRIPTION : subscribes
    PLAN_PRICE ||--o{ SUBSCRIPTION : prices
    STORE ||--o{ PRODUCT : sells
    PRODUCT ||--|{ PRODUCT_VARIANT : defines
    PRODUCT_VARIANT ||--o{ INVENTORY_LEVEL : stocked
    STORE ||--o{ CUSTOMER : serves
    STORE ||--o{ ORDER : receives
    CUSTOMER o|--o{ ORDER : places
    ORDER ||--|{ ORDER_LINE : contains
    ORDER ||--o{ ORDER_PAYMENT : attempts
    ORDER ||--o{ SHIPMENT : fulfills
    ORDER ||--o{ RETURN_REQUEST : returns
    ORDER_PAYMENT ||--o{ REFUND : refunds
```

### 18.8 Legacy-to-target mapping

| Legacy | Target |
|---|---|
| User and owner settings | User + Tenant + Store + memberships/settings |
| Admin, Role | PlatformAdmin and platform RBAC |
| Package, Membership, UserPermission | Versioned plans/prices, Subscription, entitlements |
| UserItem, UserItemContent, UserItemImage | Product, translations, media |
| Variant/VariantOption and product/item variation families | Options/values/variants after duplicate-concept reconciliation |
| UserItemCategory/UserItemSubCategory | Hierarchical categories/translations |
| UserOrder/UserOrderItem | Orders/lines/address and pricing snapshots/state history |
| Customer/Guest/CustomerWishList | Store customer, guest access, wishlist |
| UserCurrency/UserShippingCharge/UserCoupon | Currency settings/shipping rules/coupons |
| UserPaymentGeteway/UserOfflineGateway/PaymentGateway/OfflineGateway | Scoped gateway accounts/manual methods |
| Platform and User content model families | Scoped CMS/translation tables |
| UserCustomDomain/UserQrCode | StoreDomain/QR records |

## 19. Migrations and legacy conversion

### 19.1 Baseline recovery

1. Obtain an authorized schema-only export or installer schema. Model fillable fields do not establish actual database types/constraints.
2. Inventory keys, collations, defaults, status values, triggers, indexes and migration history.
3. Reconcile orphan records, questionable relationships and dormant feature data.
4. Create sanitized baseline/schema fixtures and prove installation on an empty disposable database.
5. Document how existing installations are marked as baselined without recreating existing tables.

### 19.2 Migration sequence

Identity/reference data → tenants/stores/memberships → plans/subscriptions → customers → catalog/media/inventory → pricing/shipping/tax/cart → orders/payments/fulfillment → CMS/integrations/support/reporting → final constraints.

Use expand/backfill/validate/contract: add compatible nullable ownership fields, backfill batches, verify, then enforce constraints. Review large-index locking and data volume. Production rollback generally retains additive schema and rolls back compatible code rather than executing destructive `down()` methods.

### 19.3 Conversion and reconciliation

- Maintain `legacy_id_maps` with source/target IDs, batch and checksum.
- Map each owner to tenant/store before importing dependent records.
- Preserve URLs with redirects and record slug/SKU deduplication decisions.
- Convert money using original currency precision; preserve source values for reconciliation.
- Normalize variant combinations; quarantine ambiguous stock mappings.
- Map membership overlaps, pending periods and lifetime/sentinel dates explicitly.
- Preserve order snapshots from original orders, not current products/prices.
- Verify password hash compatibility; retain/rehash compatible hashes or use secure reset flows.
- Move invoices/digital files to private storage, verify checksums and entitlement mappings.
- Re-encrypt credentials without printing secrets.
- Compare per-store counts, totals, refunds, stock, memberships and files.

### 19.4 Cutover

Rehearse on sanitized production-like data. Keep one authoritative writer per aggregate during coexistence. Pause relevant writes, retain durable webhook ingress, drain/reconcile jobs, import final delta, verify totals and switch routing. If rolling back after new payments/orders, reconcile/replay those records first. Blindly restoring an old database would lose purchases and external payment facts.

## 20. Backend implementation

### 20.1 Proposed organization

```text
app/
  Domain/
    Tenancy/{Actions,Services,Events}
    Billing/{Actions,Services,Events}
    Catalog/{Actions,Queries}
    Inventory/{Actions,Services}
    Checkout/{Actions,Services,Data}
    Orders/{Actions,Events}
    Payments/{Contracts,Adapters,Actions}
    Fulfillment/{Actions,Events}
    Content/{Actions,Queries}
  Models/
  Policies/
  Http/
    Controllers/{Platform,Vendor,Storefront,Customer,Api/V1,Webhooks}
    Requests/{Platform,Vendor,Checkout}
    Resources/
    Middleware/
  Jobs/
  Notifications/
  Console/Commands/
routes/{web,platform,vendor,storefront,customer,api,webhooks,console}.php
```

These are target paths, not a claim that files already exist.

### 20.2 Controllers and actions

| Module | Controllers | Validation/policy | Actions/services |
|---|---|---|---|
| Tenancy | TenantController, StoreController, DomainController | StoreRequest, StorePolicy, DomainPolicy | ProvisionTenant, PublishStore, VerifyDomain |
| Billing | PlanController, SubscriptionController, BillingInvoiceController | ChangePlanRequest, SubscriptionPolicy | QuotePlanChange, ActivateSubscription, ReconcileSubscription |
| Catalog | ProductController, CategoryController, VariantController | StoreProductRequest, ProductPolicy | SaveProduct, PublishProduct, ImportProducts |
| Inventory | InventoryController, TransferController | AdjustStockRequest, InventoryPolicy | ReserveStock, ReleaseStock, ReceiveStock |
| Checkout | CartController, CheckoutQuoteController, CheckoutController | CartLineRequest, PlaceOrderRequest | CalculateQuote, PlaceOrder, StartPayment |
| Orders | OrderController, ShipmentController, ReturnController | TransitionOrderRequest, OrderPolicy | ConfirmOrder, FulfillOrder, CancelOrder, ResolveReturn |
| Payments | PaymentController, RefundController, WebhookController | RefundRequest, RefundPolicy | ProcessWebhook, IssueRefund, ReconcilePayment |
| Content | PageController, ThemeController, BlogController | Validated section schemas, ContentPolicy | PublishPage, ActivateTheme |
| Customer | ProfileController, AddressController, CustomerOrderController | ProfileRequest, ownership policies | UpdateProfile, RequestReturn, RequestDataExport |
| Operations | ReportController, SupportTicketController, AuditController | ExportRequest, support/report policies | BuildExport, AssignTicket, RetryDelivery |

Controllers authenticate/authorize/validate, call actions, then return Inertia or JSON resources. Requests accept explicit fields; never mass-assign ownership, paid status or totals. Models define relationships/casts; services own business transactions. Resources/DTOs whitelist serialized data.

### 20.3 Transaction boundaries

`PlaceOrder` validates quote scope/expiry, claims idempotency, reserves stock/coupon capacity, writes snapshots and outbox event in one transaction. Commit before external provider calls. Persist payment attempt first and use its stable reference externally. A crash after provider success is recovered by webhook/reconciliation.

`ConfirmPayment` locks payment/order, verifies provider facts, transitions once and writes outbox work. Invoices, mail and digital delivery execute after durable state changes. Jobs retry with bounded backoff and operation keys; email failure does not roll back captured payment.

## 21. Routes and APIs

### 21.1 Existing organization

`web.php` serves public/auth/subscription flows; `admin.php` platform administration; `user.php` vendor operations; `user-front.php` storefront/customer/payment callbacks; RouteServiceProvider loads them. Preserve public links with tested redirects, but never redirect old destructive GET requests into automatic mutations.

### 21.2 Proposed route map

| Method/path | Purpose | Required protection |
|---|---|---|
| `GET /`, `/pricing`, `/themes`, `/shops` | Public SaaS website | Public caching/input limits |
| `POST /register`, `/login`, `/logout` | Vendor auth | CSRF/session/throttling |
| `GET /platform/dashboard` | Platform overview | Platform guard/MFA/permission |
| `PATCH /platform/tenants/{tenant}/status` | Suspend/reactivate | Privileged policy/reason/audit |
| `POST /platform/plans` | Create plan version | Billing permission |
| `GET /app/stores/{store}/dashboard` | Vendor overview | Auth/membership/store scope |
| `GET/POST /app/stores/{store}/products` | List/create products | Product policy/entitlement |
| `PATCH/DELETE /app/stores/{store}/products/{product}` | Update/archive | Scoped binding/policy |
| `POST /app/stores/{store}/orders/{order}/shipments` | Fulfill | Permission/quantity checks |
| `POST /app/stores/{store}/orders/{order}/refunds` | Refund request | Sensitive permission/amount checks |
| `GET /shop`, `/product/{slug}` on store host | Catalog | Resolved store/publication scope |
| `POST/PATCH/DELETE /cart/lines[/{line}]` | Cart mutations | Store session/CSRF/ownership |
| `POST /checkout/quotes`, `/checkout/orders` | Quote/order | CSRF/throttling/idempotency |
| `GET /account/orders/{order}` | Customer order | Customer guard/same-store ownership |
| `POST /account/orders/{order}/returns` | Return request | Ownership/eligibility |
| `POST /webhooks/payments/{provider}/{accountPublicId}` | Provider event | Provider authentication; narrow CSRF exemption |
| `GET /api/v1/stores/{store}/products` | Integration read | Scoped token/store permission/rate limit |

Reserve platform namespaces before username/store catch-all routes. Tenant resolution must work in CLI/tests/jobs as well as HTTP. Exact prefixes are proposed.

### 21.3 API contracts

Use session authentication for first-party Inertia; do not duplicate every page as an external API. Proposed integration resources include products/variants, inventory, orders, fulfillment, customers and reports. Use hashed revocable tokens with scopes and membership checks; OAuth becomes necessary if a third-party app ecosystem requires delegated authorization.

Publish OpenAPI schemas, pagination/filter/sort rules, versioning and error contracts. Use 401 unauthenticated, 403 forbidden, 404 absent/out-of-scope where appropriate, 409 state conflict, 422 validation, 429 throttling. Idempotency keys are scoped to actor/store/operation; reject a reused key with a different request hash. Outgoing webhooks require signing/rotation/retry/replay and SSRF-safe destination validation including DNS/redirect behavior.

Example target response:

```json
{
  "data": {"id": "ord_public_identifier", "status": "pending_payment", "currency": "INR", "total_minor": 125000},
  "meta": {"request_id": "request_identifier"}
}
```

## 22. Vue and Inertia frontend

### 22.1 Target structure

```text
resources/js/
  app.ts
  ssr.ts
  Layouts/{PlatformLayout,VendorLayout,StorefrontLayout,CustomerLayout,AuthLayout}.vue
  Pages/
    Platform/{Dashboard,Tenants,Plans,Billing,Domains,Content,Support,Settings}/
    Vendor/{Dashboard,Stores,Products,Inventory,Orders,Customers,Marketing,Reports,Billing,Settings}/
    Storefront/{Home,Shop,Product,Cart,Checkout,Blog,Page}/
    Customer/{Dashboard,Orders,Downloads,Addresses,Returns,Profile}/
    Auth/{Login,Register,ForgotPassword,ResetPassword,VerifyEmail,MfaChallenge}.vue
  Components/{Forms,Tables,Navigation,Media,Charts,Checkout,Orders,ThemeSections}/
  Composables/{usePermissions,useMoney,useLocale,useCart,useStoreContext}.ts
  Types/
  Themes/{Electronics,Fashion,Furniture,Grocery,Kids,Manti}/
```

### 22.2 Components and behavior

Build server-filtered/paginated data tables, accessible dialogs, form controls, media uploader, status badges, money/date formatting, navigation, loading/error/empty states. Product editor includes variants/media/translations/stock/SEO. Order detail shows immutable totals/timeline and policy-driven actions.

Share minimal identity/store/locale/safe permissions/flash props. Never pass raw models containing private relationships or credentials. Use typed props and Inertia forms with preserved validation errors and duplicate-submit protection. Refresh authoritative totals after cart changes; optimistic rendering must not claim final payment/stock success.

### 22.3 Rendering and migration

Public SSR uses per-request state, no mutable tenant singleton, and browser-only code guards. Supervise SSR and define failure behavior. Admin screens can be client-rendered. Align Laravel adapter, Vue client and asset plugin versions.

Migrate route-by-route behind flags: layouts/read-only dashboards, catalog CRUD, settings, customer accounts, checkout. Maintain theme/screen parity matrix. One route implementation is authoritative at a time. Remove Blade/Mix assets only after compatibility and rollback checks.

## 23. Authentication, authorization, and security

### 23.1 Identity controls

Separate platform/customer identities and explicit guards/password brokers. Vendor/staff access flows through memberships. Implement email verification, throttled login/reset, generic recovery messages, strong password hashing/rehashing, login session rotation, logout invalidation and session revocation. Require MFA for platform operators/sensitive vendor roles and audited recovery procedures.

Social login validates state and approved callbacks; do not link from unverified external email alone. Custom-domain redirects must not transfer privileged cookies or tokens.

### 23.2 Application controls

- Authorize all record actions, bulk operations, exports, downloads, search and broadcasts.
- Allowlist fields/sort columns/provider names; scope bindings and queries.
- CSRF-protect session mutations; narrowly exempt authenticated provider endpoints.
- Sanitize rich text; apply CSP compatible with approved widgets/payment flows.
- Validate actual file content/size, quarantine scans and prevent executable public uploads.
- Prevent SSRF in URL imports, image fetching, outbound webhooks and integrations.
- Encrypt secrets, restrict reads, redact logs and plan key rotation with historical decryption.
- Keep receipts/invoices/exports/digital goods/support attachments private.
- Replace public cron-trigger routes with scheduler commands or authenticated operational endpoints.
- Rate-limit expensive queries, checkout, coupons, recovery, messages and reviews.

### 23.3 Privacy and audit

Collect minimum data, retain consent purpose/version, define retention per category and implement verified access/export/deletion requests. Preserve required financial data with appropriate minimization and holds. Audit sensitive reads/writes with actor/scope/action/time/redacted change; never log credentials or payment secrets.

### 23.4 Release security assessment

Threat-model tenant escape, account takeover, forged payments, overselling, malicious upload, webhook replay, host-header abuse and impersonation. Test dependency/infrastructure access and restore procedures. Record findings/owners/evidence; source-code presence is not a security sign-off.

## 24. Integrations, notifications, and background work

### 24.1 Integration catalog

| Integration | Existing foundation / target |
|---|---|
| Payment providers | Adapter code; verify each enabled provider contract/sandbox |
| Google login | Routes/settings; secure linking/callback boundaries |
| SMTP/email | Helpers/templates; queued delivery, bounces/suppression, explicit branding |
| Push/Pusher | Endpoints/events/dependency; scope channels and consent |
| WhatsApp/Tawk.to | Settings; validate IDs/URLs; messaging API automation is separate |
| Disqus | Settings; privacy and conditional loading |
| Analytics/pixel | Settings; consent-gated store-scoped IDs |
| reCAPTCHA | Dependency/config; accessible anti-abuse recovery |
| QR/PDF/spreadsheets | Existing features/dependencies; private artifacts when sensitive |
| Storage/CDN | Proposed public/private split and signed access |
| Carrier/tax/search/accounting | Proposed adapters chosen for actual launch needs |
| SMS/WhatsApp transactional APIs | Optional verified-provider templates, consent and cost controls |

### 24.2 Event/job catalog

| Trigger | Work | Reliability requirement |
|---|---|---|
| TenantRegistered | Provision defaults/onboarding | Unique provisioning steps |
| SubscriptionPaymentConfirmed | Entitlements/invoice/mail | Once per payment/period |
| Near expiry/renewal failure | Reminder/dunning | Period/reminder deduplication |
| ProductPublished | Search/media/cache | Scope/version correct |
| OrderPlaced | Payment start/appropriate operations notice | Unpaid is not paid |
| PaymentCaptured | Confirm/invoice/digital entitlement | Transaction/outbox |
| ShipmentDispatched | Tracking/customer notice | Deduplicated transition |
| ReturnResolved/RefundSucceeded | Stock/accounting/credit note | Independent idempotent effects |
| Reservation expiry | Release stock/coupon | Lock/recheck payment state |
| Reconciliation schedule | Compare external/local state | Durable exceptions |
| Domain schedule | DNS/TLS checks | Bounded retries |
| Import/export | Batch work/private result | Resume/scope/expiry |
| Retention schedule | Expire artifacts/approved erasure | Honor holds/audit |

Separate payment, transactional-mail, import/media and reporting queues. Monitor depth/age/retries/dead letters. Apply scheduler overlap/single-server controls where needed. A transactional outbox closes the commit-to-queue crash gap.

### 24.3 Email standardization

Use one rendering pipeline with explicit platform/store, verified sender, template version, locale, logo and footer. Jobs carry context IDs rather than relying on HTTP state. Test order/reset/contact/subscription/newsletter/support paths in both scopes. Delivery failures retry independently of committed financial state.

## 25. End-to-end workflows

### 25.1 Vendor to first sale

Plan selection → verified signup → confirmed payment/eligible trial → idempotent tenant/store creation → store settings/catalog/tax/shipping/gateway → test order → domain verification/publication → customer checkout → verified payment → invoice/fulfillment. Vendor reports show commerce sales; platform reports show subscription revenue separately.

### 25.2 Checkout and recovery

Resolve store/cart → validate stock/prices/coupon → quote → idempotent transactional order/reservation → provider attempt outside transaction → browser return displays stored state → verified event finalizes once → invoice/mail/fulfillment jobs. Expired unpaid orders release reservations. Late payment after reservation expiry attempts atomic reacquisition; if unavailable, hold for resolution/refund rather than oversell.

### 25.3 Subscription changes

Verified renewal stores invoice/payment, advances period and refreshes entitlements once. Failure enters grace/dunning. Scheduled downgrade checks usage and restricts new over-limit actions without deleting data. Future plans do not displace paid access before their effective time.

### 25.4 Offline payments

Pending order/subscription → instructions → private receipt → authorized independent settlement verification → audited approval/rejection → shared payment-confirmation action. Receipt upload alone never grants paid access.

### 25.5 Return/refund

Eligible request → vendor decision → receipt/inspection → stock disposition → finance approval → stable refund request → provider/reconciliation success → credit note/notification. Retry unknown outcomes by lookup; do not duplicate financial or stock effects.

### 25.6 Suspension/deletion

Reasoned suspension → new-sale restriction → permitted historical support/recovery → resolution or closure request → check finances/holds → export window → retention-aware purge/anonymization → revoke domains/tokens. Historical customer support must not disappear solely because a marketing entitlement expires.

## 26. Testing and acceptance criteria

### 26.1 Test layers

- Unit: money/tax rounding, shipping, entitlements, state transitions.
- Database/concurrency: stock, coupon quota, idempotency, refund bounds and ownership constraints.
- Feature: every panel route, validation, guards/policies, Inertia props and API contract.
- Browser: onboarding, editing, mobile/keyboard shopping, guest/account checkout, billing and returns.
- Provider contract/sandbox: authenticity, duplicate/out-of-order events, timeouts, refunds and recurring events for every enabled provider.
- Migration: empty install, sanitized legacy import, financial/files/stock comparison and rollback rehearsal.
- Operations: queue/cache/mail/SSR failure, backups/restores and domain/TLS incidents.

### 26.2 Mandatory release gates

| Area | Acceptance scenario |
|---|---|
| Isolation | Tenant A cannot access Tenant B through routes/API/jobs/search/files/broadcasts |
| Identity | Guard confusion, reset reuse, forged OAuth callback and stale sessions rejected |
| Permissions | Staff cannot escalate to owner/platform or access unassigned stores |
| Inventory | Concurrent final-unit orders cannot both reserve |
| Payments | Forged/duplicate callbacks cannot activate or fulfill twice |
| Refunds | Concurrent requests cannot exceed captured balance |
| Quotes | Browser-modified totals and expired quotes cannot set charge amount |
| Shipping | Digital items excluded; missing physical weight handled explicitly |
| Billing | Renewal failure/grace/expiry/downgrade/cancellation tested |
| Digital delivery | Unpaid/unrelated/revoked access denied |
| Migration | Totals/stock/files reconciled; snapshots survive later catalog changes |
| Frontend | All six theme families have agreed parity and mobile/keyboard coverage |
| Operations | Restore and payment-aware rollback drills meet agreed targets |

### 26.3 Definition of done

Every feature includes schema/model, validation, policy, action/service, route/controller, Vue screen, audit/events, appropriate tests and documentation. Include error/loading/empty states, tenant scope, entitlements, observability and rollback compatibility. A visible UI without backend enforcement is incomplete.

## 27. Deployment, scaling, and operations

### 27.1 Environments and local setup

Separate development/test/staging/production databases, credentials, buckets, gateway modes and callbacks. Never implicitly seed demo stores into production. Current checkout uses Composer/npm locks and Mix scripts; a clean database cannot be assumed runnable until baseline recovery. Never use `migrate:fresh` on an existing installation.

Target setup runbook:

1. Pin compatible PHP/extensions, Composer, Node, database and Redis.
2. Install dependencies from reviewed locks (`composer install`, `npm ci`).
3. Create sanitized local configuration; generate application key only for a new environment.
4. Migrate an isolated database and seed reference/development data appropriately.
5. Start application, Vite, worker, scheduler and optional SSR processes.
6. Configure sandbox gateways/webhooks and a development tenant.
7. Document actual lint/type/test/build commands from target manifests.

### 27.2 Runtime and CI/CD

Run reverse proxy/TLS, PHP processes, relational database, Redis, supervised queues/scheduler, object storage/CDN and optional SSR/search. Keep application nodes stateless and configure trusted hosts/proxies correctly.

Pipeline: lint/static analysis/types/tests → clean/upgrade migration checks → production asset/SSR build and dependency scan → immutable artifact → backups/checkpoints → additive migration → canary deployment → worker/SSR restart → smoke checks → progressive traffic shift. Roll back compatible code with financial-event reconciliation.

### 27.3 Observability

Structured request/tenant/store/order/payment correlation without secrets. Monitor errors, slow queries, cache, queue age, webhook failures, payment mismatches, stock conflicts, bounced mail, renewals, certificate expiry and storage. Health endpoints reveal no secrets. Every alert needs an owner and recovery runbook.

### 27.4 Recovery and performance

Back up database, objects, necessary encryption keys and configuration references with restricted access; test restoration in isolation. Proposed planning targets are RPO 15 minutes, RTO 4 hours and 99.9% availability, subject to budget validation, not current guarantees. Reconcile provider events after restoration.

Load-test agreed store/catalog/concurrency/checkout/import workloads. Proposed initial p95 ordinary server response target is under 500 ms excluding external payment latency, with a separate browser-performance budget. Use indexed queries, bounded pagination, cache invalidation, queue fairness and quotas before architectural complexity. Do not route stock/payment decisions through stale replicas.

## 28. Step-by-step implementation phases

Unchecked tasks represent planned implementation or verification. Phases are dependency-based, not fixed delivery-date promises.

### Phase 0 — Discovery and reproducible baseline

- [ ] Inventory routes/screens/gateways/themes/settings/deployment dependencies.
- [ ] Recover schema and sanitized fixtures; resolve missing route/model references.
- [ ] Record onboarding, subscription, checkout, fulfillment and email baseline behavior.
- [ ] Establish feature parity matrix, risks and launch-market decisions.
- **Exit:** Reproducible legacy environment and reviewed migration inventory.

### Phase 1 — Stack and engineering foundation

- [ ] Select supported compatible Laravel/PHP/Vue/Inertia/Vite and dependencies.
- [ ] Upgrade in tested steps; verify provider SDK replacement contracts.
- [ ] Establish TypeScript, CI, tests, configuration and code organization.
- [ ] Add logging/health/queues/scheduler and safe legacy/new feature flags.
- **Exit:** Build and critical baseline flows work on target stack.

### Phase 2 — Identity, tenancy and permissions

- [ ] Add tenants/stores/memberships and migrate owner mappings.
- [ ] Implement resolver, guard boundaries, recovery, invitations and MFA.
- [ ] Build policies, audit, scoped storage/cache/jobs/bindings.
- [ ] Replace mutation GETs; test cross-tenant and escalation denial.
- **Exit:** Isolation proven across foundational access paths.

### Phase 3 — Shared UI and platform panels

- [ ] Build Vue layouts/forms/tables/navigation and permission-aware UX.
- [ ] Implement Super Admin/Admin tenants/staff/dashboard/support basics.
- [ ] Migrate platform CMS/localization/branding/operational controls.
- [ ] Add controlled impersonation and audit screens.
- **Exit:** Platform management without uncontrolled tenant access.

### Phase 4 — Billing and onboarding

- [ ] Migrate plans/memberships into versioned subscriptions/entitlements.
- [ ] Implement quotas, trials, renewal/grace, changes and cancellation.
- [ ] Build platform payment/webhook/reconciliation and offline approval.
- [ ] Build invoices, billing portal and idempotent tenant provisioning.
- **Exit:** Signup, renewal failure, downgrade and cancellation verified.

### Phase 5 — Store configuration, domains and themes

- [ ] Implement locale/currency/settings and theme configuration schemas.
- [ ] Migrate store CMS/sections/media and all six theme families.
- [ ] Add preview/publish/revisions and responsive/RTL coverage.
- [ ] Implement DNS proof/canonical redirects/TLS monitoring.
- **Exit:** Vendor can configure and publish a complete branded store.

### Phase 6 — Catalog and inventory

- [ ] Migrate catalog, variations, translations, labels, collections and assets.
- [ ] Implement product editor, variants, prices and digital storage.
- [ ] Add inventory ledger/reservations/alerts and scoped search.
- [ ] Add imports/exports/bulk actions and concurrency tests.
- **Exit:** Catalog parity, stock integrity and safe asset handling.

### Phase 7 — Customer and checkout

- [ ] Port shopping/quick view/compare/wishlist and customer accounts.
- [ ] Implement guest flow, addresses, consent and persistent carts.
- [ ] Build authoritative quotes/promotions/tax/shipping including unit/weight rates.
- [ ] Implement idempotent orders, reservations and expiry.
- **Exit:** Correct guest/account orders under concurrent load.

### Phase 8 — Commerce payments and fulfillment

- [ ] Migrate/certify each priority enabled gateway independently.
- [ ] Implement callbacks/reconciliation/offline/COD and timeout recovery.
- [ ] Build order timeline/invoices/packing/partial shipments.
- [ ] Add digital delivery/cancellation/returns/refunds and late-event tests.
- **Exit:** Paid physical/digital purchase and refund workflows pass.

### Phase 9 — Marketing, reports and integrations

- [ ] Migrate newsletters/offers/QR/social/chat/analytics/push behavior.
- [ ] Standardize all mail paths with explicit context and suppression.
- [ ] Build metrics/aggregates/private exports and documented definitions.
- [ ] Add API v1/tokens/webhooks and prioritized carrier/search integrations.
- **Exit:** Reports reconcile; integrations preserve tenant boundaries.

### Phase 10 — Hardening and rehearsal

- [ ] Complete security/accessibility/performance/resilience gates.
- [ ] Rehearse full/delta migration and file/financial reconciliation.
- [ ] Exercise backups, restore, rollback and external-event replay.
- [ ] Write operator/support/incident runbooks and resolve release blockers.
- **Exit:** Reviewed production readiness evidence and migration procedure.

### Phase 11 — Controlled launch

- [ ] Pilot stores, monitor failures and collect feedback.
- [ ] Execute final write pause/delta/reconciliation/cutover.
- [ ] Monitor payments/renewals/orders/queue latency/support.
- [ ] Expand rollout after acceptance; retain tested rollback artifacts.
- [ ] Retire obsolete routes/assets only after references/parity confirmed.
- **Exit:** Stable production operation with named owners.

### Phase 12 — Optional growth

- [ ] Procurement/multi-warehouse/serial-lot replenishment.
- [ ] Loyalty/referrals/gift cards/bundles and advanced promotions.
- [ ] B2B/quotes/product subscriptions/POS/mobile clients.
- [ ] App ecosystem/OAuth/enterprise SSO/dedicated isolation.
- [ ] Marketplace only after separate commissions/split payments/onboarding/payout/return design.
- **Exit:** Each extension has its own requirements, accounting, tests and owner.

## 29. Priorities, decisions, and release checklist

### 29.1 Existing-feature traceability

| Inventory IDs | Main target areas | Phases |
|---|---|---|
| E01, E18, E19 | Public site/platform/store CMS | 3, 5, 9 |
| E02, E03, E05, E15 | Identity/roles/administration | 2, 3 |
| E04, E26 | Subscription/entitlements/jobs | 4 |
| E06 | Domains/tenancy | 2, 5 |
| E07, E12 | Dashboards/orders/reports | 3, 8, 9 |
| E08, E09 | Catalog/inventory/merchandising | 6 |
| E10, E11, E14 | Storefront/customer/checkout | 7, 8 |
| E13 | Shipping/tax/pricing | 7 |
| E16, E17, E20, E21 | Themes/localization/content/SEO | 5, 7 |
| E22, E23, E24, E25 | Integrations/QR/push/mail | 9 |
| E27 | Platform/store gateways | 4, 8 |
| E28, E29 | Baseline/reference data/operations | 0, 1, 3 |

### 29.2 Priorities

- **P0:** Reproducible schema, supported stack, tenant isolation, secure identity, correct billing/checkout, concurrent stock, verified payments, private files, migration and recovery.
- **P1:** Existing feature parity, staff, shipping/tax, fulfillment/returns, customer self-service, reports/support/observability.
- **P2:** Advanced procurement, loyalty/referrals, extended integrations/apps, B2B and enterprise-specific functions.

### 29.3 Decisions to finalize

| Decision | Working assumption | Owner |
|---|---|---|
| Admin scope | Platform employee; vendor manager separate | Product/security |
| Tenant/store mapping | One legacy store per owner, target multi-store schema | Architecture/product |
| Customer identity | Store-scoped, no implicit cross-vendor sharing | Product/security |
| Revenue | SaaS subscription; commerce settles to store merchant | Business/finance |
| Marketplace | Separate later scope | Product/finance |
| Initial gateways | Existing provider subset selected by actual demand and verification | Payments/product |
| Countries/tax | Explicit reviewed launch-market configuration | Business/tax operations |
| Prices/quotas | Configurable, no invented production values | Product/finance |
| Currency | Base settlement currency; extras require rate/gateway policy | Finance/product |
| Refund/retention | Reviewed configurable policy | Operations/legal |
| SLA/RPO/RTO | Proposed targets validated against budget | Operations/business |
| Legacy schema source | Authorized export/installer baseline | Engineering/database owner |

### 29.4 Release checklist

- [ ] Inventory reconciled against deployed usage and existing plans.
- [ ] Proposed functionality never presented as already implemented.
- [ ] Every action enforces scope, permissions, state and entitlements.
- [ ] Subscription and commerce money remain separate.
- [ ] Every enabled gateway independently verified.
- [ ] Clean installation and upgrade reproducible.
- [ ] Money, stock, files and entitlements reconciled.
- [ ] Operational/vendor/customer guides and support ownership delivered.
- [ ] Restore, incident and payment-aware rollback exercises completed.

## 30. Sources and documentation ownership

### 30.1 Repository references

- [Composer manifest](composer.json), [frontend manifest](package.json).
- [Public routes](routes/web.php), [Admin routes](routes/admin.php), [Vendor routes](routes/user.php), [storefront routes](routes/user-front.php), [API routes](routes/api.php).
- [Authentication configuration](config/auth.php), [route provider](app/Providers/RouteServiceProvider.php).
- [Package](app/Models/Package.php), [Membership](app/Models/Membership.php), [limit helper](app/Http/Helpers/LimitCheck.php).
- [Commerce helper](app/Http/Helpers/Common.php), [shipping controller](app/Http/Controllers/User/ShopSettingController.php), [shipping model](app/Models/User/UserShippingCharge.php).
- [Email plan](implementation_plan.md), [shipping plan](shipping_charges_plan.md), [historical upgrade plan](UPGRADE_PLAN.md).

### 30.2 Official technical references

Consulted on 25 October 2026. Recheck version-specific details against Phase 1's selected versions:

- [Laravel releases/support](https://laravel.com/docs/releases).
- [Inertia server setup](https://inertiajs.com/server-side-setup).
- [Inertia SSR](https://inertiajs.com/server-side-rendering).
- [Vue SSR](https://vuejs.org/guide/scaling-up/ssr).
- [Stripe webhook behavior](https://docs.stripe.com/webhooks).

### 30.3 Maintenance

Engineering owns architecture/schema/API accuracy; product owns scope/plans; finance owns metrics/refund rules; operations owns deployment/recovery/support procedures. Update implementation status and link migrations/tests/releases as features ship. Keep secrets, real customer data and provider credentials out of documentation and fixtures.

## 31. Current implementation checkpoint

The working repository at the start of implementation was a Laravel 13, Vue 3 and Inertia 2 authentication starter. The legacy modules referenced by the historical inventory were not present. Therefore the inventory above remains historical evidence, not a description of the newly implemented repository.

### 31.1 Implemented core

- Separate platform/vendor/customer identity providers; store-scoped customer uniqueness; owner/member/store access checks; specialist permission groups; expiring single-use invitations; final active Admin protection; vendor/customer recovery and email verification; password/session protections.
- Transactional single-store provisioning; required owner/type foreign keys and unique store ownership; dynamic store-type CRUD/capabilities; staff quotas; store settings/visibility; DNS TXT ownership verification; audit history.
- Configurable plans, purchased term snapshots, trials, offline invoices/evidence, audited settlement approval/rejection, cancellation and expiry. Store commerce and platform subscription money remain separate.
- Dynamic catalog/category CRUD, physical/digital products, variant SKU/prices/weights, image/private digital upload, SEO fields, stock reservations and ledger adjustments, low stock, suppliers, purchase orders and partial receiving.
- Bounded CSV import with validation-only mode, atomic creation and duplicate rejection; private streamed catalog/order exports with spreadsheet formula escaping.
- Storefront search/categories/products/cart, server-generated expiring quotes, coupons, inclusive/exclusive taxes, flat/unit/kg physical-only shipping, guest/account idempotent checkout, offline/COD orders, private receipts, signed guest recovery, order snapshots and history.
- Payment confirmation, bounded partial fulfillment, cancellation and expiry release, return/inspection/restock transitions, bounded manual refund requests/outcome recording, and private paid downloads with count/expiry/revocation checks.
- Store-scoped customer accounts, addresses, wishlists, verified-purchase moderated reviews, customer/vendor support conversations, private staff notes, contact inbox, platform/store pages/blog content/revisions and FAQs.
- Opt-in newsletter subscriptions; draft/scheduled campaigns; unique recipient deliveries; signed POST-confirmed unsubscribe; delivery-time suppression checks.
- Secure request-host subdomain resolution, host-only cookies, one-time vendor session handoff, legacy URL/signed-email migration, and subdomain storefront/customer routes.
- Dynamic Admin/vendor dashboards and currency-separated reports; responsive shared workspace/storefront layouts; six theme palettes using a shared storefront; owner-managed scoped/revocable read-only API tokens.
- Additive installation migrations, factories, regression tests, a transactional order outbox, maintenance scheduling, production asset builds, and a CI workflow. The default Admin and local-only vendor/customer accounts with an empty store can be created with `DefaultUsersSeeder`; this preserves existing passwords and requires a private password outside local/testing. Admin store/vendor management, registration controls, notification pause settings and an encrypted credential vault are implemented. No catalog demonstration data or invented plan prices are seeded.

### 31.2 Remaining specification work

The following are **not implemented or not verified**. The application must not be described as the entire plan completed or production-ready:

- Online payment adapters and signed provider webhooks, authoritative lookup/reconciliation, recurring payments, provider refunds/disputes/fees, provider certification, plan proration/changes/add-ons/dunning and grandfathered price catalogs.
- MFA and recovery, audited support impersonation, detailed permission-key/role administration, approval thresholds, customer data requests/retention holds, complete session management and a security review.
- Custom-domain request resolution/canonical redirects, automated TLS provisioning and incidents, complete tenant isolation across all proposed external storage/search/cache/job/broadcast systems.
- Normalized product translations/options/collections/brands/tags/labels/media scanning, full localization/RTL content parity, advanced promotions/customer coupon limits, all six legacy theme implementations, a section/menu/theme-version builder, complete CMS scheduling/revision restoration and public SSR/SEO/sitemaps.
- Multi-location inventory/transfers/valuation/lots/serials, advanced procurement approvals, carrier integrations/labels/tracking callbacks, delivery extensions, formal invoice/credit-note documents and financial tax allocation.
- Full marketing integrations/analytics consent, double opt-in and bounce management, abandoned-cart automation, social login/push/chat/QR, template-localized transactional email, and the remaining integration catalog.
- Write APIs/OpenAPI/app ecosystem/outgoing webhooks, resumable imports/queued private exports, distributed outbox workers and bounded delivery retry policies, robust health/observability/alerts and operational controls.
- Authorized legacy schema/data/file import and reconciliation, actual concurrency/load/security/accessibility/theme parity testing, backup/restore/rollback/cutover rehearsals and monitored production deployment.
- The optional growth capabilities in phase 12.

Some implementation decisions intentionally use a smaller concrete schema than section 18's proposed logical schema. For example inventory currently has one stock balance per variant, plan terms are snapshotted JSON rather than the full normalized entitlement/version/add-on model, and invoices/refunds use basic offline records. These are functional foundations, not substitutes for the remaining accounting and operational requirements.

### 31.3 Setup and evidence

Use [README.md](README.md) for the actual bootstrap, admin creation, scheduler and test commands. Tests are isolated from the application database. Browser checks cover a desktop/mobile vendor dashboard and a guest purchase through order confirmation. Neither automated tests nor the asset build certify all requirements in sections 26–29. The original release checklist remains open until each gate has its own evidence.
