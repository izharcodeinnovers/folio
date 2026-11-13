<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Plan;
use App\Models\Store;
use App\Models\StorefrontPage;
use App\Models\Subscription;
use App\Models\Theme;
use App\Models\ThemeConfiguration;
use App\Models\User;
use App\Services\AssignDefaultStoreTheme;
use App\Services\ProvisionTenant;
use App\Services\SeededThemeCatalog;
use App\Services\ThemeCompatibilityService;
use App\Services\ThemeDraftService;
use App\Services\ThemePublicationService;
use App\Services\ThemeRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VendorStorefrontSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call(ThemeSeeder::class);
        if (! User::where('email', 'vendor@example.com')->exists()) {
            $this->call(DefaultUsersSeeder::class);
        }
        $vendor = User::where('email', 'vendor@example.com')->firstOrFail();
        $store = app(ProvisionTenant::class)->handle($vendor, 'Default Store');
        $this->seedStore($store, app(ThemeRegistry::class)->defaultFor($store->storeType));
        foreach ($store->storeThemes()->with(['theme', 'draftConfiguration'])->get() as $installation) {
            if ($installation->draftConfiguration?->state === 'draft') {
                app(SeededThemeCatalog::class)->restoreLegacyHomepage($store, $installation->theme, $installation->draftConfiguration);
            }
        }
    }

    public function seedStore(Store $store, Theme $theme): void
    {
        abort_unless(app(ThemeCompatibilityService::class)->canInstall($store, $theme), 422);

        DB::transaction(function () use ($store, $theme): void {
            $store = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            if ($store->themePublications()->where('action', 'seed')->exists()) {
                return;
            }

            $profile = $theme->default_blueprint['sample_catalog'];
            $restaurant = $theme->renderer_key === 'restaurant';
            if (! $store->tenant->subscriptions()->exists()) {
                $plan = Plan::firstOrCreate(['code' => 'local-storefront-demo', 'version' => 1], [
                    'name' => 'Local storefront demo', 'amount_minor' => 0, 'currency' => 'USD',
                    'interval' => 'month', 'trial_days' => 30, 'active' => false,
                    'entitlements' => ['products' => 100, 'orders' => 1000, 'stores' => 1, 'staff' => 5],
                ]);
                Subscription::create(['tenant_id' => $store->tenant_id, 'plan_id' => $plan->id, 'status' => 'trialing', 'terms' => $plan->toArray(), 'period_start' => now(), 'period_end' => now()->addDays(30)]);
            }
            $store->update([
                'name' => $store->name === 'Default Store' ? $profile['brand'] : $store->name,
                'status' => 'published', 'currency' => 'USD', 'currency_exponent' => 2,
                'settings' => array_replace([
                    'tagline' => $profile['tagline'], 'support_email' => 'vendor@example.com',
                    'phone' => '+1 202 555 0148', 'address' => '24 Market Lane, Portland, OR 97205',
                    'guest_checkout' => true, 'minimum_order_minor' => 0, 'payment_methods' => ['offline', 'cod'],
                ], $store->settings ?? []),
            ]);
            $catalog = app(SeededThemeCatalog::class)->ensure($store, $theme);
            $categories = $catalog['categories'];
            $store->shippingMethods()->firstOrCreate(['name' => $restaurant ? 'Local delivery' : 'Standard delivery'], [
                'charge_type' => 'flat', 'rate_minor' => 500, 'free_above_minor' => 7500,
                'delivery_estimate' => $restaurant ? '45–60 minutes' : '3–5 business days', 'active' => true,
            ]);
            $store->coupons()->firstOrCreate(['code' => 'WELCOME10'], ['type' => 'percent', 'value' => 1000, 'minimum_minor' => 2000, 'active' => true]);
            $store->faqs()->firstOrCreate(['question' => 'When will my order arrive?'], ['answer' => $restaurant ? 'Local delivery usually takes 45–60 minutes. Contact us for current kitchen timings.' : 'Standard delivery usually takes 3–5 business days. Delivery is free on orders of $75 or more.', 'position' => 0, 'active' => true]);
            $store->customers()->firstOrCreate(['email' => 'customer@example.com'], ['name' => 'Default Customer', 'password' => Str::random(48), 'status' => 'active', 'email_verified_at' => now()]);
            app(SeededThemeCatalog::class)->activate($store, $theme);

            app(AssignDefaultStoreTheme::class)->handle($store);
            $state = $store->storefrontState()->lockForUpdate()->firstOrFail();
            $installation = $store->storeThemes()->firstOrCreate(['theme_id' => $theme->id], ['name' => $theme->name, 'installed_by' => $store->user_id]);
            $draft = app(ThemeDraftService::class)->newDefaultDraft($store, $installation, $store->user_id);
            $installation->update(['draft_configuration_id' => $draft->id, 'archived_at' => null]);
            $this->seedPagesAndNavigation($store, $draft, $profile, $categories);

            app(ThemePublicationService::class)->publish($store, $installation, $state->generation, $draft->lock_version, (string) Str::uuid(), $store->user_id, 'seed');
        }, 3);
    }

    /** @param array{brand: string, story: string} $profile
     * @param  list<Category>  $categories
     */
    private function seedPagesAndNavigation(Store $store, ThemeConfiguration $draft, array $profile, array $categories): void
    {
        $template = $draft->installation->theme->sectionTemplates()->where('key', 'custom_content')->firstOrFail();
        $about = StorefrontPage::firstOrCreate(['store_id' => $store->id, 'stable_key' => 'demo-about'], ['kind' => 'custom', 'created_by' => $store->user_id]);
        $page = $draft->pages()->create(['store_id' => $store->id, 'storefront_page_id' => $about->id, 'title' => 'Our story', 'slug' => 'our-story', 'visibility' => 'published', 'locale' => $store->locale, 'seo_title' => 'About '.$store->name, 'seo_description' => $profile['story']]);
        $page->sections()->create(['store_id' => $store->id, 'configuration_id' => $draft->id, 'section_template_id' => $template->id, 'stable_key' => (string) Str::uuid(), 'position' => 0, 'settings' => ['title' => $store->name, 'body' => $profile['story'], 'layout' => 'standard', 'spacing' => 'large'], 'source' => [], 'responsive' => []]);
        foreach ($draft->menus()->get() as $menu) {
            $items = [
                ['label' => 'Home', 'target_type' => 'route', 'target' => ['name' => 'home']],
                ['label' => 'Shop', 'target_type' => 'route', 'target' => ['name' => 'products']],
                ['label' => 'Our story', 'target_type' => 'page', 'target' => ['id' => $about->id]],
            ];
            if ($menu->key === 'header') {
                foreach ($categories as $category) {
                    $items[] = ['label' => $category->name, 'target_type' => 'category', 'target' => ['id' => $category->id]];
                }
            } else {
                $items[] = ['label' => 'Contact us', 'target_type' => 'email', 'target' => ['value' => $store->settings['support_email']]];
            }
            foreach ($items as $position => $item) {
                $menu->items()->create($item + ['store_id' => $store->id, 'configuration_id' => $draft->id, 'position' => $position, 'enabled' => true]);
            }
        }
    }
}
