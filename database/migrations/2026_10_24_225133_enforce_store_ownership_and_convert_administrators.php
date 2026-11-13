<?php

use App\Services\StoreArchitectureAudit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $issues = app(StoreArchitectureAudit::class)->issues();
        if ($issues) {
            throw new RuntimeException("Resolve these records before retrying the migration:\n".implode("\n", $issues));
        }
        $type = DB::table('store_types')->where('slug', 'general-store')->value('id');
        DB::transaction(function () use ($type): void {
            foreach (DB::table('stores')->get() as $store) {
                DB::table('stores')->where('id', $store->id)->update(['user_id' => $store->user_id ?? DB::table('tenants')->where('id', $store->tenant_id)->value('owner_user_id'), 'store_type_id' => $store->store_type_id ?? $type]);
            }
            $hasAdmin = DB::table('platform_admins')->where('role', 'admin')->where('active', true)->exists();
            foreach (DB::table('platform_admins')->where('role', 'super_admin')->orderBy('id')->get() as $admin) {
                DB::table('architecture_admin_backups')->insertOrIgnore(['admin_id' => $admin->id, 'previous' => json_encode(['name' => $admin->name, 'role' => $admin->role, 'active' => $admin->active, 'permissions' => $admin->permissions]), 'created_at' => now(), 'updated_at' => now()]);
                $active = ! $hasAdmin && (bool) $admin->active;
                DB::table('platform_admins')->where('id', $admin->id)->update(['name' => $admin->name === 'Super Admin' ? 'Legacy administrator' : $admin->name, 'role' => 'admin', 'active' => $active, 'updated_at' => now()]);
                DB::table('audit_logs')->insert(['actor' => 'system:migration', 'action' => 'admin.legacy_account_converted', 'subject' => (string) $admin->id, 'changes' => json_encode(['active' => $active, 'backup' => 'architecture_admin_backups']), 'created_at' => now(), 'updated_at' => now()]);
                $hasAdmin = $hasAdmin || $active;
            }
        });
        Schema::table('stores', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->unsignedBigInteger('store_type_id')->nullable(false)->change();
            $table->unique('user_id');
        });
        if (Schema::hasIndex('stores', 'stores_owner_rollback_index')) {
            Schema::table('stores', fn (Blueprint $table) => $table->dropIndex('stores_owner_rollback_index'));
        }
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->index('user_id', 'stores_owner_rollback_index');
            $table->dropUnique(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->unsignedBigInteger('store_type_id')->nullable()->change();
        });
        foreach (DB::table('architecture_admin_backups')->get() as $backup) {
            DB::table('platform_admins')->where('id', $backup->admin_id)->update(json_decode($backup->previous, true));
        }
    }
};
