<?php

declare(strict_types=1);

use Filament\Panel;
use Vanadi\Account\AccountPlugin;

it('exposes a stable filament plugin id', function (): void {
    expect(AccountPlugin::make()->getId())->toBe('vanadi-account');
});

it('registers filament resources pages and widgets on the panel', function (): void {
    $panel = Mockery::mock(Panel::class);
    $panel->shouldReceive('plugin')->times(3)->andReturnSelf();
    $panel->shouldReceive('navigationGroups')->once()->andReturnSelf();
    $panel->shouldReceive('navigationItems')->once()->andReturnSelf();
    $panel->shouldReceive('resources')->once()->andReturnSelf();
    $panel->shouldReceive('pages')->once()->andReturnSelf();
    $panel->shouldReceive('widgets')->once()->andReturnSelf();

    AccountPlugin::make()->register($panel);
    AccountPlugin::make()->boot($panel);

    expect(true)->toBeTrue();
});
