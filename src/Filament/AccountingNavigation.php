<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament;

use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Payments\PaymentResource;
use Vanadi\Account\Filament\Resources\Products\ProductResource;

final class AccountingNavigation
{
    public const CUSTOMERS = 'Customers';

    public const VENDORS = 'Vendors';

    public const ACCOUNTING = 'Accounting';

    public const SETUP = 'Setup';

    /**
     * @return list<NavigationItem>
     */
    public static function extraItems(): array
    {
        return [
            self::moveItem('Invoices', self::CUSTOMERS, MoveType::OutInvoice, 1, Heroicon::OutlinedDocumentText),
            self::moveItem('Credit Notes', self::CUSTOMERS, MoveType::OutRefund, 2, Heroicon::OutlinedReceiptRefund),
            self::paymentItem('Payments', self::CUSTOMERS, 'inbound', 3),
            self::moveItem('Bills', self::VENDORS, MoveType::InInvoice, 1, Heroicon::OutlinedDocumentText),
            self::moveItem('Refunds', self::VENDORS, MoveType::InRefund, 2, Heroicon::OutlinedReceiptRefund),
            self::paymentItem('Payments', self::VENDORS, 'outbound', 3),
            NavigationItem::make('Products')
                ->group(self::VENDORS)
                ->icon(Heroicon::OutlinedCube)
                ->sort(4)
                ->url(fn (): string => ProductResource::getUrl('vendor'))
                ->isActiveWhen(fn (): bool => request()->routeIs(ProductResource::getRouteBaseName().'.vendor')),
        ];
    }

    private static function movePage(MoveType $type): string
    {
        return match ($type) {
            MoveType::OutInvoice => 'invoices',
            MoveType::OutRefund => 'credit-notes',
            MoveType::InInvoice => 'bills',
            MoveType::InRefund => 'refunds',
            MoveType::Entry => 'index',
        };
    }

    private static function moveItem(string $label, string $group, MoveType $type, int $sort, Heroicon $icon): NavigationItem
    {
        return NavigationItem::make($label)
            ->group($group)
            ->icon($icon)
            ->sort($sort)
            ->url(fn (): string => MovePages::url(self::movePage($type)))
            ->isActiveWhen(fn (): bool => request()->routeIs(MovePages::resource()::getRouteBaseName().'.'.self::movePage($type)));
    }

    private static function paymentItem(string $label, string $group, string $type, int $sort): NavigationItem
    {
        return NavigationItem::make($label)
            ->group($group)
            ->icon(Heroicon::OutlinedBanknotes)
            ->sort($sort)
            ->url(fn (): string => PaymentResource::getUrl($type === 'inbound' ? 'customer' : 'vendor'))
            ->isActiveWhen(fn (): bool => request()->routeIs(
                PaymentResource::getRouteBaseName().'.'.($type === 'inbound' ? 'customer' : 'vendor'),
            ));
    }
}
