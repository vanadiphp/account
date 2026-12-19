<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vanadi\Account\Enums\InvoiceStatus;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Concerns\HasVanadiTable;
use Vanadi\Account\Support\Money;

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

    public function creditNotes(): HasMany
    {
        return $this->hasMany(self::class, 'reversed_entry_id');
    }

    public function payments(): BelongsToMany
    {
        $prefix = config('vanadi-account.table_prefix', 'vanadi_');

        return $this->belongsToMany(Payment::class, $prefix.'payment_move')
            ->withPivot('amount');
    }

    /**
     * Chatter thread for this move. The chatter package is optional, so the
     * return type stays open and the class is resolved only when it is installed.
     */
    public function chatter(): object
    {
        $thread = 'Coolsam\\Chatter\\Chatter\\ChatterThread';

        abort_unless(class_exists($thread), 404);

        return app($thread, ['record' => $this]);
    }

    public function isDraft(): bool
    {
        return $this->state === MoveState::Draft;
    }

    public function isPosted(): bool
    {
        return $this->state === MoveState::Posted;
    }

    /**
     * Customer-facing status: draft, posted, partially paid, paid, or cancelled.
     */
    public function documentStatus(): InvoiceStatus
    {
        if ($this->state === MoveState::Cancel) {
            return InvoiceStatus::Cancelled;
        }

        if ($this->state !== MoveState::Posted) {
            return InvoiceStatus::Draft;
        }

        $residual = Money::of((string) $this->amount_residual);
        $total = Money::of((string) $this->amount_total);

        if (Money::isZero($residual)) {
            return InvoiceStatus::Paid;
        }

        if (Money::compare($residual, $total) < 0) {
            return InvoiceStatus::Partial;
        }

        return InvoiceStatus::Posted;
    }
}
