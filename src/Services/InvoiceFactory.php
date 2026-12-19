<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Models\Tax;

final class InvoiceFactory
{
    /**
     * @param  list<array{product: Product, quantity?: float|string, price_unit?: float|string, discount?: float|string, name?: string|null, taxes?: list<Tax>}>  $lines
     */
    public function draft(
        Company $company,
        Partner $partner,
        array $lines,
        MoveType $type = MoveType::OutInvoice,
        ?Journal $journal = null,
        ?string $date = null,
    ): Move {
        $isPurchase = in_array($type, [MoveType::InInvoice, MoveType::InRefund], true);

        $journal ??= Journal::query()
            ->where('company_id', $company->id)
            ->where('type', $isPurchase ? JournalType::Purchase : JournalType::Sale)
            ->firstOrFail();

        $move = Move::query()->create([
            'company_id' => $company->id,
            'journal_id' => $journal->id,
            'partner_id' => $partner->id,
            'move_type' => $type,
            'state' => MoveState::Draft,
            'date' => $date ?? now()->toDateString(),
            'invoice_date' => $date ?? now()->toDateString(),
            'currency' => $company->currency,
        ]);

        $sequence = 10;
        foreach ($lines as $row) {
            /** @var Product $product */
            $product = $row['product'];
            $line = MoveLine::query()->create([
                'move_id' => $move->id,
                'company_id' => $company->id,
                'product_id' => $product->id,
                'partner_id' => $partner->id,
                'display_type' => DisplayType::Product,
                'name' => filled($row['name'] ?? null) ? (string) $row['name'] : $product->name,
                'quantity' => $row['quantity'] ?? 1,
                'price_unit' => $row['price_unit'] ?? ($isPurchase ? $product->standard_price : $product->list_price),
                'discount' => $row['discount'] ?? 0,
                'sequence' => $sequence,
            ]);

            $taxes = $row['taxes'] ?? array_filter([
                $isPurchase
                    ? ($product->purchaseTax ?? $company->defaultPurchaseTax)
                    : ($product->saleTax ?? $company->defaultSaleTax),
            ]);
            if ($taxes !== []) {
                $line->taxes()->sync(collect($taxes)->map->id->all());
            }

            $sequence += 10;
        }

        return $move->load('lines.taxes');
    }

    /**
     * Draft a credit note (out_refund) or vendor refund (in_refund) from a posted invoice/bill.
     */
    public function reverse(Move $source): Move
    {
        if (! $source->isPosted()) {
            throw new \RuntimeException('Only posted moves can be reversed.');
        }

        $refundType = match ($source->move_type) {
            MoveType::OutInvoice => MoveType::OutRefund,
            MoveType::InInvoice => MoveType::InRefund,
            default => throw new \RuntimeException('Can only reverse customer invoices or vendor bills.'),
        };

        $source->load(['lines.taxes', 'lines.product', 'company', 'partner']);
        $lines = [];
        foreach ($source->lines as $line) {
            if ($line->display_type !== DisplayType::Product || $line->product === null) {
                continue;
            }
            $lines[] = [
                'product' => $line->product,
                'quantity' => $line->quantity,
                'price_unit' => $line->price_unit,
                'discount' => $line->discount,
                'taxes' => $line->taxes->all(),
            ];
        }

        $refund = $this->draft($source->company, $source->partner, $lines, $refundType);
        $refundData = [
            'reversed_entry_id' => $source->id,
            'ref' => 'Reversal of '.$source->name,
        ];
        if (Schema::hasColumn($refund->getTable(), 'etims_org_invc_no')
            && $source->etims_invc_no) {
            $refundData['etims_org_invc_no'] = $source->etims_invc_no;
        }
        $refund->forceFill($refundData)->save();

        return $refund->refresh()->load('lines.taxes');
    }
}
