<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\SectionTemplate;
use App\Models\Store;
use App\Models\StorefrontPage;
use App\Models\Theme;
use App\Services\AssignDefaultStoreTheme;
use App\Services\ThemeDraftService;
use App\Services\ThemeRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('themes:backfill {--dry-run : Report without writing} {--store= : Store ID or slug} {--check : Report missing active theme states}')]
#[Description('Assign versioned storefront themes and import existing tenant content')]
class BackfillStorefrontThemes extends Command
{
    public function handle(): int
    {
        if ($this->option('check')) {
            $missing = Store::whereDoesntHave('storefrontState')->count();
            $this->line("Stores missing a published theme state: {$missing}");

            return $missing ? self::FAILURE : self::SUCCESS;
        }
        if (! $this->option('dry-run')) {
            app(ThemeRegistry::class)->seedDefaults();
        }
        $query = Store::query()->with('storeType')->whereDoesntHave('storefrontState');
        if ($filter = $this->option('store')) {
            $query->where(fn ($q) => $q->where('id', $filter)->orWhere('slug', $filter));
        }
        $count = 0;
        $query->chunkById(50, function ($stores) use (&$count): void {
            foreach ($stores as $store) {
                $count++;
                $legacyCount = Page::where('store_id', $store->id)->count();
                if ($this->option('dry-run')) {
                    $this->line("Would backfill store {$store->id} ({$store->slug}); {$legacyCount} content records.");

                    continue;
                }
                DB::transaction(function () use ($store): void {
                    Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
                    if ($store->storefrontState()->exists()) {
                        return;
                    }
                    $legacy = $store->theme;
                    $slug = $store->storeType?->slug === 'restaurant' && $legacy === 'fashion' ? 'restaurant' : $legacy;
                    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', $slug))->whereHas('storeTypes', fn ($query) => $query->whereKey($store->store_type_id))->where('status', 'available')->first();
                    $state = app(AssignDefaultStoreTheme::class)->handle($store, $theme, true);
                    $sealed = $state->publishedConfiguration;
                    $home = $sealed->pages()->where('slug', '__home__')->firstOrFail();
                    $position = $home->sections()->count();
                    foreach (Page::where('store_id', $store->id)->orderBy('id')->get() as $legacyPage) {
                        $sectionKey = match ($legacyPage->type) {
                            'hero' => 'hero', 'banner' => 'promotion', 'testimonial', 'feature', 'footer' => 'custom_content', default => null
                        };
                        if ($sectionKey) {
                            $template = SectionTemplate::where('key', $sectionKey)->where('version', 1)->firstOrFail();
                            PageSection::create(['store_id' => $store->id, 'configuration_id' => $sealed->id, 'page_version_id' => $home->id, 'section_template_id' => $template->id, 'stable_key' => (string) Str::uuid(), 'position' => $position++, 'enabled' => $legacyPage->status === 'published', 'visible_from' => $legacyPage->published_at, 'settings' => ['title' => $legacyPage->title, 'description' => $legacyPage->body], 'source' => [], 'responsive' => []]);

                            continue;
                        }
                        if (! in_array($legacyPage->type, ['page', 'blog'], true)) {
                            continue;
                        }
                        $identity = StorefrontPage::firstOrCreate(['store_id' => $store->id, 'stable_key' => 'legacy-'.$legacyPage->id], ['kind' => $legacyPage->type === 'blog' ? 'journal' : 'custom', 'legacy_page_id' => $legacyPage->id]);
                        $slug = Str::slug($legacyPage->slug);
                        if ($slug === '' || $sealed->pages()->where('slug', $slug)->exists()) {
                            $slug = 'legacy-'.$legacyPage->id;
                        }
                        $version = $sealed->pages()->create(['store_id' => $store->id, 'storefront_page_id' => $identity->id, 'title' => $legacyPage->title, 'slug' => $slug, 'visibility' => $legacyPage->status === 'published' ? 'published' : 'hidden', 'visible_from' => $legacyPage->published_at, 'seo_title' => $legacyPage->seo_title, 'seo_description' => $legacyPage->seo_description, 'locale' => $legacyPage->locale ?? $store->locale]);
                        $template = SectionTemplate::where('key', 'custom_content')->where('version', 1)->firstOrFail();
                        $version->sections()->create(['store_id' => $store->id, 'configuration_id' => $sealed->id, 'section_template_id' => $template->id, 'stable_key' => (string) Str::uuid(), 'position' => 0, 'settings' => ['title' => $legacyPage->title, 'body' => $legacyPage->body], 'source' => [], 'responsive' => []]);
                    }
                    $sealed->update(['content_hash' => hash('sha256', json_encode($sealed->load('pages.sections')->toArray(), JSON_THROW_ON_ERROR))]);
                    $installation = $sealed->installation;
                    $freshDraft = app(ThemeDraftService::class)->cloneConfiguration($sealed, $store->user_id);
                    $installation->update(['draft_configuration_id' => $freshDraft->id]);
                }, 3);
                $this->line("Backfilled store {$store->id} ({$store->slug}).");
            }
        });
        $this->info("Processed {$count} store(s).");

        return self::SUCCESS;
    }
}
