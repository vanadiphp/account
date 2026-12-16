<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Models\Concerns\HasVanadiTable;

class Partner extends Model
{
    use HasVanadiTable;

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'vat',
        'is_customer',
        'is_supplier',
        'property_account_receivable_id',
        'property_account_payable_id',
        'kra_pin',
        'etims_branch_id',
    ];

    protected function casts(): array
    {
        return [
            'is_customer' => 'boolean',
            'is_supplier' => 'boolean',
        ];
    }

    protected static function vanadiTableBase(): string
    {
        return 'partners';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function propertyAccountReceivable(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'property_account_receivable_id');
    }

    public function propertyAccountPayable(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'property_account_payable_id');
    }

    public function receivableAccount(): Account
    {
        return $this->propertyAccountReceivable
            ?? $this->company->accountReceivable
            ?? throw new \RuntimeException('No receivable account configured.');
    }

    public function payableAccount(): Account
    {
        return $this->propertyAccountPayable
            ?? $this->company->accountPayable
            ?? throw new \RuntimeException('No payable account configured.');
    }
}
