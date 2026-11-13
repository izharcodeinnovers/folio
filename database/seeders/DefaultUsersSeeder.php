<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\AccessService;
use App\Services\ProvisionTenant;
use App\Services\StoreUrl;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class DefaultUsersSeeder extends Seeder
{
    use WithoutModelEvents;

    public const LOCAL_PASSWORD = 'ChangeMe!2026';

    public function run(): void
    {
        $password = config('seeding.default_users_password');
        if (blank($password)) {
            if (! app()->environment(['local', 'testing'])) {
                throw new RuntimeException('Set DEFAULT_USERS_PASSWORD before seeding default accounts outside local or testing environments.');
            }
            $password = self::LOCAL_PASSWORD;
        }
        if (! app()->environment(['local', 'testing']) && $password === self::LOCAL_PASSWORD) {
            throw new RuntimeException('Use a private DEFAULT_USERS_PASSWORD outside local or testing environments.');
        }
        Validator::make(['password' => $password], ['password' => ['required', 'string', 'min:12', 'max:255']])->validate();

        $this->call(StoreTypeSeeder::class);
        $this->call(ThemeSeeder::class);
        $store = DB::transaction(function () use ($password) {
            foreach ([
                ['name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'admin', 'permissions' => AccessService::PLATFORM_ADMIN_PERMISSIONS],
            ] as $attributes) {
                $admin = PlatformAdmin::firstOrCreate(['email' => $attributes['email']], $attributes + ['password' => $password, 'active' => true]);
                if ($admin->role !== $attributes['role']) {
                    throw new RuntimeException('The existing '.$attributes['email'].' account has a different role. Resolve the conflict before seeding.');
                }
            }

            if (! app()->environment(['local', 'testing'])) {
                return null;
            }

            $vendor = User::firstOrCreate(['email' => 'vendor@example.com'], ['name' => 'Default Vendor', 'password' => $password]);
            if (! $vendor->hasVerifiedEmail()) {
                $vendor->markEmailAsVerified();
            }
            $store = app(ProvisionTenant::class)->handle($vendor, 'Default Store');
            if ($store->wasRecentlyCreated) {
                $store->update(['slug' => 'default-store']);
            }
            $membership = TenantMembership::where('tenant_id', $store->tenant_id)->where('user_id', $vendor->id)->firstOrFail();
            if ($membership->role !== 'owner' || $membership->status !== 'active') {
                throw new RuntimeException('The default vendor must have an active owner membership. Resolve the existing membership before seeding.');
            }

            Customer::firstOrCreate(['store_id' => $store->id, 'email' => 'customer@example.com'], ['name' => 'Default Customer', 'password' => $password, 'status' => 'active', 'email_verified_at' => now()]);

            return $store;
        });

        $this->command?->info('Default accounts created or retained. Existing passwords are never reset.');
        $rows = [['Admin', 'admin@example.com', 'platform', route('admin.login'), route('admin.dashboard')]];
        if ($store) {
            $rows[] = ['Vendor (owner)', 'vendor@example.com', 'web', route('login'), app(StoreUrl::class)->for($store, 'vendor/dashboard')];
            $rows[] = ['Customer', 'customer@example.com', 'customer', app(StoreUrl::class)->for($store, 'login'), app(StoreUrl::class)->for($store, 'account')];
        }
        $this->command?->table(['Role', 'Email', 'Guard', 'Login URL', 'Dashboard URL'], $rows);
        if (app()->environment(['local', 'testing']) && blank(config('seeding.default_users_password'))) {
            $this->command?->info('Password for newly created local accounts: '.self::LOCAL_PASSWORD);
        }
    }
}
