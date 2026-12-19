<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class City extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'country_id',
        'geoname_id',
        'name',
        'ascii_name',
        'latitude',
        'longitude',
        'population',
        'timezone',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'population' => 'integer',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'cities';
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
