<?php

declare(strict_types=1);

use Vanadi\Account\Enums\MoveType;

it('classifies move types for invoicing direction and refunds', function (): void {
    expect(MoveType::Entry->isInvoice())->toBeFalse()
        ->and(MoveType::OutInvoice->isInvoice())->toBeTrue()
        ->and(MoveType::OutInvoice->isOutbound())->toBeTrue()
        ->and(MoveType::InInvoice->isOutbound())->toBeFalse()
        ->and(MoveType::OutRefund->isRefund())->toBeTrue()
        ->and(MoveType::InRefund->isRefund())->toBeTrue()
        ->and(MoveType::InInvoice->isRefund())->toBeFalse();
});
