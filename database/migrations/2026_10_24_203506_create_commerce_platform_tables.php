<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_admins', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role')->default('admin');
            $t->json('permissions')->nullable();
            $t->boolean('active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('plans', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('code')->unique();
            $t->unsignedInteger('version')->default(1);
            $t->unsignedBigInteger('amount_minor');
            $t->string('currency', 3);
            $t->string('interval')->default('month');
            $t->unsignedInteger('trial_days')->default(0);
            $t->json('entitlements');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('tenants', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $t->string('name');
            $t->string('status')->default('active');
            $t->text('suspension_reason')->nullable();
            $t->string('billing_email');
            $t->timestamps();
        });
        Schema::create('stores', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('status')->default('draft');
            $t->string('currency', 3)->default('USD');
            $t->unsignedTinyInteger('currency_exponent')->default(2);
            $t->string('locale')->default('en');
            $t->string('timezone')->default('UTC');
            $t->string('theme')->default('fashion');
            $t->json('settings')->nullable();
            $t->index(['tenant_id', 'status']);
            $t->timestamps();
        });
        Schema::create('tenant_memberships', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role')->default('owner');
            $t->json('permissions')->nullable();
            $t->json('store_ids')->nullable();
            $t->string('status')->default('active');
            $t->unique(['tenant_id', 'user_id']);
            $t->timestamps();
        });
        Schema::create('invitations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('email');
            $t->string('role');
            $t->json('permissions');
            $t->json('store_ids');
            $t->string('token_hash')->unique();
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('subscriptions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('plan_id')->constrained()->restrictOnDelete();
            $t->string('status')->default('incomplete');
            $t->json('terms');
            $t->timestamp('period_start')->nullable();
            $t->timestamp('period_end')->nullable();
            $t->boolean('cancel_at_period_end')->default(false);
            $t->index(['tenant_id', 'status']);
            $t->timestamps();
        });
        Schema::create('billing_invoices', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $t->string('number')->unique();
            $t->string('currency', 3);
            $t->unsignedBigInteger('amount_minor');
            $t->string('status')->default('pending');
            $t->timestamp('paid_at')->nullable();
            $t->string('receipt_path')->nullable();
            $t->json('snapshot');
            $t->timestamps();
        });
        Schema::create('customers', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('email');
            $t->string('password');
            $t->string('status')->default('active');
            $t->timestamp('email_verified_at')->nullable();
            $t->rememberToken();
            $t->unique(['store_id', 'email']);
            $t->timestamps();
        });
        Schema::create('customer_addresses', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('line1');
            $t->string('line2')->nullable();
            $t->string('city');
            $t->string('region')->nullable();
            $t->string('postal_code');
            $t->string('country', 2);
            $t->string('phone')->nullable();
            $t->timestamps();
        });
        Schema::create('categories', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $t->string('name');
            $t->string('slug');
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->unique(['store_id', 'slug']);
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug');
            $t->text('description')->nullable();
            $t->string('type')->default('physical');
            $t->string('status')->default('draft');
            $t->string('image_path')->nullable();
            $t->string('digital_path')->nullable();
            $t->boolean('featured')->default(false);
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->softDeletes();
            $t->unique(['store_id', 'slug']);
            $t->index(['store_id', 'status', 'created_at']);
            $t->timestamps();
        });
        Schema::create('product_variants', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->string('sku');
            $t->string('name')->default('Default');
            $t->json('options')->nullable();
            $t->unsignedBigInteger('price_minor');
            $t->unsignedInteger('weight_grams')->nullable();
            $t->unsignedInteger('on_hand')->default(0);
            $t->unsignedInteger('reserved')->default(0);
            $t->unsignedInteger('reorder_point')->default(5);
            $t->boolean('active')->default(true);
            $t->unique(['store_id', 'sku']);
            $t->timestamps();
        });
        Schema::create('inventory_movements', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->integer('quantity');
            $t->string('reason');
            $t->string('operation_key')->unique();
            $t->timestamps();
        });
        Schema::create('shipping_methods', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('charge_type')->default('flat');
            $t->unsignedBigInteger('rate_minor')->default(0);
            $t->unsignedBigInteger('free_above_minor')->nullable();
            $t->string('countries')->nullable();
            $t->string('delivery_estimate')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('tax_rates', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('country', 2)->nullable();
            $t->unsignedInteger('basis_points');
            $t->boolean('inclusive')->default(false);
            $t->boolean('shipping_taxable')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('coupons', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('code');
            $t->string('type');
            $t->unsignedBigInteger('value');
            $t->unsignedBigInteger('minimum_minor')->default(0);
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used')->default(0);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('active')->default(true);
            $t->unique(['store_id', 'code']);
            $t->timestamps();
        });
        Schema::create('carts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash')->unique();
            $t->unsignedInteger('revision')->default(0);
            $t->timestamp('expires_at');
            $t->timestamps();
        });
        Schema::create('cart_lines', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('quantity');
            $t->unique(['cart_id', 'product_variant_id']);
            $t->timestamps();
        });
        Schema::create('checkout_quotes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->foreignId('cart_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('cart_revision');
            $t->string('token')->unique();
            $t->json('snapshot');
            $t->timestamp('expires_at');
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('checkout_quote_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('coupon_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('number')->unique();
            $t->string('access_token_hash');
            $t->string('idempotency_key');
            $t->string('request_hash');
            $t->string('email');
            $t->string('customer_name');
            $t->json('address');
            $t->string('currency', 3);
            $t->unsignedBigInteger('subtotal_minor');
            $t->unsignedBigInteger('discount_minor')->default(0);
            $t->unsignedBigInteger('shipping_minor')->default(0);
            $t->unsignedBigInteger('tax_minor')->default(0);
            $t->unsignedBigInteger('total_minor');
            $t->json('pricing_snapshot');
            $t->string('status')->default('pending_payment');
            $t->string('payment_status')->default('pending');
            $t->string('payment_method');
            $t->string('fulfillment_status')->default('unfulfilled');
            $t->timestamp('reservation_expires_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->unique(['store_id', 'idempotency_key']);
            $t->index(['store_id', 'status', 'created_at']);
            $t->timestamps();
        });
        Schema::create('order_lines', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('sku');
            $t->string('type');
            $t->string('digital_path')->nullable();
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('fulfilled_quantity')->default(0);
            $t->unsignedInteger('returned_quantity')->default(0);
            $t->unsignedBigInteger('price_minor');
            $t->json('options')->nullable();
            $t->timestamps();
        });
        Schema::create('order_payments', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('method');
            $t->string('reference')->nullable();
            $t->unsignedBigInteger('amount_minor');
            $t->string('currency', 3);
            $t->string('status')->default('pending');
            $t->string('receipt_path')->nullable();
            $t->timestamp('captured_at')->nullable();
            $t->timestamps();
        });
        Schema::create('order_status_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('action');
            $t->text('message');
            $t->string('actor');
            $t->timestamps();
        });
        Schema::create('shipments', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('carrier');
            $t->string('tracking_number');
            $t->string('status')->default('shipped');
            $t->timestamp('shipped_at');
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });
        Schema::create('shipment_lines', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->restrictOnDelete();
            $t->foreignId('order_line_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('quantity');
            $t->unique(['shipment_id', 'order_line_id']);
            $t->timestamps();
        });
        Schema::create('return_requests', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('status')->default('requested');
            $t->text('reason');
            $t->text('resolution')->nullable();
            $t->timestamps();
        });
        Schema::create('return_lines', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('return_request_id')->constrained()->restrictOnDelete();
            $t->foreignId('order_line_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('quantity');
            $t->boolean('restocked')->default(false);
            $t->timestamps();
        });
        Schema::create('refunds', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->foreignId('order_payment_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('amount_minor');
            $t->text('reason');
            $t->string('status')->default('requested');
            $t->string('reference')->nullable();
            $t->timestamps();
        });
        Schema::create('wishlists', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unique(['customer_id', 'product_id']);
            $t->timestamps();
        });
        Schema::create('product_reviews', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('body');
            $t->string('status')->default('pending');
            $t->unique(['customer_id', 'product_id']);
            $t->timestamps();
        });
        Schema::create('pages', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('slug');
            $t->string('type')->default('page');
            $t->text('body');
            $t->string('status')->default('draft');
            $t->string('locale')->default('en');
            $t->timestamp('published_at')->nullable();
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->unique(['store_id', 'slug']);
            $t->timestamps();
        });
        Schema::create('page_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('page_id')->constrained()->cascadeOnDelete();
            $t->json('snapshot');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('faqs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('question');
            $t->text('answer');
            $t->unsignedInteger('position')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('newsletter_subscribers', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('email');
            $t->string('status')->default('subscribed');
            $t->string('consent_version');
            $t->timestamp('consented_at');
            $t->string('unsubscribe_hash')->unique();
            $t->unique(['store_id', 'email']);
            $t->timestamps();
        });
        Schema::create('store_domains', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('host')->unique();
            $t->string('verification_token');
            $t->string('status')->default('pending');
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });
        Schema::create('support_tickets', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('subject');
            $t->string('priority')->default('normal');
            $t->string('status')->default('open');
            $t->text('body');
            $t->timestamps();
        });
        Schema::create('support_messages', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('support_ticket_id')->constrained()->restrictOnDelete();
            $t->string('author');
            $t->text('body');
            $t->boolean('internal')->default(false);
            $t->timestamps();
        });
        Schema::create('contact_messages', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email');
            $t->string('subject');
            $t->text('body');
            $t->string('status')->default('new');
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('actor');
            $t->string('action');
            $t->string('subject');
            $t->json('changes')->nullable();
            $t->index(['store_id', 'created_at']);
            $t->timestamps();
        });
        Schema::create('outbox_messages', function (Blueprint $t): void {
            $t->id();
            $t->string('event_key')->unique();
            $t->string('type');
            $t->json('payload');
            $t->timestamp('processed_at')->nullable();
            $t->unsignedInteger('attempts')->default(0);
            $t->timestamps();
        });
        Schema::create('gateway_accounts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('provider');
            $t->string('name');
            $t->text('credentials')->nullable();
            $t->boolean('active')->default(false);
            $t->string('environment')->default('sandbox');
            $t->timestamps();
        });
        Schema::create('notification_deliveries', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('event_key')->unique();
            $t->string('recipient');
            $t->string('subject');
            $t->text('body');
            $t->string('status')->default('pending');
            $t->text('error')->nullable();
            $t->timestamps();
        });
        Schema::create('qr_codes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('destination');
            $t->string('status')->default('active');
            $t->timestamps();
        });
        Schema::create('suppliers', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->text('address')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('purchase_orders', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $t->string('number');
            $t->string('status')->default('draft');
            $t->text('notes')->nullable();
            $t->unique(['store_id', 'number']);
            $t->timestamps();
        });
        Schema::create('purchase_order_lines', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('received')->default(0);
            $t->unsignedBigInteger('unit_cost_minor');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('qr_codes');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('gateway_accounts');
        Schema::dropIfExists('outbox_messages');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('store_domains');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('page_revisions');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('product_reviews');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('return_lines');
        Schema::dropIfExists('return_requests');
        Schema::dropIfExists('shipment_lines');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('order_status_events');
        Schema::dropIfExists('order_payments');
        Schema::dropIfExists('order_lines');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('checkout_quotes');
        Schema::dropIfExists('cart_lines');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('tenant_memberships');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('platform_admins');
    }
};
