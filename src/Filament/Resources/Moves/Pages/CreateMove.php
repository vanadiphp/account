<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Exceptions\Halt;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\InvoiceGridLines;

class CreateMove extends CreateRecord
{
    use BelongsToMoveResource;

    protected static string $resource = MoveResource::class;

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function mount(): void
    {
        parent::mount();

        $type = request()->query('move_type');
        if (is_string($type) && MoveType::tryFrom($type)) {
            $this->data['move_type'] = $type;
        }
    }

    public function getHeading(): string|Htmlable
    {
        return match ($this->selectedType()) {
            MoveType::InInvoice => 'New vendor bill',
            MoveType::OutRefund => 'New credit note',
            MoveType::InRefund => 'New vendor refund',
            MoveType::Entry => 'New journal entry',
            default => 'New customer invoice',
        };
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Draft · build the lines here. The total under the grid updates as you finish each one.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $rows = InvoiceGridLines::rows(is_array($data['lines'] ?? null) ? $data['lines'] : []);

        if ($rows === []) {
            Notification::make()->title('Add at least one invoice line')->danger()->send();

            throw new Halt;
        }

        $company = CurrentCompany::get()
            ?? (isset($data['company_id']) ? Company::query()->findOrFail($data['company_id']) : null)
            ?? throw new \RuntimeException('No company tenant is set.');

        $partner = Partner::query()->findOrFail($data['partner_id']);
        $type = MoveType::from($data['move_type'] ?? MoveType::OutInvoice->value);

        $factoryLines = [];
        foreach ($rows as $row) {
            $factoryLines[] = [
                'product' => Product::query()->findOrFail($row['product_id']),
                'quantity' => $row['quantity'] ?? 1,
                'price_unit' => $row['price_unit'] ?? 0,
                'discount' => $row['discount'] ?? 0,
                'name' => $row['name'] ?? null,
            ];
        }

        $move = app(InvoiceFactory::class)->draft(
            $company,
            $partner,
            $factoryLines,
            $type,
            date: $data['date'] ?? null,
        );

        $extra = array_filter([
            'ref' => $data['ref'] ?? null,
            'invoice_date' => $data['invoice_date'] ?? null,
            'invoice_date_due' => $data['invoice_date_due'] ?? null,
            'date' => $data['date'] ?? null,
            'journal_id' => $data['journal_id'] ?? null,
        ], fn (mixed $value): bool => filled($value));

        if ($extra !== []) {
            $move->forceFill($extra)->save();
        }

        return $move->refresh();
    }

    protected function selectedType(): ?MoveType
    {
        $raw = request()->query('move_type') ?? ($this->data['move_type'] ?? null);

        return is_string($raw) ? MoveType::tryFrom($raw) : null;
    }
}
