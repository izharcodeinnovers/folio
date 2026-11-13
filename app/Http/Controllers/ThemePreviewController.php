<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveThemeDraftRequest;
use App\Models\PageSection;
use App\Models\SectionTemplate;
use App\Models\Store;
use App\Models\StorefrontPageVersion;
use App\Models\StoreTheme;
use App\Services\AccessService;
use App\Services\PublishedThemeResolver;
use App\Services\SectionDataResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ThemePreviewController extends Controller
{
    public function create(SaveThemeDraftRequest $request, Store $store, StoreTheme $installation): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'content', false);
        abort_unless($installation->store_id === $store->id && ! $installation->archived_at, 404);
        abort_unless($installation->draftConfiguration?->lock_version === (int) $request->validated('lock_version'), 409);
        $token = Str::random(64);
        Cache::put('theme-preview:'.hash('sha256', $token), [
            'store_id' => $store->id, 'user_id' => $request->user()->id,
            'installation_id' => $installation->id, 'draft_id' => $installation->draft_configuration_id,
            'snapshot' => $request->validated(),
        ], now()->addMinutes(15));

        return back()->with('previewUrl', route('vendor.themes.preview.show', [$store->slug, $token]));
    }

    public function show(Request $request, Store $store, string $token): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'content', false);
        $session = Cache::get('theme-preview:'.hash('sha256', $token));
        abort_unless($session && $session['store_id'] === $store->id && $session['user_id'] === $request->user()->id, 404);
        $installation = StoreTheme::where('store_id', $store->id)->findOrFail($session['installation_id']);
        abort_unless($installation->draft_configuration_id === $session['draft_id'], 410);
        $snapshot = $session['snapshot'];
        $pageData = collect($snapshot['pages'])->firstWhere('slug', $request->query('page', '__home__'));
        abort_unless($pageData, 404);
        $page = new StorefrontPageVersion($pageData);
        $page->slug = $pageData['slug'];
        $sections = collect($pageData['sections'] ?? [])->map(function ($entry) use ($store, $installation) {
            $template = SectionTemplate::whereKey($entry['template_id'])->whereHas('storeTypes', fn ($query) => $query->whereKey($store->store_type_id))->firstOrFail();
            abort_unless($installation->theme->sectionTemplates()->whereKey($template->id)->exists(), 422);
            $section = new PageSection(['stable_key' => $entry['stable_key'] ?? (string) Str::uuid(), 'enabled' => $entry['enabled'] ?? true, 'settings' => $entry['settings'] ?? [], 'source' => $entry['source'] ?? [], 'responsive' => $entry['responsive'] ?? []]);
            $section->setRelation('template', $template);

            return $section;
        });
        $page->setRelation('sections', $sections);
        $configuration = $installation->draftConfiguration;
        $configuration->setRelation('pages', collect([$page]));
        $content = app(SectionDataResolver::class)->page($store, $configuration, $page->slug, true);
        abort_unless($content, 404);
        $store->load('storeType');

        $previewTheme = app(PublishedThemeResolver::class)->previewPresentation($store, $snapshot);
        $previewTheme['theme'] = ['slug' => $installation->theme->family->slug];
        $response = Inertia::render('Storefront/ThemePage', ['store' => $store, 'content' => $content, 'preview' => true, 'previewTheme' => $previewTheme])->toResponse($request);
        foreach (['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer', 'Content-Security-Policy' => "frame-ancestors 'self'", 'X-Frame-Options' => 'SAMEORIGIN'] as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
