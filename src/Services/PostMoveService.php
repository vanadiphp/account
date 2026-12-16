<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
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

            return $move->refresh()->load('lines');
        });
    }

    private function prepareInvoiceAccounting(Move $move): void
    {
        // Drop previous accounting/tax lines; keep product lines.
        $move->lines()
            ->where(function ($q): void {
                $q->whereNull('display_type')
                    ->orWhereNotIn('display_type', [DisplayType::Product->value, DisplayType::LineSection->value, DisplayType::LineNote->value]);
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

        $amountUntaxed = '0';
        $amountTax = '0';
        $amountTotal = '0';
        $taxBuckets = []; // tax_id => ['tax' => Tax, 'base' =>, 'amount' =>]
        $sequence = 10;

        foreach ($productLines as $line) {
            /** @var MoveLine $line */
            $taxes = $line->taxes;
            if ($taxes->isEmpty() && $line->product?->sale_tax_id) {
                $saleTax = Tax::query()->find($line->product->sale_tax_id);
                if ($saleTax) {
                    $line->taxes()->sync([$saleTax->id]);
                    $taxes = collect([$saleTax]);
                }
            }

            $computed = $this->taxes->compute(
                Money::of((string) $line->price_unit),
                Money::of((string) $line->quantity),
                Money::of((string) $line->discount),
                $taxes,
            );

            $incomeAccount = $line->product?->resolveIncomeAccount()
                ?? $move->company->incomeAccount
                ?? throw new RuntimeException('Missing income account.');

            $line->forceFill([
                'company_id' => $move->company_id,
                'account_id' => $incomeAccount->id,
                'partner_id' => $partner->id,
                'price_subtotal' => $computed['untaxed'],
                'price_total' => $computed['total'],
                'debit' => '0',
                'credit' => $move->move_type === MoveType::OutRefund ? '0' : $computed['untaxed'],
                'balance' => $move->move_type === MoveType::OutRefund
                    ? Money::of($computed['untaxed'])
                    : Money::neg($computed['untaxed']),
                'sequence' => $sequence,
            ])->save();

            if ($move->move_type === MoveType::OutRefund) {
                $line->forceFill([
                    'debit' => $computed['untaxed'],
                    'credit' => '0',
                ])->save();
            }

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
            $taxAccount = $move->move_type === MoveType::OutRefund
                ? ($tax->refundAccount ?? $tax->invoiceAccount)
                : $tax->invoiceAccount;

            if ($taxAccount === null) {
                throw new RuntimeException("Tax [{$tax->name}] has no invoice account.");
            }

            $amount = Money::round($bucket['amount']);
            $isRefund = $move->move_type === MoveType::OutRefund;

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
                'debit' => $isRefund ? $amount : '0',
                'credit' => $isRefund ? '0' : $amount,
                'balance' => $isRefund ? $amount : Money::neg($amount),
                'sequence' => $sequence,
            ]);
            $sequence += 10;
        }

        $receivable = $partner->receivableAccount();
        $total = Money::round($amountTotal);
        $isRefund = $move->move_type === MoveType::OutRefund;

        MoveLine::query()->create([
            'move_id' => $move->id,
            'company_id' => $move->company_id,
            'account_id' => $receivable->id,
            'partner_id' => $partner->id,
            'display_type' => DisplayType::PaymentTerm,
            'name' => $partner->name,
            'quantity' => 1,
            'price_unit' => $total,
            'price_subtotal' => $total,
            'price_total' => $total,
            'debit' => $isRefund ? '0' : $total,
            'credit' => $isRefund ? $total : '0',
            'balance' => $isRefund ? Money::neg($total) : $total,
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
