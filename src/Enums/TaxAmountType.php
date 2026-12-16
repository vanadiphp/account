<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

enum TaxAmountType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
