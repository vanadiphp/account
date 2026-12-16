<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Move extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'journal_id',
        'partner_id',
        'move_type',
        'state',
        'name',
        'ref',
        'date',
        'invoice_date',
        'invoice_date_due',
        'currency',
        'amount_untaxed',
        'amount_tax',
        'amount_total',
        'amount_residual',
        'reversed_entry_id',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'move_type' => MoveType::class,
            'state' => MoveState::class,
            'date' => 'date',
            'invoice_date' => 'date',
            'invoice_date_due' => 'date',
            'amount_untaxed' => 'decimal:6',
            'amount_tax' => 'decimal:6',
            'amount_total' => 'decimal:6',
            'amount_residual' => 'decimal:6',
            'posted_at' => 'datetime',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'moves';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(MoveLine::class)->orderBy('sequence')->orderBy('id');
    }

    public function invoiceLines(): HasMany
    {
        return $this->lines()->where('display_type', 'product');
    }

    public function reversedEntry(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_entry_id');
    }

    public function isDraft(): bool
    {
        return $this->state === MoveState::Draft;
    }

    public function isPosted(): bool
    {
        return $this->state === MoveState::Posted;
    }
}
