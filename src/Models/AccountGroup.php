<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class AccountGroup extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'code',
        'name',
    ];

    protected static function vanadiTableBase(): string
    {
        return 'account_groups';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class, 'group_id');
    }
}
