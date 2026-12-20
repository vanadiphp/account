<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Payments;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use Vanadi\Account\Filament\Resources\Payments\Pages\ListCustomerPayments;
use Vanadi\Account\Filament\Resources\Payments\Pages\ListPayments;
use Vanadi\Account\Filament\Resources\Payments\Pages\ListVendorPayments;
use Vanadi\Account\Models\Payment;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $slug = 'payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Payments';

    protected static ?string $modelLabel = 'payment';

    protected static ?string $pluralModelLabel = 'payments';

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        foreach ($items as $item) {
            $item->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.index'));
        }

        return $items;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $type = static::listingPaymentType();

        if (in_array($type, ['inbound', 'outbound'], true)) {
            $query->where('payment_type', $type);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('partner.name')->label('Partner')->searchable(),
                TextColumn::make('journal.name')->label('Journal'),
                TextColumn::make('amount')->numeric(decimalPlaces: 2)->sortable(),
                TextColumn::make('currency'),
                TextColumn::make('payment_type')->badge(),
                TextColumn::make('state')->badge(),
                TextColumn::make('memo')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filter::make('invoice')
                    ->label('Invoice')
                    ->schema([
                        TextInput::make('value')->label('Invoice'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $invoiceId = $data['value'] ?? null;

                        if (blank($invoiceId)) {
                            return $query;
                        }

                        return $query->where(function (Builder $payments) use ($invoiceId): void {
                            $payments
                                ->where('move_id', $invoiceId)
                                ->orWhereHas('invoices', fn (Builder $invoices): Builder => $invoices->whereKey($invoiceId));
                        });
                    })
                    ->indicateUsing(function (array $data): ?string {
                        $invoiceId = $data['value'] ?? null;

                        return filled($invoiceId) ? 'Invoice #'.$invoiceId : null;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'customer' => ListCustomerPayments::route('/customer'),
            'vendor' => ListVendorPayments::route('/vendor'),
        ];
    }

    public static function listingPaymentType(): ?string
    {
        $route = (string) request()->route()?->getName();

        return match (true) {
            str_ends_with($route, '.customer') => 'inbound',
            str_ends_with($route, '.vendor') => 'outbound',
            in_array(request()->query('payment_type'), ['inbound', 'outbound'], true) => (string) request()->query('payment_type'),
            default => null,
        };
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
