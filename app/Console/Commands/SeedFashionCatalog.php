<?php

namespace App\Console\Commands;

use Database\Seeders\FashionVendorCatalogSeeder;
use Illuminate\Console\Command;
use RuntimeException;

class SeedFashionCatalog extends Command
{
    protected $signature = 'catalog:seed-samples';

    protected $description = 'Generate sample fashion products and attributes for izahar@codeinnovers.com';

    public function handle(FashionVendorCatalogSeeder $seeder): int
    {
        try {
            $seeder->setCommand($this)->run();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
