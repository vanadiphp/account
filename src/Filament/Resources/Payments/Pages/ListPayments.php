<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Payments\Pages;

use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Vanadi\Account\Filament\Resources\Payments\PaymentResource;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected static ?string $forcedType = null;

    public function getTitle(): string|Htmlable
    {
        return match (static::$forcedType ?? PaymentResource::listingPaymentType()) {
            'inbound' => 'Customer Payments',
            'outbound' => 'Vendor Payments',
            default => 'Payments',
        };
    }
}
