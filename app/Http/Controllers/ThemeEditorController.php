<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveThemeDraftRequest;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Services\AccessService;
use App\Services\ThemeDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ThemeEditorController extends Controller
{
    public function menu(Request $request, Store $store, string $section): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'content', false);
        $installation = $store->storefrontState?->publishedConfiguration?->installation;
        abort_unless($installation, 404, 'Install and publish a theme before managing menus.');

        return $this->edit($request, $store, $installation)->with('menuSection', $section);
    }

    public function lookup(Request $request, Store $store): JsonResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'content', false);
        $data = $request->validate(['type' => ['required', 'in:product,category'], 'search' => ['nullable', 'string', 'max:100']]);
        $query = $data['type'] === 'product' ? $store->products()->where('status', 'published') : $store->categories()->where('active', true);
        $items = $query->when($data['search'] ?? null, fn ($query) => $query->where('name', 'like', '%'.$data['search'].'%'))->orderBy('name')->limit(25)->get(['id', 'name']);

        return response()->json($items)->header('Cache-Control', 'private, no-store');
    }

    public function edit(Request $request, Store $store, StoreTheme $installation): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'content', false);
        abort_unless($installation->store_id === $store->id && ! $installation->archived_at, 404);
        $draft = $installation->draftConfiguration()->with(['pages.page', 'pages.sections.template', 'menus.items'])->firstOrFail();
        $templates = $installation->theme->sectionTemplates()->where('status', 'available')->whereHas('storeTypes', fn ($query) => $query->whereKey($store->store_type_id))->get(['section_templates.id', 'key', 'name', 'description', 'default_settings', 'field_schema']);

        return Inertia::render('Vendor/Themes/Editor', [
            'store' => $store, 'installation' => $installation->load('theme.family')->only(['id', 'name', 'theme']),
            'generation' => $store->storefrontState?->generation,
            'draft' => ['id' => $draft->id, 'lock_version' => $draft->lock_version, 'tokens' => $draft->tokens, 'system_layouts' => $draft->system_layouts,
                'pages' => $draft->pages->map(fn ($page) => ['page_id' => $page->storefront_page_id, 'kind' => $page->page->kind, 'title' => $page->title, 'slug' => $page->slug, 'visibility' => $page->visibility, 'visible_from' => $page->visible_from, 'seo_title' => $page->seo_title, 'seo_description' => $page->seo_description, 'robots_noindex' => $page->robots_noindex, 'layout_key' => $page->layout_key,
                    'sections' => $page->sections->map(fn ($section) => ['stable_key' => $section->stable_key, 'template_id' => $section->section_template_id, 'key' => $section->template->key, 'enabled' => $section->enabled, 'visible_from' => $section->visible_from, 'visible_until' => $section->visible_until, 'settings' => $section->settings, 'source' => $section->source, 'responsive' => $section->responsive])->all()])->all(),
                'menus' => $draft->menus->map(fn ($menu) => ['key' => $menu->key, 'name' => $menu->name, 'items' => $this->menuItems($menu->items)])->all()],
            'templates' => $templates->map(fn ($template) => $template->only(['id', 'key', 'name', 'description', 'field_schema']) + [
                'default_settings' => $installation->theme->sectionDefaults($template),
                'allowed_layouts' => json_decode($template->pivot->allowed_layouts ?? '["standard"]', true),
            ]),
            'assets' => $store->themeAssets()->where('processing_status', 'ready')->latest()->limit(100)->get(['id', 'uuid', 'original_name', 'alt_text', 'width', 'height']),
            'canPublish' => $this->canPublish($request, $store),
        ]);
    }

    public function save(SaveThemeDraftRequest $request, Store $store, StoreTheme $installation): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'content');
        abort_unless($installation->store_id === $store->id && ! $installation->archived_at, 404);
        app(ThemeDraftService::class)->save($store, $installation, $request->validated(), $request->user()->id);
        app(AccessService::class)->audit($store, 'theme.draft.saved', (string) $installation->id);

        return back()->with('success', 'Draft saved. The live storefront is unchanged.');
    }

    private function canPublish(Request $request, Store $store): bool
    {
        try {
            app(AccessService::class)->store($request->user(), $store, 'settings', false);

            return true;
        } catch (HttpException) {
            return false;
        }
    }

    private function menuItems($items, ?int $parentId = null): array
    {
        return $items->filter(fn ($item) => $item->parent_id === $parentId)->sortBy('position')->map(fn ($item) => [
            'label' => $item->label, 'target_type' => $item->target_type, 'target' => $item->target,
            'enabled' => $item->enabled, 'open_in_new_tab' => $item->open_in_new_tab,
            'children' => $this->menuItems($items, $item->id),
        ])->values()->all();
    }
}
