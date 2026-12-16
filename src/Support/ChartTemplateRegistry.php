<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

use InvalidArgumentException;
use Vanadi\Account\Contracts\ChartTemplate;

class ChartTemplateRegistry
{
    /** @var array<string, ChartTemplate> */
    private array $templates = [];

    public function register(ChartTemplate $template): void
    {
        $this->templates[$template->code()] = $template;
    }

    public function get(string $code): ChartTemplate
    {
        if (! isset($this->templates[$code])) {
            throw new InvalidArgumentException("Unknown chart template [{$code}].");
        }

        return $this->templates[$code];
    }

    public function forCountry(string $iso): ?ChartTemplate
    {
        $iso = strtoupper($iso);

        foreach ($this->templates as $template) {
            if (strtoupper($template->countryIso()) === $iso) {
                return $template;
            }
        }

        return null;
    }

    /** @return array<string, ChartTemplate> */
    public function all(): array
    {
        return $this->templates;
    }
}
