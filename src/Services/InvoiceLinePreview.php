<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Support\Money;

/**
 * Quote line and document totals before a move is posted.
 * Uses the same tax rules as {@see PostMoveService}.
 */
final class InvoiceLinePreview
{
    public function __construct(
        private readonly TaxCalculator $taxes = new TaxCalculator,
    ) {}

    public function typeFrom(mixed $livewire): MoveType
    {
        $record = null;

        if (is_object($livewire) && method_exists($livewire, 'getRecord')) {
            $record = $livewire->getRecord();
        }

        if ($record instanceof Move && $record->exists) {
            return $record->move_type;
        }

        $raw = null;

        if (is_object($livewire) && isset($livewire->data) && is_array($livewire->data)) {
            $raw = $livewire->data['move_type'] ?? null;
        }

        return MoveType::tryFrom((string) $raw) ?? MoveType::OutInvoice;
    }

    public function total(MoveLine $line, MoveType $type): string
    {
        return $this->quote($line, $type)['total'];
    }

    /**
     * @return array{untaxed: string, tax: string, total: string, taxes: list<array{tax: Tax, base: string, amount: string}>}
     */
    public function quote(MoveLine $line, MoveType $type): array
    {
        $product = $this->product($line);
        $isPurchase = in_array($type, [MoveType::InInvoice, MoveType::InRefund], true);
        $taxes = $this->taxesFor($line, $product, $isPurchase);
        $company = $product?->company ?? $this->company($line);

        return $this->taxes->compute(
            Money::of($this->amount($line->price_unit)),
            Money::of($this->amount($line->quantity)),
            Money::of($this->amount($line->discount)),
            $taxes,
            $company?->pricesIncludeTax() ?? false,
        );
    }

    /**
     * @return array{
     *     rows: list<array{name: string, quantity: string, price_unit: string, subtotal: string, total: string}>,
     *     untaxed: string,
     *     tax: string,
     *     total: string,
     *     residual: string
     * }
     */
    public function document(Move $move): array
    {
        $move->loadMissing(['lines.product', 'lines.taxes', 'company', 'partner']);

        $rows = [];
        $untaxed = '0';
        $tax = '0';
        $total = '0';

        foreach ($move->lines as $line) {
            if (! $this->isProductLine($line)) {
                continue;
            }

            if ($move->isDraft()) {
                $quote = $this->quote($line, $move->move_type);
                $lineUntaxed = $quote['untaxed'];
                $lineTotal = $quote['total'];
                $untaxed = Money::add($untaxed, $lineUntaxed);
                $tax = Money::add($tax, $quote['tax']);
                $total = Money::add($total, $lineTotal);
            } else {
                $lineUntaxed = Money::of((string) $line->price_subtotal);
                $lineTotal = Money::of((string) $line->price_total);
            }

            $rows[] = [
                'name' => filled($line->name) ? (string) $line->name : (string) ($line->product?->name ?? 'Item'),
                'quantity' => Money::of((string) $line->quantity),
                'price_unit' => Money::of((string) $line->price_unit),
                'subtotal' => $lineUntaxed,
                'total' => $lineTotal,
            ];
        }

        if (! $move->isDraft()) {
            $untaxed = Money::of((string) $move->amount_untaxed);
            $tax = Money::of((string) $move->amount_tax);
            $total = Money::of((string) $move->amount_total);
            $residual = Money::of((string) $move->amount_residual);
        } else {
            $residual = $total;
        }

        return [
            'rows' => $rows,
            'untaxed' => Money::round($untaxed),
            'tax' => Money::round($tax),
            'total' => Money::round($total),
            'residual' => Money::round($residual),
        ];
    }

    private function product(MoveLine $line): ?Product
    {
        if ($line->relationLoaded('product')) {
            $product = $line->product;
        } elseif ($line->product_id) {
            $product = Product::query()->with([
                'saleTax',
                'purchaseTax',
                'company.defaultSaleTax',
                'company.defaultPurchaseTax',
            ])->find($line->product_id);
            $line->setRelation('product', $product);
        } else {
            return null;
        }

        if (! $product instanceof Product) {
            return null;
        }

        if (! $product->relationLoaded('saleTax') || ! $product->relationLoaded('company')) {
            $product->loadMissing(['saleTax', 'purchaseTax', 'company.defaultSaleTax', 'company.defaultPurchaseTax']);
        }

        return $product;
    }

    /**
     * @return list<Tax>
     */
    private function taxesFor(MoveLine $line, ?Product $product, bool $isPurchase): array
    {
        if ($line->exists) {
            $line->loadMissing('taxes');

            if ($line->taxes->isNotEmpty()) {
                return $line->taxes->all();
            }
        }

        $company = $product?->company ?? $this->company($line);
        $fallback = $isPurchase
            ? ($product?->purchaseTax ?? $company?->defaultPurchaseTax)
            : ($product?->saleTax ?? $company?->defaultSaleTax);

        return $fallback instanceof Tax ? [$fallback] : [];
    }

    private function company(MoveLine $line): ?Company
    {
        if ($line->relationLoaded('company') && $line->company) {
            return $line->company;
        }

        if ($line->company_id) {
            return Company::query()->with(['defaultSaleTax', 'defaultPurchaseTax'])->find($line->company_id);
        }

        if ($line->relationLoaded('move')) {
            return $line->move?->company;
        }

        return null;
    }

    private function isProductLine(MoveLine $line): bool
    {
        $type = $line->display_type;
        $value = $type instanceof DisplayType ? $type->value : $type;

        return ($value === DisplayType::Product->value || $value === null) && filled($line->product_id);
    }

    private function amount(mixed $value): string
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return '0';
        }

        return (string) $value;
    }
}
