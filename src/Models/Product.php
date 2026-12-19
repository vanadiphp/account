<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Product extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'name',
        'default_code',
        'list_price',
        'standard_price',
        'income_account_id',
        'expense_account_id',
        'sale_tax_id',
        'purchase_tax_id',
        'active',
        'etims_item_cd',
        'etims_item_cls_cd',
        'etims_pkg_unit_cd',
        'etims_qty_unit_cd',
        'etims_origin_country',
        'etims_product_type',
        'etims_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'list_price' => 'decimal:6',
            'standard_price' => 'decimal:6',
            'active' => 'boolean',
            'etims_synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if ($product->company_id === null) {
                return;
            }

            $company = Company::query()->find($product->company_id);

            if ($company === null) {
                return;
            }

            $attributes = $product->getAttributes();

            if (! array_key_exists('sale_tax_id', $attributes)) {
                $product->sale_tax_id = $company->default_sale_tax_id;
            }

            if (! array_key_exists('purchase_tax_id', $attributes)) {
                $product->purchase_tax_id = $company->default_purchase_tax_id;
            }
        });
    }

    protected static function vanadiTableBase(): string
    {
        return 'products';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function incomeAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'income_account_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }

    public function saleTax(): BelongsTo
    {
        return $this->belongsTo(Tax::class, 'sale_tax_id');
    }

    public function purchaseTax(): BelongsTo
    {
        return $this->belongsTo(Tax::class, 'purchase_tax_id');
    }

    public function resolveIncomeAccount(): Account
    {
        return $this->incomeAccount
            ?? $this->company->incomeAccount
            ?? throw new \RuntimeException('No income account configured for product.');
    }

    public function resolveExpenseAccount(): Account
    {
        return $this->expenseAccount
            ?? $this->company->expenseAccount
            ?? throw new \RuntimeException('No expense account configured for product.');
    }
}
