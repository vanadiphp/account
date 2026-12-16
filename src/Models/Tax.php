<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Tax extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'tax_group_id',
        'name',
        'amount_type',
        'amount',
        'price_include',
        'type_tax_use',
        'invoice_account_id',
        'refund_account_id',
        'active',
        'external_code',
    ];

    protected function casts(): array
    {
        return [
            'amount_type' => TaxAmountType::class,
            'amount' => 'decimal:6',
            'price_include' => 'boolean',
            'active' => 'boolean',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'taxes';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function taxGroup(): BelongsTo
    {
        return $this->belongsTo(TaxGroup::class);
    }

    public function invoiceAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'invoice_account_id');
    }

    public function refundAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'refund_account_id');
    }
}
