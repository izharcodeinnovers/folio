# SaaS feature enhancement and upgrade plan

Assessment date: 26 October 2026. Application: Folio Commerce. Scope: the existing working tree, including its uncommitted application files.

## 1. Assessment and recommended direction

The application is an established Laravel/Inertia commerce SaaS foundation. Preserve its tenant and identity boundaries, transaction-protected commerce operations, and versioned storefront configuration. The immediate investment should make these workflows reliable in production, automate subscription collection, and reduce merchant setup friction. Broader catalogs, marketing automation, integrations, and enterprise capabilities should follow measured demand.

The stack already uses Laravel 13 and Vue 3. A framework rewrite would divert effort from more consequential gaps. Maintain package compatibility and resolve operational and business lifecycle gaps before attempting major frontend upgrades.

There are two separate revenue flows: vendors pay the platform for a subscription; customers pay a vendor for an order. They need separate payment identities, reconciliation, permissions, reporting, and failure handling even if one provider supplies both integrations. Platform custody of merchant funds and marketplace payouts are a separate future business decision.

### Assessment method and limits

- Enumerated the project structure and application routes; reviewed implementation across each major functional area, migrations/models, authorization, configuration, frontend layouts and core screens, services, seeders, and tests.
- Confirmed PHP dependencies with `composer show --direct`; inspected JavaScript manifests and locked versions. Queried the configured database schema through Laravel Boost in summary mode. Source migrations remain the baseline for proposed changes; a full live-schema drift audit is outstanding.
- The earlier assessment executed the complete PHP test suite against an explicitly selected in-memory SQLite database and built production frontend assets. This review reran the complete PHP suite against the dedicated `saas_codex_test` MySQL database and reran the frontend presentation test. The local PHP runtime does not have `pdo_sqlite`; the CI workflow installs it.
- This is an architecture and product planning review, with source-level UI assessment. It is not a line-by-line security audit, a browser usability study, a production load test, a dependency vulnerability certification, or verification of deployed DNS, TLS, backups, email, and payment infrastructure.
- Existing documents contain historical specifications. In particular, `COMPLETE_PROJECT_DOCUMENTATION.md` explicitly marks earlier role, multi-store, and routing proposals as superseded. Recommendations here use current code, the README, and current architecture/theme implementations as the baseline.
- No application behavior or dependencies were changed during this review. Existing unrelated work should be preserved.

### Verified baseline

| Area | Observed state |
| --- | --- |
| Backend | PHP 8.3 application; Laravel 13.38.0; Sanctum 4.3.3; Inertia Laravel adapter 2.0.28; Pest 4.7.8 |
| Frontend | Vue 3.5.44; Inertia Vue 2.3.29; Vite 8.3.5; Tailwind CSS 3.4.19; Node 24.9.0 used for verification |
| Scope | 67 models, 19 services, 42 controllers, 62 Vue pages, 12 migrations, 20 feature-test files, 195 application route entries including two API endpoints |
| Data/tenancy | MySQL configuration; shared schema with tenant/store identifiers; one owned store per vendor enforced by the architecture and database constraint |
| Authentication | Separate platform, vendor, and customer guards; host-only cookies; hashed single-use vendor handoff tokens |
| PHP suite | Current dedicated MySQL run: 174 passed, 2,516 assertions. An earlier in-memory SQLite full run had 173 passed and one failure at `tests/Feature/DefaultUsersSeederTest.php:119` (expected 403, received 404); that test and its complete file passed separately. Reproduce the SQLite discrepancy in CI before changing the access contract. |
| Frontend | Earlier `npm run build` passed; this review reran `node --test tests/FrontendPresentation.test.mjs` successfully. Existing presentation tests do not prove complete browser workflows. |
| Build footprint | Main application JS approximately 304 kB / 104 kB gzip; CSS 92 kB / 16 kB gzip; theme editor chunk approximately 42 kB / 11 kB gzip. These are asset sizes, not measured page performance. |
| Release provenance | Extensive existing tracked edits and untracked application files. A release must be built from a reviewed, complete source revision. |

## 2. Existing features: preserve, improve, or complete

| Domain | Implemented foundation | Enhancement direction |
| --- | --- | --- |
| Platform administration | Store/vendor listing, suspension, store types and capabilities, platform settings, plans, offline invoice approval/rejection, cross-store orders/shipments, gateway credential vault, support, activity logs | Add operational health, granular platform roles, account recovery, safer high-impact actions, SaaS revenue and retention analytics |
| Vendor onboarding | Registration, store type/subdomain selection, transactional tenant/store provisioning, verification, default theme assignment | Add resumable activation checklist, readiness checks, sample-content opt-in, contextual guidance and trial conversion |
| Store architecture | One owner/store, explicit staff membership, immutable routine slug/ownership, subdomain routing, draft opening-soon state, disabled module checks | Complete ownership transfer and closure; align plan copy with single-store ownership; add monitored custom-domain activation |
| Staff | Invitations, roles, explicit store scope, revocation, staff entitlement checks including pending invitations | Add invitation cancellation/resend, role editing, access review, session/token revocation, consistent read versus write permissions |
| Catalog | Categories, physical/digital products, variants, SKU uniqueness, images/private files, SEO fields, soft archival | Add product gallery, structured option editing, bulk operations, stock policy by product type, collections, better search, import tooling |
| Inventory/procurement | On-hand/reserved counts, locked adjustments, movement history, suppliers, purchase orders and partial receiving | Resolve stale reservation policy; add alerts, reconciliation, receipt idempotency and later locations/transfers |
| Checkout | Guest/account flow, cart revision, server quote, integer money, coupons, flat/unit/weight shipping, inclusive/exclusive taxes, order idempotency | Integrate online payments; address picker; quote expiry/recovery UX; digital-only checkout; stronger concurrent execution coverage |
| Orders | Payment confirmation, receipts, partial shipments, delivery administration, returns, refunds, timeline, private order access | Add automated refund execution/reconciliation, digital fulfillment semantics, notifications, delivery exceptions and order search/filter improvements |
| Customer accounts | Store-specific accounts, verification/recovery, profile, addresses, wishlist, orders, verified-purchase reviews, support | Add address reuse at checkout, clearer order tracking, consent preferences, reorder, secure guest-to-account order claiming and self-service privacy workflows |
| SaaS billing | Monthly/yearly plans, plan terms snapshots, first-trial restrictions, manual payment evidence, approval, cancellation flag, expiry, product/order/staff limits | Add recurring collection, renewal state machine, upgrades/downgrades, dunning, invoices/credits, usage visibility and entitlement policy |
| Storefront/themes | Eight seeded theme families; install/customize; pages/sections/navigation; private previews; lock versions; sealed publication, rollback, media variants | Extend existing editor with autosave/recovery, meaningful diffs, safer migrations, async assets, accessibility checks and SEO completeness |
| Content/marketing | Pages/journal/FAQs, contacts, opted-in subscribers, draft/scheduled campaigns, deduplication, unsubscribe confirmation and send-time suppression | Add delivery health, provider events, templates, segmentation and lifecycle automation with explicit consent |
| Reports | Paid-sales totals, date filters, top products, low-stock counts, CSV exports, currency-separated platform reporting | Add store-timezone reporting, net revenue, margin/cost snapshots, subscription metrics and aggregated reporting |
| Integrations | Versioned read-only product/order APIs; scoped expiring Sanctum tokens; token revocation | Add OpenAPI documentation, filtering/incremental sync, tenant/token quotas, signed outbound webhooks; write APIs later |
| Operations | Transactions/locks, historical snapshots, audit events, order outbox, scheduled maintenance, CI build/tests/Composer audit, `/up` | Add isolated workers, retry/dead-letter/replay workflows, alerting, backups/restore drills, production rollout and load tests |
| Dormant artifacts | `QrCode` model and table exist; no matching management/generation routes were found | Treat QR tooling as proposed work, rather than an available feature; validate demand before exposing it |

## 3. Evidence map

These locations support the findings and identify implementation starting points. Paths refer to the assessment snapshot.

| Ref | Code/evidence | Implication |
| --- | --- | --- |
| E01 | `routes/web.php`, `routes/api.php`, `bootstrap/app.php` | Admin and store host boundaries, two read APIs, auth/throttle middleware and health route |
| E02 | `app/Services/AccessService.php`, `app/Http/Middleware/EnsureStoreOwner.php`, `app/Policies/*` | Membership checks exist; platform authorization currently accepts the active `admin` role without applying the requested permission |
| E03 | `app/Services/ProvisionTenant.php`, ownership integrity migration, `tests/Feature/CommerceBoundariesTest.php` | Exactly one owned store; future multi-store support requires an intentional architecture change |
| E04 | `app/Http/Controllers/BillingController.php`, `PlatformController.php`, `app/Services/EntitlementService.php` | Trials/offline settlement/expiry exist; active/pending subscriptions block a new plan selection; no automated renewal/plan-change lifecycle |
| E05 | `app/Http/Controllers/AdminGatewayController.php`, `AdminGatewayRequest.php`, `app/Models/GatewayAccount.php` | Credentials are encrypted and hidden; activation is prohibited; a vault is not a processing integration |
| E06 | `app/Services/CommerceService.php:108`, `app/Console/Commands/CommerceMaintain.php:28` | COD creates confirmed orders with seven-day reservation timestamps; expiry processing selects only `pending_payment` orders |
| E07 | `app/Console/Commands/CommerceMaintain.php`, `routes/console.php`, `app/Services/CampaignService.php` | One scheduler coordinates expiry, campaign materialization, outbox and email; sends at most 100 pending/failed messages per invocation, oldest first |
| E08 | `app/Http/Controllers/WorkspaceController.php:58`, `SupportController.php:21`, `MarketingController.php:23`, `CustomerAccountController.php:69` | Repeated report queries, per-ticket message loading and several unbounded histories are concrete optimization candidates |
| E09 | `WorkspaceController.php:215`, `app/Http/Middleware/EnsureSaasHost.php`, `routes/web.php` | DNS ownership verification exists; only configured central/subdomain hosts are routed |
| E10 | `app/Services/ThemePublicationService.php`, `ThemeDraftService.php`, `PublishedThemeResolver.php`, `tests/Feature/ThemeManagementTest.php` | Strong versioned publication foundation; request-local resolution exists; shared publication cache and upgrade migration tooling remain opportunities |
| E11 | `app/Services/ThemeAssetService.php`, `ThemeAssetController.php`, `CatalogController.php`, `config/filesystems.php` | Image transformations run synchronously; receipt/download delivery and storage use local paths/disks |
| E12 | `resources/js/Pages/Storefront/Checkout.vue`, `StorefrontController.php:162`, `CustomerAccountController.php:69` | Saved addresses exist separately; checkout receives customer identity but no saved-address list and still requires a postal address for all orders |
| E13 | `app/Services/ResourceRegistry.php`, `resources/js/Pages/Shared/Resources.vue`, `WorkspaceController.php:83` | Generic forms expose minor monetary units, basis points and technical field names; date/locale conversion needs deliberate handling |
| E14 | `resources/js/Pages/Vendor/Themes/Editor.vue`, `resources/views/app.blade.php`, `vite.config.js`, `resources/js/app.js` | Dirty-close warning and device previews exist; no SSR entry/build; browser globals need guards before SSR |
| E15 | `.github/workflows/verify.yml`, `phpunit.xml`, `tests/FrontendPresentation.test.mjs` | CI uses SQLite and Composer audit; frontend presentation runner, MySQL concurrency, browser journeys and static typing are not currently CI gates |
| E16 | `app/Services/StoreFeatures.php`, `EntitlementService.php`, `PlatformController.php` | Type capabilities and quantitative plan limits are separate; missing/expired plan does not itself disable each type-enabled module; order placement separately enforces active subscription |
| E17 | `AccessService::ROLES`, `OrderController.php`, `Api/V1/CommerceController.php`, `WorkspaceLayout.vue` | Finance role has finance/report permissions but no order-read permission; several reads use the default write check; UI and server permission semantics need an explicit matrix |
| E18 | `app/Services/SeededThemeCatalog.php`, `ThemeDraftService.php`, `ThemePublicationService.php` | Demo identity is inferred partly from owner email and seed publication; production/demo behavior deserves an explicit boundary |

## 4. Priority model and delivery scope

- **P0 — release gates:** confidentiality, money/stock integrity, reproducible verification, recovery, and minimum safe operations. Finish before general availability. New payment processing is a gate only if the launch promises online payments or automatic subscriptions; a controlled offline pilot can precede it with accurate product copy.
- **P1 — core commercial release:** capabilities required for a competitive, usable paid SaaS: billing automation, merchant activation, checkout improvements, scalable workers, support visibility and essential SEO.
- **P2 — growth:** features that improve conversion, retention, merchant efficiency and integration value after P0/P1 are stable.
- **P3 — optional expansion:** enterprise or vertical-specific capabilities with substantial complexity. Validate demand first.

Estimates below are planning ranges, not commitments. They assume approximately two experienced full-stack engineers plus shared QA/product/operations support, one initial payment provider, one launch market, and the existing single-store model. Provider approval, migration volume and infrastructure access can extend elapsed time. Re-estimate after the first phase; prioritize a coherent release over including every item.

## 5. P0: production safety and correctness

### P0-01 — Establish a reproducible release baseline

**Change:** Reproduce the earlier SQLite-only full-suite customer isolation failure in CI; the current MySQL full suite passes. Preserve the deny-access requirement and determine whether 403/404 varied because of fixture data, host/session handling, test order or another condition. Do not fix it by simply accepting either status. If reproduced, run the test file and full suite after a targeted fix, including randomized ordering if supported by the installed runner.

Capture the reviewed source revision, ensure required untracked source/assets are included, lock dependencies and build one immutable release artifact. Distinguish historical specifications from current supported behavior. Add the existing frontend presentation test command to CI; add a MySQL verification lane for database-sensitive paths.

**Acceptance:** clean repeatable CI across SQLite and MySQL-sensitive paths; all 174 current PHP cases pass; source revision is reproducible; a fresh install and representative existing-data upgrade succeed. Owners: engineering/QA. Evidence: E01, E15.

### P0-02 — Complete the authorization and identity matrix

**Change:** Map each role to list/view/create/update/delete/export/financial capabilities, including API and file delivery. Keep explicit store scoping at controller/service boundaries and enforce it in jobs, cache keys and integrations. Review customer recovery and vendor handoff token expiry, replay, logging and referrer protections.

Resolve the finance workflow: either provide a narrowly authorized order/payment view or an independent finance screen. Make read-only roles work consistently by passing read intent for GETs. Review the general dashboard's sales/customer metrics against staff permissions. Introduce explicit platform roles only alongside permission enforcement; changing labels alone would leave every Admin fully privileged.

**Acceptance:** negative HTTP tests across two tenants/stores and all three guards; finance can perform its authorized workflow; read-only users cannot mutate; revoked memberships/tokens lose access promptly. Evidence: E02, E17. Tenant isolation should cover data, caches, files and async work, consistent with [OWASP's multi-tenant guidance](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).

### P0-03 — Protect stock and monetary lifecycle invariants

**Change:** Decide what the seven-day COD reservation timestamp means. Currently the maintenance query cannot expire a confirmed COD order. Implement an explicit stale-COD follow-up/cancellation policy for unfulfilled orders, with alerts and audited stock release. Handle partially fulfilled COD exceptions deliberately; do not apply unpaid/unfulfilled cancellation to partially shipped orders.

Add reconciliation of variant reserved counts against eligible outstanding order quantities, coupon allocation, captured amounts and refund totals. Make the reconciliation report-only first, with controlled repair operations. Define digital inventory and fulfillment independently from physical shipments. Add business-operation idempotency to repeated stock adjustments/purchase receiving where requests can be retried; a random ledger key alone does not deduplicate a retried user action.

**Acceptance:** concurrent last-unit orders do not oversell; duplicate settlement/refund/receiving cannot change money or stock twice; expiry racing settlement is safe; stale COD stock follows policy; reconciliation identifies seeded mismatches. Use MySQL for concurrency tests because SQLite success does not validate MySQL row-lock behavior. Evidence: E06, `CommerceService.php`, `ProcurementController.php`.

### P0-04 — Add privileged account protection and recovery

**Change:** Require MFA for platform Admins; add recovery codes and verified recovery procedures. Offer vendor owner MFA, with enforcement for high-impact financial actions as the product grows. Add recent-authentication checks for credentials, MFA recovery, ownership changes and sensitive exports. Provide session/device visibility and revocation. Audit privilege changes, settlement, refunds, credential changes and bulk exports with stable actor IDs and a reason where appropriate.

Retain existing password hashing, CSRF protection, guarded sessions, signed links and login throttling. Add account-aware limits for Admin/customer authentication and abuse-prone operations; retain reasonable IP limits without making shared networks unusable. Redact secrets, access tokens, receipt content and unnecessary personal data from logs.

**Acceptance:** MFA enforcement/recovery tests; session revocation tests; audited privilege changes; no secrets in Inertia props or logs. Evidence: E01, E02, E05. No MFA implementation was found in the reviewed application.

### P0-05 — Prove deployment, backup and incident recovery

**Change:** Provision a staging environment with production-like MySQL, email, sessions and worker behavior. Enforce HTTPS, secure host-only cookies, trusted proxy configuration, production debug-off and safe response headers. Extend the preview's existing frame policy to an application-wide policy that still permits same-origin theme previews. Introduce CSP in report-only mode first to identify necessary script/style allowances.

Separate liveness from readiness and monitor the database, cache, worker lag, scheduler heartbeat and oldest outbox age. Establish encrypted database and media backups, protected application encryption keys and a restore drill. A shared-schema single-tenant restore must restore into an isolated recovery environment and selectively recover validated tenant data. Set initial objectives of RPO <= 1 hour and RTO <= 4 hours, subject to hosting capabilities and business agreement.

**Acceptance:** staging restore succeeds; rollback and incident runbooks are exercised; DNS/TLS and email are verified; missed scheduler/worker/database failures alert an owner. Repository configuration does not establish whether these controls already exist in hosting. Evidence: E07, E11, E15; [Laravel deployment guidance](https://laravel.com/framework/docs/13.x/deployment).

### P0-06 — Separate transactional delivery from campaign traffic

**Change:** Convert maintenance into small bounded dispatch/reconciliation tasks. Create independent transactional-email, campaign, media, import/export and billing queues as needed. Retain transactional outbox persistence, claim work atomically, dispatch after commit and make consumers idempotent. Persist attempts, next attempt time, claim expiry, provider references and terminal failure state. Add backoff, retry limits, replay and operational visibility.

The current oldest-first retry selection can let repeatedly failing messages occupy the 100-message batch. Reserve capacity for recovery and order emails and apply per-tenant campaign quotas. Retain unsubscribe checks immediately before send. Prevent duplicate sending across workers, while acknowledging that an external send can succeed before a local status write fails; use provider idempotency/deduplication where available.

`withoutOverlapping()` already exists. Verify a shared lock-capable cache for multiple schedulers; use a single scheduler leader or the framework's one-server scheduling support as appropriate. Multi-node coordination depends on the actual infrastructure and cache configuration.

**Acceptance:** campaign backlog cannot delay password recovery beyond the agreed target; worker crash/retry tests preserve one business effect; poison messages reach a visible terminal state; scheduler failure does not silently accumulate work. Evidence: E07; [Laravel queue guidance](https://laravel.com/framework/docs/13.x/queues).

## 6. P1: subscription, billing and payments

### P1-01 — Build a complete subscription lifecycle

**Existing:** plan snapshots, trial eligibility, manual invoices, approval/rejection, cancellation request and expiry.

**Implemented in the current working tree:** vendors can request a renewal or select a new plan while their current plan is active. A paid change is invoiced at the full next-term price and starts after the current paid period; trial conversion starts after approval. The Admin settlement reference and rejection reason are retained, pending requests are locked to one per tenant, and the scheduler promotes the next subscription at its effective date. This is still a manual billing flow; automated collection, proration, credits, invoice lines, dunning and payment-provider reconciliation remain future work.

**Required additions:**

1. Define states for pending activation, trialing, active, past due, grace, cancelled-at-end, expired and paused if supported. Define allowed transitions and the authority for each transition.
2. Add explicit renewals for manual subscriptions and automated collection for provider-backed subscriptions. Clarify current cancellation wording: the present system sets a flag but has no automatic renewal collection to stop.
3. Preserve the existing terms snapshot; version price/feature catalogs and record provider price IDs separately. Grandfather existing subscriptions unless the vendor accepts changed terms.
4. Add upgrade/downgrade preview, effective date, proration/credit policy, annual/monthly changes, cancellation reasons, resume where allowed and a trial-to-paid path.
5. Add renewal/trial reminders, failed-payment retries, payment-method update and recovery UI. Preserve owner access to billing/support while restricting new usage according to the chosen expiry policy.
6. Add downloadable invoices, invoice lines, billing address/business details, discounts, credits, refunds and reconciliation exports. Confirm market-specific invoice/tax requirements with the responsible business owner before implementation.
7. Track usage and show current consumption, reset dates and warnings at approximately 80% and 100%. Define whether orders reset by calendar month or subscription period and whether cancelled/test orders count.

**Single-store correction:** remove or cap the current `store_limit` merchandising at one. Do not sell a multi-store entitlement that `ProvisionTenant` and the unique owner constraint cannot fulfill.

**Entitlement correction:** specify which features remain readable/usable after expiry. `StoreFeatures` and `EntitlementService` currently enforce different aspects; unify their decision contract while keeping billing and recovery available. Distinguish a feature switch, quantity limit and usage meter.

**Acceptance:** renewed access reflects confirmed payment; failed renewal follows grace policy; cancelled subscriptions are not billed again; plan changes are previewable and auditable; a retry cannot create competing effective subscriptions; original paid terms remain reproducible. Evidence: E03, E04, E16.

### P1-02 — Implement one verified online payment integration

Select one provider after confirming supported operating countries, recurring billing, currencies, merchant onboarding, refund support and the intended funds flow. Do not integrate many providers simultaneously. Evaluate a Laravel-supported billing integration against the custom tenant/invoice model; adopting a package requires an approved dependency and migration plan.

For platform subscriptions, use hosted collection/tokenization and keep provider customer/subscription references at tenant level. For storefront payments, use the vendor's authorized merchant connection or clearly defined merchant account mapping. Keep subscription charges separate from order charges and never treat the platform credential vault as proof that vendor checkout is enabled.

Add payment attempts, provider references, inbound webhook inbox and event uniqueness, signature/timestamp validation, asynchronous processing, idempotent side effects and reconciliation. Validate amount, currency, store/account ownership and payment state. Browser redirects should display the outcome; confirmed provider events/reconciliation determine settlement. Support delayed, duplicated and out-of-order events, failed refunds and disputes. Preserve offline/COD paths.

**Acceptance:** sandbox scenarios cover successful/declined/abandoned payments, duplicate and out-of-order events, provider outages, late success after reservation expiry, refund retries and reconciliation. Enable production per provider/account only after these scenarios and operational ownership are complete. Signature checks and event deduplication align with [provider webhook guidance](https://docs.stripe.com/webhooks); this is a design reference, not a recommendation that Stripe must be selected.

### P1-03 — Improve billing usability and administration

Show the effective plan, renewal/expiry date, usage, payment action needed and next scheduled change. Explain why a trial or new plan is unavailable before submission. Paginate invoices/subscriptions. Add an invoice detail view, receipt review queue, rejection reason visibility, payment instructions and history. Make money/currency/interval explicit and preview plan changes in plain language.

Admin reporting should distinguish subscription receipts, contracted recurring revenue and storefront sales. Do not present merchant GMV as platform subscription revenue or mix currencies without a documented conversion policy. Derive MRR/ARR only once recurring contracts, intervals, cancellations and exchange-rate policy are defined.

## 7. P1: vendor, store and customer experience

### P1-04 — Add guided merchant activation

Build a resumable checklist: verify identity, choose plan, complete brand/contact/policies, select theme, add product, configure shipping/tax/payment, preview, place a test order, then publish. Each step links to the existing screen and derives completion from persisted state. Warn about missing shipping weights and unavailable payment methods before customers encounter checkout errors.

Expand store publish validation beyond one published product and an active subscription into a clear readiness review. Present draft/maintenance/suspended/expired states with a specific recovery action. Add time-to-first-product and time-to-published-store events; minimize collection of personal data.

Replace email-based demo identification with an explicit sandbox/demo marker and controlled sample-data actions. Keep demo catalogs out of merchant analytics and prevent demo behavior from activating on a real owner's email address. Evidence: E03, E18.

**Acceptance:** a new vendor can complete the flow without Admin intervention except for deliberately manual settlement; steps survive reload; readiness errors link to fixes; sample-content changes preserve merchant-created data.

### P1-05 — Make checkout faster and recoverable

Offer saved customer addresses, sensible country input and clear address validation. Separate billing/delivery details only when needed. For a digital-only basket, remove unnecessary shipping fields and shipping-method requirements while retaining billing/tax inputs required by the chosen rules. Define digital fulfillment and download availability without inventing a carrier/tracking number.

Show quote expiry and invalidate/recalculate totals after relevant cart, coupon, destination or shipping changes. Preserve form values through sign-in and validation failures. Explain unavailable stock or changed prices and offer a safe recovery path. Retain server-calculated totals and idempotency keys; disable duplicate clicks without depending on the button as the correctness mechanism.

Add a payment status timeline, receipt review status and delivery/return notifications. Reuse existing order access controls. Make order lookup safe against enumeration. Add separately authenticated and verified guest-order claiming; never attach historical orders solely because a new account uses the same email.

**Acceptance:** guest, signed-in, physical, digital and mixed baskets complete on mobile; stale quote and stock changes recover without duplicate orders; saved addresses work; customer/order identity boundaries remain intact. Evidence: E06, E12.

### P1-06 — Replace technical form inputs with business controls

Reuse the existing layouts, modal, tables, empty states, confirmation dialogs, responsive navigation and feedback components. Native dialogs, mobile focus handling and table overflow already provide useful foundations.

Add a shared currency-aware money input converting to integer minor units; use percentage inputs converting to basis points; replace country-code/free-text foreign-key inputs with searchable selectors. Show readable enum labels. Interpret scheduled dates in the store timezone and send explicit timestamps. Existing formatting uses browser locale/timezone, so store settings are not yet a complete localization system.

Use dedicated forms for complex shipping, tax, plan and promotion workflows while retaining generic CRUD for simple records. Standardize field help, inline errors, error summaries, pending/success states, destructive-action copy, unsaved navigation handling and accessible focus restoration. Add saved filters, configurable table columns, meaningful empty states and bulk actions where they save merchant time.

**Acceptance:** money input handles USD/JPY/KWD correctly; errors are announced and keyboard reachable; checkout and core administration work at 360 px width and 200% zoom; forms avoid requiring users to understand storage units. Evidence: E12–E14.

### P1-07 — Complete tenant lifecycle and support

Add a deliberate ownership-transfer process with recent authentication, destination verification, uniqueness checks, rollback window where feasible, and revocation of old sessions/API access. Preserve historical actors and invoices. Add tenant closure/export/anonymization workflows with retention and legal-hold rules supplied by the business. The current owner deletion guard is useful, but it does not provide the transfer/closure process it references.

Add invitation resend/cancel/expiry visibility, staff role editing, audit history, and token expiry warnings. Introduce ticket assignment, response-time targets, attachments with safe upload handling, customer-visible notifications and internal-note boundaries. Optimize ticket/message retrieval and paginate long conversations. Avoid marking a database reply as externally delivered until notification delivery is confirmed.

**Acceptance:** transfer cannot result in two owned stores or strand an owner; revoked access stops working; tenant exports are scoped and expire; support notes remain private. Evidence: E02, E03, E08, `ProfileController.php`, `SupportController.php`.

### P1-08 — Complete custom domains only when ready to support them

Extend the current TXT proof into pending verification, verified, provisioning TLS, active, failed and disabled states. Add hostname normalization, apex/subdomain instructions, unique claims, DNS rechecks, certificate provisioning/renewal alerts, canonical primary-domain selection and domain removal. Route only activated allowlisted domains. Rework URL generation, signed links and vendor session handoff carefully when crossing unrelated domains.

Keep the central Admin host restricted and host-only cookies. Define canonical redirects and safe behavior for detached or expired domains; mitigate dangling-domain takeover. Domain/TLS automation depends on the chosen hosting platform, so complete an infrastructure prototype before promising it in a paid plan.

**Acceptance:** verified-but-unprovisioned hosts remain unavailable; activated custom hosts resolve the correct store; renewed certificates and signed links work; cross-store and spoofed-host tests pass. Evidence: E01, E09. If custom domains are excluded from initial launch, label the existing proof-only screen clearly.

## 8. Performance, scaling and modernization

### P1-09 — Optimize measured database and payload costs

Start with query and response budgets on catalog, dashboard, order detail, checkout, support and theme publication. Replace seven daily sales queries in `WorkspaceController::dashboard` with an aggregate; use UTC timestamp ranges derived from store timezone instead of broad `whereDate` filtering where appropriate. Batch-load support messages with visibility constraints. Paginate campaigns, billing history, customer support histories and product reviews; use server-backed lookup for large procurement variant selectors.

Introduce explicit public presentation payloads instead of broadly serializing models. Measure shared Inertia props: workspace membership checks, feature decisions and theme configuration can add repeated work. Preserve existing request memoization and eager loading; add caching only with defined invalidation.

Inspect real MySQL `EXPLAIN` plans before adding indexes. Candidate access patterns include `(store_id, payment_status, paid_at)`, subscription status/period expiry, reservation expiry, outbox processing and notification retry scheduling. Existing store/status/date indexes are useful; new indexes must justify write/storage cost and production migration impact.

Use deferred noncritical dashboard/report props with skeletons, partial reloads and bounded prefetching supported by the installed Inertia version. Do not defer critical authorization or checkout totals. Evidence: E08, E10, E15; [Inertia deferred props](https://inertiajs.com/docs/v2/data-props/deferred-props).

### P1-10 — Make storage and media suitable for multiple app instances

Abstract hardcoded local disk/path use for receipts, original media and downloads. Add approved object-storage adapter dependencies only if selected storage needs them; the presence of an S3 config block does not prove the adapter or migration is ready. Keep private receipt/digital objects private, authorize every download and use short-lived delivery URLs when appropriate.

Process theme/product image variants asynchronously with pending/failed/retry states and publish checks. Preserve existing media dimensions, WebP variants and checksums. Check write results: current disks suppress storage exceptions. Add upload quotas, decompression/resource limits, malware scanning/quarantine where appropriate, orphan cleanup and retention rules that preserve published/rollback references. Serve public derived media through a CDN; never share-cache draft previews or personalized account/checkout responses.

Cache immutable published theme manifests by store ID and publication generation. Separate time-dependent visibility and live price/stock data; scheduled content, catalog updates, store suspension and capability changes must invalidate or bound cached output. Evidence: E10, E11.

### P2-01 — Scale the existing modular monolith

Retain one deployable Laravel application with clearer internal boundaries for Billing, Catalog, Checkout, Fulfillment, Identity, Themes and Notifications, introduced within existing directories. Extract focused actions/services as their workflows change; avoid a disruptive directory rewrite.

Use multiple stateless app instances, a shared cache/session/lock service, managed MySQL and separately supervised workers when load justifies them. Redis is a candidate, not a substitute for capacity measurements. Apply tenant budgets for jobs, storage, imports and API calls so one store cannot monopolize resources. Scale transactional and campaign queues independently.

`CommerceService::place` locks the store row to serialize work including order limit checks. Keep that correctness guard initially; instrument lock waits. For high-throughput stores, replace it with narrower atomic usage/reservation coordination and deterministic lock ordering only after concurrency tests protect the invariant. Introduce replicas/search infrastructure only after measuring bottlenecks; keep checkout and read-after-write operations on authoritative data.

### P2-02 — Modernize tooling with controlled upgrades

Add JavaScript linting and formatting checks; introduce TypeScript incrementally for money, checkout payloads, API contracts and the theme schema, followed by high-risk screens. Add compatible PHP static analysis with a gradually shrinking baseline, subject to dependency approval.

The application uses Tailwind 3 while an unused Tailwind 4 Vite integration is also declared. Decide whether to remove the unused integration or perform a deliberate styling migration after visual regression coverage. Do not mix major versions opportunistically. Evaluate Inertia's newer major version separately with compatibility tests for middleware, forms, history, preview and SSR; installed v2 behavior remains the implementation baseline.

Add scheduled dependency review, Composer and npm advisory checks, supported-runtime tracking and staged patch upgrades. No advisory audit was performed during this review, so this plan makes no claim that the dependency set is vulnerability-free.

## 9. P2: merchant productivity, growth and essential SaaS capabilities

| ID | Enhancement | Concrete scope and acceptance |
| --- | --- | --- |
| P2-03 | Rich catalog and bulk editing | Product galleries/alt text, structured option values and variant combinations, collections/tags, bulk publish/archive/price changes, preview and audit. Product options currently have schema support but are not fully exposed by `SaveProductRequest`/editor save contract. Large jobs must report progress and row failures. |
| P2-04 | Better imports/exports | Extend current 500-row create-only CSV flow with column mapping, downloadable errors, duplicate/upsert policy, async chunking and idempotent import runs. Preview the change set before applying it. Preserve tenant limits and stock history. |
| P2-05 | Inventory efficiency | Low-stock notifications, replenishment suggestions, supplier lead times, receipt documents and cost snapshots. Add warehouse/location inventory only after a separate model for stock balances/reservations/transfers is agreed. |
| P2-06 | Search and merchandising | Add price/availability/attribute filters, useful sort orders, related products and manual featured collections. Measure SQL search first; evaluate a dedicated search service only for demonstrated catalog size, relevance or latency needs. Ensure store isolation in indexing/querying. |
| P2-07 | Shipping and returns | Delivery zones/postcodes, pickup/local delivery, carrier rate/label integration, tracked delivery exceptions, return labels and policy-specific eligibility. Start with one carrier; replayed provider events cannot duplicate fulfillment. |
| P2-08 | Marketing and retention | Campaign templates, test sends, audience segments, bounce/complaint suppression, provider delivery events, consent history, abandoned-cart recovery, post-purchase messages and back-in-stock alerts. Explicitly define permission and consent per channel; transactional and promotional delivery remain separate. |
| P2-09 | Customer retention | Reorder, recently viewed products, secure wishlist sharing, review reminders and later loyalty/referrals. Test identity/consent boundaries; do not prioritize loyalty before checkout/payment reliability. |
| P2-10 | SaaS analytics | Trial conversion, activation funnel, churn, recurring revenue, retention cohorts, account health and cancellation feedback. Separate storefront conversion/GMV/net sales from platform subscription metrics; document formulas, currency and timezone treatment. |
| P2-11 | Vendor analytics | Net sales/refunds, average order value, repeat buyers, fulfillment lead time, inventory turnover and margin from immutable purchase-cost snapshots. Aggregate daily/store/currency facts; never invent historical margin from current supplier prices. |
| P2-12 | Integration foundation | OpenAPI specification, examples, stable errors, filters, cursor/incremental sync, scoped quotas and token rotation. Add signed outbound webhooks with per-store secrets, retries, replay UI and retention. Introduce scoped write APIs later, with idempotency and resource-version checks. |
| P2-13 | Notification center | In-app alerts/preferences for order exceptions, billing action, low stock, domain errors and security changes. Deduplicate alerts, track read state and distinguish critical operational alerts from optional marketing notifications. |
| P2-14 | Feature rollout control | Tenant-targeted feature flags, staged release cohorts and kill switches for payment providers, theme releases and expensive integrations. Staff permission, store-type capability, plan entitlement and temporary rollout flag remain distinct decisions. |
| P2-15 | Privacy and trust operations | Tenant/customer data export, retention/anonymization, consent preferences, audit export and documented subprocessors. Confirm applicable requirements for selected markets; do not claim regulatory certification from implementation alone. |
| P2-16 | Support and knowledge | Searchable help, guided troubleshooting, ticket assignment/escalation, macros and subscription support tiers. Consider explicit-consent, time-limited, audited support access before any impersonation capability. |

### SEO, accessibility and localization

Prioritize essential SEO as P1 if organic storefront discovery matters to launch: canonical URLs, store-specific sitemap, robots rules, structured Product/Offer/Breadcrumb data, social previews, product redirects and crawler-safe handling of unavailable/draft stores. Existing title/description fields and noindex flags are useful but incomplete.

Pilot Inertia SSR for public storefront/content pages to deliver crawlable initial HTML and usable social metadata. Keep private dashboards/previews uncached and appropriately noindexed. Audit `window`/`document` usage first, including the theme editor and composables. Decide whether to run an SSR service or use another intentional server-rendered strategy after the prototype. [Inertia's SSR documentation](https://inertiajs.com/docs/v2/advanced/server-side-rendering) describes the existing adapter's approach; it adds a runtime process and deployment obligations.

Audit all eight themes and key flows for WCAG 2.2 AA targets: labels, error associations, keyboard interaction, contrast, focus visibility, screen-reader status announcements, reduced motion and zoom/reflow. Retain existing native dialog and mobile navigation focus handling. Validate translated content, dates/numbers, logical CSS direction and store-locale document language; selecting `locale` alone does not translate the interface. Deliver complete translations for initial supported markets before advertising all six selectable locale options as fully localized.

## 10. P3: demand-led expansion

| Capability | Why deferred | Prerequisites |
| --- | --- | --- |
| Multiple stores per vendor / agencies | Conflicts with an intentional current ownership invariant and affects every permission, entitlement and URL workflow | Product decision, ownership/membership redesign, migration/rollback, consolidated billing and switching tests |
| Marketplace commissions and vendor payouts | Introduces platform funds-flow, reconciliation and onboarding obligations | Approved business model, provider capability/market review, merchant onboarding, ledger and dispute handling |
| Enterprise SSO and provisioning | High implementation/support cost for a product without confirmed enterprise demand | Granular roles, MFA/session foundations, tenant configuration and audited identity linking |
| B2B commerce | Price lists, quotes, company purchasing and payment terms expand pricing complexity | Stable pricing/payment boundaries, customer organizations and approval workflows |
| Restaurant operations | Current restaurant theme/menu does not provide table ordering, kitchen workflow, reservations or time slots | Operational product requirements, fulfillment states, device/printing integrations and menu availability |
| Mobile app / PWA / POS | New distribution and offline consistency burdens | Stable APIs, token lifecycle, stock conflict handling and measured merchant demand |
| QR management | Model/table alone do not supply a usable feature | Destination validation, generation/download UI, store scoping and optional privacy-aware analytics |
| AI merchant assistance | Can help draft descriptions or support replies, but does not resolve core SaaS gaps | Opt-in data boundaries, cost quotas, evaluation and human approval before publication/actions |
| Multi-region or tenant databases | Adds data residency, operational and transaction complexity | Proven scale/residency requirement, recovery tooling, routing design and budget |

## 11. Proposed data and contract changes

These are design candidates. Inspect current production schema and data volume before writing migrations; reuse existing models where they represent the same concept.

| Area | Extend existing records | New records/contracts to consider |
| --- | --- | --- |
| Billing | Plans/subscriptions/invoices with provider mapping, transition dates, renewal/grace/change metadata and retained terms | Invoice lines, payment attempts, credit notes, subscription transitions, usage counters/periods, inbound provider events |
| Commerce | Existing payments/refunds with external IDs and reconciliation status; explicit digital fulfillment and stock policies | Reservation allocations/expiry history if counters cannot express policy; business operation keys; refund attempt history |
| Delivery/operations | Existing outbox/notification deliveries with claim lease, retry scheduling, provider IDs and terminal states | Delivery attempts, integration connections, outbound webhook subscriptions/deliveries, operational health snapshots |
| Tenancy/security | Explicit demo marker, MFA/recovery metadata, stable audit actor IDs, access review metadata | Ownership transfer requests, closure/export requests, session/device records where existing session storage is insufficient |
| Domains | Existing domain status extended for activation, certificates, canonical host and last verified state | Domain provisioning attempt history; avoid storing infrastructure secrets in store settings |
| Catalog/media | Product galleries/options, durable asset processing states, configured disk/object keys | Media jobs/references, import runs/row results; inventory locations/transfers only in a later scoped project |
| Analytics | Stable event names, tenant/store/currency/timezone dimensions and definitions | Daily sales/subscription aggregates; immutable cost facts; privacy-conscious activation events |

Continue storing money as integer minor units and preserving currency/exponent context. Keep immutable order and subscription snapshots. Add unique constraints for business idempotency/provider IDs and targeted indexes verified by query plans. Introduce explicit API/public-page DTOs or resources so internal storage paths, credentials and unrelated configuration cannot drift into responses.

Use additive, backward-compatible migrations: add nullable fields/tables, deploy compatible code, backfill in bounded chunks, verify, then enforce constraints. Do not rewrite historical commerce migrations for existing installations. Avoid destructive rollback of captured money/history; prefer forward fixes and separate code rollback from data recovery.

## 12. Step-by-step implementation roadmap

### Phase 0 — Baseline and decisions, approximately 1 week

1. Capture a complete source revision and inventory deployment/configuration without publishing secrets.
2. Reproduce or close the earlier SQLite-only suite discrepancy; add the frontend runner and a MySQL-sensitive test lane to CI.
3. Agree launch market, offline-pilot versus online launch, payment funds flow/provider, single-store scope, expiry/grace rules, operational owners and initial service objectives.
4. Baseline activation, checkout conversion, page/query latency, lock waits, mail/outbox backlog and storage usage in staging.
5. Convert P0/P1 items into scoped tickets with an owner, acceptance tests, dependency and rollout plan; re-estimate phases.

**Exit gate:** repeatable green baseline, reproducible release, explicit launch contract and prioritized backlog. Depends on no new features.

### Phase 1 — Security, lifecycle integrity and recovery, approximately 2–3 weeks

1. Implement/read-test the role matrix, consistent read intent, sensitive-data payloads and revocation behavior.
2. Add Admin MFA/recovery and recent-authentication checks for sensitive actions.
3. Resolve COD reservation and digital fulfillment policies; add MySQL race/reconciliation tests.
4. Provision production-like staging, response-header/cookie/proxy settings, centralized errors and operational health alerts.
5. Establish backup retention, encryption/key recovery, restore and rollback exercises.

**Exit gate:** P0 access/stock/money cases pass; restore meets agreed RPO/RTO; security and operations owners sign off. A controlled offline pilot can be considered only after all applicable P0 gates, including reliable delivery.

### Phase 2 — Reliable background work and storage, approximately 2–3 weeks

1. Split scheduler responsibilities and introduce leased, idempotent workers with retries, terminal failures and replay.
2. Separate transactional/campaign capacity and apply tenant quotas.
3. Migrate media processing to jobs; add safe write failure handling and storage abstraction.
4. Configure shared locks/sessions and object storage/CDN where needed; copy/checksum existing media before switching reads.
5. Add queue/backlog dashboards, provider delivery IDs and worker/scheduler alerts; test crash/retry scenarios.

**Exit gate:** worker restarts and campaign bursts do not lose orders or starve recovery emails; media and private downloads work across app instances. Depends on Phase 1 identity/storage rules.

### Phase 3 — Billing and online payments, approximately 3–5 weeks

1. Implement billing transition/entitlement contracts and correct single-store plan messaging.
2. Add provider sandbox mapping, payment attempt/inbound event persistence and reconciliation.
3. Complete subscription checkout, recurring renewals, reminders/dunning, cancellation and resume/plan change policy.
4. Add vendor merchant onboarding/account mapping and storefront payment/refund integration if included in launch scope.
5. Ship billing overview, usage warnings, invoice details, change previews and Admin review/reconciliation tools.
6. Test duplicate/out-of-order events, delayed settlement after expiry, provider downtime and account separation; enable for internal/pilot tenants before general release.

**Exit gate:** paid access and stock follow confirmed events, provider replay is safe, offline paths still work, reconciliation is monitored and no plan overpromises store ownership. Depends on Phases 1–2; provider onboarding can start in Phase 0.

### Phase 4 — Merchant activation and customer conversion, approximately 2–3 weeks

1. Add persisted onboarding checklist/readiness review and explicit sandbox behavior.
2. Improve checkout with address reuse, digital/mixed basket handling, quote expiry and payment recovery.
3. Replace technical monetary/rate inputs and improve validation, mobile flows and readable state/action messages.
4. Add invitation management, support delivery status and priority operational notifications.
5. Validate ownership transfer/closure/export workflows and customer privacy actions.
6. Run observed usability sessions and keyboard/screen-reader checks; measure setup completion and checkout abandonment.

**Exit gate:** vendors can publish/test a store independently; representative customers finish mobile checkout; financial and tenant failure paths remain covered. Parts can proceed alongside Phase 3 once contracts are fixed.

### Phase 5 — Performance, discoverability and production launch, approximately 2–3 weeks

1. Optimize high-cost queries, unbounded lists/shared props and add measured indexes.
2. Add generation-aware theme caching, CDN delivery and public-page SSR/SEO prototype followed by tested rollout.
3. Implement custom-domain provisioning only if included in the release commitment; otherwise retain explicit proof-only status.
4. Add browser journey automation after tooling approval, accessibility regression checks and load/soak scenarios.
5. Rehearse migration, restore, rollback, worker restart, provider outage and incident communication.
6. Release to a small merchant cohort, monitor agreed thresholds, then expand using kill switches and a support plan.

**Exit gate:** complete applicable launch checklist below; measured capacity and operational ownership. Core-release planning envelope is approximately 12–18 weeks if these phases were sequential; overlap is possible but should not remove verification or provider dependencies. This excludes most P2/P3 expansion.

### Phase 6 — Growth releases, approximately 6–12+ weeks after the core release

1. Select a small set of P2 features using activation, conversion, support burden and merchant demand.
2. Ship catalog/import and inventory productivity improvements with measurable time savings.
3. Add marketing/provider events, retention automation and documented integrations.
4. Expand analytics and localization using stable operational data and validated markets.
5. Reassess multi-store, enterprise, marketplace and vertical work as separate initiatives with their own business case.

**Exit gate per release:** a measurable merchant/customer outcome improves without weakening tenant, money, stock or recovery guarantees.

## 13. Testing and production acceptance

| Boundary | Required verification |
| --- | --- |
| Tenant/identity | Two-store role matrix for routes, background work, API tokens, files, previews and cache keys; membership/token/session revocation; Admin/customer/vendor guard separation |
| Billing | Trial reuse, manual and automatic renewal, cancellation/grace, proration/credits, plan snapshots, upgrade races, duplicate subscriptions and entitlement boundary cases |
| Payments | Valid/invalid signatures; duplicate/reordered events; amount/currency/account mismatch; delayed capture, failure and refund reconciliation; webhook persistence before acknowledgement |
| Inventory/orders | MySQL concurrent last-unit checkout, stock adjustment/expiry/settlement races, COD expiry policy, partial receiving/shipments/returns and duplicate business operation retries |
| Customer/browser | Vendor signup/activation, guest and account checkout, saved address, stale quote recovery, digital download, receipt, return, billing recovery and theme publish/rollback |
| Delivery/media | Worker crashes, deduplication, backoff, poison messages, campaign isolation, opt-out before send, storage failure/quarantine, private asset authorization and safe cleanup |
| Operations | Fresh migration and existing-data upgrade, source artifact reproducibility, backup restore including keys/media, rollback, worker replacement, domain/certificate failure and monitoring alerts |

Keep Pest feature tests at request and service business boundaries. Use unit tests for isolated pricing/money/state decisions where they add value. Add real-browser and accessibility tools only after dependency approval. Wire the existing frontend presentation tests into CI immediately; new tooling must not replace behavioral coverage. Run affected tests per change, then `php artisan test --compact` before release. Run the project-required Pint formatter after PHP implementation changes.

### Initial measurable targets

These are proposed acceptance targets to calibrate against Phase 0 load profiles, hosting and business requirements; they are not current measured guarantees.

| Measure | Proposed target |
| --- | --- |
| Availability | 99.9% monthly for storefront/order placement after production launch, with an explicit error budget |
| Server response | p95 catalog/API < 500 ms; quote/order creation < 1 second excluding external provider interaction, at the agreed representative workload |
| Web experience | LCP <= 2.5 seconds, INP <= 200 ms, CLS <= 0.1 at the 75th percentile on public mobile pages; thresholds follow [Google's Web Vitals guidance](https://web.dev/articles/vitals) |
| Transactional delivery | p95 queued recovery/order mail handed to provider within 60 seconds under agreed normal/burst load; measure provider delivery separately |
| Recovery | RPO <= 1 hour, RTO <= 4 hours, demonstrated by restore rather than backup-job status alone |
| Correctness | No overselling, duplicate captured business payments or cross-tenant access in defined race/replay/security scenarios |
| Growth | Instrument time-to-first-product, time-to-publish, trial conversion, checkout completion and merchant retention; set improvement targets after a credible baseline |

Capacity must be expressed as an agreed mix of active stores, products per store, concurrent checkouts, order rate, campaign audience and media throughput. Do not claim support for a tenant count from unit tests or asset sizes. Load tests should include a busy single store and a campaign-heavy tenant, plus spike, soak and worker-failure scenarios.

### General-availability checklist

- [ ] Reviewed complete source revision, repeatable PHP/frontend checks and database-sensitive verification are green.
- [ ] Tenant isolation, role matrix, privileged MFA/recovery and revocation are exercised.
- [ ] Reservation, COD, digital fulfillment, money/refund and reconciliation rules are explicit and tested.
- [ ] Subscription terms, advertised limits, renewal/expiry/grace and invoice behavior match the product offer.
- [ ] Every advertised online provider has passed sandbox/live-readiness scenarios and has an incident/reconciliation owner.
- [ ] Workers, scheduler, critical email, failed messages and provider events are monitored with alert recipients.
- [ ] HTTPS/cookies/proxies, mail authentication/delivery, DNS/TLS and enabled custom domains are verified.
- [ ] Database/media/encryption-key recovery and rollback are rehearsed.
- [ ] Mobile checkout, merchant activation and core accessibility checks pass.
- [ ] Load/soak results establish the initial capacity envelope and public performance targets.
- [ ] Privacy/retention policies, support ownership and incident handling are ready for the chosen markets.
- [ ] Pilot cohort succeeds before expanding general availability.

## 14. Decisions and ownership

| Decision | Recommended starting position | Owner / latest decision point |
| --- | --- | --- |
| Launch product | One store per vendor; controlled offline pilot allowed; online/recurring claims only after implementation | Product, Phase 0 |
| Payment model | Separate platform subscription collection from vendor order settlement; start with one provider | Product/finance/engineering, Phase 0 |
| Expiry/overage | Document read/recovery access, grace and usage reset semantics before implementing collection | Product/engineering, before Phase 3 |
| Hosting | Production-like staging, supervised workers, managed backups, shared storage/locks when multi-node | Operations, Phases 0–2 |
| Domains | Support subdomains first; add custom-domain activation when provisioning/renewal can be owned | Product/operations, before release promise |
| International scope | Start with complete language/currency/tax support for selected markets | Product/finance, Phase 0 |
| Additional packages | Evaluate compatibility, maintenance and migration impact; request project-required approval before adding dependencies | Engineering, each implementation ticket |
| Growth priorities | Choose using real activation, conversion and support evidence | Product, after pilot |

Engineering owns domain invariants and migrations; QA owns the regression and journey matrix; operations owns deploy/backup/alert drills; product owns lifecycle/plan promises and acceptance outcomes. Financial and market-specific obligations require the responsible business review. Phase gates should name an accountable person before work starts.

## 15. First implementation backlog

1. Reproduce or close the earlier SQLite-only `DefaultUsersSeederTest` full-suite discrepancy; preserve the cross-store denial contract.
2. Add existing frontend checks and MySQL-sensitive coverage to CI; capture the complete release source.
3. Specify and test COD stale reservations, digital fulfillment and order/stock reconciliation.
4. Correct finance/read-only workflow permissions and audit high-impact endpoints.
5. Add Admin MFA/recovery and production operational/restore gates.
6. Split notification delivery from scheduled expiry and campaign work with retry/replay visibility.
7. Correct single-store plan promises and define subscription lifecycle/entitlements.
8. Implement one provider's subscription collection and webhook reconciliation, followed by vendor checkout according to the selected funds flow.
9. Add vendor activation checklist, saved-address checkout and business-friendly money/rate inputs.
10. Optimize measured queries/payloads, complete public SEO/accessibility and run the pilot launch gates.
