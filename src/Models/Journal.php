<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Journal extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'type',
        'default_account_id',
        'sequence_next',
        'sequence_prefix',
    ];

    protected function casts(): array
    {
        return [
            'type' => JournalType::class,
            'sequence_next' => 'integer',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'journals';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function defaultAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_account_id');
    }

    public function moves(): HasMany
    {
        return $this->hasMany(Move::class);
    }

    public function nextSequenceName(): string
    {
        $next = (int) $this->sequence_next;
        $prefix = $this->sequence_prefix ?: strtoupper($this->code).'/';
        $name = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        $this->forceFill(['sequence_next' => $next + 1])->save();

        return $name;
    }
}
