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

        $group = TaxGroup::query()->firstOrCreate([
            'company_id' => $company->id,
            'name' => 'VAT',
        ]);

        $saleTax = $this->tax($company, $group, 'VAT 16%', '16', 'sale', 'A', $taxReceived);
        $purchaseTax = $this->tax($company, $group, 'VAT 16% Purchase', '16', 'purchase', 'A', $taxReceived);

        $this->journal($company, 'INV', 'Customer Invoices', JournalType::Sale, 'INV/');
        $this->journal($company, 'BILL', 'Vendor Bills', JournalType::Purchase, 'BILL/');
        $this->journal($company, 'BNK', 'Bank', JournalType::Bank, 'BNK/', $bank);
        $this->journal($company, 'MISC', 'Miscellaneous', JournalType::General, 'MISC/');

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
        return Account::query()->firstOrCreate(
            [
                'company_id' => $company->id,
                'code' => $code,
            ],
            [
                'name' => $name,
                'account_type' => $type,
                'reconcile' => $reconcile,
            ],
        );
    }

    private function journal(
        Company $company,
        string $code,
        string $name,
        JournalType $type,
        string $prefix,
        ?Account $defaultAccount = null,
    ): Journal {
        $journal = Journal::query()->firstOrCreate(
            [
                'company_id' => $company->id,
                'code' => $code,
            ],
            [
                'name' => $name,
                'type' => $type,
                'default_account_id' => $defaultAccount?->id,
                'sequence_prefix' => $prefix,
                'sequence_next' => 1,
            ],
        );

        if ($defaultAccount !== null && $journal->default_account_id === null) {
            $journal->forceFill(['default_account_id' => $defaultAccount->id])->save();
        }

        return $journal;
    }

    private function tax(
        Company $company,
        TaxGroup $group,
        string $name,
        string $rate,
        string $use,
        string $externalCode,
        Account $account,
    ): Tax {
        return Tax::query()->firstOrCreate(
            [
                'company_id' => $company->id,
                'name' => $name,
                'type_tax_use' => $use,
            ],
            [
                'tax_group_id' => $group->id,
                'amount_type' => TaxAmountType::Percent,
                'amount' => $rate,
                'price_include' => false,
                'invoice_account_id' => $account->id,
                'refund_account_id' => $account->id,
                'external_code' => $externalCode,
            ],
        );
    }
}
