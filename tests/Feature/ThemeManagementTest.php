<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\NavigationMenuItem;
use App\Models\Page;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\SectionTemplate;
use App\Models\Store;
use App\Models\StoreType;
use App\Models\Theme;
use App\Models\ThemeFamily;
use App\Models\User;
use App\Services\ProvisionTenant;
use App\Services\PublishedThemeResolver;
use App\Services\StoreFeatures;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

function themePayload($store): array
{
    $draft = $store->storefrontState->publishedConfiguration->installation->fresh()->draftConfiguration()->with('pages.sections', 'menus.items')->firstOrFail();

    return ['lock_version' => $draft->lock_version, 'tokens' => $draft->tokens, 'system_layouts' => $draft->system_layouts,
        'pages' => $draft->pages->map(fn ($page) => ['page_id' => $page->storefront_page_id, 'title' => $page->title, 'slug' => $page->slug, 'visibility' => $page->visibility, 'sections' => $page->sections->map(fn ($section) => ['template_id' => $section->section_template_id, 'stable_key' => $section->stable_key, 'enabled' => $section->enabled, 'settings' => $section->settings, 'source' => $section->source, 'responsive' => $section->responsive])->all()])->all(),
        'menus' => $draft->menus->map(fn ($menu) => ['key' => $menu->key, 'name' => $menu->name, 'items' => []])->all()];
}

function basicThemeFixture(): array
{
    $fixture = commerceFixture();
    (new SubscriptionPlanSeeder)->run();
    $plan = Plan::where('tier', 'basic')->where('interval', 'month')->firstOrFail();
    $subscription = $fixture['store']->tenant->subscriptions()->firstOrFail();
    $subscription->update(['plan_id' => $plan->id, 'terms' => $plan->toArray(), 'status' => 'trialing']);

    return [...$fixture, 'subscription' => $subscription];
}

it('lets an active Basic trial customize and publish a theme without unlocking other content', function () {
    $fixture = basicThemeFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $this->actingAs($fixture['user']);

    expect(app(StoreFeatures::class)->enabled($store, 'content'))->toBeFalse();
    $this->get(route('vendor.themes.index', $store->slug))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('storeAccess.themeCustomization', true));
    $this->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertOk();
    $this->get(route('vendor.menus.edit', [$store->slug, 'header']))->assertOk();
    $this->get(route('vendor.themes.lookup', $store->slug).'?type=category')->assertOk();
    $this->post(route('vendor.themes.assets.upload', $store->slug), ['image' => UploadedFile::fake()->image('trial.png', 64, 64)])->assertSessionHasNoErrors();
    $asset = $store->themeAssets()->where('original_name', 'trial.png')->firstOrFail();
    $this->get(route('vendor.themes.assets.private', [$store->slug, $asset->id]))->assertOk();
    $this->patch(route('vendor.themes.assets.update', [$store->slug, $asset->id]), ['alt_text' => 'Trial image'])->assertSessionHasNoErrors();

    $payload = themePayload($store);
    $payload['tokens']['primary'] = '#123456';
    $this->post(route('vendor.themes.preview.create', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors()->assertSessionHas('previewUrl');
    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), [
        'generation' => $store->storefrontState->generation,
        'lock_version' => $installation->fresh()->draftConfiguration->lock_version,
        'idempotency_key' => fake()->uuid(),
    ])->assertSessionHasNoErrors();

    expect($store->fresh()->storefrontState->publishedConfiguration->tokens['primary'])->toBe('#123456');
    $this->get(route('vendor.resources.index', [$store->slug, 'faqs']))->assertForbidden();
});

it('keeps paid Basic and ineffective trials out of theme editing', function () {
    $fixture = basicThemeFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $this->actingAs($fixture['user']);

    $fixture['subscription']->update(['status' => 'active']);
    $this->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertForbidden();
    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), themePayload($store))->assertForbidden();
    $this->get(route('vendor.themes.index', $store->slug))->assertInertia(fn (Assert $page) => $page->where('storeAccess.themeCustomization', false));

    $fixture['subscription']->update(['status' => 'trialing', 'period_end' => now()->subSecond()]);
    $this->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertForbidden();

    $fixture['subscription']->update(['period_end' => now()->addMonth()]);
    $store->storeType->update(['features' => [...$store->storeType->features, 'content' => false]]);
    $this->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertForbidden();
});

it('assigns exactly one sealed live release and an independent draft to each newly provisioned store', function () {
    foreach (StoreType::query()->whereIn('slug', ['restaurant', 'general-store', 'ecommerce', 'grocery', 'fashion', 'electronics'])->get() as $type) {
        $owner = User::factory()->create();
        $store = app(ProvisionTenant::class)->handle($owner, 'A Store', $type);
        expect($store->storefrontState->publishedConfiguration->state)->toBe('sealed');
        expect($store->storefrontState->publishedConfiguration->installation->draftConfiguration->state)->toBe('draft');
        expect($store->storefrontState->publishedConfiguration->installation->theme->storeTypes()->whereKey($type->id)->exists())->toBeTrue();
        expect($store->status)->toBe('draft');
        expect(app(ProvisionTenant::class)->handle($owner)->id)->toBe($store->id);
    }
    $this->assertDatabaseCount('storefront_states', 6);
});

it('keeps saved drafts private until an authorized publish', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $owner = $fixture['user'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $old = $store->storefrontState->publishedConfiguration->tokens['primary'];
    $data = themePayload($store);
    $data['tokens']['primary'] = '#123456';
    $this->actingAs($owner)->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $data)->assertSessionHasNoErrors();
    $this->get(route('shop.home', $store->slug))->assertInertia(fn (Assert $page) => $page->component('Storefront/ThemePage')->where('publishedTheme.tokens.primary', $old));
    $installation->refresh();
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();
    $store->refresh();
    expect($store->storefrontState->publishedConfiguration->tokens['primary'])->toBe('#123456');
    expect($store->storefrontState->generation)->toBe(2);
    $this->get(route('shop.home', $store->slug))->assertInertia(fn (Assert $page) => $page->where('publishedTheme.tokens.primary', '#123456'));
});

it('publishes idempotently and restores an earlier sealed release without rewriting history', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $originalId = $store->storefrontState->published_configuration_id;
    $originalColor = $store->storefrontState->publishedConfiguration->tokens['primary'];
    $data = themePayload($store);
    $data['tokens']['primary'] = '#345678';
    $this->actingAs($fixture['user'])->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $data)->assertSessionHasNoErrors();

    $publish = ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()];
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), $publish)->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), $publish)->assertSessionHasNoErrors();
    expect($store->fresh()->storefrontState->generation)->toBe(2);
    expect($store->themePublications()->where('idempotency_key', $publish['idempotency_key'])->count())->toBe(1);

    $rollback = ['generation' => 2, 'idempotency_key' => fake()->uuid()];
    $this->post(route('vendor.themes.rollback', [$store->slug, $originalId]), $rollback)->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.rollback', [$store->slug, $originalId]), $rollback)->assertSessionHasNoErrors();
    $state = $store->fresh()->storefrontState;
    expect($state->generation)->toBe(3);
    expect($state->published_configuration_id)->not->toBe($originalId);
    expect($state->publishedConfiguration->tokens['primary'])->toBe($originalColor);
    expect($store->themePublications()->where('idempotency_key', $rollback['idempotency_key'])->count())->toBe(1);
});

it('rejects stale saves and never lets another store edit a theme installation', function () {
    $a = commerceFixture();
    $b = commerceFixture();
    $installation = $a['store']->storefrontState->publishedConfiguration->installation;
    $payload = themePayload($a['store']);
    $payload['tokens']['primary'] = '#123456';
    $this->actingAs($b['user'])->put(route('vendor.themes.draft.save', [$b['store']->slug, $installation->id]), $payload)->assertNotFound();
    $this->actingAs($a['user'])->put(route('vendor.themes.draft.save', [$a['store']->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    $this->put(route('vendor.themes.draft.save', [$a['store']->slug, $installation->id]), $payload)->assertSessionHasErrors('lock_version');
});

it('publishes new pages and sections while preserving catalog routes', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $payload = themePayload($store);
    $template = $installation->theme->sectionTemplates()->where('key', 'custom_content')->firstOrFail();
    $payload['pages'][] = ['title' => 'Our story', 'slug' => 'our-story', 'visibility' => 'published', 'seo_title' => 'Our story', 'seo_description' => 'Real information from this store', 'sections' => [['template_id' => $template->id, 'enabled' => true, 'settings' => ['title' => 'Our story', 'body' => 'We opened this shop in 2024.'], 'source' => [], 'responsive' => []]]];
    $this->actingAs($fixture['user'])->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    $this->get(route('shop.page', [$store->slug, 'our-story']))->assertNotFound();
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();
    $this->get(route('shop.page', [$store->slug, 'our-story']))->assertInertia(fn (Assert $page) => $page->component('Storefront/ThemePage')->where('content.seo_title', 'Our story')->where('content.sections.0.settings.body', 'We opened this shop in 2024.'));
    $this->get(route('shop.products', $store->slug))->assertInertia(fn (Assert $page) => $page->component('Storefront/Shop')->has('products.data', 1));
    $renamed = themePayload($store->fresh());
    foreach ($renamed['pages'] as &$page) {
        if ($page['slug'] === 'our-story') {
            $page['slug'] = 'our-new-story';
        }
    }
    unset($page);
    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $renamed)->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), ['generation' => 2, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();
    $this->get(route('shop.page', [$store->slug, 'our-story']))->assertRedirect(route('shop.page', [$store->slug, 'our-new-story']));
});

it('provides a private authenticated preview of unsaved changes without changing the live pointer', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $payload = themePayload($store);
    $payload['tokens']['primary'] = '#aabbcc';
    foreach ($payload['menus'] as &$menu) {
        if ($menu['key'] === 'header') {
            $menu['items'] = [['label' => 'Browse dishes', 'target_type' => 'route', 'target' => ['name' => 'products']]];
        }
    }
    unset($menu);
    $this->actingAs($fixture['user'])->post(route('vendor.themes.preview.create', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    $url = session('previewUrl');
    expect($url)->toBeString();
    $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertInertia(fn (Assert $page) => $page->component('Storefront/ThemePage')->where('preview', true)->where('previewTheme.tokens.primary', '#aabbcc')->where('previewTheme.menus.header.0.label', 'Browse dishes'));
    expect($store->fresh()->storefrontState->generation)->toBe(1);
    $this->post(route('vendor.logout', $store->slug));
    $this->get($url)->assertRedirect();
});

it('keeps uploaded draft media private until the asset is referenced by a published release', function () {
    Storage::fake('local');
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $this->actingAs($fixture['user'])->post(route('vendor.themes.assets.upload', $store->slug), ['image' => UploadedFile::fake()->image('logo.png', 128, 128), 'alt_text' => 'Shop mark'])->assertSessionHasNoErrors();
    $asset = $store->themeAssets()->where('original_name', 'logo.png')->firstOrFail();
    expect(session('uploadedThemeAssetId'))->toBe($asset->id);
    $this->post(route('vendor.themes.assets.upload', $store->slug), ['image' => UploadedFile::fake()->image('favicon.png', 64, 64)])->assertSessionHasNoErrors();
    $favicon = $store->themeAssets()->where('original_name', 'favicon.png')->firstOrFail();
    expect(session('uploadedThemeAssetId'))->toBe($favicon->id);
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $editor = route('vendor.themes.edit', [$store->slug, $installation->id]);
    $this->get($editor, [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? '',
        'X-Inertia-Partial-Component' => 'Vendor/Themes/Editor',
        'X-Inertia-Partial-Data' => 'flash,errors',
    ])->assertOk()
        ->assertJsonPath('props.flash.uploadedThemeAssetId', $favicon->id)
        ->assertJsonMissingPath('props.draft');
    $this->get(route('vendor.themes.assets.private', [$store->slug, $favicon->id, 'variant' => 'favicon']))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->patch(route('vendor.themes.assets.update', [$store->slug, $asset->id]), ['alt_text' => 'Updated shop mark'])->assertSessionHasNoErrors();
    expect($asset->fresh()->alt_text)->toBe('Updated shop mark');
    $this->get(route('vendor.themes.assets.private', [$store->slug, $asset->id]))->assertOk();
    $this->get(route('shop.theme.asset', [$store->slug, $asset->id]))->assertNotFound();
    $payload = themePayload($store);
    $payload['tokens']['logo_asset_id'] = $asset->id;
    $payload['tokens']['favicon_asset_id'] = $favicon->id;
    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    $this->get($editor)
        ->assertInertia(fn (Assert $page) => $page
            ->where('draft.tokens.logo_asset_id', $asset->id)
            ->where('draft.tokens.favicon_asset_id', $favicon->id)
            ->missing('assets'));
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();
    $this->get(route('shop.theme.asset', [$store->slug, $asset->id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->delete(route('vendor.themes.assets.destroy', [$store->slug, $asset->id]))->assertStatus(422);
    $this->from($editor)->delete(route('vendor.themes.assets.destroy', [$store->slug, $asset->id]), [], ['X-Inertia' => 'true'])
        ->assertRedirect($editor)->assertSessionHasErrors('asset');
});

it('imports legacy content once without changing platform pages or store status', function () {
    $store = Store::factory()->create(['status' => 'published', 'theme' => 'fashion']);
    $legacy = Page::create(['store_id' => $store->id, 'title' => 'Our beginnings', 'slug' => 'our-beginnings', 'type' => 'page', 'body' => 'A true story.', 'status' => 'published', 'locale' => 'en']);
    $platform = Page::create(['store_id' => null, 'title' => 'Platform policy', 'slug' => 'platform-policy', 'type' => 'page', 'body' => 'Platform.', 'status' => 'published', 'locale' => 'en']);
    $this->artisan('themes:backfill', ['--dry-run' => true])->assertSuccessful();
    expect($store->fresh()->storefrontState)->toBeNull();
    $this->artisan('themes:backfill')->assertSuccessful();
    $this->artisan('themes:backfill')->assertSuccessful();
    expect($store->fresh()->storefrontState->publishedConfiguration->pages()->where('slug', 'our-beginnings')->exists())->toBeTrue();
    expect($legacy->fresh()->body)->toBe('A true story.');
    expect($platform->fresh()->store_id)->toBeNull();
    $this->assertDatabaseCount('storefront_states', 1);
});

it('restricts registry management to platform admins', function () {
    $fixture = commerceFixture();
    $this->actingAs($fixture['user'])->get(route('admin.themes.index'))->assertRedirect();
    $admin = PlatformAdmin::create(['name' => 'Admin', 'email' => 'themes-admin@example.test', 'password' => 'SecretPassword123!', 'role' => 'admin', 'active' => true, 'permissions' => []]);
    $this->actingAs($admin, 'platform')->get(route('admin.themes.index'))->assertInertia(fn (Assert $page) => $page->component('Admin/Themes')->has('families'));
});

it('lets Admin create a reviewed release and choose it as the default for future stores', function () {
    commerceFixture();
    $admin = PlatformAdmin::create(['name' => 'Admin', 'email' => 'registry-admin@example.test', 'password' => 'SecretPassword123!', 'role' => 'admin', 'active' => true, 'permissions' => []]);
    $this->actingAs($admin, 'platform')->post(route('admin.themes.families.store'), ['name' => 'Editorial', 'slug' => 'editorial', 'description' => 'Clean editorial storefront', 'is_available' => true])->assertSessionHasNoErrors();
    $family = ThemeFamily::where('slug', 'editorial')->firstOrFail();
    $type = StoreType::where('slug', 'general-store')->firstOrFail();
    $template = SectionTemplate::where('key', 'hero')->firstOrFail();
    $data = ['theme_family_id' => $family->id, 'version' => '1.0.0', 'name' => 'Editorial One', 'renderer_key' => 'commerce', 'status' => 'draft', 'default_tokens' => ['primary' => '#123456', 'surface' => '#f0f4ef', 'font' => 'system', 'radius' => 'rounded', 'header_layout' => 'standard', 'footer_layout' => 'standard'], 'default_blueprint' => ['home' => ['hero']], 'store_type_ids' => [$type->id], 'template_ids' => [$template->id]];
    $this->post(route('admin.themes.releases.store'), $data)->assertSessionHasNoErrors();
    $theme = Theme::where('name', 'Editorial One')->firstOrFail();
    $this->patch(route('admin.themes.releases.update', $theme->id), array_replace($data, ['status' => 'available']))->assertSessionHasNoErrors();
    $this->post(route('admin.themes.defaults'), ['store_type_id' => $type->id, 'theme_id' => $theme->id])->assertSessionHasNoErrors();
    $store = app(ProvisionTenant::class)->handle(User::factory()->create(), 'Editorial Shop', $type);
    expect($store->storefrontState->publishedConfiguration->installation->theme_id)->toBe($theme->id);
});

it('persists three-level store navigation and exposes it only after publication', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $payload = themePayload($store);
    $headerIndex = array_search('header', array_column($payload['menus'], 'key'), true);
    $payload['menus'][$headerIndex]['items'] = [[
        'label' => 'Home', 'target_type' => 'route', 'target' => ['name' => 'home'], 'enabled' => true,
        'children' => [['label' => 'Shop', 'target_type' => 'route', 'target' => ['name' => 'products'], 'children' => [['label' => 'Basket', 'target_type' => 'route', 'target' => ['name' => 'cart']]]]],
    ]];
    $this->actingAs($fixture['user'])->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    expect(NavigationMenuItem::where('store_id', $store->id)->count())->toBe(3);
    $this->get(route('shop.home', $store->slug))->assertInertia(fn (Assert $page) => $page->where('publishedTheme.menus.header', []));
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();
    expect(app(PublishedThemeResolver::class)->presentation($store->fresh())['menus']['header'][0]['children'][0]['children'][0]['label'] ?? null)->toBe('Basket');
    $this->get(route('shop.home', $store->slug))->assertInertia(fn (Assert $page) => $page->where('publishedTheme.menus.header.0.children.0.children.0.label', 'Basket'));
});

it('copies published custom pages into a newly installed compatible theme before activation', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $first = $store->storefrontState->publishedConfiguration->installation;
    $payload = themePayload($store);
    $payload['pages'][0]['sections'][0]['settings']['title'] = 'My own headline';
    $payload['pages'][] = ['title' => 'Delivery details', 'slug' => 'delivery-details', 'visibility' => 'published', 'sections' => []];
    $this->actingAs($fixture['user'])->put(route('vendor.themes.draft.save', [$store->slug, $first->id]), $payload)->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.publish', [$store->slug, $first->id]), ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    $this->post(route('vendor.themes.install', $store->slug), ['theme_id' => $theme->id])->assertSessionHasNoErrors();
    $second = $store->storeThemes()->where('theme_id', $theme->id)->firstOrFail();
    expect($second->draftConfiguration->pages()->where('slug', 'delivery-details')->exists())->toBeTrue();
    expect($store->fresh()->storefrontState->publishedConfiguration->store_theme_id)->toBe($first->id);
    $this->post(route('vendor.themes.publish', [$store->slug, $second->id]), ['generation' => 2, 'lock_version' => 1, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();
    expect($store->fresh()->storefrontState->publishedConfiguration->store_theme_id)->toBe($second->id);
    $this->get(route('shop.page', [$store->slug, 'delivery-details']))->assertOk();
    expect($this->get(route('shop.home', $store->slug))->inertiaProps('content.sections.0.settings.title'))->toBe($theme->default_blueprint['home'][0]['settings']['title']);
});

it('resets only a draft while keeping the published storefront and custom pages intact', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $payload = themePayload($store);
    $payload['pages'][] = ['title' => 'Our team', 'slug' => 'our-team', 'visibility' => 'published', 'sections' => []];
    $payload['tokens']['primary'] = '#112233';
    $this->actingAs($fixture['user'])->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    $liveId = $store->storefrontState->published_configuration_id;
    $this->post(route('vendor.themes.reset', [$store->slug, $installation->id]), ['lock_version' => 2, 'mode' => 'defaults'])->assertSessionHasNoErrors();
    $installation->refresh();
    expect($installation->draftConfiguration->pages()->where('slug', 'our-team')->exists())->toBeTrue();
    expect($installation->draftConfiguration->tokens['primary'])->toBe($installation->theme->default_tokens['primary']);
    expect($store->fresh()->storefrontState->published_configuration_id)->toBe($liveId);
});

it('rejects another tenant’s product and image references in theme drafts', function () {
    Storage::fake('local');
    $a = commerceFixture();
    $b = commerceFixture();
    $installation = $a['store']->storefrontState->publishedConfiguration->installation;
    $payload = themePayload($a['store']);
    $payload['pages'][0]['sections'][0]['settings']['product_ids'] = [$b['product']->id];
    $this->actingAs($a['user'])->put(route('vendor.themes.draft.save', [$a['store']->slug, $installation->id]), $payload)->assertSessionHasErrors('pages');
    $this->actingAs($b['user'])->post(route('vendor.themes.assets.upload', $b['store']->slug), ['image' => UploadedFile::fake()->image('other.png', 64, 64)])->assertSessionHasNoErrors();
    $payload = themePayload($a['store']);
    $payload['tokens']['logo_asset_id'] = $b['store']->themeAssets()->firstOrFail()->id;
    $this->actingAs($a['user'])->put(route('vendor.themes.draft.save', [$a['store']->slug, $installation->id]), $payload)->assertSessionHasErrors('assets');
});

it('opens the requested menu for the store published theme', function (string $section) {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;

    $this->actingAs($fixture['user'])
        ->get(route('vendor.menus.edit', [$store->slug, $section]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Vendor/Themes/Editor')
            ->where('menuSection', $section)
            ->where('installation.id', $installation->id)
            ->has('draft.menus'));
})->with(['header', 'footer']);

it('rejects unsupported menu sections', function () {
    $fixture = commerceFixture();

    $this->actingAs($fixture['user'])
        ->get(route('vendor.menus.edit', [$fixture['store']->slug, 'sidebar']))
        ->assertNotFound();
});

it('prevents another store owner from opening menu settings', function () {
    $fixture = commerceFixture();
    $otherOwner = User::factory()->create();

    $this->actingAs($otherOwner)
        ->get(route('vendor.menus.edit', [$fixture['store']->slug, 'header']))
        ->assertNotFound();
});

it('requires a published theme before opening menu settings', function () {
    $fixture = commerceFixture();
    $fixture['store']->storefrontState->delete();

    $this->actingAs($fixture['user'])
        ->get(route('vendor.menus.edit', [$fixture['store']->slug, 'header']))
        ->assertNotFound();
});
