<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Support\SchemaColumns;

it('detects existing and missing columns on a model table', function (): void {
    expect(SchemaColumns::has(Company::class, 'name'))->toBeTrue()
        ->and(SchemaColumns::has(new Company, 'currency'))->toBeTrue()
        ->and(SchemaColumns::has(Company::class, 'nonexistent_column_xyz'))->toBeFalse();
});
