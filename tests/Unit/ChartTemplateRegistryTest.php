<?php

declare(strict_types=1);

use Vanadi\Account\Charts\GenericChartTemplate;
use Vanadi\Account\Support\ChartTemplateRegistry;

it('registers templates by code and returns them from all()', function (): void {
    $registry = new ChartTemplateRegistry;
    $generic = new GenericChartTemplate;

    $registry->register($generic);

    expect($registry->all())->toHaveKey('generic')
        ->and($registry->get('generic'))->toBe($generic)
        ->and($generic->name())->toBe('Generic');
});

it('throws when getting an unknown template code', function (): void {
    $registry = new ChartTemplateRegistry;

    $registry->get('missing');
})->throws(InvalidArgumentException::class, 'Unknown chart template [missing].');

it('finds a template by country ISO case-insensitively', function (): void {
    $registry = new ChartTemplateRegistry;
    $registry->register(new GenericChartTemplate);

    expect($registry->forCountry('xx'))->not->toBeNull()
        ->and($registry->forCountry('XX')->code())->toBe('generic')
        ->and($registry->forCountry('KE'))->toBeNull();
});

it('resolves templates from the application registry singleton', function (): void {
    $registry = app(ChartTemplateRegistry::class);

    expect($registry->get('generic')->code())->toBe('generic');
});
