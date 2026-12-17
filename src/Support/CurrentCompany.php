<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

use Filament\Facades\Filament;
use Vanadi\Account\Models\Company;

final class CurrentCompany
{
    public static function get(): ?Company
    {
        if (! config('vanadi-account.tenancy.enabled', true)) {
            return null;
        }

        $tenant = Filament::getTenant();

        return $tenant instanceof Company ? $tenant : null;
    }

    public static function id(): ?int
    {
        return self::get()?->getKey();
    }

    public static function require(): Company
    {
        $company = self::get();

        if ($company === null) {
            throw new \RuntimeException('No Vanadi company tenant is set on the current Filament panel.');
        }

        return $company;
    }
}
