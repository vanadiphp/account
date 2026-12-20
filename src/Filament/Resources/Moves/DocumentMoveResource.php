<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use Filament\Navigation\NavigationItem;
use Vanadi\Account\Enums\MoveType;

abstract class DocumentMoveResource extends MoveResource
{
    abstract public static function documentType(): MoveType;

    /**
     * @return class-string
     */
    abstract protected static function listPage(): string;

    /**
     * @return class-string
     */
    abstract protected static function createPage(): string;

    /**
     * @return class-string
     */
    abstract protected static function editPage(): string;

    /**
     * @return class-string
     */
    abstract protected static function printPage(): string;

    public static function listingMoveType(): ?MoveType
    {
        return static::documentType();
    }

    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        foreach ($items as $item) {
            $item->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.*'));
        }

        return $items;
    }

    public static function getPages(): array
    {
        $list = static::listPage();
        $create = static::createPage();
        $edit = static::editPage();
        $print = static::printPage();

        return [
            'index' => $list::route('/'),
            'create' => $create::route('/create'),
            'edit' => $edit::route('/{record}/edit'),
            'print' => $print::route('/{record}/print'),
        ];
    }
}
