<?php

declare(strict_types=1);

namespace Vanadi\Account;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Vanadi\Account\Commands\InstallChartCommand;
use Vanadi\Account\Support\ChartTemplateRegistry;

class AccountServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('vanadi-account')
            ->hasConfigFile('vanadi-account')
            ->hasViews()
            ->hasCommands([
                InstallChartCommand::class,
            ])
            ->discoversMigrations()
            ->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(ChartTemplateRegistry::class, function (): ChartTemplateRegistry {
            $registry = new ChartTemplateRegistry;

            foreach (config('vanadi-account.chart_templates', []) as $template) {
                if (is_string($template) && class_exists($template)) {
                    $registry->register($this->app->make($template));
                }
            }

            return $registry;
        });
    }
}
