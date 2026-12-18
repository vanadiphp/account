<?php

declare(strict_types=1);

namespace Vanadi\Account\Tests\Models;

use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Vanadi\Account\Models\Concerns\HasVanadiCompanies;

class User extends Authenticatable implements HasDefaultTenant, HasTenants
{
    use HasVanadiCompanies;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
