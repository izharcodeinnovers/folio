<?php

use App\Models\SectionTemplate;
use App\Services\ThemeRegistry;
use Database\Seeders\ThemeSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

beforeEach(fn () => $this->withoutVite());

it('adds a banner carousel to the draft and displays its published slides on the storefront', function () {
    $this->seed(ThemeSeeder::class);
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $installation = $store->storefrontState->publishedConfiguration->installation;

    $this->actingAs($fixture['user']);
    $editor = $this->get(route('vendor.themes.edit', [$store->slug, $installation->id]))->assertOk();
    $template = collect($editor->inertiaProps('templates'))->firstWhere('key', 'slider');

    expect($template)->not->toBeNull();
    expect($template['name'])->toBe('Banner Carousel');
    expect(ThemeRegistry::SECTIONS['slider'][0])->toBe('Banner Carousel');
    expect(SectionTemplate::where('key', 'slider')->count())->toBe(1);

    $draft = $editor->inertiaProps('draft');
    $payload = Arr::only($draft, ['lock_version', 'tokens', 'system_layouts', 'pages', 'menus']);
    foreach ($payload['pages'] as &$page) {
        unset($page['kind']);
        foreach ($page['sections'] as &$section) {
            unset($section['key']);
        }
        unset($section);
    }
    unset($page);

    $homePageIndex = array_search('__home__', array_column($payload['pages'], 'slug'), true);
    $sectionKey = (string) Str::uuid();
    $slideKey = (string) Str::uuid();
    $payload['pages'][$homePageIndex]['sections'][] = [
        'template_id' => $template['id'],
        'stable_key' => $sectionKey,
        'enabled' => true,
        'settings' => [
            'title' => 'Banner Carousel',
            'items' => [[
                'stable_key' => $slideKey,
                'enabled' => true,
                'title' => 'A brighter everyday',
                'subtitle' => 'New season arrivals',
                'description' => 'Discover considered pieces for every day.',
                'image_asset_id' => null,
                'desktop_image_asset_id' => null,
                'mobile_image_asset_id' => null,
                'alt_text' => 'New season collection',
                'button_label' => 'Shop now',
                'button_link' => '/products',
                'text_alignment' => 'left',
                'text_position' => 'left',
                'vertical_position' => 'center',
                'mobile_text_alignment' => 'left',
                'mobile_text_position' => 'center',
                'background_color' => '#17231f',
                'text_color' => '#ffffff',
                'overlay_opacity' => 0.22,
            ]],
            'autoplay' => false,
            'autoplay_speed' => 5000,
            'transition' => 'fade',
            'transition_duration' => 650,
            'show_arrows' => true,
            'show_dots' => true,
            'infinite_loop' => true,
            'desktop_height' => 520,
            'mobile_height' => 420,
            'full_width' => false,
        ],
        'source' => [],
        'responsive' => [],
    ];

    $this->put(route('vendor.themes.draft.save', [$store->slug, $installation->id]), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $draftConfiguration = $installation->fresh()->draftConfiguration;
    expect($draftConfiguration->pages()->whereHas('sections', fn ($query) => $query->where('stable_key', $sectionKey))->exists())->toBeTrue();
    $unpublishedStorefront = $this->get(route('shop.home', $store->slug))->assertOk();
    expect(collect($unpublishedStorefront->inertiaProps('content.sections'))->firstWhere('id', $sectionKey))->toBeNull();

    $this->post(route('vendor.themes.publish', [$store->slug, $installation->id]), [
        'generation' => 1,
        'lock_version' => 2,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $storefront = $this->get(route('shop.home', $store->slug))->assertOk();
    $carousel = collect($storefront->inertiaProps('content.sections'))->firstWhere('id', $sectionKey);

    expect($carousel['key'])->toBe('slider');
    expect($carousel['settings']['items'][0])->toMatchArray([
        'stable_key' => $slideKey,
        'title' => 'A brighter everyday',
        'button_label' => 'Shop now',
        'button_link' => '/products',
        'enabled' => true,
    ]);
});
