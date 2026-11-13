<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('sample_theme_id')->nullable()->constrained('themes')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('sample_theme_id')->nullable()->constrained('themes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sample_theme_id');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sample_theme_id');
        });
    }
};
