<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use App\Services\CommerceService;
use App\Services\FashionSampleAttributes;
use App\Services\ThemePresetMedia;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FashionVendorCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $store = User::where('email', 'izahar@codeinnovers.com')->first()?->store;
        if (! $store) {
            throw new RuntimeException('The vendor izahar@codeinnovers.com must own a store before seeding its fashion catalog.');
        }
        if ($store->storeType?->slug !== 'fashion' || $store->currency !== 'USD') {
            throw new RuntimeException('The target store must be a fashion store using USD prices.');
        }

        DB::transaction(function () use ($store): void {
            $store = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();

            $samples = app(FashionSampleAttributes::class);
            $attributes = $samples->definitions($store);

            foreach ($this->catalog() as $categorySlug => $categoryData) {
                $category = $store->categories()->firstOrCreate(['slug' => $categorySlug], [
                    'name' => $categoryData['name'],
                    'description' => $categoryData['description'],
                    'active' => true,
                ]);
                if ($category->name !== $categoryData['name']) {
                    throw new RuntimeException("Category slug {$categorySlug} already belongs to another collection.");
                }

                foreach ($categoryData['products'] as $productData) {
                    $existing = $store->products()->withTrashed()->where('slug', $productData['slug'])->first();
                    if ($existing) {
                        if (! $existing->trashed() && $existing->variants()->where('sku', 'like', 'CIF-'.$productData['code'].'-%')->exists()) {
                            $samples->assign($existing, $attributes, $productData, $categoryData['name']);
                        }

                        continue;
                    }

                    $product = $store->products()->create([
                        'category_id' => $category->id,
                        'name' => $productData['name'],
                        'slug' => $productData['slug'],
                        'description' => $productData['description'],
                        'type' => 'configurable',
                        'status' => 'published',
                        'featured' => $productData['featured'],
                        'image_path' => app(ThemePresetMedia::class)->productImage($store, $productData['image']),
                        'seo_title' => $productData['name'],
                        'seo_description' => $productData['description'],
                    ]);
                    $product->categories()->sync([$category->id]);
                    $samples->assign($product, $attributes, $productData, $categoryData['name']);

                    foreach ($productData['sizes'] as $size) {
                        $variant = $product->variants()->create([
                            'store_id' => $store->id,
                            'sku' => 'CIF-'.$productData['code'].'-'.$size,
                            'name' => $size === 'OS' ? 'One size / '.$productData['color'] : $size.' / '.$productData['color'],
                            'options' => ['size' => $size === 'OS' ? 'One size' : $size, 'color' => $productData['color']],
                            'price_minor' => $productData['price_minor'],
                            'weight_grams' => $productData['weight_grams'],
                            'reserved' => 0,
                            'reorder_point' => 3,
                            'active' => true,
                        ]);
                        app(CommerceService::class)->adjust($variant, 12, 'Sample catalog opening stock', null);
                    }
                }
            }
        }, 3);

        $this->command?->info('Fashion categories, products and sample attributes are ready for izahar@codeinnovers.com. Existing catalog edits were preserved.');
    }

    /**
     * Prices are USD cents. Images are bundled fashion editorial photographs.
     *
     * @return array<string, array{name: string, description: string, products: list<array{code: string, name: string, slug: string, description: string, price_minor: int, weight_grams: int, color: string, sizes: list<string>, image: string, featured: bool}>}>
     */
    private function catalog(): array
    {
        return [
            'men' => ['name' => 'Men', 'description' => 'Versatile shirts, trousers, and layers for everyday wear.', 'products' => [
                ['code' => '001', 'name' => 'Oxford Cotton Shirt', 'slug' => 'ci-fashion-oxford-cotton-shirt', 'description' => 'A breathable cotton Oxford shirt in pale blue with a button-down collar and regular fit. Machine wash cold.', 'price_minor' => 4900, 'weight_grams' => 350, 'color' => 'Pale Blue', 'sizes' => ['S', 'M', 'L', 'XL'], 'image' => 'fashion-clothing.jpg', 'featured' => true],
                ['code' => '002', 'name' => 'Relaxed Fit Chinos', 'slug' => 'ci-fashion-relaxed-fit-chinos', 'description' => 'Midweight cotton twill chinos in stone with a straight, relaxed leg and practical side pockets. Machine wash cold.', 'price_minor' => 6900, 'weight_grams' => 550, 'color' => 'Stone', 'sizes' => ['S', 'M', 'L', 'XL'], 'image' => 'fashion-clothing.jpg', 'featured' => false],
                ['code' => '003', 'name' => 'Merino Crewneck Sweater', 'slug' => 'ci-fashion-merino-crewneck-sweater', 'description' => 'A soft, fine-gauge merino wool sweater in charcoal with ribbed cuffs and hem. Hand wash or dry clean.', 'price_minor' => 8900, 'weight_grams' => 400, 'color' => 'Charcoal', 'sizes' => ['S', 'M', 'L', 'XL'], 'image' => 'fashion-clothing.jpg', 'featured' => false],
            ]],
            'women' => ['name' => 'Women', 'description' => 'Easy dresses, considered basics, and denim for every day.', 'products' => [
                ['code' => '004', 'name' => 'Linen Blend Midi Dress', 'slug' => 'ci-fashion-linen-blend-midi-dress', 'description' => 'A relaxed midi dress in natural linen blend with a tie waist and side pockets. Machine wash gentle.', 'price_minor' => 8900, 'weight_grams' => 450, 'color' => 'Natural', 'sizes' => ['XS', 'S', 'M', 'L'], 'image' => 'fashion-clothing.jpg', 'featured' => true],
                ['code' => '005', 'name' => 'Ribbed Cotton Tee', 'slug' => 'ci-fashion-ribbed-cotton-tee', 'description' => 'A soft ribbed cotton crewneck tee in ivory with a close, comfortable fit. Machine wash cold.', 'price_minor' => 2900, 'weight_grams' => 220, 'color' => 'Ivory', 'sizes' => ['XS', 'S', 'M', 'L'], 'image' => 'fashion-clothing.jpg', 'featured' => false],
                ['code' => '006', 'name' => 'High Rise Straight Jeans', 'slug' => 'ci-fashion-high-rise-straight-jeans', 'description' => 'Classic high-rise straight-leg denim in a medium indigo wash, with five pockets and a zip fly. Machine wash inside out.', 'price_minor' => 7900, 'weight_grams' => 650, 'color' => 'Indigo', 'sizes' => ['XS', 'S', 'M', 'L'], 'image' => 'fashion-clothing.jpg', 'featured' => false],
            ]],
            'kids' => ['name' => 'Kids', 'description' => 'Comfortable, durable clothes made for play and movement.', 'products' => [
                ['code' => '007', 'name' => 'Organic Cotton Kids Tee', 'slug' => 'ci-fashion-organic-cotton-kids-tee', 'description' => 'A soft organic cotton jersey tee in sky blue with a crew neck and easy fit. Machine wash cold.', 'price_minor' => 1900, 'weight_grams' => 160, 'color' => 'Sky Blue', 'sizes' => ['4Y', '6Y', '8Y', '10Y'], 'image' => 'fashion-clothing.jpg', 'featured' => true],
                ['code' => '008', 'name' => 'Kids Fleece Zip Hoodie', 'slug' => 'ci-fashion-kids-fleece-zip-hoodie', 'description' => 'A warm cotton-blend fleece hoodie in forest green with a full zip and front pockets. Machine wash cold.', 'price_minor' => 3900, 'weight_grams' => 340, 'color' => 'Forest Green', 'sizes' => ['4Y', '6Y', '8Y', '10Y'], 'image' => 'fashion-clothing.jpg', 'featured' => false],
            ]],
            'footwear' => ['name' => 'Footwear', 'description' => 'Comfortable shoes for workdays and weekends.', 'products' => [
                ['code' => '009', 'name' => 'Leather Court Sneakers', 'slug' => 'ci-fashion-leather-court-sneakers', 'description' => 'Low-top white leather sneakers with a cushioned insole and durable rubber cupsole. Wipe clean.', 'price_minor' => 9900, 'weight_grams' => 900, 'color' => 'White', 'sizes' => ['US7', 'US8', 'US9', 'US10'], 'image' => 'fashion-shoes.jpg', 'featured' => true],
                ['code' => '010', 'name' => 'Canvas Low Top Trainers', 'slug' => 'ci-fashion-canvas-low-top-trainers', 'description' => 'Breathable black canvas trainers with a flexible sole and cotton laces. Spot clean.', 'price_minor' => 5900, 'weight_grams' => 750, 'color' => 'Black', 'sizes' => ['US7', 'US8', 'US9', 'US10'], 'image' => 'fashion-shoes.jpg', 'featured' => false],
            ]],
            'bags-accessories' => ['name' => 'Bags & Accessories', 'description' => 'Practical finishing pieces for daily use and travel.', 'products' => [
                ['code' => '011', 'name' => 'Recycled Canvas Tote', 'slug' => 'ci-fashion-recycled-canvas-tote', 'description' => 'A sturdy recycled-canvas tote in natural beige with reinforced handles and an interior pocket. Spot clean.', 'price_minor' => 2900, 'weight_grams' => 400, 'color' => 'Natural', 'sizes' => ['OS'], 'image' => 'fashion-bag.jpg', 'featured' => true],
                ['code' => '012', 'name' => 'Pebbled Crossbody Bag', 'slug' => 'ci-fashion-pebbled-crossbody-bag', 'description' => 'A compact black pebbled-finish crossbody bag with an adjustable strap, zip closure, and two interior pockets. Wipe clean.', 'price_minor' => 7900, 'weight_grams' => 550, 'color' => 'Black', 'sizes' => ['OS'], 'image' => 'fashion-bag.jpg', 'featured' => false],
            ]],
        ];
    }
}
