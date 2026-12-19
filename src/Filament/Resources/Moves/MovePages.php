<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use Vanadi\Account\Filament\Resources\Moves\Pages\ChatterEditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellChatterEditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellCreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ShellEditMove;

/**
 * Picks the move resource and record pages that match the installed UI plugins.
 * Chatter and form-shell stay optional so account can boot without them.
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
        return self::usesFormShell() ? ShellCreateMove::class : CreateMove::class;
    }

    /**
     * @return class-string
     */
    public static function editPage(): string
    {
        return match (true) {
            self::usesChatter() && self::usesFormShell() => ShellChatterEditMove::class,
            self::usesChatter() => ChatterEditMove::class,
            self::usesFormShell() => ShellEditMove::class,
            default => EditMove::class,
        };
    }

    public static function usesChatter(): bool
    {
        return class_exists(\Coolsam\Chatter\ChatterPlugin::class)
            && trait_exists(\Coolsam\Chatter\Resources\Concerns\HasChatter::class)
            && trait_exists(\Coolsam\Chatter\Resources\Pages\HasChatterPanel::class);
    }

    public static function usesFormShell(): bool
    {
        return class_exists(\Coolsam\FormShell\FormShellPlugin::class)
            && trait_exists(\Coolsam\FormShell\Resources\Pages\HasFormShell::class);
    }
}
