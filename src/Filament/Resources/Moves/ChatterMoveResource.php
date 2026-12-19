<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use Coolsam\Chatter\Chatter\Chatter;
use Coolsam\Chatter\Resources\Concerns\HasChatter;

class ChatterMoveResource extends MoveResource
{
    use HasChatter;

    public static function chatter(Chatter $chatter): Chatter
    {
        return $chatter
            ->track(['name', 'state', 'partner_id', 'amount_total', 'amount_residual'])
            ->messages()
            ->notes()
            ->followers()
            ->activities()
            ->attachments();
    }
}
