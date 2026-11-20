<?php

namespace App\Services;

use App\Models;

/** Explicit CRUD contracts for non-financial store resources. Ownership is supplied by the server. */
class ResourceRegistry
{
    public static function all(): array
    {
        return [
            'categories' => ['model' => Models\Category::class, 'title' => 'Categories', 'permission' => 'catalog', 'search' => 'name', 'fields' => [
                'name' => 'required|string|max:120', 'slug' => 'required|alpha_dash|max:120', 'description' => 'nullable|string|max:5000', 'parent_id' => 'nullable|integer|min:1', 'active' => 'required|boolean',
            ]],
            'shipping' => ['model' => Models\ShippingMethod::class, 'title' => 'Shipping methods', 'permission' => 'settings', 'search' => 'name', 'fields' => [
                'name' => 'required|string|max:120', 'charge_type' => 'required|in:flat,per_unit,per_kg', 'rate_minor' => 'required|integer|min:0|max:100000000', 'free_above_minor' => 'nullable|integer|min:0|max:100000000', 'countries' => 'nullable|regex:/^[A-Z, ]+$/|max:250', 'delivery_estimate' => 'nullable|string|max:120', 'active' => 'required|boolean',
            ]],
            'taxes' => ['model' => Models\TaxRate::class, 'title' => 'Tax rates', 'permission' => 'settings', 'search' => 'name', 'fields' => [
                'name' => 'required|string|max:120', 'country' => 'nullable|alpha|size:2', 'basis_points' => 'required|integer|min:0|max:10000', 'inclusive' => 'required|boolean', 'shipping_taxable' => 'required|boolean', 'active' => 'required|boolean',
            ]],
            'coupons' => ['model' => Models\Coupon::class, 'title' => 'Coupons', 'permission' => 'marketing', 'search' => 'code', 'fields' => [
                'code' => 'required|alpha_dash|max:60', 'type' => 'required|in:fixed,percent', 'value' => 'required|integer|min:1|max:100000000', 'minimum_minor' => 'required|integer|min:0|max:100000000', 'usage_limit' => 'nullable|integer|min:1|max:1000000', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after_or_equal:starts_at', 'active' => 'required|boolean',
            ]],
            'pages' => ['model' => Models\Page::class, 'title' => 'Pages & journal', 'permission' => 'content', 'search' => 'title', 'fields' => [
                'title' => 'required|string|max:200', 'slug' => 'required|alpha_dash|max:200', 'type' => 'required|in:page,blog,hero,banner,testimonial,feature,footer', 'body' => 'required|string|max:50000', 'status' => 'required|in:draft,published', 'locale' => 'required|string|max:10', 'published_at' => 'nullable|date', 'seo_title' => 'nullable|string|max:200', 'seo_description' => 'nullable|string|max:500',
            ]],
            'faqs' => ['model' => Models\Faq::class, 'title' => 'Frequently asked questions', 'permission' => 'content', 'search' => 'question', 'fields' => [
                'question' => 'required|string|max:250', 'answer' => 'required|string|max:5000', 'position' => 'required|integer|min:0|max:10000', 'active' => 'required|boolean',
            ]],
            'suppliers' => ['model' => Models\Supplier::class, 'title' => 'Suppliers', 'permission' => 'inventory', 'search' => 'name', 'fields' => [
                'name' => 'required|string|max:160', 'email' => 'nullable|email|max:200', 'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:2000', 'active' => 'required|boolean',
            ]],
            'support' => ['model' => Models\SupportTicket::class, 'title' => 'Support desk', 'permission' => 'support', 'search' => 'subject', 'fields' => [
                'subject' => 'required|string|max:200', 'body' => 'required|string|max:10000', 'priority' => 'required|in:low,normal,high,urgent', 'status' => 'required|in:open,in_progress,resolved,closed',
            ]],
            'reviews' => ['model' => Models\ProductReview::class, 'title' => 'Review moderation', 'permission' => 'marketing', 'search' => 'body', 'readonly' => true, 'fields' => ['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|max:3000', 'status' => 'required|in:pending,approved,rejected']],
            'contacts' => ['model' => Models\ContactMessage::class, 'title' => 'Contact inbox', 'permission' => 'support', 'search' => 'subject', 'readonly' => true, 'fields' => [
                'name' => 'required|string|max:120', 'email' => 'required|email|max:200', 'subject' => 'required|string|max:200', 'body' => 'required|string|max:10000', 'status' => 'required|in:new,in_progress,resolved',
            ]],
        ];
    }

    public static function get(string $key): array
    {
        abort_unless(isset(self::all()[$key]), 404);

        return self::all()[$key];
    }

    public static function fields(array $resource): array
    {
        return collect($resource['fields'])->map(function ($rules, $key) {
            $type = str_contains($rules, 'boolean') ? 'checkbox' : (str_contains($rules, 'integer') ? 'number' : (str_contains($rules, '|date') ? 'datetime-local' : (in_array($key, ['body', 'description', 'answer', 'address', 'seo_description']) ? 'textarea' : 'text')));
            preg_match('/(?:^|\|)in:([^|]+)/', $rules, $matches);

            return ['key' => $key, 'label' => ucwords(str_replace('_', ' ', $key)), 'type' => isset($matches[1]) ? 'select' : $type, 'options' => isset($matches[1]) ? explode(',', $matches[1]) : [], 'required' => str_starts_with($rules, 'required')];
        })->values()->all();
    }
}
