<?php

declare(strict_types=1);

namespace Vanadi\Account\Models\Concerns;

use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use Vanadi\Account\Models\Company;

/**
 * Host User models should use this trait and implement Filament's HasTenants
 * (and optionally HasDefaultTenant) for multi-company Vanadi panels.
 *
 * @mixin User
 */
trait HasVanadiCompanies
{
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(
            Company::class,
            config('vanadi-account.table_prefix', 'vanadi_').'company_user',
        )->withTimestamps();
    }

    /**
     * @return array<int, Company>|Collection<int, Company>
     */
    public function getTenants(Panel $panel): array|Collection
    {
        return $this->companies()->orderBy('name')->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        if (! $tenant instanceof Company) {
            return false;
        }

        return $this->companies()->whereKey($tenant->getKey())->exists();
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        return $this->companies()->orderBy('name')->first();
    }
}
