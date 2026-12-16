<?php

declare(strict_types=1);

namespace Vanadi\Account\Charts;

use Vanadi\Account\Contracts\ChartTemplate;
use Vanadi\Account\Enums\AccountType;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Models\Account;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Models\TaxGroup;

/**
 * Minimal starter chart for tests and hosts without a country pack.
 * Country packs (l10n-ke, …) replace this with a full local CoA.
 */
final class GenericChartTemplate implements ChartTemplate
{
    public function code(): string
    {
        return 'generic';
    }

    public function countryIso(): string
    {
        return 'XX';
    }

    public function name(): string
    {
        return 'Generic';
    }

    public function install(Company $company): void
    {
        $receivable = $this->account($company, '1100', 'Accounts Receivable', AccountType::AssetReceivable, reconcile: true);
        $bank = $this->account($company, '1000', 'Bank', AccountType::AssetCash, reconcile: true);
        $payable = $this->account($company, '2000', 'Accounts Payable', AccountType::LiabilityPayable, reconcile: true);
        $taxReceived = $this->account($company, '2100', 'Tax Received', AccountType::LiabilityCurrent);
        $income = $this->account($company, '4000', 'Product Sales', AccountType::Income);
        $expense = $this->account($company, '5000', 'Expenses', AccountType::Expense);

        $group = TaxGroup::query()->create([
            'company_id' => $company->id,
            'name' => 'VAT',
        ]);

        $saleTax = Tax::query()->create([
            'company_id' => $company->id,
            'tax_group_id' => $group->id,
            'name' => 'VAT 16%',
            'amount_type' => TaxAmountType::Percent,
            'amount' => '16',
            'price_include' => false,
            'type_tax_use' => 'sale',
            'invoice_account_id' => $taxReceived->id,
            'refund_account_id' => $taxReceived->id,
            'external_code' => 'A',
        ]);

        $purchaseTax = Tax::query()->create([
            'company_id' => $company->id,
            'tax_group_id' => $group->id,
            'name' => 'VAT 16% Purchase',
            'amount_type' => TaxAmountType::Percent,
            'amount' => '16',
            'price_include' => false,
            'type_tax_use' => 'purchase',
            'invoice_account_id' => $taxReceived->id,
            'refund_account_id' => $taxReceived->id,
            'external_code' => 'A',
        ]);

        Journal::query()->create([
            'company_id' => $company->id,
            'code' => 'INV',
            'name' => 'Customer Invoices',
            'type' => JournalType::Sale,
            'sequence_prefix' => 'INV/',
            'sequence_next' => 1,
        ]);

        Journal::query()->create([
            'company_id' => $company->id,
            'code' => 'BILL',
            'name' => 'Vendor Bills',
            'type' => JournalType::Purchase,
            'sequence_prefix' => 'BILL/',
            'sequence_next' => 1,
        ]);

        Journal::query()->create([
            'company_id' => $company->id,
            'code' => 'BNK',
            'name' => 'Bank',
            'type' => JournalType::Bank,
            'default_account_id' => $bank->id,
            'sequence_prefix' => 'BNK/',
            'sequence_next' => 1,
        ]);

        Journal::query()->create([
            'company_id' => $company->id,
            'code' => 'MISC',
            'name' => 'Miscellaneous',
            'type' => JournalType::General,
            'sequence_prefix' => 'MISC/',
            'sequence_next' => 1,
        ]);

        $company->forceFill([
            'account_receivable_id' => $receivable->id,
            'account_payable_id' => $payable->id,
            'income_account_id' => $income->id,
            'expense_account_id' => $expense->id,
            'default_sale_tax_id' => $saleTax->id,
            'default_purchase_tax_id' => $purchaseTax->id,
            'currency' => $company->currency ?: 'USD',
        ])->save();
    }

    private function account(
        Company $company,
        string $code,
        string $name,
        AccountType $type,
        bool $reconcile = false,
    ): Account {
        return Account::query()->create([
            'company_id' => $company->id,
            'code' => $code,
            'name' => $name,
            'account_type' => $type,
            'reconcile' => $reconcile,
        ]);
    }
}
