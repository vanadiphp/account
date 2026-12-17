<?php

declare(strict_types=1);

use Vanadi\Account\Enums\AccountType;

it('knows which account types are debit-normal', function (AccountType $type, bool $debitNormal): void {
    expect($type->isDebitNormal())->toBe($debitNormal);
})->with([
    [AccountType::AssetReceivable, true],
    [AccountType::AssetCash, true],
    [AccountType::AssetCurrent, true],
    [AccountType::AssetNonCurrent, true],
    [AccountType::Expense, true],
    [AccountType::OffBalance, true],
    [AccountType::LiabilityPayable, false],
    [AccountType::LiabilityCurrent, false],
    [AccountType::LiabilityNonCurrent, false],
    [AccountType::Equity, false],
    [AccountType::Income, false],
]);
