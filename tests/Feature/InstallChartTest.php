<?php

declare(strict_types=1);

use Vanadi\Account\Models\Account;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Services\ChartInstaller;

it('installs generic chart via artisan command', function (): void {
    $company = Company::query()->create(['name' => 'CLI Co', 'currency' => 'USD']);

    $this->artisan('vanadi-account:install-chart', [
        'company' => $company->id,
        'template' => 'generic',
    ])->assertSuccessful();

    $company->refresh();
    expect($company->chart_template)->toBe('generic')
        ->and($company->account_receivable_id)->not->toBeNull();
});

it('installs accounts journals and taxes from generic chart template', function (): void {
    $company = Company::query()->create(['name' => 'Starter', 'currency' => 'EUR']);

    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    expect(Account::query()->where('company_id', $company->id)->count())->toBeGreaterThanOrEqual(6)
        ->and(Journal::query()->where('company_id', $company->id)->count())->toBe(4)
        ->and(Tax::query()->where('company_id', $company->id)->where('type_tax_use', 'sale')->exists())->toBeTrue()
        ->and($company->default_sale_tax_id)->not->toBeNull()
        ->and($company->country_code)->toBe('XX');
});

it('reinstalls the generic chart without duplicating accounts or journals', function (): void {
    $company = Company::query()->create(['name' => 'Again', 'currency' => 'USD']);

    app(ChartInstaller::class)->install($company, 'generic');
    $accounts = Account::query()->where('company_id', $company->id)->count();
    $journals = Journal::query()->where('company_id', $company->id)->count();
    $taxes = Tax::query()->where('company_id', $company->id)->count();

    app(ChartInstaller::class)->install($company->fresh(), 'generic');

    expect(Account::query()->where('company_id', $company->id)->count())->toBe($accounts)
        ->and(Journal::query()->where('company_id', $company->id)->count())->toBe($journals)
        ->and(Tax::query()->where('company_id', $company->id)->count())->toBe($taxes)
        ->and($company->fresh()->chart_template)->toBe('generic');
});

it('throws when installForCountry has no matching template', function (): void {
    $company = Company::query()->create(['name' => 'Orphan', 'currency' => 'USD']);

    app(ChartInstaller::class)->installForCountry($company, 'KE');
})->throws(InvalidArgumentException::class, 'No chart template registered for country [KE].');

it('installs via installForCountry when a template matches the ISO', function (): void {
    $company = Company::query()->create(['name' => 'Global', 'currency' => 'USD']);

    $installed = app(ChartInstaller::class)->installForCountry($company, 'xx');
    $installed->refresh();

    expect($installed->chart_template)->toBe('generic')
        ->and($installed->country_code)->toBe('XX');
});
