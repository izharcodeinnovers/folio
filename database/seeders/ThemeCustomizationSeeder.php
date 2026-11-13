<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ThemeCustomizationSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ThemeSeeder::class);
    }

    /**
     * Sample prices are USD minor units. Bundled photographs originate from images.unsplash.com.
     *
     * @return array{brand: string, tagline: string, hero: string, story: string, categories: array<string, array{description: string, image: string, products: list<array{0: string, 1: int, 2: string}>}>}
     */
    public function profile(string $theme): array
    {
        return match ($theme) {
            'commerce' => [
                'brand' => 'Everyday & Co.', 'tagline' => 'Thoughtful essentials for the everyday.',
                'hero' => 'Little things. Better days.',
                'story' => 'From the first coffee to the last page, make room for objects you will reach for every day. Explore useful pieces with considered details and enduring appeal.',
                'categories' => [
                    'Kitchen & Coffee' => ['description' => 'Slow mornings start with a favorite cup.', 'image' => 'commerce-mug.jpg', 'products' => [['Stoneware Coffee Mug', 1800, 'A 350 ml glazed stoneware mug with a comfortable handle. Dishwasher and microwave safe.'], ['Breakfast Mug Set', 3200, 'Two generous stoneware mugs for coffee, tea, and unhurried mornings.']]],
                    'Bags & Travel' => ['description' => 'Practical companions for the daily commute.', 'image' => 'commerce-bag.jpg', 'products' => [['Everyday Canvas Backpack', 6800, 'A sturdy canvas daypack with adjustable straps and a padded laptop pocket.'], ['Weekend Daypack', 5400, 'A lightweight everyday pack with a zipped front pocket and comfortable straps.']]],
                    'Paper & Desk' => ['description' => 'A fresh page for plans, sketches, and good ideas.', 'image' => 'commerce-notebook.jpg', 'products' => [['Linen Cover Notebook', 1600, 'An A5 notebook with 160 ruled pages, a ribbon marker, and a tactile cloth cover.'], ['Daily Notes Journal', 2200, 'An undated journal with room for priorities, reflections, and everyday notes.']]],
                    'Home Fragrance' => ['description' => 'Warm details that make a room feel like home.', 'image' => 'commerce-candle.jpg', 'products' => [['Amber Glass Candle', 2400, 'A 180 g soy wax candle with amber and cedar notes. Trim the wick before each use.'], ['Quiet Evening Candle', 2800, 'A softly scented soy wax candle with lavender and sandalwood notes.']]],
                ],
            ],
            'grocery' => [
                'brand' => 'Green Basket Market', 'tagline' => 'Fresh ingredients for everyday cooking.',
                'hero' => 'A fresh start for your kitchen.',
                'story' => 'Build your weekly basket with crisp produce, bakery favorites, and greens ready for the table. Simple ingredients, delicious possibilities.',
                'categories' => [
                    'Fresh Fruit' => ['description' => 'Juicy fruit for lunchboxes and fruit bowls.', 'image' => 'grocery-apples.jpg', 'products' => [['Orchard Apples · 1 kg', 450, 'Crisp dessert apples for everyday snacking and baking. Wash before eating.'], ['Family Apple Box · 2 kg', 800, 'A generous box of seasonal apples for family breakfasts, lunches, and bakes.']]],
                    'Bakery' => ['description' => 'Everyday loaves with a golden crust.', 'image' => 'grocery-bread.jpg', 'products' => [['Country Sourdough · 600 g', 650, 'A slow-fermented loaf with a crisp crust and soft crumb. Contains wheat.'], ['Rustic Wheat Loaf · 500 g', 525, 'A versatile wheat loaf for toast and sandwiches. Contains wheat.']]],
                    'Salad & Greens' => ['description' => 'Colorful leaves for quick lunches and fresh sides.', 'image' => 'grocery-greens.jpg', 'products' => [['Garden Salad Mix · 200 g', 375, 'Tender seasonal salad leaves. Keep refrigerated and wash before use.'], ['Family Salad Bowl · 400 g', 625, 'Crisp leaves and vegetables for easy sharing. Dressing sold separately.']]],
                ],
            ],
            'fashion' => [
                'brand' => 'Form Studio', 'tagline' => 'An everyday wardrobe, thoughtfully edited.',
                'hero' => 'The art of getting dressed.',
                'story' => 'Relaxed layers, expressive accessories, and pieces that work together. Discover an edit for mornings on the move and weekends at your own pace.',
                'categories' => [
                    'Everyday Layers' => ['description' => 'Easy silhouettes that work together.', 'image' => 'fashion-clothing.jpg', 'products' => [['Relaxed Cotton Shirt', 5900, 'An easy-fitting cotton shirt with a button front and curved hem. Machine wash cool.'], ['Weekend Overshirt', 7900, 'A soft structured layer with patch pockets and a relaxed fit.']]],
                    'Footwear' => ['description' => 'Comfortable steps from weekday to weekend.', 'image' => 'fashion-shoes.jpg', 'products' => [['City Runner Sneakers', 8900, 'Lightweight lace-up sneakers with a cushioned footbed and flexible sole.'], ['Everyday Trainers', 7500, 'Everyday lace-up trainers with a padded collar and durable rubber outsole.']]],
                    'Bags & Accessories' => ['description' => 'Finishing details to reach for again and again.', 'image' => 'fashion-bag.jpg', 'products' => [['Everyday Shoulder Bag', 9500, 'A compact shoulder bag with a secure zip and adjustable strap.'], ['Mini Crossbody Bag', 6900, 'A lightweight crossbody bag with a pocket for small essentials.']]],
                ],
            ],
            'electronics' => [
                'brand' => 'Signal Supply', 'tagline' => 'Useful technology. Clear choices.',
                'hero' => 'Upgrade your everyday setup.',
                'story' => 'Find focused tools for listening, working, and unwinding. Practical essentials with clear specifications and straightforward choices.',
                'categories' => [
                    'Personal Audio' => ['description' => 'Find your focus with everyday listening.', 'image' => 'electronics-headphones.jpg', 'products' => [['Studio Wireless Headphones', 12900, 'Over-ear headphones with cushioned earcups, USB-C charging, and a detachable audio cable.'], ['Everyday Over-Ear Headphones', 7900, 'Comfortable headphones with an adjustable headband and playback controls.']]],
                    'Desk Essentials' => ['description' => 'A cleaner, more comfortable workspace.', 'image' => 'electronics-keyboard.jpg', 'products' => [['Compact Mechanical Keyboard', 9900, 'A USB-C keyboard with tactile switches and adjustable typing feet. Cable included.'], ['Wireless Desk Keyboard', 6900, 'A slim wireless keyboard with quiet keys and a compact layout.']]],
                    'Home Sound' => ['description' => 'Room-filling sound in a compact footprint.', 'image' => 'electronics-speaker.jpg', 'products' => [['Portable Bluetooth Speaker', 5900, 'A rechargeable wireless speaker with simple controls. USB-C cable included.'], ['Desktop Wireless Speaker', 8900, 'A compact speaker with Bluetooth pairing and a wired auxiliary input.']]],
                ],
            ],
            'furniture' => [
                'brand' => 'Hearth & Form', 'tagline' => 'Comfortable spaces, considered pieces.',
                'hero' => 'Make yourself at home.',
                'story' => 'Warm textures, gentle lines, and useful pieces that belong together. Create a room for slow mornings, shared stories, and everyday living.',
                'categories' => [
                    'Living Room' => ['description' => 'Welcoming pieces for your gathering space.', 'image' => 'furniture-room.jpg', 'products' => [['Linen Two-Seat Sofa', 89900, 'A linen-blend sofa with supportive cushions. Width 168 cm; assembly required.'], ['Modular Lounge Sofa', 129900, 'A generous three-seat sofa with removable cushions. Width 218 cm.']]],
                    'Chairs' => ['description' => 'A comfortable place for reading or conversation.', 'image' => 'furniture-chair.jpg', 'products' => [['Curved Accent Chair', 24900, 'An upholstered chair with a curved back and wood legs. Seat height 45 cm.'], ['Reading Corner Chair', 32900, 'A cushioned lounge chair with supportive arms. Seat height 43 cm.']]],
                    'Lighting' => ['description' => 'Soft pools of light for every corner.', 'image' => 'furniture-lamp.jpg', 'products' => [['Arc Reading Lamp', 11900, 'A metal floor lamp with an adjustable shade and inline switch. Bulb sold separately.'], ['Studio Floor Lamp', 15900, 'A slim floor lamp with a fabric shade. E27 LED bulb sold separately.']]],
                ],
            ],
            'kids' => [
                'brand' => 'Little Wonder Shop', 'tagline' => 'Room for curiosity, play, and imagination.',
                'hero' => 'Big ideas for little adventures.',
                'story' => 'Build a tiny city, invent a new story, or find a cuddly companion. Discover playful favorites for creative afternoons and thoughtful gifts.',
                'categories' => [
                    'Creative Play' => ['description' => 'Open-ended fun for curious minds.', 'image' => 'kids-play.jpg', 'products' => [['Little Explorer Play Set', 2900, 'A pretend-play set for everyday adventures. Ages 3 and up; adult supervision advised.'], ['Storytime Play Kit', 2400, 'Prompts and props for inventing stories together. Ages 3 and up.']]],
                    'Building & Learning' => ['description' => 'Stack, sort, build, and try again.', 'image' => 'kids-blocks.jpg', 'products' => [['Colorful Building Blocks', 3400, 'Easy-to-grip building pieces for imaginative construction. Ages 3 and up; small parts.'], ['Little Builder Starter Set', 2200, 'A compact set for shapes, sorting, and creative play. Ages 3 and up.']]],
                    'Soft Companions' => ['description' => 'Cuddly friends for quiet moments.', 'image' => 'kids-bear.jpg', 'products' => [['Classic Teddy Bear', 2600, 'A soft 30 cm teddy with embroidered details. Surface clean only. Ages 3 and up.'], ['Pocket Teddy Friend', 1800, 'A 20 cm plush companion for everyday adventures. Surface clean only. Ages 3 and up.']]],
                ],
            ],
            'restaurant' => [
                'brand' => 'The Olive Table', 'tagline' => 'Seasonal plates. Good company.',
                'hero' => 'There is a place for you at our table.',
                'story' => 'Comforting pasta, bright seasonal salads, and something sweet to finish. Browse the menu and make a little time for a good meal.',
                'categories' => [
                    'From the Kitchen' => ['description' => 'Generous main dishes, prepared to order.', 'image' => 'restaurant-pasta.jpg', 'products' => [['Basil Pesto Pasta', 1650, 'Pasta with basil pesto, tomatoes, and parmesan. Contains wheat, milk, and nuts.'], ['Garden Herb Pasta', 1550, 'Pasta with seasonal greens, olive oil, and herbs. Contains wheat.']]],
                    'Fresh & Seasonal' => ['description' => 'Colorful vegetables and bright dressings.', 'image' => 'restaurant-salad.jpg', 'products' => [['Seasonal Garden Bowl', 1250, 'Mixed leaves, seasonal vegetables, and a lemon dressing. Ask about current ingredients.'], ['Roasted Vegetable Salad', 1350, 'Roasted vegetables, tender leaves, and a house vinaigrette. Prepared to order.']]],
                    'Sweet Finish' => ['description' => 'A little indulgence to end your meal.', 'image' => 'restaurant-cake.jpg', 'products' => [['Chocolate Layer Cake', 750, 'A rich chocolate cake slice with frosting. Contains wheat, eggs, and milk.'], ['Celebration Cake for Two', 1400, 'Two chocolate cake slices, packed for sharing. Contains wheat, eggs, and milk.']]],
                ],
            ],
            'manti' => [
                'brand' => 'Manti Kitchen', 'tagline' => 'Hand-folded comfort, shared together.',
                'hero' => 'Small dumplings. Warm welcomes.',
                'story' => 'Inspired by a family kitchen: delicate dumplings, warming soup, and tea poured slowly. Bring your appetite and stay a little longer.',
                'categories' => [
                    'House Dumplings' => ['description' => 'Carefully folded parcels with generous flavor.', 'image' => 'manti-dumplings.jpg', 'products' => [['House Dumpling Plate', 1750, 'Hand-folded dumplings with savory filling and house sauce. Contains wheat; ask about fillings.'], ['Dumplings to Share', 2950, 'A sharing portion of house dumplings and dipping sauces. Contains wheat.']]],
                    'Warming Bowls' => ['description' => 'Comforting soups for a slow lunch.', 'image' => 'manti-soup.jpg', 'products' => [['Kitchen Vegetable Soup', 850, 'Seasonal vegetables and herbs, served with bread. Bread contains wheat.'], ['Soup & Bread Lunch', 1150, 'A generous soup bowl with extra bread for a comforting lunch. Contains wheat.']]],
                    'Tea & Conversation' => ['description' => 'Take a moment over a freshly brewed cup.', 'image' => 'manti-tea.jpg', 'products' => [['House Tea', 350, 'Freshly brewed black tea, served hot. Add milk or sugar to taste.'], ['Tea for Two', 650, 'A freshly brewed pot of black tea with two cups, made for sharing.']]],
                ],
            ],
        };
    }

    /** @return array{home: array, media: array<string, list<string>>, sample_catalog: array} */
    public function defaults(string $slug, array $home): array
    {
        $profile = $this->profile($slug);
        $images = array_column(array_values($profile['categories']), 'image');
        $media = [];
        $eyebrow = match ($slug) {
            'commerce' => 'The everyday edit',
            'grocery' => 'Fresh from the market',
            'fashion' => 'Form Studio · New season',
            'electronics' => 'Tools for modern life',
            'furniture' => 'Hearth & Form · Living beautifully',
            'kids' => 'Made for curious little minds',
            'restaurant' => 'Welcome to our table',
            'manti' => 'Folded by hand, shared with love',
        };
        $campaign = match ($slug) {
            'commerce' => 'Discover useful pieces that make every day feel a little better.',
            'grocery' => 'Your weekly favorites, picked fresh and ready for the table.',
            'fashion' => 'Build a wardrobe with easy layers, confident details, and a style that is your own.',
            'electronics' => 'Straightforward technology for better work, sound, and everyday moments.',
            'furniture' => 'Explore the textures and silhouettes that turn a room into a place to belong.',
            'kids' => 'Colorful finds for big imaginations and everyday play.',
            'restaurant' => 'Seasonal dishes made to be enjoyed together, any day of the week.',
            'manti' => 'A little kitchen story in every plate, served warm at your table.',
        };
        foreach ($home as &$section) {
            $key = $section['key'];
            $content = match ($key) {
                'hero' => ['title' => $profile['hero'], 'eyebrow' => $eyebrow, 'description' => $profile['story'], 'alt_text' => $profile['tagline']],
                'promotion', 'text_image' => ['eyebrow' => $eyebrow, 'description' => $campaign, 'button_label' => $slug === 'furniture' ? 'Explore the rooms' : 'Shop the collection', 'button_link' => '/products', 'alt_text' => $profile['tagline']],
                'contact' => ['description' => 'Open Tuesday–Sunday, 11 am–9 pm. Contact us before ordering if you have an allergy or dietary requirement.'],
                'faq' => ['items' => [['question' => 'What is included with my purchase?', 'answer' => 'Check each product description for specifications and included accessories. Our team can help you choose.'], ['question' => 'How do I get help with setup?', 'answer' => 'Email our team with your order number and product name. We will help you find the next step.']]],
                default => [],
            };
            $section['settings'] = array_replace($section['settings'] ?? [], $content);
            if (in_array($key, ['hero', 'promotion', 'text_image'], true)) {
                $media[$key] = [$images[$key === 'hero' ? 0 : 1]];
            } elseif ($key === 'gallery') {
                $media[$key] = $images;
                $section['settings']['items'] = array_map(fn (string $name) => ['alt_text' => $name], array_keys($profile['categories']));
            }
        }
        unset($section);

        return ['home' => $home, 'media' => $media, 'sample_catalog' => $profile];
    }
}
