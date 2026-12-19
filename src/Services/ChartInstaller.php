<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Illuminate\Support\Facades\DB;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Support\ChartTemplateRegistry;

final class ChartInstaller
{
    public function __construct(
        private readonly ChartTemplateRegistry $registry,
    ) {}

    public function install(Company $company, string $templateCode): Company
    {
        $template = $this->registry->get($templateCode);

        return DB::transaction(function () use ($company, $template): Company {
            $template->install($company);
            $company->forceFill([
                'chart_template' => $template->code(),
                'country_code' => $company->country_code ?: $template->countryIso(),
            ])->save();

            return $company->refresh();
        });
    }

    public function installForCountry(Company $company, string $iso): Company
    {
        $template = $this->registry->forCountry($iso)
            ?? throw new \InvalidArgumentException("No chart template registered for country [{$iso}].");

        return $this->install($company, $template->code());
    }
}
