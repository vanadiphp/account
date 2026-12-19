<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Country extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'iso2',
        'iso3',
        'name',
        'numeric_code',
        'region',
    ];

    protected static function vanadiTableBase(): string
    {
        return 'countries';
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
