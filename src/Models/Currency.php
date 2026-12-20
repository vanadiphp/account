<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Currency extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'code',
        'name',
        'numeric_code',
        'symbol',
        'symbol_position',
        'decimal_places',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'decimal_places' => 'integer',
            'active' => 'boolean',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'currencies';
    }
}
