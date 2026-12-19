<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use Coolsam\AlternativeShell\AlternativeShellPlugin;
use Coolsam\AlternativeShell\Resources\Pages\HasAlternativeShell;
use Coolsam\Chatter\ChatterPlugin;
use Coolsam\Chatter\Resources\Concerns\HasChatter;
use Coolsam\Chatter\Resources\Pages\HasChatterPanel;
use Vanadi\Account\Filament\Resources\Moves\Pages\ChatterEditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellChatterEditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellCreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellEditMove;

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
        return self::usesChatter() ? ChatterMoveResource::class : MoveResource::class;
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
