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
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreignId('previous_subscription_id')->nullable()->constrained('subscriptions')->restrictOnDelete();
            $table->string('intent')->default('purchase');
            $table->index(['status', 'period_start']);
        });
        Schema::table('billing_invoices', function (Blueprint $table): void {
            $table->string('settlement_reference', 200)->nullable();
            $table->text('rejection_reason')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table): void {
            $table->dropColumn(['settlement_reference', 'rejection_reason']);
        });
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropForeign(['previous_subscription_id']);
            $table->dropIndex(['status', 'period_start']);
            $table->dropColumn(['previous_subscription_id', 'intent']);
        });
    }
};
