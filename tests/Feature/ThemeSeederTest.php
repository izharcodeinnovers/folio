<?php

use App\Models\StoreType;
use App\Models\Theme;
use App\Models\User;
use App\Services\ProvisionTenant;
use Database\Seeders\ThemeSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withoutVite());

function seededThemePayload(array $draft): array
{
    $draft = Arr::only($draft, ['lock_version', 'tokens', 'system_layouts', 'pages', 'menus']);
    foreach ($draft['pages'] as &$page) {
        unset($page['kind']);
        foreach ($page['sections'] as &$section) {
            unset($section['key']);
        }
        unset($section);
    }
    unset($page);

    return $draft;
}

it('seeds the complete catalogue repeatedly without changing merchant drafts or the chosen store type default', function () {
    $this->seed(ThemeSeeder::class);
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $state = $store->storefrontState;
    $draft = $state->publishedConfiguration->installation->draftConfiguration;
    $draft->update(['tokens' => array_replace($draft->tokens, ['primary' => '#123456'])]);
    $fashion = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    DB::table('store_type_theme_defaults')->where('store_type_id', $store->store_type_id)->update(['theme_id' => $fashion->id]);
    $themeIds = Theme::orderBy('id')->pluck('id')->all();

    $this->seed(ThemeSeeder::class);

    expect(Theme::orderBy('id')->pluck('id')->all())->toBe($themeIds);
    $this->assertDatabaseCount('themes', 8);
    $this->assertDatabaseCount('theme_families', 8);
    $this->assertDatabaseCount('section_templates', 15);
    $this->assertDatabaseHas('store_type_theme_defaults', ['store_type_id' => $store->store_type_id, 'theme_id' => $fashion->id]);
    expect($draft->fresh()->tokens['primary'])->toBe('#123456');
    expect($store->fresh()->storefrontState->published_configuration_id)->toBe($state->published_configuration_id);
});

it('installs editable theme presets and publishes the selected display settings', function (string $slug, string $type, string $sectionKey, int $columns, string $layout, string $ratio) {
    $this->seed(ThemeSeeder::class);
    $owner = User::factory()->create();
    $store = app(ProvisionTenant::class)->handle($owner, 'Theme Store', StoreType::where('slug', $type)->firstOrFail());
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', $slug))->firstOrFail();
    $this->actingAs($owner)->post(route('vendor.themes.install', $store->slug), ['theme_id' => $theme->id])->assertRedirect()->assertSessionHasNoErrors();
    $installation = $store->storeThemes()->where('theme_id', $theme->id)->firstOrFail();
    $response = $this->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertOk();
    $template = collect($response->inertiaProps('templates'))->firstWhere('key', $sectionKey);
    expect($template['default_settings'])->toMatchArray(['columns' => $columns, 'layout' => $layout]);
    expect($template['allowed_layouts'])->toContain($layout);
    expect($response->inertiaProps('draft.tokens.product_ratio'))->toBe($ratio);

    $payload = seededThemePayload($response->inertiaProps('draft'));
    $sectionIndex = collect($payload['pages'][0]['sections'])->search(fn ($section) => $section['template_id'] === $template['id']);
    expect($sectionIndex)->not->toBeFalse();
    $payload['pages'][0]['sections'][$sectionIndex]['settings']['limit'] = 2;
    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertRedirect()->assertSessionHasNoErrors();

    $published = $store->fresh()->storefrontState->publishedConfiguration;
    expect($published->installation->theme_id)->toBe($theme->id);
    expect($published->pages->firstWhere('slug', '__home__')->sections->firstWhere('section_template_id', $template['id'])->settings)
        ->toMatchArray(['columns' => $columns, 'layout' => $layout, 'limit' => 2]);
})->with([
    'commerce' => ['commerce', 'general-store', 'categories', 4, 'standard', 'square'],
    'grocery' => ['grocery', 'grocery', 'categories', 5, 'grid', 'square'],
    'fashion' => ['fashion', 'fashion', 'categories', 3, 'split', 'portrait'],
    'electronics' => ['electronics', 'electronics', 'categories', 4, 'grid', 'landscape'],
    'furniture' => ['furniture', 'general-store', 'categories', 3, 'split', 'landscape'],
    'kids' => ['kids', 'general-store', 'categories', 3, 'standard', 'square'],
    'restaurant' => ['restaurant', 'restaurant', 'restaurant_menu', 2, 'split', 'square'],
    'manti' => ['manti', 'restaurant', 'restaurant_menu', 2, 'split', 'square'],
]);

it('renders only the store categories requested by the saved theme configuration', function () {
    $this->seed(ThemeSeeder::class);
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $first = $store->categories()->create(['name' => 'A collection', 'slug' => 'a-collection', 'description' => 'Our first collection', 'active' => true]);
    $store->categories()->create(['name' => 'B collection', 'slug' => 'b-collection', 'active' => true]);
    $store->categories()->create(['name' => 'Hidden collection', 'slug' => 'hidden', 'active' => false]);
    $other = commerceFixture();
    $other['store']->categories()->create(['name' => 'A foreign collection', 'slug' => 'foreign', 'active' => true]);
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $this->actingAs($fixture['user']);
    $response = $this->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertOk();
    $payload = seededThemePayload($response->inertiaProps('draft'));
    $categoryTemplate = collect($response->inertiaProps('templates'))->firstWhere('key', 'categories');
    $sectionIndex = collect($payload['pages'][0]['sections'])->search(fn ($section) => $section['template_id'] === $categoryTemplate['id']);
    $payload['pages'][0]['sections'][$sectionIndex]['settings'] = ['layout' => 'split', 'columns' => 1, 'limit' => 1];
    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertSessionHasNoErrors();
    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), ['generation' => 1, 'lock_version' => 2, 'idempotency_key' => fake()->uuid()])->assertSessionHasNoErrors();

    $home = $this->get(route('shop.home', $store->slug))->assertOk();
    $categories = collect($home->inertiaProps('content.sections'))->firstWhere('key', 'categories');
    expect($categories['settings'])->toMatchArray(['layout' => 'split', 'columns' => 1, 'limit' => 1]);
    expect($categories['data']['categories'])->toHaveCount(1);
    expect($categories['data']['categories'][0])->toMatchArray(['id' => $first->id, 'description' => 'Our first collection']);
});

it('rejects a layout that the selected theme does not support', function () {
    $this->seed(ThemeSeeder::class);
    $owner = User::factory()->create();
    $store = app(ProvisionTenant::class)->handle($owner, 'Grocery Store', StoreType::where('slug', 'grocery')->firstOrFail());
    $installation = $store->storefrontState->publishedConfiguration->installation;
    $response = $this->actingAs($owner)->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertOk();
    $payload = seededThemePayload($response->inertiaProps('draft'));
    $template = collect($response->inertiaProps('templates'))->firstWhere('key', 'categories');
    $index = collect($payload['pages'][0]['sections'])->search(fn ($section) => $section['template_id'] === $template['id']);
    $payload['pages'][0]['sections'][$index]['settings']['layout'] = 'split';

    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)->assertUnprocessable();
    expect($installation->draftConfiguration->lock_version)->toBe(1);
});
