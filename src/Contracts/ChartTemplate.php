<?php

declare(strict_types=1);

namespace Vanadi\Account\Contracts;

use Vanadi\Account\Models\Company;

interface ChartTemplate
{
    /** Short code, e.g. "ke", "generic". */
    public function code(): string;

    /** ISO 3166-1 alpha-2, e.g. "KE". */
    public function countryIso(): string;

    public function name(): string;

    /**
     * Install chart of accounts, taxes, journals, and company defaults.
     */
    public function install(Company $company): void;
}
