<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

use Illuminate\Database\Eloquent\Model;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\Product;

/**
 * eTIMS UI stays optional: account must boot without vanadiphp/filament or vanadiphp/etims.
 * When the app manager is present, features follow the tenant install state.
 */
final class EtimsUi
{
    public static function enabled(?Model $company = null): bool
    {
        $access = 'Vanadi\\Filament\\Support\\ModuleAccess';

        if ($company !== null && class_exists($access)) {
            return (bool) $access::isInstalled($company, 'etims');
        }

        $gate = 'Vanadi\\Filament\\Support\\NavigationGate';

        if (class_exists($gate)) {
            return (bool) $gate::allows('etims');
        }

        return true;
    }

    public static function moveFieldsVisible(): bool
    {
        return self::enabled() && SchemaColumns::has(Move::class, 'etims_state');
    }

    public static function productFieldsVisible(): bool
    {
        return self::enabled() && SchemaColumns::has(Product::class, 'etims_item_cd');
    }

    public static function deviceFieldsVisible(): bool
    {
        return self::enabled() && SchemaColumns::has(Company::class, 'etims_device_serial');
    }
}
