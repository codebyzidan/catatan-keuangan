<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;
use Illuminate\Support\Collection;

class BalanceService
{
    /**
     * Saldo seluruh akun pengguna dalam satu query agregasi.
     *
     * @return Collection<int, Account>
     */
    public function balancesFor(User $user): Collection
    {
        $accounts = $user->accounts()->ordered()->get();

        $netByAccount = Transaction::query()
            ->forUser($user)
            ->selectRaw("account_id, COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END), 0) as net")
            ->groupBy('account_id')
            ->pluck('net', 'account_id');

        return $accounts->each(function (Account $account) use ($netByAccount): void {
            $account->setAttribute(
                'current_balance',
                $account->initial_balance + (int) ($netByAccount[$account->getKey()] ?? 0)
            );
        });
    }

    public function balanceFor(Account $account): int
    {
        $net = Transaction::query()
            ->where('account_id', $account->getKey())
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END), 0) as net")
            ->value('net');

        return $account->initial_balance + (int) $net;
    }

    public function netWorth(User $user): int
    {
        return (int) $this->balancesFor($user)
            ->where('is_active', true)
            ->sum('current_balance');
    }

    /**
     * Arus kas periode; transfer dan penyesuaian tidak dihitung.
     *
     * @return array{income: int, expense: int, net: int}
     */
    public function cashFlowFor(User $user, Period $period): array
    {
        $totals = Transaction::query()
            ->forUser($user)
            ->forCashFlow()
            ->inPeriod($period)
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $income = (int) ($totals[Transaction::TYPE_INCOME] ?? 0);
        $expense = (int) ($totals[Transaction::TYPE_EXPENSE] ?? 0);

        return [
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
        ];
    }
}
