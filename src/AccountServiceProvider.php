<?php

declare(strict_types=1);

namespace Vanadi\Account;

use Illuminate\Support\Facades\Event;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Vanadi\Account\Commands\InstallChartCommand;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Support\ChartTemplateRegistry;
use Vanadi\Account\Vanadi\AccountModule;
use Vanadi\Filament\Events\RegisterVanadiModules;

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

        // Listen during register so modules exist when PanelRegistry resolves.
        if (class_exists(RegisterVanadiModules::class)) {
            Event::listen(
                RegisterVanadiModules::class,
                function (RegisterVanadiModules $event): void {
                    $event->registry->register(new AccountModule);
                },
            );
        }
    }

    public function packageBooted(): void
    {
        $service = 'Coolsam\\Chatter\\Services\\ChatterService';

        if (! class_exists($service)) {
            return;
        }

        Move::created(function (Move $move) use ($service): void {
            app($service)->handleCreated($move);
        });

        Move::updated(function (Move $move) use ($service): void {
            app($service)->handleUpdated($move);
        });
    }
}
