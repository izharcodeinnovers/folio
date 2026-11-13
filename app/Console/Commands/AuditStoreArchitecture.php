<?php

namespace App\Console\Commands;

use App\Services\StoreArchitectureAudit;
use Illuminate\Console\Command;

class AuditStoreArchitecture extends Command
{
    protected $signature = 'commerce:architecture-audit';

    protected $description = 'Report ownership and subdomain conflicts without modifying any records';

    public function handle(StoreArchitectureAudit $audit): int
    {
        $issues = $audit->issues();
        foreach ($issues as $issue) {
            $this->error($issue);
        }
        if (! $issues) {
            $this->info('Store ownership, memberships, types and subdomains are consistent.');
        }

        return $issues ? self::FAILURE : self::SUCCESS;
    }
}
