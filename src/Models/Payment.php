<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Payment extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'partner_id',
        'journal_id',
        'move_id',
        'date',
        'amount',
        'currency',
        'payment_type',
        'state',
        'memo',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:6',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'payments';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function move(): BelongsTo
    {
        return $this->belongsTo(Move::class);
    }

    public function invoices(): BelongsToMany
    {
        $prefix = config('vanadi-account.table_prefix', 'vanadi_');

        return $this->belongsToMany(Move::class, $prefix.'payment_move')
            ->withPivot('amount');
    }
}
