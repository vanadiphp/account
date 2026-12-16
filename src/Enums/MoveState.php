<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

enum MoveState: string
{
    case Draft = 'draft';
    case Posted = 'posted';
    case Cancel = 'cancel';
}
