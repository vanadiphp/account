<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Vanadi\Account\AccountServiceProvider;
use Vanadi\Account\Models\City;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Country;
use Vanadi\Account\Models\Currency;
use Vanadi\Account\Services\WorldCatalogSeeder;
use Vanadi\Account\Support\WorldCatalog;

it('falls back to KES when the installation currency is blank', function (): void {
    config(['vanadi-account.currency' => '']);

    expect(WorldCatalog::installationCurrency())->toBe('KES');
});

it('returns empty catalogue options before the world tables exist', function (): void {
    Schema::dropIfExists((new City)->getTable());
    Schema::dropIfExists((new Currency)->getTable());
    Schema::dropIfExists((new Country)->getTable());

    expect(WorldCatalog::countryOptions())->toBe([])
        ->and(WorldCatalog::currencyOptions())->toBe([])
        ->and(WorldCatalog::currenciesToActivate())->toBe(['KES']);

    app(WorldCatalogSeeder::class)->seedIfEmpty();

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'World setup tables are missing');
});

it('seeds fixture countries, cities, and currencies with only the installation currency active', function (): void {
    app(WorldCatalogSeeder::class)->seed();

    expect(Country::query()->count())->toBe(2)
        ->and(City::query()->count())->toBe(3)
        ->and(City::query()->where('name', 'Nowhere')->exists())->toBeFalse()
        ->and(City::query()->where('name', 'NoZone')->value('timezone'))->toBeNull()
        ->and(Currency::query()->count())->toBe(3)
        ->and(Currency::query()->where('code', 'KES')->value('symbol'))->toBe('Ksh')
        ->and(Currency::query()->where('code', 'KES')->value('symbol_position'))->toBe('before')
        ->and((int) Currency::query()->where('code', 'USD')->value('decimal_places'))->toBe(2)
        ->and(Currency::query()->where('active', true)->pluck('code')->all())->toBe(['KES'])
        ->and(WorldCatalog::countryOptions())->toHaveKeys(['KE', 'US'])
        ->and(WorldCatalog::currencyOptions())->toHaveKey('KES')
        ->and(WorldCatalog::currencyOptions())->not->toHaveKey('USD')
        ->and(WorldCatalog::currencyOptions('USD'))->toHaveKey('USD');
});

it('also activates currencies already used by a company', function (): void {
    Company::query()->create([
        'name' => 'Dollar Traders',
        'currency' => 'usd',
        'country_code' => 'US',
    ]);
    Company::query()->create([
        'name' => 'Blank Currency',
        'currency' => '',
        'country_code' => 'KE',
    ]);

    app(WorldCatalogSeeder::class)->seed();

    expect(Currency::query()->where('active', true)->orderBy('code')->pluck('code')->all())
        ->toBe(['KES', 'USD']);
});

it('skips a second city import and seedIfEmpty after the catalogue is present', function (): void {
    $seeder = app(WorldCatalogSeeder::class);
    $seeder->seed();
    $cityCount = City::query()->count();

    $seeder->seed();
    $seeder->seedIfEmpty();

    expect(City::query()->count())->toBe($cityCount);
});

it('fills missing currency symbols on an already seeded catalogue', function (): void {
    $seeder = app(WorldCatalogSeeder::class);
    $seeder->seed();

    Currency::query()->update(['symbol' => null, 'active' => false]);
    $cityCount = City::query()->count();

    $seeder->seedIfEmpty();

    expect(City::query()->count())->toBe($cityCount)
        ->and(Currency::query()->where('code', 'KES')->value('symbol'))->toBe('Ksh')
        ->and(Currency::query()->where('active', true)->pluck('code')->all())->toBe(['KES']);
});

it('leaves a complete catalogue alone when the symbol column is absent', function (): void {
    $seeder = app(WorldCatalogSeeder::class);
    $seeder->seed();

    Schema::table((new Currency)->getTable(), function ($table): void {
        $table->dropColumn('symbol');
    });

    $seeder->seedIfEmpty();

    expect(Currency::query()->count())->toBe(3)
        ->and(Schema::hasColumn((new Currency)->getTable(), 'symbol'))->toBeFalse();
});

it('defaults a missing currency symbol and an unknown symbol position', function (): void {
    $directory = sys_get_temp_dir().'/vanadi-world-currency-'.uniqid();
    mkdir($directory);
    copy(__DIR__.'/../Fixtures/world/countries.json', $directory.'/countries.json');
    copy(__DIR__.'/../Fixtures/world/cities.tsv', $directory.'/cities.tsv');
    file_put_contents($directory.'/currencies.json', json_encode([
        ['code' => 'kes', 'name' => 'Kenyan Shilling', 'decimal_places' => 2],
        ['code' => 'SEK', 'name' => 'Swedish Krona', 'symbol' => 'kr', 'symbol_position' => 'sideways', 'decimal_places' => 2],
    ]));
    config(['vanadi-account.world.data_path' => $directory]);

    app(WorldCatalogSeeder::class)->seed();

    expect(Currency::query()->where('code', 'KES')->value('symbol'))->toBe('KES')
        ->and(Currency::query()->where('code', 'SEK')->value('symbol'))->toBe('kr')
        ->and(Currency::query()->where('code', 'SEK')->value('symbol_position'))->toBe('before');

    array_map('unlink', glob($directory.'/*') ?: []);
    rmdir($directory);
});

it('seeds on boot when the catalogue is empty', function (): void {
    config(['vanadi-account.world.seed_on_boot' => true]);

    (new AccountServiceProvider($this->app))->packageBooted();

    expect(Country::query()->count())->toBe(2)
        ->and((bool) Currency::query()->where('code', 'KES')->value('active'))->toBeTrue();
});

it('reads gzipped world files and the artisan seed command', function (): void {
    $directory = sys_get_temp_dir().'/vanadi-world-gz-'.uniqid();
    mkdir($directory);

    foreach (['countries.json', 'currencies.json', 'cities.tsv'] as $file) {
        $source = __DIR__.'/../Fixtures/world/'.$file;
        file_put_contents($directory.'/'.$file.'.gz', gzencode((string) file_get_contents($source)));
    }

    config(['vanadi-account.world.data_path' => $directory]);

    expect(Artisan::call('vanadi-account:seed-world'))->toBe(0)
        ->and(Artisan::output())->toContain('Seeded 2 countries, 3 cities, and 3 currencies')
        ->and(Currency::query()->where('active', true)->pluck('code')->all())->toBe(['KES']);

    array_map('unlink', glob($directory.'/*') ?: []);
    rmdir($directory);
});

it('inserts cities in chunks and rejects unreadable city files', function (): void {
    $directory = sys_get_temp_dir().'/vanadi-world-chunk-'.uniqid();
    mkdir($directory);
    copy(__DIR__.'/../Fixtures/world/countries.json', $directory.'/countries.json');
    copy(__DIR__.'/../Fixtures/world/currencies.json', $directory.'/currencies.json');

    $lines = [];
    for ($i = 1; $i <= 501; $i++) {
        $lines[] = implode("\t", [$i, 'City '.$i, 'City '.$i, 'KE', '0', '0', '1', 'Africa/Nairobi']);
    }
    file_put_contents($directory.'/cities.tsv', implode("\n", $lines)."\n");
    config(['vanadi-account.world.data_path' => $directory]);

    app(WorldCatalogSeeder::class)->seed();

    expect(City::query()->count())->toBe(501);

    City::query()->delete();
    chmod($directory.'/cities.tsv', 0);

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'Unable to read world cities data');

    chmod($directory.'/cities.tsv', 0644);
    unlink($directory.'/cities.tsv');
    file_put_contents($directory.'/cities.tsv.gz', gzencode($lines[0]."\n"));
    chmod($directory.'/cities.tsv.gz', 0);

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'Unable to read world cities data');

    chmod($directory.'/cities.tsv.gz', 0644);
    array_map('unlink', glob($directory.'/*') ?: []);
    rmdir($directory);
});

it('fails when world data files are missing or invalid', function (): void {
    $directory = sys_get_temp_dir().'/vanadi-world-bad-'.uniqid();
    mkdir($directory);
    config(['vanadi-account.world.data_path' => $directory]);

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'World countries data file is missing');

    file_put_contents($directory.'/countries.json', 'not-json');
    file_put_contents($directory.'/currencies.json', '[]');
    file_put_contents($directory.'/cities.tsv', '');

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'World countries data is invalid');

    file_put_contents($directory.'/countries.json', '[]');
    file_put_contents($directory.'/currencies.json', 'not-json');

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'World currencies data is invalid');

    file_put_contents($directory.'/currencies.json.gz', 'not-gzip');

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'Unable to read world currencies data');

    unlink($directory.'/currencies.json.gz');
    file_put_contents($directory.'/currencies.json', '[]');
    unlink($directory.'/cities.tsv');

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'World cities data file is missing');

    file_put_contents($directory.'/cities.tsv.gz', 'not-gzip');

    expect(fn () => app(WorldCatalogSeeder::class)->seed())
        ->toThrow(RuntimeException::class, 'Unable to read world cities data');

    array_map('unlink', glob($directory.'/*') ?: []);
    rmdir($directory);
});
