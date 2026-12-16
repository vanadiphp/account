<?php

declare(strict_types=1);

namespace Vanadi\Account\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Payment;
use Vanadi\Account\Support\Money;

final class RegisterPaymentService
{
    public function register(Move $invoice, string $amount, ?Journal $journal = null, ?\DateTimeInterface $date = null): Payment
    {
        return DB::transaction(function () use ($invoice, $amount, $journal, $date): Payment {
            $invoice->refresh();

            if (! $invoice->isPosted()) {
                throw new RuntimeException('Can only register payment on posted invoices.');
            }

            if (! $invoice->move_type->isInvoice()) {
                throw new RuntimeException('Payments require an invoice or bill move.');
            }

            $amount = Money::round($amount);
            if (Money::compare($amount, '0') <= 0) {
                throw new RuntimeException('Payment amount must be positive.');
            }

            if (Money::compare($amount, Money::of((string) $invoice->amount_residual)) > 0) {
                throw new RuntimeException('Payment exceeds residual amount.');
            }

            $company = $invoice->company;
            $partner = $invoice->partner ?? throw new RuntimeException('Invoice has no partner.');
            $journal ??= Journal::query()
                ->where('company_id', $company->id)
                ->where('type', JournalType::Bank)
                ->first()
                ?? throw new RuntimeException('No bank journal configured.');

            $liquidityAccount = $journal->defaultAccount
                ?? throw new RuntimeException('Bank journal needs a default liquidity account.');

            $isCustomer = $invoice->move_type->isOutbound();
            $counterpart = $isCustomer ? $partner->receivableAccount() : $partner->payableAccount();

            // Money into the bank: customer invoice payments + vendor refund receipts.
            $moneyIn = match ($invoice->move_type) {
                MoveType::OutInvoice, MoveType::InRefund => true,
                MoveType::OutRefund, MoveType::InInvoice => false,
                default => throw new RuntimeException('Unsupported move type for payment.'),
            };

            $paymentMove = Move::query()->create([
                'company_id' => $company->id,
                'journal_id' => $journal->id,
                'partner_id' => $partner->id,
                'move_type' => MoveType::Entry,
                'state' => MoveState::Draft,
                'date' => $date?->format('Y-m-d') ?? now()->toDateString(),
                'currency' => $invoice->currency,
                'ref' => 'Payment for '.$invoice->name,
            ]);

            MoveLine::query()->create([
                'move_id' => $paymentMove->id,
                'company_id' => $company->id,
                'account_id' => $liquidityAccount->id,
                'partner_id' => $partner->id,
                'name' => 'Payment',
                'debit' => $moneyIn ? $amount : '0',
                'credit' => $moneyIn ? '0' : $amount,
                'balance' => $moneyIn ? $amount : Money::neg($amount),
                'sequence' => 10,
            ]);

            MoveLine::query()->create([
                'move_id' => $paymentMove->id,
                'company_id' => $company->id,
                'account_id' => $counterpart->id,
                'partner_id' => $partner->id,
                'display_type' => DisplayType::PaymentTerm,
                'name' => $invoice->name,
                'debit' => $moneyIn ? '0' : $amount,
                'credit' => $moneyIn ? $amount : '0',
                'balance' => $moneyIn ? Money::neg($amount) : $amount,
                'sequence' => 20,
            ]);

            $paymentMove->forceFill([
                'state' => MoveState::Posted,
                'name' => $journal->nextSequenceName(),
                'posted_at' => now(),
                'amount_total' => $amount,
                'amount_untaxed' => $amount,
            ])->save();

            $payment = Payment::query()->create([
                'company_id' => $company->id,
                'partner_id' => $partner->id,
                'journal_id' => $journal->id,
                'move_id' => $paymentMove->id,
                'date' => $paymentMove->date,
                'amount' => $amount,
                'currency' => $invoice->currency,
                'payment_type' => $moneyIn ? 'inbound' : 'outbound',
                'state' => 'posted',
                'memo' => $invoice->name,
            ]);

            $payment->invoices()->attach($invoice->id, ['amount' => $amount]);

            $invoice->forceFill([
                'amount_residual' => Money::round(Money::sub(Money::of((string) $invoice->amount_residual), $amount)),
            ])->save();

            return $payment;
        });
    }
}
