<?php

declare(strict_types=1);

namespace Vanadi\Account\Models;

use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Str;
use Vanadi\Account\Enums\InvoiceLayout;
use Vanadi\Account\Models\Concerns\HasVanadiTable;
use Vanadi\Account\Support\DocumentLayoutSettings;
use Vanadi\Account\Support\SchemaColumns;

class Company extends Model implements HasName
{
    use HasVanadiTable;

    protected $fillable = [
        'name',
        'slug',
        'currency',
        'country_code',
        'chart_template',
        'default_sale_tax_id',
        'default_purchase_tax_id',
        'prices_include_tax',
        'account_receivable_id',
        'account_payable_id',
        'income_account_id',
        'expense_account_id',
        'invoice_layout',
        'primary_color',
        'secondary_color',
        'report_font',
        'report_header',
        'report_footer',
        'company_details',
        'logo_path',
        'logo_width',
        'logo_height',
        'layout_background',
        'layout_background_image',
        'kra_pin',
        'etims_branch_id',
        'etims_device_serial',
        'etims_sdc_id',
        'etims_cmc_key',
    ];

    protected function casts(): array
    {
        return [
            'prices_include_tax' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Company $company): void {
            if (! SchemaColumns::has($company, 'slug')) {
                return;
            }

            if (filled($company->slug)) {
                return;
            }

            $company->slug = static::uniqueSlugFromName((string) $company->name);
        });
    }

    protected static function vanadiTableBase(): string
    {
        return 'companies';
    }

    public function getFilamentName(): string
    {
        return (string) $this->name;
    }

    public function getRouteKeyName(): string
    {
        return SchemaColumns::has($this, 'slug') ? 'slug' : 'id';
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        $userModel = config('vanadi-account.user_model') ?: config('auth.providers.users.model');

        return $this->belongsToMany(
            (string) $userModel,
            config('vanadi-account.table_prefix', 'vanadi_').'company_user',
        )->withTimestamps();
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

    /**
     * Whether product list and cost prices already include tax.
     */
    public function pricesIncludeTax(): bool
    {
        if (! SchemaColumns::has($this, 'prices_include_tax')) {
            return false;
        }

        return (bool) $this->prices_include_tax;
    }

    /**
     * External report layout used by every printed document for this company.
     */
    public function documentLayout(): InvoiceLayout
    {
        return InvoiceLayout::resolve($this->getAttributes()['invoice_layout'] ?? null);
    }

    public function documentSettings(): DocumentLayoutSettings
    {
        return DocumentLayoutSettings::fromCompany($this);
    }

    public static function uniqueSlugFromName(string $name): string
    {
        $base = Str::slug($name) ?: 'company';
        $slug = $base;
        $i = 1;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
