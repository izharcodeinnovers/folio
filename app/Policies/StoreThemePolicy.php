<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\User;
use App\Services\AccessService;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StoreThemePolicy
{
    public function viewAny(User $user, Store $store): bool
    {
        return $this->allows($user, $store, 'content', false);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, StoreTheme $storeTheme): bool
    {
        return $this->allows($user, $storeTheme->store, 'content', false);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Store $store): bool
    {
        return $this->allows($user, $store, 'settings');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, StoreTheme $storeTheme): bool
    {
        return $storeTheme->archived_at === null && $this->allows($user, $storeTheme->store, 'content');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, StoreTheme $storeTheme): bool
    {
        return $this->allows($user, $storeTheme->store, 'settings') && ! $storeTheme->configurations()->whereKey($storeTheme->store->storefrontState?->published_configuration_id)->exists();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, StoreTheme $storeTheme): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, StoreTheme $storeTheme): bool
    {
        return false;
    }

    public function publish(User $user, StoreTheme $storeTheme): bool
    {
        return $storeTheme->archived_at === null && $this->allows($user, $storeTheme->store, 'settings');
    }

    public function allows(User $user, Store $store, string $permission, bool $write = true): bool
    {
        try {
            app(AccessService::class)->store($user, $store, $permission, $write);

            return true;
        } catch (HttpException) {
            return false;
        }
    }
}
