# Dynamic Storefront Theme Management and Customization — Implementation Plan

Status: proposed implementation; application changes have not been made by this plan.
Prepared against the existing repository on 2026-10-25.

## 1. Outcome and boundaries

Build a database-driven theme library, visual section/page editor, private preview, and atomic publication system inside the existing Laravel, Vue 3, Inertia, MySQL, and Tailwind application. Add **Themes** to the vendor navigation. Every store has one active published configuration, plus independently editable drafts and inactive theme installations.

“Activate” means publish a selected theme configuration as the store's active release. Selecting a theme or opening its editor never changes the public site. “Unlimited sections/pages” means no arbitrary business-count restriction; pagination, request-size limits, media quotas, and rendering budgets still apply.

Preserve existing authentication guards, configurable email verification, host-only sessions, vendor handoff, store ownership, subscription checks, payments, cart, checkout, orders, customer accounts, APIs, and store availability rules. This system changes presentation and editorial content, not commercial calculations or permissions.

All theme families and editable defaults are database records. Executable renderers remain reviewed, deployed Vue/PHP code. Vendors and platform admins cannot upload executable themes, arbitrary JavaScript, Blade, Vue, PHP, SQL, or unrestricted CSS.

## 2. Findings from the existing application

| Existing implementation | Implication for this work |
| --- | --- |
| `stores.theme` is a string with database default `fashion`; settings JSON includes accent, tagline, about, and contact details. | Preserve these values during migration; stop treating them as the live design source after cutover. |
| `ProvisionTenant::handle()` creates a store inside a transaction, enforces one owned store, and relies on the database theme default. | Assign the initial theme/configuration in that transaction before returning the store. |
| `WorkspaceController::updateSettings()` allows six literal theme names and writes branding immediately. | Move visual fields into Themes; retain business settings and their existing validation. Prevent old forms from bypassing publication. |
| Existing theme keys: electronics, fashion, furniture, grocery, kids, manti. Existing store-type keys: restaurant, general-store, ecommerce, grocery, fashion, electronics. | Theme families and store types are separate concepts. Preserve legacy theme families; introduce explicit compatibility and defaults, including Restaurant. |
| `useStorePresentation.js` selects palettes and vocabulary and computes readable foreground colors. | Keep the contrast utility and store-type vocabulary; move palette/layout selection to published configuration data. |
| `StorefrontController::shop()` and `/products` share `Storefront/Shop.vue`. Only the first hero content record is used; product filters and pagination work. | Separate the homepage presentation from catalog results while preserving filter requests and URLs. |
| `pages` contains both platform content (`store_id = null`) and store content. Types include page/blog/hero/banner/testimonial/feature/footer. | Do not replace or migrate central platform pages into tenant theme tables. Import store records with explicit provenance. |
| `PageRevision` saves prior flat snapshots. `/journal` renders multiple published pages, not independently routed page-builder documents. | Retain historical records, add a dedicated tenant page identity/version system, and preserve existing journal links. |
| Generic `StoreResourceController` manages pages immediately, with tenant-scoped queries and audit events. | Adapt legacy store content writes to drafts or redirect to the new editor; no parallel live-write path. |
| `StorefrontLayout.vue`, ProductCard, CategoryCard, Modal, ConfirmDialog, DataTable, Pagination, and notification components exist. | Extend these instead of introducing another design system. |
| Public pages resolve `{store:slug}` through `store.host`; unpublished catalogs are inaccessible. Draft homepages show ComingSoon. | Publication of a design must not publish a draft store or bypass suspended/archived/tenant status checks. |
| Vendor routes use `auth:web`, `auth.session`, `verified`, `store.owner`; AccessService handles store membership and granular permissions. | Add routes inside the same host/auth group and explicitly authorize every operation. |
| `StoreFeatures` currently has no themes module; unknown permission/module keys pass its module check. | Do not assume adding a new permission string automatically enforces capabilities. Explicitly map Themes to existing settings/content capabilities. |
| Catalog photos use the public disk; private downloadable products use the local disk. | Keep draft theme uploads private and separate from existing public catalog assets. |
| Package manifest specifies Inertia 2 and Tailwind 3; there is no installed drag-and-drop/editor package. | Use current APIs and native controls first. Any future dependency addition requires review under repository rules. |

Latest preceding implementation verification: 126 Laravel tests/839 assertions and production build passed. Preserve that baseline; add theme-specific coverage.

## 3. Core design decisions and invariants

1. A **ThemeFamily** groups visual styles; a **Theme** is an immutable, versioned release of a family. A **StoreTheme** is one store's installation of one theme release.
2. A **ThemeConfiguration** is the revision root for tokens, page versions, sections, menus, and referenced assets. Drafts are mutable; sealed configurations are immutable.
3. `storefront_states.published_configuration_id` is the sole live pointer. The active StoreTheme is derived through that configuration. Do not maintain competing `is_active` flags.
4. `store_themes.draft_configuration_id` identifies the one current draft for that installation. Published revisions are never edited in place; subsequent edits clone them into a new draft.
5. Page identities belong to a store, while page content, slugs, SEO, and sections belong to a configuration. A publication captures the complete website presentation, including page availability and menus.
6. Every registered store has a state row and non-null live pointer after provisioning commits. An initial published design can exist while the **store itself remains draft**.
7. Foreign keys enforce same-store/configuration references wherever possible; policies and transactional services enforce state transitions and compatibility. Never accept ownership fields from request bodies.
8. Catalog content is dynamic. Published theme versions pin editorial choices and entity IDs, not stock, prices, payment state, or copies of private customer records.
9. Selecting, saving, previewing, resetting, uploading, and reordering never changes the live pointer.
10. One HTTP response resolves one configuration once and passes it throughout the render pipeline. Do not mix header from one release with page content from another during concurrent publication.
11. Existing store-type and plan module restrictions apply to section data and links even when a theme was published before those restrictions changed.
12. No synthetic prices, reviews, sales, discounts, product images, delivery claims, or restaurant offers. Empty data sources are hidden publicly or shown with an approved empty state; the editor explains why.

## 4. Database schema and migration design

Conventions: unsigned bigint IDs/FKs, UTC timestamps, utf8mb4, JSON casts through Eloquent. Entity tables have created_at/updated_at unless noted; pure compatibility/reference pivot tables use their composite keys and need no timestamps. Append-only publication records have created_at only. Use strings validated against explicit application enums for lifecycle values. Create migrations additively using Artisan. FK targets must have explicit matching unique indexes for MySQL composite references.

### 4.1 Platform-managed theme registry

| Table | Columns | Constraints and indexes |
| --- | --- | --- |
| `theme_families` | id, slug varchar(80), name varchar(120), description text nullable, preview_asset_path nullable, is_available boolean default true | unique slug; index is_available. Preview assets are platform-maintained, not store uploads. |
| `themes` | id, theme_family_id, version varchar(32), name varchar(120), renderer_key varchar(80), schema_version unsigned int, default_tokens JSON, default_blueprint JSON, preview_asset_path nullable, status string (`draft`, `available`, `retired`), released_at nullable | unique(theme_family_id, version); indexes(status, theme_family_id); family FK restrict. Versions used by stores are immutable and cannot be hard-deleted. |
| `theme_store_type` | theme_id, store_type_id | composite PK; both FKs restrict while referenced. Defines availability for new installations. |
| `store_type_theme_defaults` | store_type_id PK, theme_id | FKs restrict. Default must be available and have a compatibility row, checked transactionally. Exactly one default per enabled store type. |
| `section_templates` | id, key varchar(80), version unsigned int, name, description nullable, renderer_key, schema_version, field_schema JSON, default_settings JSON, supported_page_kinds JSON, required_modules JSON, status (`available`, `retired`) | unique(key, version); index status; immutable after use. Schemas cannot reference undeployed renderer keys or executable validation code. |
| `section_template_store_type` | section_template_id, store_type_id | composite PK and FKs. |
| `theme_section_template` | theme_id, section_template_id, allowed_layouts JSON | composite PK; FKs restrict. Determines supported sections and layout variants for a theme release. |

Registry editing includes real create/read/update/archive interfaces for families, unreleased theme versions, compatibility, defaults, and safe template metadata. Creating executable section types remains a development/deployment task; do not present a nonfunctional “upload theme code” UI.

### 4.2 Store theme installations and releases

| Table | Columns | Constraints and indexes |
| --- | --- | --- |
| `store_themes` | id, store_id, theme_id, name varchar(120), draft_configuration_id nullable during initial construction, installed_by nullable user FK, archived_at nullable | unique(store_id, theme_id), unique(store_id, id); indexes(store_id, archived_at); store/theme FKs restrict; draft pointer composite FK added after configuration table exists. |
| `theme_configurations` | id, store_id, store_theme_id, revision unsigned bigint, schema_version, state (`draft`, `sealed`), tokens JSON, system_layouts JSON, manifest JSON nullable, content_hash char(64) nullable, lock_version unsigned bigint default 1, base_configuration_id nullable, created_by nullable, sealed_by nullable, sealed_at nullable | unique(store_theme_id, revision), unique(store_id, id), unique(store_id, store_theme_id, id); composite(store_id, store_theme_id) → store_themes(store_id,id); index(store_id,state); base revision must belong to store; immutable when sealed. |
| `storefront_states` | store_id PK, published_configuration_id NOT NULL, generation unsigned bigint default 1, published_at, published_by nullable | composite(store_id,published_configuration_id) → theme_configurations(store_id,id), restrict deletion; store FK restrict. Configuration must be sealed at commit. |
| `theme_publications` | id, store_id, configuration_id, previous_configuration_id nullable, idempotency_key UUID, action (`initial`, `publish`, `activate`, `rollback`), actor_user_id nullable, reason nullable, created_at | unique(store_id,idempotency_key); index(store_id,created_at); same-store configuration FKs; append-only. |

Add composite `(store_id, id)` uniqueness to `stores` only where an actual child reference requires it; its primary key is sufficient for simple store_id references. Add `store_themes(store_id,id,draft_configuration_id)` validation through the configuration triple FK: `(store_id,id,draft_configuration_id)` → `theme_configurations(store_id,store_theme_id,id)`.

The circular draft pointer is nullable only while constructing a new installation inside a transaction. A transaction creates installation → draft/configuration → pointers → commit. A consistency command checks missing state/draft pointers. A FK alone cannot require every store to have a child state row; provisioning/backfill and tests enforce that minimum-one invariant, while the state primary key enforces maximum-one.

### 4.3 Page identities, page versions, and sections

| Table | Columns | Constraints and indexes |
| --- | --- | --- |
| `storefront_pages` | id, store_id, stable_key varchar(80), kind (`home`, `custom`, `journal`), legacy_page_id nullable, created_by nullable, archived_at nullable | unique(store_id,stable_key), unique legacy_page_id, unique(store_id,id); legacy Page FK restrict; store FK restrict. One `home` identity is represented by reserved stable_key `home`. |
| `storefront_page_versions` | id, store_id, configuration_id, storefront_page_id, title varchar(200), slug varchar(200), visibility (`published`, `hidden`), visible_from timestamp nullable, seo_title varchar(200) nullable, seo_description varchar(500) nullable, og_asset_id nullable, robots_noindex boolean default false, locale varchar(10), layout_key varchar(80) | unique(configuration_id,storefront_page_id), unique(configuration_id,slug), unique(store_id,configuration_id,id); composite store/config and store/page FKs; index(configuration_id,visibility,visible_from). A visible page also requires visible_from to be null or in the past. Home slug is a reserved sentinel, not a public route. |
| `page_sections` | id, store_id, configuration_id, page_version_id, section_template_id, stable_key UUID, position unsigned int, enabled boolean default true, visible_from timestamp nullable, visible_until timestamp nullable, settings JSON, source JSON, responsive JSON | unique(page_version_id,stable_key), index(page_version_id,position,id); composite(store_id,configuration_id,page_version_id) → page versions; FK section template restrict. |
| `page_redirects` | id, store_id, configuration_id, from_slug, target_page_id | unique(configuration_id,from_slug); same-store/configuration FKs and page FK; publication validation forbids loops, collisions, and hidden targets. |

Positions are normalized in a locked transaction with deterministic id tie-breaking. Do not create a naive unique position index that makes ordinary reordering fail during intermediate updates. Reorder endpoints accept an exact permutation of the current section IDs and an expected draft version.

Custom page creation/deletion is draft work. Deleting a page removes its page version and menu references from that draft, then publishing makes it inaccessible. The page identity and prior sealed versions remain available for rollback. Archive/purge the identity only when no retained configuration references it. Home and system commerce routes cannot be deleted.

### 4.4 Navigation and theme media

| Table | Columns | Constraints and indexes |
| --- | --- | --- |
| `navigation_menus` | id, store_id, configuration_id, key (`header`, `footer`, or validated custom key), name varchar(120), placement JSON | unique(configuration_id,key), unique(store_id,configuration_id,id); same-store configuration FK. |
| `navigation_menu_items` | id, store_id, configuration_id, navigation_menu_id, parent_id nullable, label varchar(120), position, enabled boolean, target_type (`route`, `page`, `product`, `category`, `external`, `email`, `phone`), target JSON, open_in_new_tab boolean | composite menu FK; unique(store_id,configuration_id,navigation_menu_id,id); parent tuple (store_id,configuration_id,navigation_menu_id,parent_id) references that tuple on the same table; index(navigation_menu_id,parent_id,position,id); prevent cycles and limit menu nesting to three levels. Typed target IDs validated against the resolved store. |
| `theme_assets` | id, store_id, uuid UUID, disk, original_path, original_name, mime_type, bytes unsigned bigint, width nullable, height nullable, checksum char(64), alt_text varchar(250) nullable, uploaded_by nullable, processing_status (`pending`, `ready`, `failed`), failure_code nullable, deleted_at nullable | unique uuid, unique(store_id,id); index(store_id,created_at), index(store_id,processing_status); original files private; no arbitrary external URL fetch. |
| `theme_asset_variants` | id, store_id, theme_asset_id, variant_key (`thumbnail`, `small`, `medium`, `large`, `favicon`), path, mime_type, bytes, width, height, checksum | unique(theme_asset_id,variant_key); composite(store_id,theme_asset_id) FK; immutable file paths once referenced. |
| `theme_configuration_assets` | store_id, configuration_id, theme_asset_id | PK(configuration_id,theme_asset_id); composite same-store FKs; tracks retained/publicly referenced assets. |

JSON settings store typed asset/product/category/page IDs, never raw storage paths. Publication recursively collects asset references into the explicit reference table. Draft references are tracked too, preventing accidental garbage collection. Section/product references use server validation at save and resolution at render; a JSON ID is not a substitute for a FK or authorization check.

User FKs use null-on-delete to retain history. Store deletion remains restricted; a dedicated retention/purge operation must delete dependent editorial records in an explicit order. Never cascade-delete sales data as part of theme deletion.

### 4.5 Eloquent relationships

- Store hasOne StorefrontState; hasMany StoreTheme, ThemeConfiguration, StorefrontPage, ThemeAsset, ThemePublication.
- StorefrontState belongsTo publishedConfiguration; active StoreTheme comes from that relationship.
- ThemeFamily hasMany Theme; Theme belongsToMany StoreType and SectionTemplate.
- StoreType hasOne default-theme mapping; belongsToMany Theme.
- StoreTheme belongsTo Store and Theme; hasMany configurations; belongsTo draftConfiguration.
- ThemeConfiguration belongsTo StoreTheme, Store, baseConfiguration; hasMany pageVersions, menus, assetReferences, publications.
- StorefrontPage belongsTo Store and optional legacy Page; hasMany versions.
- StorefrontPageVersion belongsTo configuration/page; hasMany sections; optional OG asset.
- PageSection belongsTo pageVersion and SectionTemplate; JSON fields cast to arrays; stable UUID preserved when cloning.
- NavigationMenu hasMany items; NavigationMenuItem has parent/children and typed target resolution.
- ThemeAsset belongsTo Store; hasMany variants and references. Do not expose filesystem paths through public resources.

## 5. Permissions and tenant isolation

Use existing AccessService and add policies for StoreTheme, ThemeConfiguration, StorefrontPage, and ThemeAsset. Do not infer authorization from sidebar visibility.

| Operation | Authorization |
| --- | --- |
| Theme library/install/archive, global tokens, navigation, activate/publish/reset/rollback | Store owner or explicit `settings` permission; apply existing suspension/tenant restrictions. |
| Edit draft pages/sections | Owner or explicit `content` permission, plus content feature enabled. |
| Preview | Owner, settings editor, or content editor for that store; readonly members can inspect published data but cannot obtain draft edit access implicitly. |
| Media upload | Settings or content editor; each placement is additionally authorized by the destination configuration policy. |
| Publish a content editor's draft | Settings permission; no implicit publishing right from content alone. |
| Registry CRUD/default selection | Active platform admin via platform guard and AccessService platform checks. |

Map Theme editing to existing settings permission and page content to content; do not add an unbackfilled `themes` entitlement that would unexpectedly disable existing stores. Keep basic theme customization available to registered stores before subscribing. Publication of a design does not bypass `EntitlementService::active()` and catalog checks required to open a store.

Resolve all nested entities through `$store` and the configuration/install relationship. Use scoped bindings plus policies and composite FKs. Ignore body store_id, tenant_id, active/publication pointers, owner_id, state, sealed_at, and renderer_key. A same-tenant staff account with another store's IDs still receives 404. Recheck permissions and store status on every preview asset request and every publish.

## 6. Routes, controllers, and requests

All vendor paths below are on the resolved **store subdomain**, within the existing `/vendor` group. Use `vendor.themes.*`, `vendor.theme-pages.*`, `vendor.theme-assets.*` names. JSON editor endpoints remain session-authenticated and CSRF-protected; do not create a second public API auth system.

| Method / path | Controller responsibility |
| --- | --- |
| GET `/vendor/themes` | VendorThemeController@index: active release, installed drafts, compatible library, filters/pagination. |
| POST `/vendor/themes` | @store: install an available compatible theme version idempotently; seed a draft. |
| GET `/vendor/themes/{storeTheme}/edit` | @edit: editor shell, schema registry, draft summary and current revision. |
| DELETE `/vendor/themes/{storeTheme}` | @destroy: archive inactive installation only; retain sealed history/assets. |
| PATCH `/vendor/themes/{storeTheme}/configuration` | ThemeConfigurationController@update: typed tokens/system layout draft changes, expected lock version. |
| POST `/vendor/themes/{storeTheme}/draft` | @store: clone a sealed revision if no current draft. |
| POST `/vendor/themes/{storeTheme}/reset` | @reset: confirmed reset to published revision or theme defaults; never changes live state. |
| POST `/vendor/themes/{storeTheme}/publish` | ThemePublicationController@store: publish active theme edits. |
| POST `/vendor/themes/{storeTheme}/activate` | @activate: publish-and-activate another installation with explicit impact review. |
| GET `/vendor/themes/{storeTheme}/history` | @index: publication/revision history. |
| POST `/vendor/themes/{storeTheme}/rollback` | @rollback: clone old release into a validated new draft, publish through the same pipeline. |
| GET/POST `/vendor/themes/{storeTheme}/pages` | ThemePageController@index/store: paginated draft page list and creation. |
| GET/PATCH/DELETE `/vendor/themes/{storeTheme}/pages/{page}` | @show/update/destroy: page draft metadata, SEO, publish visibility, removal. |
| POST `/vendor/themes/{storeTheme}/pages/{page}/sections` | ThemeSectionController@store: supported template with validated defaults. |
| PATCH/DELETE `/vendor/themes/{storeTheme}/pages/{page}/sections/{section}` | @update/destroy: settings, source, responsive options, enabled state. |
| POST `/vendor/themes/{storeTheme}/pages/{page}/sections/reorder` | @reorder: exact ID order, atomic update. Register literal reorder before parameter routes. |
| POST `/vendor/themes/{storeTheme}/pages/{page}/sections/{section}/duplicate` | @duplicate: copy within same draft, new stable key and checked references. |
| GET/POST/PATCH/DELETE `/vendor/themes/{storeTheme}/menus[/{menu}]` | ThemeMenuController: menus and validated nested items in a draft. |
| GET/POST `/vendor/theme-assets` | ThemeAssetController@index/store: store-private media library and uploads. |
| PATCH/DELETE `/vendor/theme-assets/{asset}` | @update/destroy: library metadata or delete unused asset; reject retained references. |
| GET `/vendor/theme-assets/{asset}/file/{variant}` | Authenticated private asset delivery, not filesystem URL disclosure. |
| POST `/vendor/themes/{storeTheme}/preview` | ThemePreviewController@store: capture validated draft and issue a preview session. |
| GET `/vendor/themes/{storeTheme}/preview/{preview}` | @show: render theme/page/system screen preview, authorized, read-only. |
| GET `/pages/{slug}` | StorefrontPageController@show, name shop.page: resolve only visible page in active sealed configuration. |
| GET `/theme-media/{assetUuid}/{variant}` | PublishedThemeAssetController@show: allow only same-store assets referenced by retained published releases under retention policy. |

Admin registry routes: resource routes `/admin/theme-families`, `/admin/themes`, `/admin/section-templates`; POST release/retire endpoints; PUT `/admin/store-types/{storeType}/default-theme`. Supply dedicated pages, real validation, and archive confirmations; no static registry masquerading as CRUD.

Form Requests: InstallThemeRequest, UpdateThemeConfigurationRequest, SaveThemePageRequest, SaveThemeSectionRequest, ReorderThemeSectionsRequest, SaveThemeMenuRequest, UploadThemeAssetRequest, PublishThemeRequest, ResetThemeRequest, and admin registry equivalents. Requests delegate stateful validation to services under locks; route binding does not replace authorization.

## 7. Services and renderer contracts

| Service | Responsibility |
| --- | --- |
| ThemeRegistry | Resolve available DB versions against deployed renderer/schema allowlists; expose safe editor definitions. |
| ThemeCompatibilityService | Validate theme, store type, section template, layout, and feature compatibility; explain blocked choices. |
| AssignDefaultStoreTheme | Transactional idempotent default installation, initial sealed configuration, and independent draft creation. |
| ThemeDraftService | Clone/update/reset drafts, enforce expected revision, produce structured diffs, never mutate sealed rows. |
| ThemePageService / ThemeMenuService | Scoped CRUD, slug/target validation, atomic reorder, revision increments, publication reference integrity. |
| ThemeAssetService | Validate uploads, private storage, image derivatives, usage tracking, safe delivery and deferred cleanup. |
| ThemePublicationService | Validate, seal, switch pointer, record audit/publication, dispatch post-commit work. |
| PublishedThemeResolver | Read the live pointer once, validate schema/renderer availability, return public configuration DTO. |
| SectionDataResolver | Batched store-scoped queries for section sources; enforce module availability and entity status. |
| ThemePreviewService | Authenticated expiring preview sessions/snapshots, same-origin messages, no commercial writes. |
| ThemeMigrationService | Idempotent import of legacy palettes/settings/pages and compatibility reports. |

Public DTO: theme version and schema version; configuration ID/hash; approved design tokens; system layout keys; sanitized menu items; selected page SEO; ordered currently scheduled/visible section DTOs; public media variants; store public identity. Snapshot editorial branding, contact copy, and navigation labels in the configuration; only explicitly declared live sources (for example inventory or active FAQ records) update without a theme publication. Do not serialize complete store/user/tenant models or encrypted gateway settings into theme payloads.

Section DTO: stable key, template key/version, approved renderer key, enabled/position, layout, typed settings, responsive rules, and resolved public data. Catalog DTOs use existing monetary integer/exponent conventions and current available inventory. Resolve price exactly as commerce does; no browser-side price authority.

## 8. Section builder and dynamic content sources

Every template declares field types, validation, supported store/page types, allowed layout options, required modules, and its deployed Vue renderer. Common fields: heading, optional body, optional action label/typed target, alignment, width, color-token references, vertical spacing tokens, breakpoint visibility, and approved layout variant. Only applicable fields appear.

| Section | Editable content and source contract |
| --- | --- |
| Hero / slider | Repeatable slides with heading, text, desktop/mobile assets, focal point, contrast-safe overlay, typed CTA. No autoplay by default; pause/control support and reduced-motion behavior. |
| Featured products | Explicit same-store published product IDs or published featured query; configurable bounded item count and grid/carousel layout. |
| Product categories | Active same-store categories, optional curated order and theme-media image overrides; no category duplication. |
| Bestsellers | Current published products joined through variants/order lines to paid, noncancelled store orders; bounded reporting period; exclude returned quantities where tracked. Aggregate product IDs, not mutable product names. No paid history means no invented ranking. |
| New arrivals | Published products ordered by existing created_at, clearly defined as newest additions; use a dedicated publication timestamp only if separately implemented and backfilled. |
| Promotional banners | Vendor-authored content plus optional valid coupon reference; scheduled visibility uses store timezone converted to UTC. Do not imply a discount without an applicable coupon. |
| Testimonials | Select approved ProductReview records; resolve live moderation/status; optional author display only with explicit consent/public-name policy. Never expose customer email/full private profile or import fake default quotes. |
| Gallery | Ordered theme-asset IDs, per-placement alt text/caption/focal point, aspect ratios, grid/lightbox with keyboard controls. |
| Text + image | Structured text and approved image; alignment/spacing/layout tokens; safe rich text, no raw executable HTML. |
| Contact | Public business name/address/phone/email and optional verified opening-hours configuration; contact form submits to existing shop.contact. No unconfigured third-party map scripts. |
| Custom content | Schema-based headings, paragraphs, lists, buttons, images, and separators. Not arbitrary HTML/CSS/JS. |
| Restaurant menu | Published products grouped by active store categories; same variant/stock/cart endpoints; menu card layout and dietary text only if explicitly entered. |
| Restaurant offers | Merchant-curated existing products and valid coupon references; scheduled text/images; no new pricing engine or invented specials. |
| FAQ | Existing active store FAQ rows or versioned merchant-authored question/answer blocks. Distinguish live-source content from editorial snapshot content in editor. |

All templates permit duplicates where meaningful, removal, enabling/disabling, and drag-and-drop order. Native pointer interaction must work on touch, with Move up/Move down controls and keyboard alternatives; use stable keys, not array indexes. For large pages, paginate editor loading and reorder a complete server-validated ID list. Put no hardcoded customer-facing demo products in blueprints.

Use explicit `source.mode` values (`manual`, `featured`, `latest`, `bestsellers`, `categories`, etc.), allowlisted sort/direction, bounded result counts (default 8, maximum 48 per section), and store-scoped IDs. Cap inline response item count (initial target 200 total) and paginate/lazy-load additional sections with the same release identity. Limits protect runtime; they do not prohibit storing additional sections/pages.

Rich text starts with structured JSON nodes and an approved renderer. If HTML input becomes necessary, select and review a server-side sanitization dependency before enabling it. No `v-html` for unsanitized content.

## 9. Vendor UI and reusable Vue architecture

Add `['Themes', 'grid', 'themes', 'settings']` to WorkspaceLayout under a clear Storefront group. Keep Content/Page access visible to content-only editors through a separate page-builder entry or a permission-aware Themes landing; do not route permitted staff to an inaccessible library. Move existing theme selection/branding controls to the dedicated editor, retaining a link from Store settings.

Planned pages:

- `Vendor/Themes/Index.vue`: active theme, publication time, unsaved draft badge, compatible families, installed theme cards, filter/search/pagination, Customize, Preview, Install, Activate, and archive confirmation.
- `Vendor/Themes/Editor.vue`: page selector, section tree, preview canvas, field inspector, Save Draft/Preview/Publish/Reset, conflict warnings, validation summary and navigation-away protection.
- `Vendor/Themes/Pages.vue`: page CRUD, search, visibility, slugs, SEO, duplicate/custom-page action if fully implemented.
- `Vendor/Themes/History.vue`: publication history, actual diff summaries, preview prior revision, rollback confirmation.
- Admin registry pages for families, version releases, templates, and defaults.
- `Storefront/Home.vue`, `Storefront/Page.vue`, and `Storefront/ThemePreview.vue`; retain Shop for catalog listing and current commerce pages for transactions.

Reusable components in existing Components structure:

- ThemeCard, ThemePreviewFrame, ThemeEditorToolbar, ThemeSettingsForm.
- SectionList, SectionPicker, SectionInspector, SectionRenderer, SourcePicker, ResponsiveControls.
- PageSettingsForm, MenuBuilder, LinkPicker, MediaLibrary, MediaPicker, AssetUsageDialog.
- PublishDialog, ResetDialog, ConflictDialog, RevisionDiff.
- Section renderers: HeroSection, ProductGridSection, CategorySection, BannerSection, TestimonialsSection, GallerySection, TextImageSection, ContactSection, RestaurantMenuSection, FaqSection.

Reuse existing buttons/forms, Modal (native focus trapping), ConfirmDialog, DataTable, ProductCard, CategoryCard, EmptyState, Pagination, Icon, NotificationToast, and VisitFeedback. Avoid redundant App-prefixed wrappers that only rename working components.

Editor behavior:

1. Desktop: left section/page tree, center preview, right inspector. Tablet: collapsible inspector. Mobile: single active pane with persistent save/status controls.
2. Preview widths: 390, 768, and 1440 CSS px, with fluid resizing. Browser zoom is not a substitute for real responsive layout.
3. Explicit Save Draft is the initial release behavior. Local changes remain in editor memory until saved; show an unsaved indicator and confirm navigation away. Preview sends a validated ephemeral snapshot so unsaved changes can be inspected without publishing or silently saving.
4. Disable conflicting actions during save/publish; retain form data after validation errors; show processing/upload failures and retries. No optimistic “Published” state before commit succeeds.
5. Scope custom CSS variables to storefront root. Map tokens to fixed classes/inline CSS variables; never interpolate arbitrary database Tailwind class names that the build cannot discover.
6. Use curated, self-hosted font options and configured fallback stacks. Support typography scale, readable line height, spacing/radius tokens, secondary color, button variants, product image ratios, and grid density.
7. Accessible switch labels, minimum touch targets, visible focus, actual keyboard reorder announcements, sufficient foreground/background contrast, reduced motion, and RTL support for the existing Arabic locale.

## 10. Preview security and workflow

Preview must work for a vendor's draft store without opening that store to customers. Put preview routes under `/vendor/...`, so the existing public-store status check does not reject ordinary drafts. Membership and suspension checks still apply.

Create short-lived server-side preview sessions (cache or a dedicated table if persistent infrastructure is required), bound to store_id, user_id, installation, configuration/snapshot hash, schema version, and expiry (default 15 minutes). Tokens are high-entropy and stored hashed. Require the authenticated web session on every request; a copied URL alone grants nothing. Do not introduce shared domain cookies or unauthenticated “signed draft” URLs.

The preview uses the same SectionRenderer and layout components as public rendering, with `preview=true` and an explicit render context. It can show a permitted draft-only product through a clearly marked editor-only data path; published mode must never use that resolver.

- Response headers: private, no-store; X-Robots-Tag noindex, nofollow; Referrer-Policy no-referrer; frame-ancestors restricted to self.
- Same-origin iframe on the store subdomain, titled for accessibility; sandbox capabilities limited to those needed by compiled Vue. No top navigation, popups, or form submissions from the frame.
- All add-to-cart, order, newsletter, account mutation, and payment actions are replaced by nonmutating preview interactions. Do not send preview actions to real endpoints.
- `postMessage` validates exact origin, source window, message schema, preview token, and expected snapshot version; no wildcard origins.
- Product/checkout/account previews use selected authorized live records or honest empty layouts, never actual transactions or fabricated orders.
- Preview media uses authenticated routes; a draft upload cannot become public just because its URL is known.

## 11. Save, publish, activate, reset, and rollback

### Save Draft

Authorize → load current draft scoped to store → require `expected_lock_version` → lock draft row → validate typed changes/references → apply changes and increment lock version → audit → return new revision/errors. Missing version is validation failure; stale version returns 409 with reload/diff options. Never silently overwrite another tab's draft.

All child edits, assets assigned to a page, and reorder requests use the same configuration lock/version contract. Uploading an unassigned asset does not change the published site.

### Publish / Activate

1. Require an idempotency UUID, expected draft lock version, and expected store publication generation. Recheck authorization, store status, template availability, and compatibility.
2. Lock StorefrontState first, then installation/draft rows in a consistent order; reject stale state or concurrent active-theme changes.
3. Validate every visible page, slug, redirect, section, source reference, menu link, token, required module, and asset readiness. Show an impact summary including newly visible/hidden pages and changed navigation.
4. Build a canonical manifest and checksum. Seal the entire configuration; child page/section/menu rows become immutable. Track all referenced assets.
5. Update the single published pointer and generation in the same DB transaction. Insert ThemePublication and AuditLog records. Create the next draft clone, or create it lazily on the next editor opening with idempotent locking.
6. Commit. Only then invalidate/warm derived caches and dispatch nonessential background work. Failed cache warming cannot partially publish a theme.
7. If media processing or manifest validation fails, the old pointer remains unchanged. Repeat requests with the same idempotency key return the original result.

Theme activation uses this exact pipeline. First installation may copy current published custom pages and menus and adapt supported sections; preserve content and report unsupported layouts. Existing inactive installations retain their own customization: activating them explicitly reviews differences and possible page removals. Never silently overwrite one theme's draft with another's data.

Design publication is distinct from `stores.status`. Publishing a theme on a draft store keeps ComingSoon visible. Opening the store still uses the existing subscription/product checks. A suspended or archived store cannot use preview/publish to regain public access.

### Reset and rollback

Reset offers two clearly separated choices: restore draft from current published configuration, or reset visual settings/sections to theme defaults. Show exactly what will be replaced; preserve page identities/media and keep a recoverable draft snapshot. Neither action affects live content until publication.

Rollback restores a previous release by cloning it, validating current compatibility/security/module conditions, and publishing a new revision. Do not mutate old rows or bypass current authorization. Archive cannot remove the active installation, default theme version, or assets still referenced by retained published/draft configurations.

## 12. Rendering workflow and performance

Public request → existing host/availability middleware → PublishedThemeResolver captures state generation/configuration → resolve requested page/system screen → SectionDataResolver loads approved data in batches → Inertia public resource → shared StorefrontLayout and fixed SectionRenderer registry.

Apply published tokens/header/footer/navigation to homepage, products, product details, cart, checkout, order confirmation, customer login/recovery/account, journal, and custom pages. Keep protected transaction forms and required fields in their existing components. System-layout options may adjust approved container/card arrangement but cannot remove totals, error messages, legal consent, payment selection, or checkout security controls.

When `/` receives legacy search/category/sort parameters, redirect to `/products` preserving them. Preserve legacy root pagination queries too. Use existing shop.products for future filter submissions. Canonical homepage and catalog routes are distinct; avoid accidentally showing a homepage hero on every paginated search.

Caching:

- Cache immutable configuration manifests by store_id + configuration_id + schema version + locale. A pointer/generation read must not be served indefinitely from process memory.
- Do not cache full Inertia HTML with customer/session/CSRF/cart props in a public cache.
- Resolve stock, current prices, product availability, and approved reviews through live scoped queries or narrowly invalidated caches. Checkout remains authoritative.
- Published editor-authored content is immutable; dynamic section data changes with catalog/order/review updates. Document that distinction in the editor.
- Content-only change keys must include store_id; invalidate derived bestseller/category/product data from existing corresponding write paths or short bounded TTLs.
- Reserve image dimensions, lazy-load below-fold media, prioritize only the first actual hero image, supply responsive srcset/sizes and compressed variants.
- Batch section source queries and eager-load variants/categories. Put query-count and payload-size assertions around a populated homepage. Initial target: no more than 25 queries for a representative 12-section page, excluding documented session infrastructure; profile before setting final thresholds.
- Missing/deleted products are omitted; unavailable menus are hidden; invalid draft configurations fail validation. Unsupported deployed renderer/schema errors serve the last known compatible release or a safe store-branded fallback with alerting, never a partially executed template.

## 13. Default assignment, registry releases, and store-type changes

Seed reviewed family/theme/template records idempotently using stable keys. These seed actual editable definitions and empty/data-bound blueprints, not fake merchant content. Keep all six legacy families available for existing stores; map manti to restaurant compatibility where appropriate. Add Restaurant/General/eCommerce defaults explicitly rather than relying on string naming conventions.

Assign a default for each active StoreType via store_type_theme_defaults. The Admin cannot enable a store type or retire its default release without choosing an available compatible replacement. Custom store types must select a compatible generic default before registration becomes available.

ProvisionTenant calls AssignDefaultStoreTheme inside its current store-creation transaction. Repeated provisioning returns the existing store and never overwrites its theme. Defaults changed later affect new stores only. Existing stores require explicit vendor activation to change appearance.

A theme version already installed stays renderable if retired from new installations. Never remove compiled renderers while retained releases depend on them. Upgrades create a new store installation/draft, run schema migrations, show a diff, and require publication.

If Admin changes a store's type, validate active-theme compatibility before saving. Incompatible changes are blocked with a remediation message requiring a compatible theme activation first. Changes to allowed module features continue to restrict rendering/actions immediately without deleting content. Removing a compatibility mapping used by active stores is blocked or handled through an explicit, audited migration; no silent cross-type redesign.

## 14. Validation and media safety

- Hex colors or approved color-token IDs only; bounded typography/spacing values; breakpoint enums and width tokens only. Preserve the existing contrast calculation and validate contrast-sensitive button/header combinations.
- Slugs: normalized lowercase, maximum 200, ASCII dash rules, unique within configuration, reserved home/system/editor names blocked. Custom pages live under `/pages/` to avoid catching product, vendor, account, or signed order routes.
- Links: typed named storefront routes and same-store entities preferred; external URLs HTTPS only (localhost exceptions limited to local development). Reject javascript/data/file/protocol-relative URLs and arbitrary redirect destinations. Add rel=noopener noreferrer for external tabs.
- Theme uploads: JPEG/PNG/WebP initially, validated MIME and decoded dimensions; default 10 MB/file and 40-megapixel limit; generated names; no executable files or unsanitized SVG. Favicon generated from validated raster input. Display actionable processing errors.
- Alt text is per placement when semantics differ; decorative imagery requires an explicit decorative flag. Empty meaningful alt text is a publication warning/error as appropriate.
- Originals and draft derivatives stay private. Published asset delivery authorizes by current/retained sealed configuration reference, with a defined retention window for old release requests. Revocation/deletion cannot be promised for already downloaded public media.
- Cleanup runs after commit and after a retention grace period, never during publish and never before all references are checked.
- Do not permit templates to query arbitrary models, use raw SQL, inject components, change payment credentials, or access customer PII.

## 15. Existing-store migration and rollout

1. Capture schema/data backup and current storefront route/render fixtures. Confirm installed runtime versions and existing test baseline.
2. Add registry/editor tables and nullable bootstrap pointers without changing public reads. Seed reviewed definitions and compatibility/default mappings.
3. Build an idempotent `themes:backfill --dry-run` command with store selection, progress, errors, and resumability. Process one store transaction at a time, bounded chunks. Preserve created identities via stable legacy keys.
4. For each store: map legacy theme key; import accent/tagline/about and existing visible hero content; create a default data-bound catalog section; import custom pages/blog entries; preserve locale/SEO/status/future published_at schedule semantics. Preserve future publication timestamps in visible_from, so the resolver exposes each page only when the old system would show it. Preserve original Page/PageRevision records and a migration mapping.
5. Do not invent public About/Privacy/Terms text. Offer empty draft page templates, never publish generic legal text automatically.
6. Create initial sealed release, StorefrontState, independent draft, and audit record. Existing store status and plan remain unchanged. Flag unusual/invalid legacy data for review; no destructive coercion.
7. Preserve `/journal` as a listing/compatibility screen and its `#slug` anchor IDs; do not pretend a URL fragment reaches Laravel. Existing links continue to work. New detail links use `/pages/{slug}`. Legacy scheduled pages retain published_at as the versioned visible_from value. Page and navigation resolvers evaluate visibility against the current time; cache lifetimes stop at the next visibility boundary. No background job is required to make the page visible, and it cannot appear early. Apply the same not-before rule to migrated hero/banner sections through their validated scheduling fields.
8. Before enabling new rendering, switch legacy vendor theme/page mutation paths to new draft services or a clear editor redirect. Keep central Admin platform content unchanged. Maintain legacy style reads only for stores not yet backfilled.
9. Enable resolver via a rollout switch and explicit migrated-store flag/list; compare sampled public renders and theme-less fallback. Run a consistency report for missing active states, defaults, incompatible references, and draft leakage.
10. Move storefront branding fields out of Settings and deprecate `stores.theme` as a write source. Keep a read-only compatibility mirror if required by platform shop cards; update it only on successful publish and never use it as the live authority.
11. After all stores pass checks, enforce required pointers and remove legacy live theme writes. Retain original data for a documented rollback window; remove obsolete columns only in a later release after usage review.
12. Release rollback uses the rollout switch while compatibility data remains available. Newly built page structures have no lossless flat-page representation: do not claim a migration down() can restore them. Back up and roll forward for data incidents.

## 16. Implementation phases and completion gates

| Phase | Deliverables | Completion gate |
| --- | --- | --- |
| 1. Contracts and inventory | Approved entity/state model, renderer schemas, legacy import mapping, route inventory, representative fixtures. | Every requested section mapped to a real data source or vendor-editable field; no undefined publish behavior. |
| 2. Database and registry | Migrations, Eloquent models/relations/casts, factories, registry seeders, Admin CRUD, compatibility/defaults. | FK/uniqueness tests, default readiness report, safe retire/archive behavior. |
| 3. Provisioning and authorization | Default assignment service, policies, permissions, backfill dry-run. | New stores commit exactly one live design; concurrent/idempotent creation and cross-store tests pass. |
| 4. Draft/editor foundation | Themes sidebar/library, installation, tokens, draft clone/save/reset, optimistic concurrency. | Saving changes cannot affect public payloads; validation/conflict recovery works. |
| 5. Page, menu, and section builder | All supported section renderers, page CRUD, navigation, reorder, media library, SEO. | Every field round-trips through real persistence; duplicates/order/menu targets tested on touch and keyboard. |
| 6. Preview and publication | Private preview, immutable releases, atomic pointer switching, activate/history/rollback. | No draft/PII leaks, no preview mutations, concurrent publishing and retry tests pass. |
| 7. Full storefront integration | Shared theme props on every customer-facing screen, homepage/catalog split, real data resolvers, responsive assets. | Existing commerce/account workflows pass with at least two different published themes. |
| 8. Migration rehearsal | Backfill old stores, journal compatibility, scheduled content decisions, legacy writer retirement. | Pre/post fixtures match intended visible content; interrupted backfill resumes; no unrelated store changes. |
| 9. Accessibility/performance/security | Screen-size review, contrast/reduced-motion/RTL, query/payload budgets, cache/media review. | No inaccessible drag-only actions, horizontal page overflow, cross-store cache hits, or unauthenticated preview access. |
| 10. Release | Production build, migration/seed order, release monitoring, recovery runbook. | All acceptance checks below pass; outstanding limitations explicitly reported. |

Implement small reviewable increments; no phase is “complete” because a frontend mockup exists. Do not deploy editor publish controls before immutable public rendering is ready.

## 17. Testing strategy

Use existing Pest/Laravel tests, database factories and isolated `saas_codex_test` MySQL database. Do not run destructive tests against the application's real `saas` database. Use Node's existing test support for pure frontend schema/contrast/reorder utilities; no new test dependency is required for these. Browser checks use the installed browser and an isolated server/fixture database, as in the current project workflow.

Suggested feature suites:

- ThemeRegistryTest: Admin-only CRUD, safe schema keys, compatibility, required default, retired versions still render, active references prevent deletion.
- DefaultThemeAssignmentTest: all six store types, custom type default, one-store ownership, concurrent attempts, idempotent provisioning, missing default fails atomically with no orphan tenant/store.
- ThemeAuthorizationTest: guests, verified/unverified policy on/off, owner, settings/content/readonly staff, inactive membership, wrong store IDs, suspended tenant/store, forged asset/section/menu IDs.
- ThemeDraftTest: draft edits isolated from public release, saved versions, stale save/reorder conflict, allowed/unknown JSON fields, default reset and published reset.
- ThemePageTest: real CRUD, duplicate/reserved slugs, hidden pages 404, SEO, journal anchors, draft deletions not live, atomic publish deletion, valid redirects/no loops, legacy scheduling.
- ThemeSectionTest: every supported section, actual products/categories/reviews, empty source, removed entities, disabled modules, exact reorder permutation, duplicate stable keys, variant availability, bestseller aggregation and returns.
- ThemePublicationTest: atomic save/seal/switch, exactly one active pointer, simultaneous publishes, expected generation, retries/idempotency, validation failure retains old release, rollback validation, archive constraints, no store-status/subscription bypass.
- ThemePreviewTest: authenticated same-store access, expiry/revocation/wrong origin, private assets, no-store/noindex, unsaved snapshot, draft store preview allowed, suspended store denied, mutations disabled.
- ThemeMediaTest: invalid MIME/dimensions, ownership, failed processing, private draft URLs, sealed usage prevents delete, delayed cleanup, same-store public lookup, responsive derivatives.
- PublishedThemeRenderingTest: all theme families/store types, customer/shop/system pages use same release, schema fallback, invalid asset fallback, real dynamic price/stock, cache separation and publication invalidation.
- ThemeMigrationTest: all legacy keys, platform content untouched, flat page revisions preserved, scheduled records not exposed early, resume after failure, no duplicate installations/default state.

Browser workflows:

1. Register → default assignment → vendor Themes → install compatible theme → change tokens/logo → Save Draft → confirm public storefront unchanged.
2. Add/edit/duplicate/reorder/disable/remove every supported section; test keyboard Move controls and touch drag; reload and verify persistence.
3. Create About/Contact/FAQ/legal page drafts with actual merchant content → add menu links → preview → publish → confirm correct public URLs/SEO.
4. Edit another inactive theme → Preview → Activate → verify only that store changes; customer cart and session stay intact.
5. Edit same draft in two tabs → stale save/publish conflict → reload/diff; no lost update.
6. Upload a private asset → deny guest access → publish → confirm intended public rendering; reject deleting an in-use image.
7. Complete cart/checkout/order and customer account workflows after activation; verify API/permission tests unchanged.
8. Reset draft and rollback; verify navigation/page visibility and current dynamic product prices remain correct.
9. Test at 390, 768, 1440, and 1920 px, long real titles, empty/large catalogs, Arabic RTL, keyboard-only input, reduced motion, slow uploads, failed saves, and offline preview recovery.

Run targeted suites as each phase lands, then the full existing and new suites. Run Pint for PHP changes, production build, frontend tests, and diff checks. Capture browser exceptions, request failures, screenshots, and query counts. Performance tests should use populated fixtures rather than empty dashboards.

## 18. Final acceptance checklist

- [ ] Themes menu opens a real, authorized vendor management page.
- [ ] Registry CRUD, previews, compatibility filters, install/activate/archive work against the database.
- [ ] Every new/migrated store has exactly one active sealed configuration; another vendor never changes it.
- [ ] All supported section types implement complete persistence, real-data binding, reordering, visibility, and responsive rendering.
- [ ] Page CRUD, slugs, SEO, menus, redirect behavior, and publishing/unpublishing are complete.
- [ ] Logo/favicon/colors/fonts/header/footer/card/button/spacing changes work in all storefront and customer system pages.
- [ ] Save Draft and Reset cannot change live content; Preview is private and nonmutating.
- [ ] Publish and Activate switch the whole release atomically; stale writes/retries are safe; rollback works.
- [ ] Old content/theme routes cannot bypass the new publication boundary.
- [ ] No hardcoded merchant data or fabricated testimonials/offers are introduced.
- [ ] Existing auth, email-verification setting, subscriptions, checkout, orders, APIs, and subdomain resolution pass regressions.
- [ ] Media, cache, preview, entity references, and editor endpoints pass cross-store security tests.
- [ ] Legacy content migration is reversible through retained backups/rollout controls without pretending new structured data is losslessly flattenable.
- [ ] Responsive, accessibility, performance, and actual browser workflow checks pass; remaining constraints are documented before release.
