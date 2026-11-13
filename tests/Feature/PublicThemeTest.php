<?php

use App\Models\Theme;
use Database\Seeders\ThemeSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

it('lets guests browse available themes and explore each theme demo without creating stores', function () {
    $this->seed(ThemeSeeder::class);
    $this->get(route('themes'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Themes')->has('themes', 8));

    foreach (Theme::with('family')->get() as $theme) {
        $params = ['slug' => $theme->family->slug, 'version' => $theme->version];
        $this->get(route('themes.show', $params))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/ThemeDetails')->where('theme.id', $theme->id));
        $this->get(route('themes.preview', $params))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/ThemePreview')->where('theme.id', $theme->id));
        $frame = $this->get(route('themes.frame', $params))->assertOk();
        $frame->assertInertia(fn (Assert $page) => $page->component('Public/ThemePreviewFrame')
            ->where('publicThemePreview', true)->where('store.name', $theme->default_blueprint['sample_catalog']['brand'])
            ->where('previewTheme.tokens.primary', $theme->default_tokens['primary'])
            ->missing('store.id')->missing('store.user_id')->missing('store.tenant_id'));
        expect($frame->inertiaProps('demoProducts'))->not->toBeEmpty();
        expect($frame->inertiaProps('sections'))->not->toBeEmpty();
        $this->get(array_values($frame->inertiaProps('demoMedia'))[0])->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }
    $this->assertDatabaseCount('stores', 0);
    $this->assertDatabaseCount('theme_configurations', 0);
});

it('does not expose unavailable themes or unavailable families through any public endpoint', function () {
    $this->seed(ThemeSeeder::class);
    $fashion = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    $fashion->update(['status' => 'retired']);
    $kids = Theme::whereHas('family', fn ($query) => $query->where('slug', 'kids'))->firstOrFail();
    $kids->family->update(['is_available' => false]);

    $this->get(route('themes'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('themes', 6));
    foreach (['fashion', 'kids', 'unknown-theme'] as $slug) {
        foreach (['themes.show', 'themes.preview', 'themes.frame'] as $route) {
            $this->get(route($route, $slug))->assertNotFound();
        }
    }
    $this->get(route('themes.frame', ['slug' => 'commerce', 'version' => 'not-a-release']))->assertNotFound();
    $this->get(route('themes.media', ['slug' => 'fashion', 'filename' => 'fashion-clothing.jpg']))->assertNotFound();
});

it('strips private asset references and only serves bundled images belonging to the selected theme', function () {
    $this->seed(ThemeSeeder::class);
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    $blueprint = $theme->default_blueprint;
    $blueprint['home'][0]['settings']['image_asset_id'] = 999;
    $blueprint['home'][0]['settings']['items'] = [['mobile_image_asset_id' => 999, 'title' => 'Sample slide']];
    $theme->update(['default_blueprint' => $blueprint, 'default_tokens' => $theme->default_tokens + ['logo_asset_id' => 999, 'favicon_asset_id' => 999]]);

    $frame = $this->get(route('themes.frame', 'fashion'))->assertOk();
    $frame->assertInertia(fn (Assert $page) => $page->missing('previewTheme.tokens.logo_asset_id')
        ->missing('previewTheme.tokens.favicon_asset_id')->missing('sections.0.settings.items.0.mobile_image_asset_id'));
    expect($frame->inertiaProps('sections.0.settings.image_asset_id'))->toBe('fashion-clothing.jpg');
    $this->get(route('themes.media', ['slug' => 'fashion', 'filename' => 'furniture-chair.jpg']))->assertNotFound();
    $this->get(route('themes.media', ['slug' => 'fashion', 'filename' => '999']))->assertNotFound();
});
