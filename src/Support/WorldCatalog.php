<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Country;
use Vanadi\Account\Models\Currency;

final class WorldCatalog
{
    public static function installationCurrency(): string
    {
        $configured = strtoupper((string) config('vanadi-account.currency', 'KES'));

        return $configured !== '' ? $configured : 'KES';
    }

    /**
     * @return array<string, string>
     */
    public static function countryOptions(): array
    {
        if (! Schema::hasTable((new Country)->getTable())) {
            return [];
        }

        return Country::query()->orderBy('name')->pluck('name', 'iso2')->all();
    }

    /**
     * @return array<string, string>
     */
    public static function currencyOptions(?string $include = null): array
    {
        if (! Schema::hasTable((new Currency)->getTable())) {
            return [];
        }

        $query = Currency::query()->orderBy('code');

        if (filled($include)) {
            $query->where(function ($currencies) use ($include): void {
                $currencies->where('active', true)->orWhere('code', strtoupper($include));
            });
        } else {
            $query->where('active', true);
        }

        return $query->get()
            ->mapWithKeys(fn (Currency $currency): array => [
                $currency->code => $currency->code.' · '.$currency->name,
            ])
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function currenciesToActivate(): array
    {
        $codes = [self::installationCurrency()];

        if (Schema::hasTable((new Company)->getTable())) {
            foreach (Company::query()->pluck('currency') as $currency) {
                if (filled($currency)) {
                    $codes[] = strtoupper((string) $currency);
                }
            }
        }

        return array_values(array_unique($codes));
    }
}
