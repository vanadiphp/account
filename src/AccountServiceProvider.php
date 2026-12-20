<?php

declare(strict_types=1);

namespace Vanadi\Account;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Vanadi\Account\Commands\InstallChartCommand;
use Vanadi\Account\Commands\SeedWorldCommand;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Services\WorldCatalogSeeder;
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
                SeedWorldCommand::class,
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
        $this->redirectNestedMoveLists();

        if ((bool) config('vanadi-account.world.seed_on_boot', true)) {
            $this->app->make(WorldCatalogSeeder::class)->seedIfEmpty();
        }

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

    private function redirectNestedMoveLists(): void
    {
        foreach (['invoices', 'credit-notes', 'bills', 'refunds'] as $slug) {
            Route::middleware('web')->get(
                '/accounting/{tenant}/moves/'.$slug,
                fn (string $tenant) => redirect('/accounting/'.$tenant.'/'.$slug),
            );
        }
    }
}
