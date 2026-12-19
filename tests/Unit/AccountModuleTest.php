<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vanadi\Account\AccountPlugin;
use Vanadi\Account\Vanadi\AccountModule;
use Vanadi\Filament\Events\RegisterVanadiModules;
use Vanadi\Filament\Support\ModuleRegistry;

it('describes the account module for vanadiphp/filament', function (): void {
    $module = new AccountModule;

    expect($module->id())->toBe('account')
        ->and($module->label())->toBe('Accounting')
        ->and($module->description())->toContain('invoicing')
        ->and($module->icon())->toContain('heroicon')
        ->and($module->color())->not->toBe('')
        ->and($module->dependsOn())->toBe([])
        ->and($module->panels())->toHaveKey('accounting')
        ->and($module->pluginsFor('accounting'))->toHaveCount(1)
        ->and($module->pluginsFor('accounting')[0])->toBeInstanceOf(AccountPlugin::class)
        ->and($module->pluginsFor('admin'))->toBe([])
        ->and($module->resources())->not->toBeEmpty();
});

it('registers AccountModule when RegisterVanadiModules is dispatched', function (): void {
    $registry = new ModuleRegistry;

    Event::dispatch(new RegisterVanadiModules($registry));

    expect($registry->has('account'))->toBeTrue()
        ->and($registry->modules['account'])->toBeInstanceOf(AccountModule::class);
});
