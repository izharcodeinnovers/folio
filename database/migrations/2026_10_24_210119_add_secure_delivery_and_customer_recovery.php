<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_recovery_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('purpose');
            $t->string('token_hash')->unique();
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('download_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_line_id')->constrained()->restrictOnDelete();
            $t->timestamp('created_at');
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->morphs('tokenable');
            $t->text('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::table('order_lines', function (Blueprint $t) {
            $t->unsignedInteger('download_limit')->default(10);
            $t->timestamp('download_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_lines', fn (Blueprint $t) => $t->dropColumn(['download_limit', 'download_expires_at']));
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('download_events');
        Schema::dropIfExists('customer_recovery_tokens');
    }
};
