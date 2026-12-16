<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Company extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'name',
        'currency',
        'country_code',
        'chart_template',
        'default_sale_tax_id',
        'default_purchase_tax_id',
        'account_receivable_id',
        'account_payable_id',
        'income_account_id',
        'expense_account_id',
        'kra_pin',
        'etims_branch_id',
        'etims_device_serial',
        'etims_sdc_id',
        'etims_cmc_key',
    ];

    protected static function vanadiTableBase(): string
    {
        return 'companies';
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }

    public function taxes(): HasMany
    {
        return $this->hasMany(Tax::class);
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function moves(): HasMany
    {
        return $this->hasMany(Move::class);
    }

    public function accountReceivable(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_receivable_id');
    }

    public function accountPayable(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_payable_id');
    }

    public function incomeAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'income_account_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }

    public function defaultSaleTax(): BelongsTo
    {
        return $this->belongsTo(Tax::class, 'default_sale_tax_id');
    }

    public function defaultPurchaseTax(): BelongsTo
    {
        return $this->belongsTo(Tax::class, 'default_purchase_tax_id');
    }
}
