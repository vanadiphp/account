<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Support\Money;

final class TaxCalculator
{
    /**
     * @param  iterable<Tax>  $taxes
     * @return array{untaxed: string, tax: string, total: string, taxes: list<array{tax: Tax, base: string, amount: string}>}
     */
    public function compute(string $priceUnit, string $quantity, string $discountPercent, iterable $taxes, ?bool $pricesIncludeTax = null): array
    {
        $gross = Money::mul($priceUnit, $quantity);
        if (Money::compare($discountPercent, '0') > 0) {
            $discountFactor = Money::sub('100', $discountPercent);
            $gross = Money::div(Money::mul($gross, $discountFactor), '100');
        }

        $taxes = is_array($taxes) ? $taxes : iterator_to_array($taxes);
        $priceInclude = $pricesIncludeTax === true
            || collect($taxes)->contains(fn (Tax $tax): bool => $tax->price_include);

        $untaxed = Money::of($gross);
        if ($priceInclude && $taxes !== []) {
            $untaxed = $this->extractBase($gross, $taxes, $pricesIncludeTax === true);
        }

        $taxRows = [];
        $taxTotal = '0';
        foreach ($taxes as $tax) {
            $amount = $this->taxAmount($untaxed, $tax);
            $taxRows[] = [
                'tax' => $tax,
                'base' => Money::round($untaxed),
                'amount' => Money::round($amount),
            ];
            $taxTotal = Money::add($taxTotal, $amount);
        }

        $untaxed = Money::round($untaxed);
        $taxTotal = Money::round($taxTotal);
        $total = Money::round(Money::add($untaxed, $taxTotal));

        return [
            'untaxed' => $untaxed,
            'tax' => $taxTotal,
            'total' => $total,
            'taxes' => $taxRows,
        ];
    }

    /** @param  list<Tax>  $taxes */
    private function extractBase(string $gross, array $taxes, bool $companyPricesIncludeTax): string
    {
        // Single-pass for percent taxes that are price-included: base = gross / (1 + rate/100)
        $factor = '1';
        foreach ($taxes as $tax) {
            if ($tax->amount_type === TaxAmountType::Percent && ($companyPricesIncludeTax || $tax->price_include)) {
                $factor = Money::add($factor, Money::div(Money::of((string) $tax->amount), '100'));
            }
        }

        return Money::div($gross, $factor);
    }

    private function taxAmount(string $base, Tax $tax): string
    {
        return match ($tax->amount_type) {
            TaxAmountType::Percent => Money::div(Money::mul($base, Money::of((string) $tax->amount)), '100'),
            TaxAmountType::Fixed => Money::of((string) $tax->amount),
        };
    }
}
