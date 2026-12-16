<?php

declare(strict_types=1);

namespace Vanadi\Account\Commands;

use Illuminate\Console\Command;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Services\ChartInstaller;

class InstallChartCommand extends Command
{
    protected $signature = 'vanadi-account:install-chart
                            {company : Company ID}
                            {template : Chart template code (e.g. ke, generic)}';

    protected $description = 'Install a chart of accounts template onto a company';

    public function handle(ChartInstaller $installer): int
    {
        $company = Company::query()->findOrFail((int) $this->argument('company'));
        $installer->install($company, (string) $this->argument('template'));
        $this->info("Installed [{$this->argument('template')}] on company #{$company->id} ({$company->name}).");

        return self::SUCCESS;
    }
}
