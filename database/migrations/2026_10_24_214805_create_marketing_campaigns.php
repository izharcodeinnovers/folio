<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('subject');
            $t->text('body');
            $t->string('status')->default('draft');
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('queued_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'scheduled_at']);
        });
        Schema::table('notification_deliveries', function (Blueprint $t) {
            $t->foreignId('campaign_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('newsletter_subscriber_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notification_deliveries', function (Blueprint $t) {
            $t->dropConstrainedForeignId('campaign_id');
            $t->dropConstrainedForeignId('newsletter_subscriber_id');
        });
        Schema::dropIfExists('campaigns');
    }
};
