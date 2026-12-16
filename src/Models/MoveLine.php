<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class MoveLine extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'move_id',
        'company_id',
        'account_id',
        'partner_id',
        'product_id',
        'tax_id',
        'display_type',
        'name',
        'quantity',
        'price_unit',
        'discount',
        'price_subtotal',
        'price_total',
        'debit',
        'credit',
        'balance',
        'sequence',
    ];

    protected function casts(): array
    {
        return [
            'display_type' => DisplayType::class,
            'quantity' => 'decimal:6',
            'price_unit' => 'decimal:6',
            'discount' => 'decimal:4',
            'price_subtotal' => 'decimal:6',
            'price_total' => 'decimal:6',
            'debit' => 'decimal:6',
            'credit' => 'decimal:6',
            'balance' => 'decimal:6',
            'sequence' => 'integer',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'move_lines';
    }

    public function move(): BelongsTo
    {
        return $this->belongsTo(Move::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function taxes(): BelongsToMany
    {
        $prefix = config('vanadi-account.table_prefix', 'vanadi_');

        return $this->belongsToMany(Tax::class, $prefix.'move_line_taxes');
    }
}
