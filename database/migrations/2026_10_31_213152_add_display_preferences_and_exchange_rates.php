<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'platform_admins', 'customers'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('preferred_language', 2)->nullable();
                $table->string('preferred_currency', 3)->nullable();
            });
        }
        Schema::table('platform_settings', function (Blueprint $table): void {
            $table->json('exchange_rates')->nullable();
            $table->timestamp('exchange_rates_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['users', 'platform_admins', 'customers'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['preferred_language', 'preferred_currency']);
            });
        }
        Schema::table('platform_settings', function (Blueprint $table): void {
            $table->dropColumn(['exchange_rates', 'exchange_rates_updated_at']);
        });
    }
};
