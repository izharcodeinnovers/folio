<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\PublishedThemeResolver;
use App\Services\SectionDataResolver;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontPageController extends Controller
{
    public function show(Store $store, string $slug): Response|RedirectResponse
    {
        abort_unless($store->hasPublicStorefront(), 404);
        $configuration = app(PublishedThemeResolver::class)->configuration($store);
        abort_unless($configuration, 404);
        $page = app(SectionDataResolver::class)->page($store, $configuration, $slug);
        if (! $page) {
            $redirect = $configuration->redirects()->where('from_slug', $slug)->first();
            if ($redirect) {
                $target = $configuration->pages->firstWhere('storefront_page_id', $redirect->target_page_id);
                if ($target && $target->visibility === 'published' && (! $target->visible_from || $target->visible_from->isPast())) {
                    return redirect()->route('shop.page', [$store->slug, $target->slug], 301);
                }
            }
        }
        abort_unless($page && $slug !== '__home__', 404);

        return Inertia::render('Storefront/ThemePage', ['store' => $store->load('storeType'), 'content' => $page]);
    }
}
