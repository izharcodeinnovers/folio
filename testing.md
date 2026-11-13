# Phase-wise manual testing plan — Folio Commerce

This plan covers the application currently represented by `routes/web.php`, `routes/api.php`, the Vue pages, and `tests/Feature`. Execution results are recorded below. Checked items have supporting evidence; unchecked items are failed, blocked, or not run. Automated results do not certify manual browser cases.

## Recorded verification — 2026-11-05

Build: `2b529957292f78ef422427d4c8d208754881f723` plus the current uncommitted working tree. Tester: Codex. Runtime: PHP 8.3.30, Laravel 13.38.0, Inertia Laravel 2.0.28, Pest 4.7.8, Node 24.9.0. Automated database: isolated `saas_codex_test` (MySQL); application database was not used for the automated suite.

### Verified checks

These checkboxes describe the executed scope only. They do not mark the manual cases below as passed.

- [x] **HTTP-01:** Central homepage returned HTTP 200 through loopback with the `saas.test` host. Command: `curl -sS -I --max-time 10 --resolve saas.test:80:127.0.0.1 http://saas.test`. This verifies an HTTP response, not rendered UI behavior.
- [x] **JS-01:** `tests/DisplayPreferences.test.mjs` passed under Node 24.9.0.
- [x] **JS-02:** `tests/FrontendPresentation.test.mjs` passed under Node 24.9.0.
- [x] **JS-03:** `tests/PricingPlans.test.mjs` passed under Node 24.9.0.
- [ ] **PHP-01 — Fail:** Full existing PHP suite: **214 passed, 12 failed, 3,365 assertions**, 98.66 seconds. Command: `DB_CONNECTION=mysql DB_DATABASE=saas_codex_test PAO_DISABLE=1 php artisan test --compact`. No passing manual case is inferred from this result.
- [ ] **MANUAL-01 — Blocked:** Browser inventory returned no apps or browsers; opening the in-app browser returned “Browser is not available: iab”. Login, rendered pages, responsive layout, keyboard access, uploads, and complete UI journeys could not be exercised.
- [ ] **ENV-01 — Blocked:** Ordinary hostname resolution for `saas.test` failed/timed out. Loopback host override worked for the central HTTP probe only; browser access and two-store hostname readiness remain unverified.

JavaScript command: `/home/izahar/.nvm/versions/node/v24.9.0/bin/node --test tests/*.test.mjs` — **3 file entries passed, 0 failed**. Logs for this session: `/tmp/saas-testing-js.log` and `/tmp/saas-testing-run-plain.log` (temporary files, not durable release artifacts).

### Automated failures to investigate

| Reference | Test location | Observed result | Related manual area |
| --- | --- | --- | --- |
| DEF-01 | `tests/Feature/CommerceOperationsTest.php:89` | Foreign-store product API request expected 404, received 403. This is a response-contract mismatch; the output does not establish data disclosure. | API scope / tenant isolation |
| DEF-02 | `tests/Feature/DefaultUsersSeederTest.php:102` | Seeded vendor team page expected 200, received 403. | Vendor team access |
| DEF-03 | `tests/Feature/DefaultUsersSeederTest.php:119` | Foreign-store customer account expected 403, received 404. This is a response-contract mismatch; both deny access. | Customer isolation |
| DEF-04 | `tests/Feature/ThemeSeederTest.php:57` | Eight preset datasets expected theme editor 200, received 403. | TH-02 / editable theme presets |
| DEF-05 | `tests/Feature/ThemeSeederTest.php:116` | Unsupported-layout test could not reach the editor: expected 200, received 403. Layout validation was not reached. | TH-02 / theme validation |

Initial default SQLite execution was blocked by missing `pdo_sqlite` (225 database errors, one unit test passed). A sandboxed MySQL attempt was blocked by connection restrictions; the authorized MySQL retry produced the results above. These environment errors are separate from the 12 assertion failures. Historical browser logs were not used as evidence for this run.

### Manual execution decision

All 117 original manual cases remain unchecked and **Blocked** in this initial run. Phase 1 cannot complete without a browser and required host/fixture verification; the Admin smoke checkpoint and dependent Vendor/Customer phases cannot be completed. No phase or release approval is granted. Restore browser access and host resolution, investigate the automated failures, then execute each manual case and check it only after all its steps and expected results pass.

### Vendor logout fix — follow-up verification, 2026-11-05

- [x] **LOGOUT-AUTO — Pass:** `VendorLogoutTest.php`, `StoreArchitectureTest.php`, and `Auth/AuthenticationTest.php`: **51 passed, 406 assertions** on isolated MySQL `saas_codex_test`. The eight new logout cases cover store-to-central logout, fresh dashboard login, remembered-cookie removal, preserved Admin/customer guards, invalid/expired/reused links, mismatched identities, an absent central session, and unauthenticated logout requests.
- [x] **LOGOUT-STYLE — Pass:** `vendor/bin/pint --dirty --format agent`.

Command: `DB_CONNECTION=mysql DB_DATABASE=saas_codex_test PAO_DISABLE=1 php artisan test --compact tests/Feature/VendorLogoutTest.php tests/Feature/StoreArchitectureTest.php tests/Feature/Auth/AuthenticationTest.php`.

These are HTTP feature tests, with separate host identities simulated in the test client; real-browser cookie isolation and navigation remain pending. This targeted run does not supersede the earlier full-suite failures or grant release approval.

### Automatic onboarding — follow-up verification, 2026-11-05

- [x] **ONBOARD-AUTO — Pass:** 148 affected PHP tests, 1,968 assertions, using isolated MySQL `saas_codex_test`. Coverage includes explicit non-default theme selection, default fallback, a guest-visible published storefront, Basic entitlements without an invoice, calendar-month boundaries, expired-plan restrictions, paid renewal, repeat-offer refusal, invalid themes, missing configuration, and transaction rollback.
- [x] **ONBOARD-JS — Pass:** All three existing JavaScript test files passed; translation-key checks also passed after adding onboarding translations.
- [x] **ONBOARD-BUILD — Pass:** Production frontend build using Node 24.9.0.
- [x] **ONBOARD-STYLE — Pass:** `vendor/bin/pint --dirty --format agent`.
- [ ] **ONBOARD-BROWSER — Blocked:** No browser/app surfaces are connected. AU-13, AU-14, and AU-15 remain unchecked until browser execution.

PHP command: `DB_CONNECTION=mysql DB_DATABASE=saas_codex_test PAO_DISABLE=1 php artisan test --compact tests/Feature/VendorOnboardingTest.php tests/Feature/Auth/RegistrationTest.php tests/Feature/StoreArchitectureTest.php tests/Feature/CommercePlatformTest.php tests/Feature/EmailVerificationSettingTest.php tests/Feature/ThemeManagementTest.php tests/Feature/StoreThemeIsolationTest.php tests/Feature/StorefrontSubdomainTest.php tests/Feature/PublicThemeTest.php tests/Feature/SubscriptionTierTest.php`.

Session logs: `/tmp/saas-onboarding-final-tests.log` and `/tmp/saas-onboarding-build.log`. This affected-test run does not supersede the earlier full-suite failure record. Registration now requires an active Basic monthly offer and an available compatible theme; it does not seed missing production configuration automatically.

## Phase checklist

Run the phases in order. Check a phase only after its completion checkpoint is satisfied; record exceptions and the reviewer decision in the run record. All phases and cases start unchecked.

- [ ] **Phase 1 — Environment and test data:** Prepare hosts, accounts, fixtures, mail, workers, and assets.
- [ ] **Phase 2 — Admin testing:** Verify platform access, settings, store types, plans, billing approvals, orders, and theme registry.
- [ ] **Phase 3 — Vendor testing:** Verify onboarding, catalog, inventory, themes, operations, team permissions, billing, and tenant isolation.
- [ ] **Phase 4 — Customer testing:** Verify public pages, accounts, cart, checkout, payments, order access, returns, and downloads.
- [ ] **Phase 5 — Regression and sign-off:** Retest defects, repeat the complete purchase journey, record results, and restore the environment.

## Phase 1 — Environment and test data

- [ ] Follow [README.md](README.md) for installation, migrations, sample data, asset builds, and starting the application. Use a disposable local or staging environment with test data.
- [ ] Record the commit/build, date, tester, browser/version, operating system, central host, and store hosts before starting.
- [ ] Confirm the central host and at least two store subdomains resolve to the application. Keep central, vendor, and customer sessions in separate browser profiles when testing permissions.
- [ ] Start the queue worker and scheduler for email, campaigns, reservation expiry, and subscription checks. Use the development mail log or a test mailbox and sandbox/offline payments.
- [ ] Confirm the demo storefront is published. New registrations now publish the selected theme and storefront automatically; use an explicitly created draft store for prelaunch checks.
- [ ] Use the locally seeded `admin@example.com`, `vendor@example.com`, and `customer@example.com` accounts if available. Obtain their configured passwords from the environment owner or the README's local setup instructions; rerunning seeders does not reset existing passwords.
- [ ] Prepare a second vendor with a separate store and customer account. Enable the modules required for each case through the store type and subscription. Mark a case **Blocked** when its prerequisites are unavailable.

### Test data

| Fixture | Required state |
| --- | --- |
| Store A | Published store, active organization, vendor owner, active plan, shipping and tax rules, offline payment option. |
| Store B | Separate owner and customer; distinct products, orders, theme images, and branding for isolation checks. |
| Draft store | Active organization with an unpublished store for prelaunch checks. |
| Staff | Invited warehouse staff with limited permissions; another invitation awaiting acceptance. |
| Customers | Store A account, Store B account, and a guest browser; include an unverified account. |
| Products | Published physical product with two variants, draft product, zero-stock product, and digital product with a test file and download limit. |
| Inventory | Record initial stock; include a product with exactly one available unit for competing checkouts. |
| Promotions | Valid coupon, expired coupon, and coupon whose eligibility conditions are not met. |
| Uploads | Small valid image, non-image file, oversized file, valid receipt, and CSV files with valid and invalid rows. Follow limits shown in each form. |
| Orders | Create separate unpaid, paid, partially fulfilled, delivered, cancelled, and return-eligible orders through supported workflows. |

Use distinctive names such as `QA-<date>-<case ID>` to locate and clean up records. Record configured tax, shipping, discount, expiry, and subscription values rather than assuming defaults.

### Execution conventions

- **P0:** Release-critical access control, checkout, payment, stock, or publication behavior. **P1:** Core workflows and validation. **P2:** Presentation and secondary regression checks.
- Replace `Not run` with `Pass`, `Fail`, `Blocked`, or `N/A`. Explain every Blocked/N/A result in the run record.
- Each checkbox is one test case. Check it only when the case passes; keep failed, blocked, N/A, and unexecuted cases unchecked and record their status. Run the steps in order, then verify the expected result after refreshing the page. Preserve record IDs and evidence for failures.
- Paths below are relative: use the central host for Admin/public onboarding and the appropriate store host for vendor/customer/storefront paths. API paths use the central host.
- For request-tampering cases, use browser developer tools or an API client against test records. Capture a legitimate request, change only the stated field, and retain its authentication/CSRF context. Check both the response and whether any data changed.

### Required test order and checkpoints

1. Complete **Admin testing** first.
2. Complete **Vendor testing** second.
3. Complete **Customer testing** third, including guest checkout.

Prepare the fixture accounts, orders, invoices, and subscriptions before the Admin stage so its checks do not depend on later stages. Cross-role actions within a case are supporting verification of that stage's behavior. Use separate browser profiles for those actions.

Run each stage's smoke check first. Stop dependent checks when a prerequisite fails. Before proceeding to the next stage, record all outcomes, resolve P0 failures, and document any accepted limitations. Restore settings changed by negative tests before handing off to the next role.

Shared authentication and browser checks have role suffixes (`-AD`, `-VE`, `-CU`) so each role has its own result. For shared checks, exercise only that stage's applicable screens and actions; record non-applicable portions. Retain the original case IDs for traceability.

- [ ] Setup checkpoint: required accounts, fixtures, hosts, assets, worker, and scheduler are ready.
- [ ] First checkpoint: Admin testing completed and approved for Vendor testing.
- [ ] Second checkpoint: Vendor testing completed and approved for Customer testing.
- [ ] Third checkpoint: Customer testing completed and final results reviewed.

## Phase 2 — Admin testing

Use the central Admin host. Existing fixture orders and invoices support billing, shipment, and report checks.

### Admin smoke check

- [ ] **SM-02 (P0)** — Sign in through central `/admin/login`; open dashboard, stores, and orders; sign out.
  - Expected: Admin screens load; protected screens require authentication after logout.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Admin authentication and access

- [ ] **AU-04-AD (P1)** — Try wrong credentials on each login screen; then sign in correctly and log out. Repeat failed attempts to reach throttling.
  - Expected: Incorrect credentials never authenticate; throttling appears; logout prevents further protected access.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-05-AD (P0)** — As guest, customer, vendor, and limited staff, directly open Admin and unauthorized vendor pages; replay a corresponding write request.
  - Expected: Access is denied or redirected appropriately; no protected data or mutation is exposed.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Platform administration and billing

- [ ] **AD-01 (P1)** — Create/edit an active store type; filter its list; archive it; inspect an existing store using that type.
  - Expected: Fields persist; archived type disappears from new registration while existing classification remains intact.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-02 (P0)** — Disable a module on Store A's type; retry its page, write request, and API access using an existing token.
  - Expected: Disabled capabilities are enforced immediately beyond navigation visibility, including existing API credentials where applicable.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-03 (P0)** — Suspend a store/organization; inspect its storefront as guest; sign in as vendor and open billing/support; attempt vendor restoration.
  - Expected: Customer access closes; authorized recovery access remains; vendor cannot override Admin suspension.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-04 (P1)** — Edit store details as Admin; attempt to change owner/subdomain through routine settings; request vendor recovery.
  - Expected: Allowed details persist, protected identity fields stay unchanged, and recovery goes to the intended private destination.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-05 (P1)** — Disable vendor registration in global settings; open registration and submit a previously captured request; restore the setting.
  - Expected: Both entry and submission respect the setting; registration resumes when enabled.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-11 (P1)** — In Admin settings, configure USD as `1` and valid rates for EUR and one zero-decimal currency; save, refresh, then blank a rate and save again.
  - Expected: Rates persist, USD remains fixed as the base, enabled currencies appear in selectors, and clearing a rate disables that display currency. Checkout/payment records retain their original currency and amount.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-12 (P1)** — As a non-Admin, try to open and submit platform exchange-rate settings; submit zero, negative, malformed, unsupported, and non-USD-base rates as Admin.
  - Expected: Non-Admins cannot change rates; invalid values are rejected without changing the saved configuration; the successful Admin change is audited.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-06 (P0)** — Add a test platform gateway, edit metadata without entering a new secret, and inspect page/network responses. Attempt platform credential actions on a store-owned gateway.
  - Expected: Credentials are not returned in plaintext; metadata edits preserve the existing secret; store-owned credentials remain protected.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-07 (P1)** — Create/edit a plan through Admin management; select it as vendor; submit offline billing proof; approve one invoice and reject another.
  - Expected: Only authorized approval activates paid entitlement; rejected/pending invoices do not grant paid access.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-09 (P0)** — Attempt to disable/remove the final active Admin through available management actions.
  - Expected: The application preserves an active Admin with recovery access.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-10 (P1)** — Filter platform orders/shipments by available controls, open details, update tracking, and mark an eligible shipment delivered twice.
  - Expected: Correct records and details appear without private order-access tokens; invalid tracking/state changes fail; delivery is recorded once.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AD-11 (P1)** — Inspect platform reports with known paid and unpaid test orders; export results.
  - Expected: Totals reflect the selected filters and real paid sales; export agrees with displayed data.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-09 (P1)** — As Admin, toggle email verification; test new registration and existing unverified vendor sessions with it on and off. Repeat invited staff/customer registration.
  - Expected: Policy takes effect without falsely marking emails verified; registration verification mail is queued only when enabled; tenant permissions remain enforced.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Theme registry and notification controls

- [ ] **TH-11 (P1)** — As Admin, create a reviewed theme release and select a store-type default; create a new store; inspect an existing customized store.
  - Expected: New store receives the selected default; existing store snapshots and merchant edits remain unchanged.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CX-07 (P1)** — Pause notification delivery in Admin settings, trigger a message, then resume processing.
  - Expected: Pause retains queued messages without sending; resumption processes them without duplicate delivery.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Admin browser, accessibility, and resilience

- [ ] **UX-01-AD (P1)** — Repeat smoke tests in current Chrome and Firefox; test storefront/checkout in Safari when supported by the release target.
  - Expected: Core actions and session behavior work consistently. Record browser-specific failures.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-02-AD (P1)** — At approximately 375px, 768px, and 1440px widths, inspect navigation, tables, forms, dialogs, theme editor, and checkout.
  - Expected: Controls remain usable; content does not overlap or disappear; wide tables have a usable scroll treatment.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-03-AD (P1)** — Complete login and checkout with keyboard only; inspect focus after dialogs and validation; test 200% zoom and screen-reader field names.
  - Expected: Focus is visible and logical; controls have accessible names; errors are associated with fields; critical content remains usable.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-04-AD (P1)** — Test empty lists, no search results, missing images, long product names, validation errors, and browser back/refresh after saving.
  - Expected: Useful states appear without crashes, accidental duplicate writes, or lost saved changes.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-05-AD (P1)** — Interrupt network during a draft save and checkout; reconnect and retry; let a session expire before submitting a form.
  - Expected: Failure is visible and recoverable; retry does not duplicate orders; expired authentication does not permit a write.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-06-AD (P0)** — Save harmless HTML/script-like test text in product descriptions, reviews, support, and theme fields; inspect public and private renderings.
  - Expected: Text is escaped or sanitized according to the field; scripts do not execute.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-07-AD (P1)** — Visit an unknown/reserved/nested host; test legacy central `/s/{slug}/...` links with filters and old `/platform/...` paths.
  - Expected: Invalid hosts and obsolete platform routes are unavailable; supported legacy storefront links redirect to the correct store preserving filters.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-08-AD (P1)** — During the run, inspect browser console/network and recent application logs around failures.
  - Expected: No unexplained JavaScript exceptions, server errors, missing assets, or leaked credentials/private tokens.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Subscription tiers — Admin checkpoint

- [ ] **SUB-AD-01 (P1)** — Open Plans & pricing and verify Basic $19/$190, Standard $49/$490, and Premium $99/$990 for monthly/yearly billing. Confirm older offers are archived for new purchases.
  - Expected: Three paired tiers, USD prices, a 14-day trial, one store each, and shared features/limits across both intervals. Existing invoices and subscription terms remain intact.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **SUB-AD-02 (P0)** — Edit both prices, limits, and feature selections for a tier; save, refresh, and try invalid amounts and limits. Attempt the same request as a vendor.
  - Expected: Both offers update together; invalid or unauthorized writes change neither offer; existing subscriptions retain purchased terms. Restore the approved tier configuration before Vendor testing.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Admin completion checkpoint

- [ ] All admin cases have recorded outcomes and evidence for failures.
- [ ] All applicable P0 cases pass; remaining failures, blocked cases, and N/A decisions are documented.
- [ ] Settings and fixtures required for Vendor testing are restored and ready.
- [ ] Reviewer / tester: __________; date: __________; decision: __________.

## Phase 3 — Vendor testing

Use the store vendor host, with central onboarding/login where specified. Use prepared orders for fulfillment and refund tests. Customer-profile actions here verify the vendor workflow; full customer testing follows in stage three.

### Vendor smoke checks

- [ ] **SM-03 (P0)** — Sign in through central `/vendor/login`; open the store dashboard, products, and settings.
  - Expected: Sign-in transfers to the owned store host and displays only authorized store data.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **SM-06 (P0)** — Edit theme text, save a draft, inspect the guest storefront, then publish and refresh.
  - Expected: Draft remains private; publication makes the change visible.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Vendor authentication and onboarding

- [ ] **AU-01 (P1)** — Register a vendor with an active store type, unique email, and valid subdomain; finish verification when required.
  - Expected: One vendor organization and one owned store are provisioned; the correct store dashboard is available.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-13 (P0)** — Choose a theme from the public catalog, continue to registration, select a compatible business type, and register with a six-character password. Repeat from direct registration with a non-default compatible theme. Visit the storefront in a guest browser and check Billing.
  - Expected: The chosen theme is active and publicly published; the store is live; Basic is effective for one free calendar month with its configured limits and renewal price; no payable invoice or automatic charge is created. Account verification still applies to dashboard access. No sample products are added.
  - Status: Blocked; evidence: browser inventory is empty; automated coverage in VendorOnboardingTest.php.

- [ ] **AU-14 (P0)** — Change business type after selecting a theme; inspect compatible choices. Submit unavailable/incompatible theme IDs and retry when the Basic monthly offer is unavailable.
  - Expected: Compatible choices are preserved; incompatible choices reset to the new type's valid default. Invalid requests show errors and leave no partial account, store, theme publication, or subscription.
  - Status: Blocked; evidence: browser inventory is empty; automated coverage in VendorOnboardingTest.php.

- [ ] **AU-15 (P0)** — In an isolated time-controlled environment, register at month end, advance to the free period's end, and attempt checkout and a second trial. Choose paid Basic renewal and approve its invoice as Admin.
  - Expected: Expiry lands on the last valid day of the following month at the registration time. Expired access and repeat trials are refused; billing remains accessible. Only approved payment restores paid access.
  - Status: Blocked; evidence: browser inventory is empty; automated coverage in VendorOnboardingTest.php.

- [ ] **AU-02 (P1)** — Submit missing fields, mismatched passwords, duplicate email/subdomain, reserved subdomain, invalid punctuation, and an inactive store type. Retry with valid values.
  - Expected: Invalid submissions show useful errors without creating partial accounts/stores; valid retry succeeds.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-03 (P0)** — As an existing owner, attempt to create another store, including with a plan that permits multiple stores. Tamper with registration role/owner fields.
  - Expected: Second ownership and privilege escalation are refused; existing ownership remains unchanged.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-07 (P0)** — Sign in centrally as vendor; capture the handoff link. Retry it after use, after its 60-second lifetime, and on another store host.
  - Expected: Only a valid, unused, host-scoped handoff establishes the intended session.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-12 (P0)** — Sign in centrally as a vendor, open the store dashboard, and log out. Visit central `/vendor/register`, then attempt central and store dashboards. Sign in again and confirm the correct dashboard opens. Repeat with Remember me enabled and an Admin/customer session present.
  - Expected: Store logout finishes on central vendor login; registration has no authenticated vendor or existing-store panel; both dashboards require login; remembered vendor login does not restore access; Admin/customer sessions remain active.
  - Status: Blocked; evidence: MANUAL-01; browser execution pending. Automated coverage: LOGOUT-AUTO.

- [ ] **AU-10 (P1)** — Edit profile and password; submit an incorrect current password. On a disposable eligible account, test account deletion with wrong then correct password.
  - Expected: Changes persist only with valid input; incorrect password cannot change credentials or delete the account.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-11 (P0)** — Keep Admin and vendor sessions open simultaneously; perform a vendor mutation and inspect activity.
  - Expected: Sessions remain correctly scoped and the audit entry identifies the acting vendor.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Vendor login, authorization, and recovery

- [ ] **AU-04-VE (P1)** — Try wrong credentials on each login screen; then sign in correctly and log out. Repeat failed attempts to reach throttling.
  - Expected: Incorrect credentials never authenticate; throttling appears; logout prevents further protected access.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-05-VE (P0)** — As guest, customer, vendor, and limited staff, directly open Admin and unauthorized vendor pages; replay a corresponding write request.
  - Expected: Access is denied or redirected appropriately; no protected data or mutation is exposed.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-06-VE (P0)** — With Store A credentials, substitute Store B IDs in product, order, customer/address, theme, asset, and support requests.
  - Expected: Foreign resources remain inaccessible and unchanged; Store A does not receive Store B content.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-08-VE (P1)** — Request vendor/customer password recovery for known and unknown emails; use the delivered link, then reuse it or change its store host.
  - Expected: Responses do not reveal account existence; only the valid intended link resets the password; reuse/cross-store use fails.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Catalog, inventory, staff, and settings

- [ ] **VE-01 (P1)** — Create a draft product with image, category, two variants, distinct SKUs, prices, and opening stock; edit and publish it.
  - Expected: Values persist; stock movements are traceable; storefront shows the published product and selected variant correctly.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-02 (P1)** — Submit missing required product fields, invalid prices/stock, duplicate identifiers, invalid image type, and oversized upload.
  - Expected: Validation prevents invalid or partial changes and identifies the affected fields.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-03 (P1)** — Search/filter/paginate products; archive/delete an eligible disposable product; inspect its storefront route.
  - Expected: Results match filters; removed/unpublished items cannot be newly purchased.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-04 (P1)** — Create parent/child categories; attempt a cyclic parent relationship and deleting a parent with children; delete a disposable leaf.
  - Expected: Valid hierarchy persists; cycles and unsafe parent deletion fail; eligible leaf deletion succeeds.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-05 (P0)** — Record stock, adjust it with a reason, then inspect inventory/activity; attempt an invalid adjustment.
  - Expected: Stock and movement history agree; invalid input leaves inventory unchanged.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-06 (P1)** — Create a supplier and purchase order for 10 units; receive 4, attempt 7 more, then receive the remaining 6.
  - Expected: Partial receipt adds 4; over-receipt is refused without stock changes; final receipt adds 6 and completes the order.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-07 (P1)** — Export catalog; use its supported format for import. Dry-run a valid CSV, import it, then import a file containing an invalid row.
  - Expected: Dry-run creates nothing; valid import creates draft products with correct stock; invalid import reports errors without partial records.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-08 (P0)** — Invite limited staff, accept through invitation signup, inspect accessible modules, then remove membership. Test pending invitations at the plan's staff limit.
  - Expected: Signup creates no owned store; permissions and capacity are enforced; removed staff lose access.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-09 (P1)** — Edit allowed store branding/settings; add a test domain and invoke verification; retry without satisfying the verification requirement.
  - Expected: Settings persist; subdomain remains immutable; domain state reflects actual verification evidence. Record external DNS checks as Blocked if unavailable.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-11 (P1)** — On the vendor workspace, switch language between English, Arabic, and Hebrew and currency between USD and each enabled rate; reload and revisit another workspace page.
  - Expected: Preferences persist to the vendor account, translated labels update, Arabic/Hebrew set RTL direction, and displayed estimates use the selected rate while stored prices remain unchanged. Disabled rates cannot be selected.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **VE-10 (P1)** — Open customers, change an available customer status, and test the affected customer login; inspect reports and activity after known transactions.
  - Expected: Status policy is enforced and the UI reflects it; reports/activity show the correct store and actor.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Vendor subscription changes

- [ ] **AD-08 (P1)** — Cancel a pending subscription and select another plan; exercise available plan-change options; inspect invoice and entitlement state after refresh.
  - Expected: Cancellation frees the pending selection; plan changes follow the displayed effective timing and do not grant unapproved benefits.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Theme discovery, editing, and publication

- [ ] **TH-01 (P1)** — Browse public theme catalog/details; filter using available controls; open desktop/mobile previews.
  - Expected: Correct theme previews and images render; preview navigation stays coherent; private merchant data is absent.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-02 (P0)** — Install a compatible theme; change colors, typography, banner, section order, and layout; save and reload the editor.
  - Expected: Saved draft persists independently of the current live storefront. Unsupported layouts are refused.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-03 (P0)** — Preview unsaved changes; open the preview in a guest/other-owner browser; inspect the normal storefront.
  - Expected: Authorized preview shows intended changes; unauthorized preview is denied; live content remains unchanged.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-04 (P0)** — Upload draft media; attempt public access before publication; publish a section referencing it and retry.
  - Expected: Draft media stays private until referenced by a published release; published media renders correctly.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-05 (P0)** — Publish a draft, repeat publication, publish another version, then roll back to the earlier release.
  - Expected: Live content follows the selected release; repeated publication does not duplicate effects; rollback preserves history.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-06 (P1)** — Open the same draft in two tabs; save a change in the first, then save stale content in the second.
  - Expected: Stale save is rejected with a recoverable message; the newer saved draft is not silently overwritten.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-07 (P1)** — Add a custom page and three-level header/footer links; publish; follow each link on desktop and mobile.
  - Expected: Page and menus appear after publication; links reach intended destinations; product/catalog routes still work.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-08 (P1)** — Add several carousel slides with images and links; publish; use slide controls and follow links on narrow/wide screens.
  - Expected: Slides render in saved order with correct images/content; controls and links work without clipping.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-09 (P0)** — Give Stores A and B the same theme; customize A; publish/reset/switch themes in A; inspect B and switch A back.
  - Expected: B remains unchanged; each installation retains its saved design; reset affects the draft rather than silently changing live content.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **TH-10 (P1)** — Switch to another compatible theme after publishing custom pages; preview and publish; inspect pages and navigation.
  - Expected: Published custom pages remain available through the supported theme-switch workflow.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Payment, fulfillment, and refunds

- [ ] **SM-05 (P0)** — Confirm the test order's payment as an authorized operator, then ship and deliver it.
  - Expected: Payment and fulfillment states update consistently with stock and order history.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **OR-01 (P0)** — Upload valid and invalid offline receipts; inspect order state before approval; confirm payment as authorized vendor/Admin and repeat confirmation.
  - Expected: Receipt validation works; upload alone does not settle payment; settlement occurs once with history and correct totals.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **OR-02 (P0)** — Cancel an eligible unpaid order; retry cancellation; let a separate unpaid reservation expire with scheduler running.
  - Expected: Reserved stock is released once per order; cancelled/expired order cannot continue through an invalid fulfillment transition.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **OR-03 (P0)** — Partially fulfill a multi-unit order, attempt excess fulfillment, then fulfill the remainder and deliver.
  - Expected: Shipped quantities never exceed eligible quantities; status/history and inventory match each valid step.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **OR-05 (P0)** — Issue a partial refund, then attempt to refund more than the remaining captured balance; repeat a completed action.
  - Expected: Refunds cannot exceed captured funds or duplicate completed effects; balance and history remain correct.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Vendor support

- [ ] **CX-03-VE (P0)** — Create customer and vendor support tickets; reply publicly and add an internal note as staff/Admin; inspect customer/vendor views and responses.
  - Expected: Public messages reach intended parties; internal notes never appear in requester-visible data.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Marketing and API access

- [ ] **CX-05 (P1)** — Create a campaign with opted-in and unsubscribed test recipients; launch twice and process queued delivery; try editing a sent campaign.
  - Expected: Only eligible recipients are sent once; sent content and delivery history cannot be rewritten.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CX-08 (P0)** — Create a products-read API token; call `/api/v1/stores/{id}/products`, then orders, another store's products, and products after revocation.
  - Expected: Allowed read succeeds without private digital paths; wrong ability is denied, foreign store is inaccessible, and revoked token no longer works.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CX-09 (P1)** — Call the API with missing/invalid credentials and exercise its request limit using disposable requests.
  - Expected: Unauthenticated access is rejected; throttling responds predictably without disclosing other-store data.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Vendor browser, accessibility, and resilience

- [ ] **UX-01-VE (P1)** — Repeat smoke tests in current Chrome and Firefox; test storefront/checkout in Safari when supported by the release target.
  - Expected: Core actions and session behavior work consistently. Record browser-specific failures.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-02-VE (P1)** — At approximately 375px, 768px, and 1440px widths, inspect navigation, tables, forms, dialogs, theme editor, and checkout.
  - Expected: Controls remain usable; content does not overlap or disappear; wide tables have a usable scroll treatment.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-03-VE (P1)** — Complete login and checkout with keyboard only; inspect focus after dialogs and validation; test 200% zoom and screen-reader field names.
  - Expected: Focus is visible and logical; controls have accessible names; errors are associated with fields; critical content remains usable.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-04-VE (P1)** — Test empty lists, no search results, missing images, long product names, validation errors, and browser back/refresh after saving.
  - Expected: Useful states appear without crashes, accidental duplicate writes, or lost saved changes.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-05-VE (P1)** — Interrupt network during a draft save and checkout; reconnect and retry; let a session expire before submitting a form.
  - Expected: Failure is visible and recoverable; retry does not duplicate orders; expired authentication does not permit a write.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-06-VE (P0)** — Save harmless HTML/script-like test text in product descriptions, reviews, support, and theme fields; inspect public and private renderings.
  - Expected: Text is escaped or sanitized according to the field; scripts do not execute.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-07-VE (P1)** — Visit an unknown/reserved/nested host; test legacy central `/s/{slug}/...` links with filters and old `/platform/...` paths.
  - Expected: Invalid hosts and obsolete platform routes are unavailable; supported legacy storefront links redirect to the correct store preserving filters.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-08-VE (P1)** — During the run, inspect browser console/network and recent application logs around failures.
  - Expected: No unexplained JavaScript exceptions, server errors, missing assets, or leaked credentials/private tokens.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Subscription tiers — Vendor checkpoint

- [ ] **SUB-VE-01 (P0)** — Subscribe to each tier using separate fixtures and exercise both billing intervals, including trial activation and payment approval.
  - Expected: Basic includes catalog, inventory, orders, customers, shipping, and taxes; Standard adds marketing, content, and reports; Premium adds API and team access. Direct URLs and existing API credentials respect these restrictions.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **SUB-VE-02 (P0)** — Request and approve an upgrade or downgrade; inspect access before and after the effective date. Repeat during a trial and renew an archived legacy plan.
  - Expected: Pending requests grant no access; paid changes start after the current period, trial replacements start upon approval, and legacy renewals keep purchased terms. Downgrades retain data and block restricted features, including previously invited staff and queued marketing.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **SUB-VE-03 (P1)** — Reach product and monthly-order limits, including a CSV import. On Premium, reserve nine invitations in addition to the owner and attempt a tenth.
  - Expected: Limits block further additions without deleting existing data; annual billing still uses monthly order quotas; pending invitations reserve team seats. Billing and support remain accessible after expiry.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Vendor completion checkpoint

- [ ] All vendor cases have recorded outcomes and evidence for failures.
- [ ] All applicable P0 cases pass; remaining failures, blocked cases, and N/A decisions are documented.
- [ ] Settings and fixtures required for Customer testing are restored and ready.
- [ ] Reviewer / tester: __________; date: __________; decision: __________.

## Phase 4 — Customer testing

Use the appropriate storefront host and separate guest/customer profiles. Any operator action needed to settle payment, process a return, or inspect a notification supports verification of the customer result.

### Public and customer smoke checks

- [ ] **SM-01 (P0)** — Open central `/`, `/pricing`, `/themes`, and `/vendor/register`; open Store A `/`.
  - Expected: Pages load with correct host-specific branding and working assets; no blank screen or server error.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **SM-04 (P0)** — In a guest browser, add an in-stock product, review cart, obtain checkout totals, and place an offline order.
  - Expected: One order is created with matching totals; confirmation loads and vendor can find it.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Customer login, authorization, and recovery

- [ ] **AU-04-CU (P1)** — Try wrong credentials on each login screen; then sign in correctly and log out. Repeat failed attempts to reach throttling.
  - Expected: Incorrect credentials never authenticate; throttling appears; logout prevents further protected access.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-05-CU (P0)** — As guest, customer, vendor, and limited staff, directly open Admin and unauthorized vendor pages; replay a corresponding write request.
  - Expected: Access is denied or redirected appropriately; no protected data or mutation is exposed.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-06-CU (P0)** — With Store A credentials, substitute Store B IDs in product, order, customer/address, theme, asset, and support requests.
  - Expected: Foreign resources remain inaccessible and unchanged; Store A does not receive Store B content.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **AU-08-CU (P1)** — Request vendor/customer password recovery for known and unknown emails; use the delivered link, then reuse it or change its store host.
  - Expected: Responses do not reveal account existence; only the valid intended link resets the password; reuse/cross-store use fails.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Customer account and support

- [ ] **CX-11 (P1)** — As a guest on the public plans page and Store A storefront, switch language and currency; reload and navigate between pages. Repeat while signed in as a Store A customer, then visit Store B using the same browser.
  - Expected: Guest choices persist in host-only cookies; signed-in preferences persist to that account; Arabic/Hebrew render RTL and translated controls; customer preferences do not leak to another store account; rates affect display estimates only.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CX-01 (P1)** — Use the storefront's customer registration flow; sign in, update profile, add/edit/delete addresses, then sign out.
  - Expected: Account and address changes persist only within that store; logout completes without an error or retained account access.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CX-02 (P1)** — Add/remove a wishlist item; submit a review using allowed fields; retry invalid rating/content.
  - Expected: Wishlist reflects changes; review follows configured visibility/moderation and validation rules.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Customer support privacy

- [ ] **CX-03-CU (P0)** — Create customer and vendor support tickets; reply publicly and add an internal note as staff/Admin; inspect customer/vendor views and responses.
  - Expected: Public messages reach intended parties; internal notes never appear in requester-visible data.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Store availability, catalog, cart, and checkout

- [ ] **TH-12 (P1)** — Inspect draft-store homepage, then directly request products, checkout, and customer login; repeat with suspended/archived/maintenance stores.
  - Expected: Active draft store shows branded prelaunch content only; private routes stay unavailable; closed stores do not expose prelaunch/catalog content.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-01 (P1)** — Browse categories and products; use search/filters; open variants, draft/out-of-stock products, and an unknown slug. Repeat on a restaurant store if available.
  - Expected: Correct store content and pricing appear; unavailable products cannot be bought; restaurant menu/branding uses its own catalog.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-02 (P0)** — Add the same variant twice; change quantities, remove a line, refresh, and attempt quantities above stock or below allowed minimum.
  - Expected: Quantities combine correctly and stay within available stock; cart totals remain consistent; invalid values are refused.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-03 (P0)** — Obtain a quote with known prices, shipping, valid discount, and configured inclusive/exclusive tax rules. Independently calculate the expected total.
  - Expected: Line totals, discount eligibility, tax treatment, shipping, rounding, and grand total match the configured rules.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-04 (P1)** — Apply expired/ineligible coupons; submit missing address fields and an unavailable shipping/payment selection.
  - Expected: Clear validation appears; no incorrect discount or order is created.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-05 (P0)** — Complete guest checkout, then signed-in customer checkout with separate carts. Refresh confirmation and revisit from account history.
  - Expected: Correct customer/guest ownership, address and price snapshots, order numbers, and totals persist.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-06 (P0)** — Double-click order submission or replay the same request with the same idempotency key. Replay again with changed order data and the same key.
  - Expected: Identical retry creates one order and one reservation; changed payload is rejected.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-07 (P0)** — Capture a quote, change the cart, and submit the old quote; separately wait until a quote expires and submit it.
  - Expected: Stale/expired quotes are rejected and require recalculation; no order or stock reservation remains from the failed attempt.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-08 (P0)** — In two guest profiles, quote the final available unit; submit both orders in quick succession.
  - Expected: Only available stock is reserved; the unsuccessful checkout gets a recoverable error and creates no partial order.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-09 (P0)** — Alter submitted total and payment-status fields while leaving a valid checkout otherwise intact.
  - Expected: Server rules determine price and unpaid status; client input cannot reduce the price or mark payment settled.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CO-10 (P0)** — Open a guest order in a fresh browser without proof; use its signed email access link; then tamper with or use an expired link.
  - Expected: Order is private without valid proof; valid link grants intended access only; invalid/expired links fail.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Customer returns and digital downloads

- [ ] **OR-04 (P0)** — Request a return for eligible purchased units; attempt excessive/foreign line quantities; process its allowed return states.
  - Expected: Only valid same-order quantities proceed; invalid attempts leave return/order data unchanged.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **OR-06 (P0)** — Attempt digital download before payment, after settlement, after reaching the configured limit, and as another customer/store.
  - Expected: Only authorized paid access succeeds within limits; private filesystem paths are never exposed.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Contact, newsletter, and unsubscribe

- [ ] **CX-04 (P1)** — Submit contact and newsletter forms with valid, invalid, and repeated entries.
  - Expected: Validation and throttling work; accepted messages/subscriptions are recorded for the correct store.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **CX-06 (P1)** — Open a valid unsubscribe link without confirming, then submit confirmation; tamper with the signature. Unsubscribe another recipient before queued delivery.
  - Expected: Viewing alone does not unsubscribe; signed confirmation does; tampered link fails; queued delivery honors later opt-out.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Customer browser, accessibility, and resilience

- [ ] **UX-01-CU (P1)** — Repeat smoke tests in current Chrome and Firefox; test storefront/checkout in Safari when supported by the release target.
  - Expected: Core actions and session behavior work consistently. Record browser-specific failures.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-02-CU (P1)** — At approximately 375px, 768px, and 1440px widths, inspect navigation, tables, forms, dialogs, theme editor, and checkout.
  - Expected: Controls remain usable; content does not overlap or disappear; wide tables have a usable scroll treatment.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-03-CU (P1)** — Complete login and checkout with keyboard only; inspect focus after dialogs and validation; test 200% zoom and screen-reader field names.
  - Expected: Focus is visible and logical; controls have accessible names; errors are associated with fields; critical content remains usable.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-04-CU (P1)** — Test empty lists, no search results, missing images, long product names, validation errors, and browser back/refresh after saving.
  - Expected: Useful states appear without crashes, accidental duplicate writes, or lost saved changes.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-05-CU (P1)** — Interrupt network during a draft save and checkout; reconnect and retry; let a session expire before submitting a form.
  - Expected: Failure is visible and recoverable; retry does not duplicate orders; expired authentication does not permit a write.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-06-CU (P0)** — Save harmless HTML/script-like test text in product descriptions, reviews, support, and theme fields; inspect public and private renderings.
  - Expected: Text is escaped or sanitized according to the field; scripts do not execute.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-07-CU (P1)** — Visit an unknown/reserved/nested host; test legacy central `/s/{slug}/...` links with filters and old `/platform/...` paths.
  - Expected: Invalid hosts and obsolete platform routes are unavailable; supported legacy storefront links redirect to the correct store preserving filters.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **UX-08-CU (P1)** — During the run, inspect browser console/network and recent application logs around failures.
  - Expected: No unexplained JavaScript exceptions, server errors, missing assets, or leaked credentials/private tokens.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Subscription tiers — Customer checkpoint

- [ ] **SUB-CU-01 (P1)** — Toggle Monthly/Yearly on `/plans`; inspect tier order, full yearly totals, feature lists, usage limits, translated labels, and RTL layout.
  - Expected: Basic, Standard, and Premium appear in that order; selected-period prices are correct, and currency conversion is clearly an estimate.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

- [ ] **SUB-CU-02 (P0)** — Shop and place an order on a store within its quota; retry after its monthly order quota is exhausted or its subscription expires.
  - Expected: Eligible checkout works; unavailable checkout cannot create orders or payments. Existing customer order access and account recovery remain available.
  - Status: Blocked; evidence: MANUAL-01 / Phase 1 setup incomplete; manual steps not executed in the 2026-11-05 run.

### Customer completion checkpoint

- [ ] All customer cases have recorded outcomes and evidence for failures.
- [ ] All applicable P0 cases pass; remaining failures, blocked cases, and N/A decisions are documented.
- [ ] Settings and fixtures required for final review and cleanup are restored and ready.
- [ ] Reviewer / tester: __________; date: __________; decision: __________.

## Phase 5 — Regression and sign-off

Start after the Admin, Vendor, and Customer checkpoints have been recorded.

- [ ] Retest each resolved defect using its original case and evidence; record the new outcome.
- [ ] Repeat affected dependent workflows and confirm fixes have not introduced regressions.
- [ ] Run one complete physical-product journey: vendor publishes an in-stock product → customer checks out → authorized operator confirms payment → fulfills and delivers → customer views the order. Verify totals, stock, status history, and store ownership at each step.
- [ ] Repeat an eligible cancellation and return/refund journey with separate fixture orders; verify stock and payment balances change only once according to the configured rules.
- [ ] Confirm every case has a recorded outcome; reconcile passed, failed, blocked, not run, and N/A counts.
- [ ] Confirm every applicable P0 case passes; record an explicit release decision for remaining defects and blocked checks.
- [ ] Revoke disposable API tokens and invitations, remove supported test records, and restore changed settings and notification delivery.
- [ ] Preserve defect evidence and complete the run record below.
- [ ] Final reviewer: __________; date: __________; release decision: __________.

### Run record and completion criteria

Copy this block for each run:

```text
Build / commit:
Phase / owner / start date / completion date:
Environment / central host / store hosts:
Tester / date:
Browsers / devices:
Fixture IDs and configuration (including verification and enabled modules):
Passed / failed / blocked / not run / N/A counts:
Defect links and affected case IDs:
Admin checkpoint / reviewer / date:
Vendor checkpoint / reviewer / date:
Customer checkpoint / reviewer / date:
Final regression checkpoint / reviewer / date:
Retest outcomes:
Remaining limitations / release decision / reviewer:
```

For each failure, capture the case ID, role and host, prerequisites, exact steps, expected and actual behavior, timestamp, screenshot or redacted request/response, and relevant record IDs. Do not attach passwords, session cookies, API tokens, payment secrets, or private recovery links.

The manual pass is complete when all applicable cases have a recorded outcome, all P0 cases pass, and any remaining defects or blocked checks have an explicit release decision. Retest fixes and their dependent workflows. Do not label unexecuted cases as passed on the strength of automated coverage.

Afterward, remove disposable test data where supported, revoke test API tokens/invitations, and restore changed platform settings, store-type capabilities, default themes, and notification delivery settings. Keep evidence required for unresolved defects.

Automated checks complement this plan; use the README's verification instructions and an isolated test database. This document does not certify live payment providers, production DNS/TLS, load capacity, or integrations that were not configured and exercised in the recorded environment.
