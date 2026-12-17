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
    | Chart templates
    |--------------------------------------------------------------------------
    | FQCN list of Vanadi\Account\Contracts\ChartTemplate implementations.
    | Country packs (e.g. vanadiphp/l10n-ke) register additional templates.
    */
    'chart_templates' => [
        GenericChartTemplate::class,
    ],
];
