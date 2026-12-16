<?php

declare(strict_types=1);

namespace Vanadi\Account\Events;

use Vanadi\Account\Models\Move;

final class MovePosted
{
    public function __construct(
        public readonly Move $move,
    ) {}
}
