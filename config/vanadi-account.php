<?php

declare(strict_types=1);
use Vanadi\Account\Charts\GenericChartTemplate;

return [
    /*
    |--------------------------------------------------------------------------
    | Table prefix
    |--------------------------------------------------------------------------
    */
    'table_prefix' => env('VANADI_ACCOUNT_TABLE_PREFIX', 'vanadi_'),

    /*
    |--------------------------------------------------------------------------
    | Money
    |--------------------------------------------------------------------------
    | Amounts are stored as decimal strings; computation uses BCMath.
    */
    'decimal_places' => 2,
    'bcmath_scale' => 6,

    /*
    |--------------------------------------------------------------------------
    | Installation currency
    |--------------------------------------------------------------------------
    | World currencies are seeded inactive except this code, plus any currency
    | already used by a company.
    */
    'currency' => env('VANADI_ACCOUNT_CURRENCY', 'KES'),

    /*
    |--------------------------------------------------------------------------
    | World catalogue
    |--------------------------------------------------------------------------
    */
    'world' => [
        'seed_on_boot' => env('VANADI_ACCOUNT_SEED_WORLD', true),
        'data_path' => env('VANADI_ACCOUNT_WORLD_DATA', dirname(__DIR__).'/resources/data'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Chart templates
    |--------------------------------------------------------------------------
    | FQCN list of Vanadi\Account\Contracts\ChartTemplate implementations.
    | Country packs (e.g. vanadiphp/l10n-ke) register additional templates.
    */
    'chart_templates' => [
        GenericChartTemplate::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-company tenancy
    |--------------------------------------------------------------------------
    | Company is the Filament tenant. Hosts should use HasVanadiCompanies on
    | their User model and register Panel::tenant(Company::class, 'slug').
    */
    'tenancy' => [
        'enabled' => env('VANADI_ACCOUNT_TENANCY', true),
    ],

    // Resolved at runtime when null: config('auth.providers.users.model').
    'user_model' => env('VANADI_ACCOUNT_USER_MODEL'),
];
