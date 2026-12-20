<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use Coolsam\AlternativeShell\AlternativeShellPlugin;
use Coolsam\AlternativeShell\Resources\Pages\HasAlternativeShell;
use Coolsam\Chatter\ChatterPlugin;
use Coolsam\Chatter\Resources\Concerns\HasChatter;
use Coolsam\Chatter\Resources\Pages\HasChatterPanel;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\Pages\ChatterEditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellChatterEditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellCreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellEditMove;
use Vanadi\Account\Models\Move;

/**
 * Picks the move resource and record pages that match the installed UI plugins.
 * Chatter and alternative-shell stay optional so account can boot without them.
 */
final class MovePages
{
    /**
     * @return class-string<MoveResource>
     */
    public static function resource(): string
    {
        return self::resourceFor(MoveType::Entry);
    }

    /**
     * @return class-string<MoveResource>
     */
    public static function resourceFor(MoveType|string|null $type): string
    {
        $type = $type instanceof MoveType ? $type : MoveType::tryFrom((string) $type);

        return match ($type) {
            MoveType::OutInvoice => self::usesChatter() ? ChatterCustomerInvoiceResource::class : CustomerInvoiceResource::class,
            MoveType::OutRefund => self::usesChatter() ? ChatterCreditNoteResource::class : CreditNoteResource::class,
            MoveType::InInvoice => self::usesChatter() ? ChatterVendorBillResource::class : VendorBillResource::class,
            MoveType::InRefund => self::usesChatter() ? ChatterVendorRefundResource::class : VendorRefundResource::class,
            default => self::usesChatter() ? ChatterMoveResource::class : MoveResource::class,
        };
    }

    /**
     * @return list<class-string<MoveResource>>
     */
    public static function resources(): array
    {
        return [
            self::resourceFor(MoveType::Entry),
            self::resourceFor(MoveType::OutInvoice),
            self::resourceFor(MoveType::OutRefund),
            self::resourceFor(MoveType::InInvoice),
            self::resourceFor(MoveType::InRefund),
        ];
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function url(string $page, array $parameters = []): string
    {
        $resource = self::resource();

        return $resource::getUrl($page, $parameters);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function urlFor(MoveType|string|null $type, string $page, array $parameters = []): string
    {
        $resource = self::resourceFor($type);

        return $resource::getUrl($page, $parameters);
    }

    public static function recordUrl(Move $record, string $page = 'edit'): string
    {
        return self::urlFor($record->move_type, $page, ['record' => $record]);
    }

    public static function createUrl(MoveType $type): string
    {
        if ($type === MoveType::Entry) {
            return self::url('create', ['move_type' => $type->value]);
        }

        return self::urlFor($type, 'create');
    }

    /**
     * @return class-string
     */
    public static function createPage(): string
    {
        return self::usesAlternativeShell() ? ShellCreateMove::class : CreateMove::class;
    }

    /**
     * @return class-string
     */
    public static function editPage(): string
    {
        return match (true) {
            self::usesChatter() && self::usesAlternativeShell() => ShellChatterEditMove::class,
            self::usesChatter() => ChatterEditMove::class,
            self::usesAlternativeShell() => ShellEditMove::class,
            default => EditMove::class,
        };
    }

    public static function usesChatter(): bool
    {
        return class_exists(ChatterPlugin::class)
            && trait_exists(HasChatter::class)
            && trait_exists(HasChatterPanel::class);
    }

    public static function usesAlternativeShell(): bool
    {
        return class_exists(AlternativeShellPlugin::class)
            && trait_exists(HasAlternativeShell::class);
    }
}
