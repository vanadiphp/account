<?php

declare(strict_types=1);

use Vanadi\Account\Support\Money;

it('rounds half up to configured decimals', function (): void {
    expect(Money::round('1.225'))->toBe('1.23')
        ->and(Money::round('1.224'))->toBe('1.22');
});

it('adds and compares decimal strings', function (): void {
    expect(Money::add('10.50', '1.25'))->toBe('11.750000')
        ->and(Money::equals('11.75', Money::add('10.50', '1.25')))->toBeTrue()
        ->and(Money::isZero('0.00'))->toBeTrue();
});
