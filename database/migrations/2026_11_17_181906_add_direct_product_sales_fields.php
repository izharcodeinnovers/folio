<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('sku')->nullable();
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->unsignedInteger('weight_grams')->nullable();
            $table->unsignedInteger('on_hand')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->unsignedInteger('reorder_point')->default(5);
            $table->unique(['store_id', 'sku']);
        });

        Schema::table('cart_lines', function (Blueprint $table): void {
            $table->foreignId('product_variant_id')->nullable()->change();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['cart_id', 'product_id']);
        });

        Schema::table('order_lines', function (Blueprint $table): void {
            $table->foreignId('product_variant_id')->nullable()->change();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->foreignId('product_variant_id')->nullable()->change();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('product_id');
            $table->foreignId('product_variant_id')->nullable(false)->change();
        });

        Schema::table('order_lines', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('product_id');
            $table->foreignId('product_variant_id')->nullable(false)->change();
        });

        Schema::table('cart_lines', function (Blueprint $table): void {
            $table->dropUnique(['cart_id', 'product_id']);
            $table->dropConstrainedForeignId('product_id');
            $table->foreignId('product_variant_id')->nullable(false)->change();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['store_id', 'sku']);
            $table->dropColumn(['sku', 'price_minor', 'weight_grams', 'on_hand', 'reserved', 'reorder_point']);
        });
    }
};
