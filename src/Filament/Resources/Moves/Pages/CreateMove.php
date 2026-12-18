<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Support\CurrentCompany;

class CreateMove extends CreateRecord
{
    protected static string $resource = MoveResource::class;

    public function mount(): void
    {
        parent::mount();

        $type = request()->query('move_type');
        if (is_string($type) && MoveType::tryFrom($type)) {
            $this->data['move_type'] = $type;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $lines = $data['lines'] ?? [];
        unset($data['lines']);

        $company = CurrentCompany::get()
            ?? (isset($data['company_id']) ? Company::query()->findOrFail($data['company_id']) : null)
            ?? throw new \RuntimeException('No company tenant is set.');

        $partner = Partner::query()->findOrFail($data['partner_id']);
        $type = MoveType::from($data['move_type'] ?? MoveType::OutInvoice->value);

        $factoryLines = [];
        foreach ($lines as $row) {
            $factoryLines[] = [
                'product' => Product::query()->findOrFail($row['product_id']),
                'quantity' => $row['quantity'] ?? 1,
                'price_unit' => $row['price_unit'] ?? 0,
            ];
        }

        return app(InvoiceFactory::class)->draft(
            $company,
            $partner,
            $factoryLines,
            $type,
            date: $data['date'] ?? null,
        );
    }
}
