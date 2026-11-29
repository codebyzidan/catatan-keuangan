<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DebtService
{
    /**
     * Catat hutang/piutang, opsional langsung memengaruhi saldo akun.
     */
    public function store(User $user, array $data): Debt
    {
        return DB::transaction(function () use ($user, $data): Debt {
            $debt = $user->debts()->make([
                'counterparty' => $data['counterparty'],
                'principal' => (int) $data['principal'],
                'account_id' => $data['account_id'] ?? null,
                'start_date' => $this->dateOnly($data['start_date']),
                'due_date' => filled($data['due_date'] ?? null) ? $this->dateOnly($data['due_date']) : null,
                'note' => $data['note'] ?? null,
            ]);

            $debt->forceFill([
                'type' => $data['type'],
                'status' => Debt::STATUS_UNPAID,
            ]);

            $debt->save();

            if (($data['record_to_balance'] ?? false) && $debt->account_id) {
                $isDebt = $debt->type === Debt::TYPE_DEBT;

                $transaction = $user->transactions()->make([
                    'account_id' => $debt->account_id,
                    'category_id' => null,
                    'amount' => $debt->principal,
                    'date' => $debt->start_date->toDateString(),
                    'note' => $isDebt ? 'Pokok hutang: '.$debt->counterparty : 'Pokok piutang: '.$debt->counterparty,
                ]);

                $transaction->forceFill([
                    'type' => $isDebt ? Transaction::TYPE_INCOME : Transaction::TYPE_EXPENSE,
                    'direction' => $isDebt ? Transaction::DIRECTION_IN : Transaction::DIRECTION_OUT,
                    'source' => Transaction::SOURCE_DEBT_PRINCIPAL,
                ]);

                $transaction->save();

                $debt->forceFill(['principal_transaction_id' => $transaction->getKey()])->save();
            }

            return $debt;
        });
    }

    public function recordPayment(User $user, Debt $debt, array $data): DebtPayment
    {
        return DB::transaction(function () use ($user, $debt, $data): DebtPayment {
            $remaining = $debt->remainingAmount();
            $amount = (int) $data['amount'];

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa '.Money::format($remaining).'.',
                ]);
            }

            $date = $this->dateOnly($data['date']);

            $payment = $debt->payments()->make([
                'account_id' => $data['account_id'],
                'amount' => $amount,
                'date' => $date,
                'note' => $data['note'] ?? null,
            ]);

            $transaction = $user->transactions()->make([
                'account_id' => $data['account_id'],
                'category_id' => null,
                'amount' => $amount,
                'date' => $date,
                'note' => $debt->isReceivable()
                    ? 'Penerimaan piutang: '.$debt->counterparty
                    : 'Pembayaran hutang: '.$debt->counterparty,
            ]);

            $transaction->forceFill([
                'type' => $debt->isReceivable() ? Transaction::TYPE_INCOME : Transaction::TYPE_EXPENSE,
                'direction' => $debt->isReceivable() ? Transaction::DIRECTION_IN : Transaction::DIRECTION_OUT,
                'source' => Transaction::SOURCE_DEBT_PAYMENT,
            ]);

            $transaction->save();

            $payment->transaction_id = $transaction->getKey();
            $payment->save();

            $this->syncStatus($debt);

            return $payment;
        });
    }

    public function deletePayment(Debt $debt, DebtPayment $payment): void
    {
        DB::transaction(function () use ($debt, $payment): void {
            if ($payment->transaction_id) {
                Transaction::query()->find($payment->transaction_id)?->delete();
            }

            $payment->delete();

            $this->syncStatus($debt);
        });
    }

    private function syncStatus(Debt $debt): void
    {
        $paid = (int) $debt->payments()->sum('amount');

        $status = match (true) {
            $paid >= $debt->principal => Debt::STATUS_PAID,
            $paid > 0 => Debt::STATUS_PARTIAL,
            default => Debt::STATUS_UNPAID,
        };

        $debt->forceFill(['status' => $status])->save();
    }

    private function dateOnly(mixed $value): string
    {
        return CarbonImmutable::parse($value, config('app.timezone'))->toDateString();
    }
}
