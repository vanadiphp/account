<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class TaxGroup extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'name',
    ];

    protected static function vanadiTableBase(): string
    {
        return 'tax_groups';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function taxes(): HasMany
    {
        return $this->hasMany(Tax::class);
    }
}
