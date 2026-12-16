<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

enum JournalType: string
{
    case Sale = 'sale';
    case Purchase = 'purchase';
    case Cash = 'cash';
    case Bank = 'bank';
    case General = 'general';
}
