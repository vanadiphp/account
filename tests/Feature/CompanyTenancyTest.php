<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Tests\Models\User;

beforeEach(function (): void {
    config()->set('vanadi-account.user_model', User::class);
    config()->set('vanadi-account.tenancy.enabled', true);
    config()->set('auth.providers.users.model', User::class);

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->timestamps();
        });
    }
});

it('auto-fills a unique company slug from the name and exposes HasName', function (): void {
    $first = Company::query()->create(['name' => 'Acme Traders', 'currency' => 'KES']);
    $second = Company::query()->create(['name' => 'Acme Traders', 'currency' => 'KES']);

    expect($first->slug)->toBe('acme-traders')
        ->and($second->slug)->toBe('acme-traders-1')
        ->and($first->getFilamentName())->toBe('Acme Traders')
        ->and($first->getRouteKeyName())->toBe('slug');
});

it('attaches users through the company_user pivot', function (): void {
    $company = Company::query()->create(['name' => 'Pivot Co', 'currency' => 'USD']);
    $user = User::query()->create([
        'name' => 'Admin',
        'email' => 'admin@tenancy.test',
        'password' => 'secret',
    ]);

    $company->users()->attach($user);

    expect($company->users()->pluck('users.id')->all())->toContain($user->id)
        ->and($user->companies()->pluck('vanadi_companies.id')->all())->toContain($company->id);
});

it('resolves HasVanadiCompanies tenant contract methods', function (): void {
    $user = User::query()->create([
        'name' => 'Tenant User',
        'email' => 'tenant@tenancy.test',
        'password' => 'secret',
    ]);
    $alpha = Company::query()->create(['name' => 'Alpha Co', 'currency' => 'KES']);
    $beta = Company::query()->create(['name' => 'Beta Co', 'currency' => 'KES']);
    $other = Company::query()->create(['name' => 'Other Co', 'currency' => 'KES']);

    $user->companies()->attach([$alpha->id, $beta->id]);

    $panel = Panel::make()->id('tenancy-test');

    expect($user->getTenants($panel)->pluck('id')->all())
        ->toEqualCanonicalizing([$alpha->id, $beta->id])
        ->and($user->canAccessTenant($alpha))->toBeTrue()
        ->and($user->canAccessTenant($other))->toBeFalse()
        ->and($user->getDefaultTenant($panel)?->id)->toBe($alpha->id);
});

it('fills CurrentCompany from Filament tenant for create hooks', function (): void {
    $company = Company::query()->create(['name' => 'Tenant Hook Co', 'currency' => 'KES']);

    $filament = Mockery::mock();
    $filament->shouldReceive('getTenant')->andReturn($company)->byDefault();
    app()->instance('filament', $filament);
    Filament::clearResolvedInstances();

    expect(CurrentCompany::get()?->is($company))->toBeTrue()
        ->and(CurrentCompany::id())->toBe($company->id)
        ->and(CurrentCompany::require()->is($company))->toBeTrue();

    $partner = Partner::query()->create([
        'company_id' => CurrentCompany::id(),
        'name' => 'Hook Partner',
        'is_customer' => true,
    ]);

    expect($partner->company_id)->toBe($company->id);

    $empty = Mockery::mock();
    $empty->shouldReceive('getTenant')->andReturn(null);
    app()->instance('filament', $empty);
    Filament::clearResolvedInstances();

    expect(CurrentCompany::get())->toBeNull();
});

it('ignores CurrentCompany when tenancy is disabled or tenant is missing', function (): void {
    config()->set('vanadi-account.tenancy.enabled', false);
    expect(CurrentCompany::get())->toBeNull()
        ->and(CurrentCompany::id())->toBeNull();

    config()->set('vanadi-account.tenancy.enabled', true);

    $empty = Mockery::mock();
    $empty->shouldReceive('getTenant')->andReturn(null);
    app()->instance('filament', $empty);
    Filament::clearResolvedInstances();

    expect(CurrentCompany::get())->toBeNull();

    $other = Mockery::mock();
    $other->shouldReceive('getTenant')->andReturn(new stdClass);
    app()->instance('filament', $other);
    Filament::clearResolvedInstances();

    expect(CurrentCompany::get())->toBeNull();

    expect(fn () => CurrentCompany::require())
        ->toThrow(RuntimeException::class, 'No Vanadi company tenant is set');
});
