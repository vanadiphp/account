<?php

declare(strict_types=1);

use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditMove;

it('loads the move resource without optional chatter or alternative-shell plugins', function (): void {
    expect(class_exists(MoveResource::class))->toBeTrue()
        ->and(MovePages::usesChatter())->toBeFalse()
        ->and(MovePages::usesAlternativeShell())->toBeFalse()
        ->and(MovePages::resource())->toBe(MoveResource::class)
        ->and(MovePages::editPage())->toBe(EditMove::class)
        ->and(MovePages::createPage())->toBe(CreateMove::class)
        ->and(array_keys(MoveResource::getPages()))->toBe(['index', 'invoices', 'credit-notes', 'bills', 'refunds', 'create', 'edit', 'print']);
});
