<?php

declare(strict_types=1);

use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Vanadi\Account\AccountPlugin;
use Vanadi\Account\Enums\AccountType;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Account;
use Vanadi\Account\Models\AccountGroup;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Payment;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Models\TaxGroup;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Services\RegisterPaymentService;
use Vanadi\Account\Services\TaxCalculator;
use Vanadi\Account\Support\ChartTemplateRegistry;
use Vanadi\Account\Support\Money;

it('registers and boots the Filament account plugin', function (): void {
    $panel = Mockery::mock(Panel::class);
    $panel->shouldReceive('plugin')->times(3)->andReturnSelf();
    $panel->shouldReceive('navigationGroups')->once()->andReturnSelf();
    $panel->shouldReceive('navigationItems')->once()->andReturnSelf();
    $panel->shouldReceive('resources')->once()->andReturnSelf();
    $panel->shouldReceive('pages')->once()->andReturnSelf();
    $panel->shouldReceive('widgets')->once()->andReturnSelf();

    $plugin = AccountPlugin::make();
    $plugin->register($panel);
    $plugin->boot($panel);

    expect($plugin->getId())->toBe('vanadi-account');
});

it('covers account type debit-normal classification for every case', function (): void {
    foreach (AccountType::cases() as $type) {
        expect($type->isDebitNormal())->toBeBool();
    }

    expect(AccountType::AssetCash->isDebitNormal())->toBeTrue()
        ->and(AccountType::Income->isDebitNormal())->toBeFalse()
        ->and(AccountType::Expense->isDebitNormal())->toBeTrue();
});

it('loads the company model graph after a generic chart install', function (): void {
    $company = Company::query()->create(['name' => 'Coverage Co', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    expect($company->getFilamentName())->toBe('Coverage Co')
        ->and($company->slug)->toBe('coverage-co')
        ->and($company->users())->toBeInstanceOf(BelongsToMany::class)
        ->and($company->accounts)->not->toBeEmpty()
        ->and($company->journals)->not->toBeEmpty()
        ->and($company->taxes)->not->toBeEmpty()
        ->and($company->accountReceivable)->toBeInstanceOf(Account::class)
        ->and($company->accountPayable)->toBeInstanceOf(Account::class)
        ->and($company->incomeAccount)->toBeInstanceOf(Account::class)
        ->and($company->expenseAccount)->toBeInstanceOf(Account::class)
        ->and($company->defaultSaleTax)->toBeInstanceOf(Tax::class)
        ->and($company->defaultPurchaseTax)->toBeInstanceOf(Tax::class);

    $account = $company->accounts->first();
    expect($account->company)->toBeInstanceOf(Company::class);

    $group = AccountGroup::query()->create([
        'company_id' => $company->id,
        'name' => 'Coverage Group',
        'code' => '9',
    ]);
    $account->forceFill(['group_id' => $group->id])->save();
    expect($account->fresh()->group)->toBeInstanceOf(AccountGroup::class)
        ->and($group->company)->toBeInstanceOf(Company::class)
        ->and($group->fresh()->accounts)->not->toBeEmpty();

    $journal = $company->journals->firstWhere('default_account_id', '!=', null)
        ?? $company->journals->first();
    expect($journal->company)->toBeInstanceOf(Company::class)
        ->and($journal->nextSequenceName())->toBeString();
    if ($journal->default_account_id) {
        expect($journal->defaultAccount)->toBeInstanceOf(Account::class);
    }

    $tax = $company->taxes->first();
    expect($tax->company)->toBeInstanceOf(Company::class);
    if ($tax->tax_group_id) {
        expect($tax->taxGroup)->toBeInstanceOf(TaxGroup::class)
            ->and($tax->taxGroup->company)->toBeInstanceOf(Company::class)
            ->and($tax->taxGroup->taxes)->not->toBeEmpty();
    }
});

it('installs a chart by country ISO and rejects unknown countries', function (): void {
    $company = Company::query()->create(['name' => 'ISO Co', 'currency' => 'USD']);
    $installed = app(ChartInstaller::class)->installForCountry($company, 'XX');
    expect($installed->chart_template)->toBe('generic')
        ->and(app(ChartTemplateRegistry::class)->get('generic')->name())->toBe('Generic');

    expect(fn () => app(ChartInstaller::class)->installForCountry($company->fresh(), 'ZZ'))
        ->toThrow(InvalidArgumentException::class);
});

it('covers Money of() coercions for int float and empty strings', function (): void {
    expect(Money::of(10))->toBe('10')
        ->and(Money::of(10.5))->toBe(Money::round('10.5'))
        ->and(Money::of(''))->toBe('0')
        ->and(Money::of('not-a-number'))->toBe('0')
        ->and(Money::neg('5'))->toBe(Money::mul('5', '-1'));
});

it('rejects posting non-draft moves and empty invoices', function (): void {
    $company = Company::query()->create(['name' => 'Post Guard', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $invoice = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ]);
    $posted = app(PostMoveService::class)->post($invoice);

    expect(fn () => app(PostMoveService::class)->post($posted->fresh()))
        ->toThrow(RuntimeException::class, 'Only draft moves can be posted.');

    $empty = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $company->journals()->where('type', 'sale')->first()->id,
        'partner_id' => $partner->id,
        'move_type' => MoveType::OutInvoice,
        'state' => 'draft',
        'date' => now()->toDateString(),
        'currency' => 'KES',
    ]);

    expect(fn () => app(PostMoveService::class)->post($empty))
        ->toThrow(RuntimeException::class, 'Invoice has no product lines.');

    expect($product->resolveIncomeAccount())->toBeInstanceOf(Account::class)
        ->and($product->company)->toBeInstanceOf(Company::class)
        ->and($product->saleTax)->toBeInstanceOf(Tax::class)
        ->and($product->incomeAccount)->toBeInstanceOf(Account::class);
});

it('covers payment validation branches and move relations', function (): void {
    $company = Company::query()->create(['name' => 'Pay Guard', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $draft = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ]);

    expect(fn () => app(RegisterPaymentService::class)->register($draft, '10'))
        ->toThrow(RuntimeException::class, 'Can only register payment on posted invoices.');

    $posted = app(PostMoveService::class)->post($draft);

    expect(fn () => app(RegisterPaymentService::class)->register($posted, '0'))
        ->toThrow(RuntimeException::class, 'Payment amount must be positive.');

    expect(fn () => app(RegisterPaymentService::class)->register($posted, '999999'))
        ->toThrow(RuntimeException::class, 'Payment exceeds residual amount.');

    $payment = app(RegisterPaymentService::class)->register($posted->fresh(), '10');
    expect($payment)->toBeInstanceOf(Payment::class)
        ->and($payment->company)->toBeInstanceOf(Company::class)
        ->and($payment->partner)->toBeInstanceOf(Partner::class)
        ->and($payment->journal)->toBeInstanceOf(Journal::class)
        ->and($payment->move)->toBeInstanceOf(Move::class)
        ->and($payment->invoices->contains($posted))->toBeTrue();

    $posted->refresh()->load(['lines.account', 'lines.product', 'lines.taxes', 'partner', 'company', 'journal']);
    $line = $posted->lines->firstWhere('display_type', DisplayType::Product);
    expect($line)->toBeInstanceOf(MoveLine::class)
        ->and($line->move)->toBeInstanceOf(Move::class)
        ->and($line->company)->toBeInstanceOf(Company::class)
        ->and($line->account)->not->toBeNull()
        ->and($line->partner)->toBeInstanceOf(Partner::class)
        ->and($posted->invoiceLines)->toHaveCount(1);

    $taxLine = $posted->lines->firstWhere('display_type', DisplayType::Tax);
    expect($taxLine?->tax)->toBeInstanceOf(Tax::class);

    $entry = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $company->journals()->first()->id,
        'partner_id' => $partner->id,
        'move_type' => MoveType::Entry,
        'state' => 'posted',
        'date' => now()->toDateString(),
        'currency' => 'KES',
        'amount_total' => '10',
        'amount_residual' => '10',
    ]);
    expect(fn () => app(RegisterPaymentService::class)->register($entry, '1'))
        ->toThrow(RuntimeException::class, 'Payments require an invoice or bill move.');
});

it('rejects payments when partner bank journal or liquidity account is missing', function (): void {
    $company = Company::query()->create(['name' => 'Pay Missing', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);
    $posted = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ])
    );

    $posted->forceFill(['partner_id' => null])->save();
    expect(fn () => app(RegisterPaymentService::class)->register($posted->fresh(), '1'))
        ->toThrow(RuntimeException::class, 'Invoice has no partner.');

    $posted->forceFill(['partner_id' => $partner->id])->save();
    Journal::query()->where('company_id', $company->id)->where('type', JournalType::Bank)->delete();
    expect(fn () => app(RegisterPaymentService::class)->register($posted->fresh(), '1'))
        ->toThrow(RuntimeException::class, 'No bank journal configured.');

    Journal::query()->create([
        'company_id' => $company->id,
        'code' => 'BNK2',
        'name' => 'Empty bank',
        'type' => JournalType::Bank,
        'default_account_id' => null,
        'sequence_prefix' => 'BNK2/',
        'sequence_next' => 1,
    ]);
    expect(fn () => app(RegisterPaymentService::class)->register($posted->fresh(), '1'))
        ->toThrow(RuntimeException::class, 'Bank journal needs a default liquidity account.');
});

it('applies line discounts in the tax calculator', function (): void {
    $company = Company::query()->create(['name' => 'Tax Disc', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $tax = $company->fresh()->defaultSaleTax;

    $result = app(TaxCalculator::class)->compute('100', '1', '10', [$tax]);
    expect(Money::compare($result['untaxed'], '90'))->toBe(0);
});

it('applies default purchase tax on vendor bills when the line has no taxes', function (): void {
    $company = Company::query()->create(['name' => 'Purchase Tax', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Supplier',
        'is_vendor' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Stock item',
        'standard_price' => '100',
        'purchase_tax_id' => null,
        'expense_account_id' => $company->expense_account_id,
    ]);

    $bill = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100', 'taxes' => []],
    ], MoveType::InInvoice);
    foreach ($bill->lines as $line) {
        $line->taxes()->sync([]);
    }

    $posted = app(PostMoveService::class)->post($bill->fresh());
    expect($posted->isPosted())->toBeTrue()
        ->and($posted->lines->firstWhere('display_type', DisplayType::Tax))->not->toBeNull();
});

it('posts invoices that inherit taxes from the product when lines have none', function (): void {
    $company = Company::query()->create(['name' => 'Tax Inherit', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Bare line item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $invoice = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100', 'taxes' => []],
    ]);
    foreach ($invoice->lines as $line) {
        $line->taxes()->sync([]);
    }

    $posted = app(PostMoveService::class)->post($invoice->fresh());
    expect($posted->isPosted())->toBeTrue();
});

it('rejects invoices missing a partner', function (): void {
    $company = Company::query()->create(['name' => 'No Partner', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $move = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $company->journals()->where('type', 'sale')->first()->id,
        'partner_id' => null,
        'move_type' => MoveType::OutInvoice,
        'state' => 'draft',
        'date' => now()->toDateString(),
        'currency' => 'KES',
    ]);
    MoveLine::query()->create([
        'move_id' => $move->id,
        'company_id' => $company->id,
        'product_id' => $product->id,
        'display_type' => 'product',
        'name' => 'Item',
        'quantity' => 1,
        'price_unit' => 100,
        'sequence' => 10,
    ]);

    expect(fn () => app(PostMoveService::class)->post($move->fresh()))
        ->toThrow(RuntimeException::class, 'Invoice requires a partner.');
});

it('rejects missing income accounts and bad tax configuration when posting', function (): void {
    $company = Company::query()->create(['name' => 'GL Guard', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();
    $incomeId = $company->income_account_id;
    $company->forceFill(['income_account_id' => null])->save();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);

    $move = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $company->journals()->where('type', 'sale')->first()->id,
        'partner_id' => $partner->id,
        'move_type' => MoveType::OutInvoice,
        'state' => MoveState::Draft,
        'date' => now()->toDateString(),
        'currency' => 'KES',
    ]);
    MoveLine::query()->create([
        'move_id' => $move->id,
        'company_id' => $company->id,
        'display_type' => DisplayType::Product,
        'name' => 'No product account',
        'quantity' => 1,
        'price_unit' => 100,
        'sequence' => 10,
    ]);

    expect(fn () => app(PostMoveService::class)->post($move->fresh()))
        ->toThrow(RuntimeException::class, 'Missing income account.');

    $company->forceFill(['income_account_id' => $incomeId])->save();
    Tax::query()->whereKey($company->default_sale_tax_id)->update([
        'invoice_account_id' => null,
        'refund_account_id' => null,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $incomeId,
    ]);

    expect(fn () => app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company->refresh(), $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ], MoveType::OutRefund)
    ))->toThrow(RuntimeException::class, 'Tax [VAT 16%] has no invoice account.');
});

it('rejects payments when bank journal or liquidity account is missing', function (): void {
    $company = Company::query()->create(['name' => 'Pay Guard', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $posted = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ])
    );

    $bank = $company->journals()->where('type', JournalType::Bank)->first();
    $bank->forceFill(['default_account_id' => null])->save();

    expect(fn () => app(RegisterPaymentService::class)->register($posted->fresh(), '10'))
        ->toThrow(RuntimeException::class, 'Bank journal needs a default liquidity account.');

    $bank->delete();

    expect(fn () => app(RegisterPaymentService::class)->register($posted->fresh(), '10'))
        ->toThrow(RuntimeException::class, 'No bank journal configured.');
});

it('posts balanced journal entries and skips section lines in balance checks', function (): void {
    $company = Company::query()->create(['name' => 'Entry Co', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $cash = $company->accounts()->where('code', '1000')->first();
    $journal = $company->journals()->where('code', 'MISC')->first();

    $entry = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $journal->id,
        'move_type' => MoveType::Entry,
        'state' => MoveState::Draft,
        'date' => now()->toDateString(),
        'currency' => 'KES',
    ]);
    MoveLine::query()->create([
        'move_id' => $entry->id,
        'company_id' => $company->id,
        'account_id' => $cash->id,
        'debit' => '50',
        'credit' => '0',
        'balance' => '50',
        'sequence' => 10,
    ]);
    MoveLine::query()->create([
        'move_id' => $entry->id,
        'company_id' => $company->id,
        'account_id' => $cash->id,
        'debit' => '0',
        'credit' => '50',
        'balance' => '-50',
        'sequence' => 20,
    ]);
    MoveLine::query()->create([
        'move_id' => $entry->id,
        'company_id' => $company->id,
        'display_type' => DisplayType::LineSection,
        'name' => 'Ignored section',
        'debit' => '999',
        'credit' => '0',
        'sequence' => 30,
    ]);

    expect(app(PostMoveService::class)->post($entry)->isPosted())->toBeTrue();

    $bad = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $journal->id,
        'move_type' => MoveType::Entry,
        'state' => MoveState::Draft,
        'date' => now()->toDateString(),
        'currency' => 'KES',
    ]);
    MoveLine::query()->create([
        'move_id' => $bad->id,
        'company_id' => $company->id,
        'account_id' => $cash->id,
        'debit' => '40',
        'credit' => '0',
        'balance' => '40',
        'sequence' => 10,
    ]);
    MoveLine::query()->create([
        'move_id' => $bad->id,
        'company_id' => $company->id,
        'account_id' => $cash->id,
        'debit' => '0',
        'credit' => '30',
        'balance' => '-30',
        'sequence' => 20,
    ]);

    expect(fn () => app(PostMoveService::class)->post($bad))
        ->toThrow(RuntimeException::class, 'Move is not balanced');

    expect($journal->fresh()->moves()->whereKey($entry->id)->exists())->toBeTrue();
});
