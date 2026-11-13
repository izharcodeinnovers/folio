<?php

namespace App\Services;

use App\Models\Store;

class StoreUrl
{
    public function central(string $path = ''): string
    {
        return $this->host(config('tenancy.central_domain')).'/'.ltrim($path, '/');
    }

    public function for(Store $store, string $path = ''): string
    {
        return $this->host($store->slug.'.'.config('tenancy.central_domain')).'/'.ltrim($path, '/');
    }

    private function host(string $host): string
    {
        $port = config('tenancy.port');

        return config('tenancy.scheme').'://'.$host.($port ? ':'.$port : '');
    }
}
