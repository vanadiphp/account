<?php

declare(strict_types=1);

namespace Vanadi\Account\Commands;

use Illuminate\Console\Command;
use Vanadi\Account\Models\City;
use Vanadi\Account\Models\Country;
use Vanadi\Account\Models\Currency;
use Vanadi\Account\Services\WorldCatalogSeeder;
use Vanadi\Account\Support\WorldCatalog;

class SeedWorldCommand extends Command
{
    protected $signature = 'vanadi-account:seed-world';

    protected $description = 'Seed world countries, cities, and currencies; keep only the installation currency active';

    public function handle(WorldCatalogSeeder $seeder): int
    {
        $seeder->seed();

        $this->info(sprintf(
            'Seeded %d countries, %d cities, and %d currencies. Active: %s.',
            Country::query()->count(),
            City::query()->count(),
            Currency::query()->count(),
            implode(', ', WorldCatalog::currenciesToActivate()),
        ));

        return self::SUCCESS;
    }
}
