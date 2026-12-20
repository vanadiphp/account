<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Vanadi\Account\Models\City;
use Vanadi\Account\Models\Country;
use Vanadi\Account\Models\Currency;
use Vanadi\Account\Support\WorldCatalog;

class WorldCatalogSeeder
{
    public function seedIfEmpty(): void
    {
        if (! $this->tablesReady()) {
            return;
        }

        $complete = Country::query()->exists() && Currency::query()->exists() && City::query()->exists();

        if ($complete && ! $this->currenciesNeedFormatting()) {
            return;
        }

        if ($complete) {
            $this->seedCurrencies();
            $this->activateInstallationCurrencies();

            return;
        }

        $this->seed();
    }

    public function seed(): void
    {
        if (! $this->tablesReady()) {
            throw new RuntimeException('World setup tables are missing. Run migrations first.');
        }

        $this->seedCountries();
        $this->seedCurrencies();
        $this->seedCities();
        $this->activateInstallationCurrencies();
    }

    private function tablesReady(): bool
    {
        return Schema::hasTable((new Country)->getTable())
            && Schema::hasTable((new Currency)->getTable())
            && Schema::hasTable((new City)->getTable());
    }

    private function seedCountries(): void
    {
        $now = now();
        $rows = [];

        foreach ($this->json('countries') as $country) {
            $rows[] = [
                'iso2' => strtoupper((string) $country['iso2']),
                'iso3' => strtoupper((string) $country['iso3']),
                'name' => (string) $country['name'],
                'numeric_code' => $country['numeric_code'] ?? null,
                'region' => $country['region'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Country::query()->upsert($chunk, ['iso2'], ['iso3', 'name', 'numeric_code', 'region', 'updated_at']);
        }
    }

    private function seedCurrencies(): void
    {
        $now = now();
        $rows = [];

        foreach ($this->json('currencies') as $currency) {
            $code = strtoupper((string) $currency['code']);
            $position = (string) ($currency['symbol_position'] ?? 'before');

            $rows[] = [
                'code' => $code,
                'name' => (string) $currency['name'],
                'numeric_code' => $currency['numeric_code'] ?? null,
                'symbol' => filled($currency['symbol'] ?? null) ? (string) $currency['symbol'] : $code,
                'symbol_position' => in_array($position, ['before', 'after'], true) ? $position : 'before',
                'decimal_places' => (int) ($currency['decimal_places'] ?? 2),
                'active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Currency::query()->upsert($chunk, ['code'], ['name', 'numeric_code', 'symbol', 'symbol_position', 'decimal_places', 'updated_at']);
        }
    }

    private function currenciesNeedFormatting(): bool
    {
        $table = (new Currency)->getTable();

        if (! Schema::hasColumn($table, 'symbol')) {
            return false;
        }

        return Currency::query()
            ->where(function ($currencies): void {
                $currencies->whereNull('symbol')->orWhere('symbol', '');
            })
            ->exists();
    }

    private function seedCities(): void
    {
        if (City::query()->exists()) {
            return;
        }

        $countries = Country::query()->pluck('id', 'iso2');
        $now = now();
        $chunk = [];

        foreach ($this->cityRows() as $row) {
            $countryId = $countries[$row['country']] ?? null;

            if ($countryId === null) {
                continue;
            }

            $chunk[] = [
                'country_id' => $countryId,
                'geoname_id' => $row['geoname_id'],
                'name' => $row['name'],
                'ascii_name' => $row['ascii_name'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'population' => $row['population'],
                'timezone' => $row['timezone'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($chunk) === 500) {
                DB::table((new City)->getTable())->insert($chunk);
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            DB::table((new City)->getTable())->insert($chunk);
        }
    }

    private function activateInstallationCurrencies(): void
    {
        Currency::query()
            ->whereIn('code', WorldCatalog::currenciesToActivate())
            ->update(['active' => true]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function json(string $name): array
    {
        $decoded = json_decode($this->read($name, 'json'), true);

        if (! is_array($decoded)) {
            throw new RuntimeException("World {$name} data is invalid.");
        }

        return array_values($decoded);
    }

    /**
     * @return \Generator<int, array{geoname_id: int, name: string, ascii_name: string, country: string, latitude: string, longitude: string, population: int, timezone: string|null}>
     */
    private function cityRows(): \Generator
    {
        $handle = $this->openCities();

        try {
            while (($line = fgets($handle)) !== false) {
                $parts = explode("\t", rtrim($line, "\r\n"));

                if (count($parts) < 8 || $parts[0] === '' || $parts[3] === '') {
                    continue;
                }

                yield [
                    'geoname_id' => (int) $parts[0],
                    'name' => $parts[1],
                    'ascii_name' => $parts[2],
                    'country' => strtoupper($parts[3]),
                    'latitude' => $parts[4],
                    'longitude' => $parts[5],
                    'population' => (int) $parts[6],
                    'timezone' => $parts[7] !== '' ? $parts[7] : null,
                ];
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return resource
     */
    private function openCities()
    {
        $path = $this->resolvePath('cities', 'tsv');

        if (str_ends_with($path, '.gz')) {
            $magic = (string) @file_get_contents($path, false, null, 0, 2);
            $handle = $magic === "\x1f\x8b" ? @gzopen($path, 'rb') : false;

            if ($handle === false) {
                throw new RuntimeException("Unable to read world cities data at [{$path}].");
            }

            return $handle;
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to read world cities data at [{$path}].");
        }

        return $handle;
    }

    private function read(string $name, string $extension): string
    {
        $path = $this->resolvePath($name, $extension);
        $raw = @file_get_contents($path);
        $contents = str_ends_with($path, '.gz')
            ? @gzdecode((string) $raw)
            : $raw;

        if ($contents === false || $contents === '') {
            throw new RuntimeException("Unable to read world {$name} data at [{$path}].");
        }

        return $contents;
    }

    private function resolvePath(string $name, string $extension): string
    {
        $directory = rtrim((string) config('vanadi-account.world.data_path', dirname(__DIR__, 2).'/resources/data'), '/');

        foreach (["{$directory}/{$name}.{$extension}.gz", "{$directory}/{$name}.{$extension}"] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new RuntimeException("World {$name} data file is missing from [{$directory}].");
    }
}
