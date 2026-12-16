<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

enum AccountType: string
{
    case AssetReceivable = 'asset_receivable';
    case AssetCash = 'asset_cash';
    case AssetCurrent = 'asset_current';
    case AssetNonCurrent = 'asset_non_current';
    case LiabilityPayable = 'liability_payable';
    case LiabilityCurrent = 'liability_current';
    case LiabilityNonCurrent = 'liability_non_current';
    case Equity = 'equity';
    case Income = 'income';
    case Expense = 'expense';
    case OffBalance = 'off_balance';

    public function isDebitNormal(): bool
    {
        return match ($this) {
            self::AssetReceivable,
            self::AssetCash,
            self::AssetCurrent,
            self::AssetNonCurrent,
            self::Expense,
            self::OffBalance => true,
            default => false,
        };
    }
}
