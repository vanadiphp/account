<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Enums\AccountType;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Account extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'group_id',
        'code',
        'name',
        'account_type',
        'reconcile',
        'deprecated',
    ];

    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'reconcile' => 'boolean',
            'deprecated' => 'boolean',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'accounts';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AccountGroup::class, 'group_id');
    }
}
