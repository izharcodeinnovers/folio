<?php

use App\Models\SectionTemplate;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\Theme;
use App\Services\PublishedThemeResolver;
use App\Services\SectionDataResolver;
use App\Services\ThemeDraftService;
use App\Services\ThemePublicationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(fn () => $this->withoutVite());

function isolatedThemePayload(StoreTheme $installation): array
{
    $draft = $installation->fresh()->draftConfiguration()->with('pages.sections', 'menus')->firstOrFail();

    return [
        'lock_version' => $draft->lock_version, 'tokens' => $draft->tokens, 'system_layouts' => $draft->system_layouts,
        'pages' => $draft->pages->map(fn ($page) => [
            'page_id' => $page->storefront_page_id, 'title' => $page->title, 'slug' => $page->slug,
            'visibility' => $page->visibility, 'layout_key' => $page->layout_key,
            'sections' => $page->sections->map(fn ($section) => [
                'template_id' => $section->section_template_id, 'stable_key' => $section->stable_key,
                'enabled' => $section->enabled, 'settings' => $section->settings, 'source' => $section->source, 'responsive' => $section->responsive,
            ])->all(),
        ])->all(),
        'menus' => [['key' => 'header', 'name' => 'Header', 'items' => []], ['key' => 'footer', 'name' => 'Footer', 'items' => []]],
    ];
}

function publishIsolatedTheme(Store $store, StoreTheme $installation): array
{
    return ['generation' => $store->fresh()->storefrontState->generation,
        'lock_version' => $installation->fresh()->draftConfiguration->lock_version, 'idempotency_key' => fake()->uuid()];
}

it('isolates colors banners section order and navigation across three stores using the same master', function () {
    Storage::fake('local');
    $a = commerceFixture();
    $b = commerceFixture();
    $first = $a['store']->storefrontState->publishedConfiguration->installation;
    $second = $b['store']->storefrontState->publishedConfiguration->installation;
    $theme = $first->theme;
    $master = $theme->only(['default_tokens', 'default_blueprint']);
    $templateDefaults = SectionTemplate::orderBy('id')->get()->map->only(['id', 'default_settings'])->all();
    $bLiveId = $b['store']->storefrontState->published_configuration_id;
    $payload = isolatedThemePayload($first);
    $this->actingAs($a['user'])->post(route('vendor.themes.assets.upload', $a['store']->slug), [
        'image' => UploadedFile::fake()->image('a-banner.jpg', 80, 80),
    ])->assertRedirect()->assertSessionHasNoErrors();
    $image = $a['store']->themeAssets()->where('original_name', 'a-banner.jpg')->firstOrFail();
    $payload['tokens']['primary'] = '#ee1122';
    $payload['tokens']['font'] = 'serif';
    $payload['pages'][0]['sections'][0]['settings']['title'] = 'Only store A';
    $payload['pages'][0]['sections'][0]['settings']['image_asset_id'] = $image->id;
    $slider = SectionTemplate::where('key', 'slider')->firstOrFail();
    array_unshift($payload['pages'][0]['sections'], ['template_id' => $slider->id, 'enabled' => true,
        'settings' => ['items' => [['title' => 'A exclusive banner', 'enabled' => true, 'desktop_image_asset_id' => $image->id]]], 'source' => [], 'responsive' => []]);
    $payload['pages'][0]['sections'][2]['enabled'] = false;
    $payload['menus'][0]['items'] = [['label' => 'A collection', 'target_type' => 'route', 'target' => ['name' => 'products']]];

    $this->put(route('vendor.themes.draft.save', [$a['store']->slug, $first->id]), $payload)->assertRedirect()->assertSessionHasNoErrors();
    expect($this->get(route('shop.home', $a['store']->slug))->inertiaProps('publishedTheme.tokens.primary'))->toBe($master['default_tokens']['primary']);
    $this->post(route('vendor.themes.publish', [$a['store']->slug, $first->id]), publishIsolatedTheme($a['store'], $first))->assertRedirect()->assertSessionHasNoErrors();

    $aHome = $this->get(route('shop.home', $a['store']->slug))->assertOk();
    expect($aHome->inertiaProps('publishedTheme.tokens.primary'))->toBe('#ee1122');
    expect($aHome->inertiaProps('publishedTheme.menus.header.0.label'))->toBe('A collection');
    expect($aHome->inertiaProps('content.sections.0.key'))->toBe('slider');
    expect($aHome->inertiaProps('content.sections.0.settings.items.0.desktop_image_asset_id'))->toBe($image->id);
    $this->get(route('shop.theme.asset', [$b['store']->slug, $image->id]))->assertNotFound();

    $c = commerceFixture();
    foreach ([$b, $c] as $fixture) {
        $home = $this->get(route('shop.home', $fixture['store']->slug))->assertOk();
        expect($home->inertiaProps('publishedTheme.tokens'))->toBe($master['default_tokens']);
        expect($home->inertiaProps('content.sections.0.settings.title'))->toBe($master['default_blueprint']['home'][0]['settings']['title']);
        expect($home->inertiaProps('publishedTheme.menus.header'))->toBe([]);
        $config = $fixture['store']->fresh()->storefrontState->publishedConfiguration;
        expect($config->installation->theme_id)->toBe($theme->id);
        expect($config->pages->first()->sections->first()->settings['image_asset_id'])->not->toBe($image->id);
        expect($config->assets()->where('theme_assets.store_id', '!=', $fixture['store']->id)->count())->toBe(0);
    }
    expect($b['store']->fresh()->storefrontState->published_configuration_id)->toBe($bLiveId);
    expect($first->id)->not->toBe($second->id);
    expect($theme->fresh()->only(['default_tokens', 'default_blueprint']))->toBe($master);
    expect(SectionTemplate::orderBy('id')->get()->map->only(['id', 'default_settings'])->all())->toBe($templateDefaults);
});

it('starts a different theme from its defaults and preserves saved designs when switching back or resetting', function () {
    $a = commerceFixture();
    $b = commerceFixture();
    $store = $a['store'];
    $original = $store->storefrontState->publishedConfiguration->installation;
    $bLive = $b['store']->storefrontState->published_configuration_id;
    $payload = isolatedThemePayload($original);
    $payload['tokens']['primary'] = '#cc1122';
    $payload['pages'][0]['layout_key'] = 'narrow';
    $payload['pages'][0]['sections'][0]['settings']['title'] = 'My saved design';
    $payload['menus'][0]['items'] = [['label' => 'My navigation', 'target_type' => 'route', 'target' => ['name' => 'home'], 'children' => [['label' => 'My collection', 'target_type' => 'route', 'target' => ['name' => 'products']]]]];
    $this->actingAs($a['user'])->put(route('vendor.themes.draft.save', [$store->slug, $original->id]), $payload)->assertRedirect()->assertSessionHasNoErrors();
    $payload['lock_version'] = 2;
    $payload['menus'][0]['items'][0]['children'][0]['label'] = 'Updated collection';
    $this->put(route('vendor.themes.draft.save', [$store->slug, $original->id]), $payload)->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.publish', [$store->slug, $original->id]), publishIsolatedTheme($store, $original))->assertRedirect()->assertSessionHasNoErrors();
    $kids = Theme::whereHas('family', fn ($query) => $query->where('slug', 'kids'))->firstOrFail();

    $this->post(route('vendor.themes.install', $store->slug), ['theme_id' => $kids->id])->assertRedirect()->assertSessionHasNoErrors();
    $installed = $store->storeThemes()->where('theme_id', $kids->id)->firstOrFail();
    expect($installed->draftConfiguration->tokens)->toBe($kids->default_tokens);
    expect($installed->draftConfiguration->pages->first()->sections->first()->settings['title'])->toBe($kids->default_blueprint['home'][0]['settings']['title']);
    expect($installed->draftConfiguration->menus->flatMap->items)->toHaveCount(0);
    $this->post(route('vendor.themes.publish', [$store->slug, $installed->id]), publishIsolatedTheme($store, $installed))->assertRedirect()->assertSessionHasNoErrors();
    expect($store->fresh()->storefrontState->publishedConfiguration->store_theme_id)->toBe($installed->id);

    $this->post(route('vendor.themes.install', $store->slug), ['theme_id' => $original->theme_id])->assertRedirect()->assertSessionHasNoErrors();
    expect($original->fresh()->draftConfiguration->tokens['primary'])->toBe('#cc1122');
    $this->post(route('vendor.themes.publish', [$store->slug, $original->id]), publishIsolatedTheme($store, $original))->assertRedirect()->assertSessionHasNoErrors();
    $live = $store->fresh()->storefrontState->published_configuration_id;
    $this->post(route('vendor.themes.reset', [$store->slug, $original->id]), ['lock_version' => $original->fresh()->draftConfiguration->lock_version, 'mode' => 'defaults'])->assertRedirect()->assertSessionHasNoErrors();
    $reset = $original->fresh()->draftConfiguration;
    expect($reset->tokens)->toBe($original->theme->default_tokens);
    expect($reset->pages->first()->layout_key)->toBe('standard');
    expect($reset->menus->flatMap->items)->toHaveCount(0);
    expect($store->fresh()->storefrontState->published_configuration_id)->toBe($live);
    $this->post(route('vendor.themes.publish', [$store->slug, $original->id]), publishIsolatedTheme($store, $original))->assertRedirect()->assertSessionHasNoErrors();
    expect($store->fresh()->storefrontState->publishedConfiguration->tokens)->toBe($original->theme->default_tokens);
    expect($b['store']->fresh()->storefrontState->published_configuration_id)->toBe($bLive);
    $this->assertDatabaseCount('storefront_states', 2);
    expect($store->storeThemes()->where('theme_id', $original->theme_id)->count())->toBe(1);
});

it('keeps existing snapshots unchanged when master defaults are updated for newly created stores', function () {
    $a = commerceFixture();
    $installation = $a['store']->storefrontState->publishedConfiguration->installation;
    $theme = $installation->theme;
    $before = $installation->draftConfiguration->tokens;
    $blueprint = $theme->default_blueprint;
    $blueprint['home'][0]['settings']['title'] = 'Updated master design';
    $theme->update(['default_tokens' => array_replace($theme->default_tokens, ['primary' => '#123456']), 'default_blueprint' => $blueprint]);

    $b = commerceFixture();

    expect($installation->fresh()->draftConfiguration->tokens)->toBe($before);
    expect($a['store']->fresh()->storefrontState->publishedConfiguration->tokens)->toBe($before);
    expect($b['store']->storefrontState->publishedConfiguration->tokens['primary'])->toBe('#123456');
    expect($b['store']->storefrontState->publishedConfiguration->pages->first()->sections->first()->settings['title'])->toBe('Updated master design');
});

it('rejects cross-store theme actions and references at endpoint service and database boundaries', function () {
    $a = commerceFixture();
    $b = commerceFixture();
    $foreign = $b['store']->storefrontState->publishedConfiguration->installation;
    $own = $a['store']->storefrontState->publishedConfiguration->installation;
    $bLive = $b['store']->storefrontState->published_configuration_id;
    $payload = isolatedThemePayload($own);
    $this->actingAs($a['user']);
    $this->get(route('vendor.themes.edit', [$a['store']->slug, $foreign->id]))->assertNotFound();
    $this->put(route('vendor.themes.draft.save', [$a['store']->slug, $foreign->id]), $payload)->assertNotFound();
    $this->post(route('vendor.themes.preview.create', [$a['store']->slug, $foreign->id]), $payload)->assertNotFound();
    $this->post(route('vendor.themes.publish', [$a['store']->slug, $foreign->id]), publishIsolatedTheme($b['store'], $foreign))->assertNotFound();
    $this->post(route('vendor.themes.reset', [$a['store']->slug, $foreign->id]), ['lock_version' => 1, 'mode' => 'defaults'])->assertNotFound();
    $this->delete(route('vendor.themes.archive', [$a['store']->slug, $foreign->id]))->assertNotFound();
    $payload['pages'][0]['sections'][0]['settings']['items'] = [['mobile_image_asset_id' => $b['store']->themeAssets()->firstOrFail()->id]];
    $this->put(route('vendor.themes.draft.save', [$a['store']->slug, $own->id]), $payload)->assertSessionHasErrors('assets');
    expect($own->fresh()->draftConfiguration->lock_version)->toBe(1);
    $foreignConfig = $b['store']->storefrontState->publishedConfiguration;
    expect(fn () => app(ThemeDraftService::class)->newDefaultDraft($a['store'], $foreign, $a['user']->id))->toThrow(HttpException::class);
    expect(fn () => app(ThemePublicationService::class)->publish($a['store'], $foreign, 1, 1, fake()->uuid(), $a['user']->id))->toThrow(HttpException::class);
    expect(fn () => app(PublishedThemeResolver::class)->presentation($a['store'], $foreignConfig))->toThrow(HttpException::class);
    expect(fn () => app(SectionDataResolver::class)->page($a['store'], $foreignConfig, '__home__'))->toThrow(HttpException::class);
    expect(fn () => DB::table('storefront_states')->where('store_id', $a['store']->id)->update(['published_configuration_id' => $bLive]))->toThrow(QueryException::class);
    expect($b['store']->fresh()->storefrontState->published_configuration_id)->toBe($bLive);
});
