<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Events\MovePosted;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Support\Money;

final class PostMoveService
{
    public function __construct(
        private readonly TaxCalculator $taxes = new TaxCalculator,
    ) {}

    public function post(Move $move): Move
    {
        return DB::transaction(function () use ($move): Move {
            $move->refresh();
            $move->load(['lines.taxes', 'lines.product', 'partner', 'company', 'journal']);

            if (! $move->isDraft()) {
                throw new RuntimeException('Only draft moves can be posted.');
            }

            if ($move->move_type->isInvoice()) {
                $this->prepareInvoiceAccounting($move);
            }

            $this->assertBalanced($move);

            $name = $move->name ?: $move->journal->nextSequenceName();

            $move->forceFill([
                'state' => MoveState::Posted,
                'name' => $name,
                'posted_at' => now(),
                'amount_residual' => $move->amount_total,
            ])->save();

            $posted = $move->refresh()->load('lines');
            event(new MovePosted($posted));

            return $posted;
        });
    }

    private function prepareInvoiceAccounting(Move $move): void
    {
        $move->lines()
            ->where(function ($q): void {
                $q->whereNull('display_type')
                    ->orWhereNotIn('display_type', [
                        DisplayType::Product->value,
                        DisplayType::LineSection->value,
                        DisplayType::LineNote->value,
                    ]);
            })
            ->delete();

        $productLines = $move->lines()->where('display_type', DisplayType::Product->value)->orderBy('sequence')->get();
        if ($productLines->isEmpty()) {
            throw new RuntimeException('Invoice has no product lines.');
        }

        $partner = $move->partner;
        if ($partner === null) {
            throw new RuntimeException('Invoice requires a partner.');
        }

        $isCustomer = $move->move_type->isOutbound();
        $isRefund = $move->move_type->isRefund();
        // Product line: customer invoice credits income; vendor bill debits expense; refunds flip.
        $productIsDebit = ($isCustomer && $isRefund) || (! $isCustomer && ! $isRefund);

        $amountUntaxed = '0';
        $amountTax = '0';
        $amountTotal = '0';
        $taxBuckets = [];
        $sequence = 10;

        foreach ($productLines as $line) {
            /** @var MoveLine $line */
            $taxes = $line->taxes;
            if ($taxes->isEmpty()) {
                $fallbackTaxId = $isCustomer
                    ? ($line->product?->sale_tax_id ?: $move->company->default_sale_tax_id)
                    : ($line->product?->purchase_tax_id ?: $move->company->default_purchase_tax_id);
                if ($fallbackTaxId) {
                    $fallback = Tax::query()->find($fallbackTaxId);
                    if ($fallback) {
                        $line->taxes()->sync([$fallback->id]);
                        $taxes = collect([$fallback]);
                    }
                }
            }

            $computed = $this->taxes->compute(
                Money::of((string) $line->price_unit),
                Money::of((string) $line->quantity),
                Money::of((string) $line->discount),
                $taxes,
                $move->company->pricesIncludeTax(),
            );

            // Prefer the product's account, then company defaults. Do not call
            // Product::resolve*Account() here — those throw instead of returning null.
            $plAccount = $isCustomer
                ? ($line->product?->incomeAccount ?? $move->company->incomeAccount)
                : ($line->product?->expenseAccount ?? $move->company->expenseAccount);

            if ($plAccount === null) {
                throw new RuntimeException($isCustomer ? 'Missing income account.' : 'Missing expense account.');
            }

            $untaxed = $computed['untaxed'];
            $line->forceFill([
                'company_id' => $move->company_id,
                'account_id' => $plAccount->id,
                'partner_id' => $partner->id,
                'price_subtotal' => $untaxed,
                'price_total' => $computed['total'],
                'debit' => $productIsDebit ? $untaxed : '0',
                'credit' => $productIsDebit ? '0' : $untaxed,
                'balance' => $productIsDebit ? $untaxed : Money::neg($untaxed),
                'sequence' => $sequence,
            ])->save();

            foreach ($computed['taxes'] as $row) {
                $taxId = $row['tax']->id;
                if (! isset($taxBuckets[$taxId])) {
                    $taxBuckets[$taxId] = [
                        'tax' => $row['tax'],
                        'base' => '0',
                        'amount' => '0',
                    ];
                }
                $taxBuckets[$taxId]['base'] = Money::add($taxBuckets[$taxId]['base'], $row['base']);
                $taxBuckets[$taxId]['amount'] = Money::add($taxBuckets[$taxId]['amount'], $row['amount']);
            }

            $amountUntaxed = Money::add($amountUntaxed, $computed['untaxed']);
            $amountTax = Money::add($amountTax, $computed['tax']);
            $amountTotal = Money::add($amountTotal, $computed['total']);
            $sequence += 10;
        }

        foreach ($taxBuckets as $bucket) {
            /** @var Tax $tax */
            $tax = $bucket['tax'];
            $taxAccount = $isRefund
                ? ($tax->refundAccount ?? $tax->invoiceAccount)
                : $tax->invoiceAccount;

            if ($taxAccount === null) {
                throw new RuntimeException("Tax [{$tax->name}] has no invoice account.");
            }

            $amount = Money::round($bucket['amount']);
            $taxIsDebit = $productIsDebit;

            MoveLine::query()->create([
                'move_id' => $move->id,
                'company_id' => $move->company_id,
                'account_id' => $taxAccount->id,
                'partner_id' => $partner->id,
                'tax_id' => $tax->id,
                'display_type' => DisplayType::Tax,
                'name' => $tax->name,
                'quantity' => 1,
                'price_unit' => $amount,
                'price_subtotal' => $amount,
                'price_total' => $amount,
                'debit' => $taxIsDebit ? $amount : '0',
                'credit' => $taxIsDebit ? '0' : $amount,
                'balance' => $taxIsDebit ? $amount : Money::neg($amount),
                'sequence' => $sequence,
            ]);
            $sequence += 10;
        }

        $counterpart = $isCustomer ? $partner->receivableAccount() : $partner->payableAccount();
        $total = Money::round($amountTotal);
        // AR/AP line flips relative to product lines so the move balances.
        $counterpartIsDebit = ! $productIsDebit;

        MoveLine::query()->create([
            'move_id' => $move->id,
            'company_id' => $move->company_id,
            'account_id' => $counterpart->id,
            'partner_id' => $partner->id,
            'display_type' => DisplayType::PaymentTerm,
            'name' => $partner->name,
            'quantity' => 1,
            'price_unit' => $total,
            'price_subtotal' => $total,
            'price_total' => $total,
            'debit' => $counterpartIsDebit ? $total : '0',
            'credit' => $counterpartIsDebit ? '0' : $total,
            'balance' => $counterpartIsDebit ? $total : Money::neg($total),
            'sequence' => 1000,
        ]);

        $move->forceFill([
            'amount_untaxed' => Money::round($amountUntaxed),
            'amount_tax' => Money::round($amountTax),
            'amount_total' => $total,
            'currency' => $move->currency ?: $move->company->currency,
            'invoice_date' => $move->invoice_date ?: $move->date,
        ])->save();

        $move->unsetRelation('lines');
        $move->load('lines');
    }

    private function assertBalanced(Move $move): void
    {
        $debit = '0';
        $credit = '0';

        foreach ($move->lines as $line) {
            if (in_array($line->display_type, [DisplayType::LineSection, DisplayType::LineNote], true)) {
                continue;
            }
            $debit = Money::add($debit, Money::of((string) $line->debit));
            $credit = Money::add($credit, Money::of((string) $line->credit));
        }

        if (! Money::equals($debit, $credit)) {
            throw new RuntimeException("Move is not balanced: debit={$debit} credit={$credit}.");
        }
    }
}
