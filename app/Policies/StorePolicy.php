<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;
use App\Services\AccessService;

class StorePolicy
{
    public function view(User $user, Store $store): bool
    {
        return app(AccessService::class)->membership($user, $store) !== null;
    }

    public function update(User $user, Store $store): bool
    {
        return app(AccessService::class)->membership($user, $store)?->role === 'owner';
    }
}
