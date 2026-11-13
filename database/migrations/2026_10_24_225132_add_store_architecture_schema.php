<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->string('icon', 100)->nullable();
            $table->json('features');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        foreach (['restaurant' => 'Restaurant', 'general-store' => 'General Store', 'ecommerce' => 'eCommerce', 'grocery' => 'Grocery', 'fashion' => 'Fashion', 'electronics' => 'Electronics'] as $slug => $name) {
            DB::table('store_types')->insert(['slug' => $slug, 'name' => $name, 'description' => 'Catalog, orders and customer management for your '.strtolower($name).' business.', 'icon' => 'bag', 'features' => json_encode(array_fill_keys(['catalog', 'inventory', 'orders', 'customers', 'marketing', 'content', 'reports', 'shipping', 'taxes', 'api', 'team'], true)), 'sort_order' => DB::table('store_types')->count(), 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::table('stores', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('store_type_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::create('architecture_admin_backups', function (Blueprint $table): void {
            $table->unsignedBigInteger('admin_id')->primary();
            $table->json('previous');
            $table->timestamps();
        });
        Schema::create('vendor_login_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_login_tokens');
        Schema::dropIfExists('architecture_admin_backups');
        Schema::table('stores', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('store_type_id');
        });
        Schema::dropIfExists('store_types');
    }
};
