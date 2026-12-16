<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

enum DisplayType: string
{
    case Product = 'product';
    case Tax = 'tax';
    case PaymentTerm = 'payment_term';
    case LineSection = 'line_section';
    case LineNote = 'line_note';
}
