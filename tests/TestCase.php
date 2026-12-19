<?php

declare(strict_types=1);

namespace Vanadi\Account\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Vanadi\Account\AccountServiceProvider;
use Vanadi\Account\Charts\GenericChartTemplate;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            AccountServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('vanadi-account.chart_templates', [
            GenericChartTemplate::class,
        ]);
        $app['config']->set('vanadi-account.world.seed_on_boot', false);
        $app['config']->set('vanadi-account.world.data_path', __DIR__.'/Fixtures/world');
    }
}
