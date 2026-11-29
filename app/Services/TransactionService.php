<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(
        private readonly BalanceService $balances,
        private readonly BudgetService $budgets,
    ) {}

    public function create(User $user, array $data, string $type): Transaction
    {
        $transaction = $user->transactions()->make([
            'account_id' => $data['account_id'],
            'category_id' => $data['category_id'],
            'amount' => (int) $data['amount'],
            'date' => $data['date'],
            'note' => $data['note'] ?? null,
        ]);

        $transaction->forceFill([
            'type' => $type,
            'direction' => $type === Transaction::TYPE_INCOME
                ? Transaction::DIRECTION_IN
                : Transaction::DIRECTION_OUT,
            'source' => Transaction::SOURCE_MANUAL,
        ]);

        $transaction->save();

        $this->notifyBudget($user, $transaction);

        return $transaction;
    }

    public function update(User $user, Transaction $transaction, array $data): Transaction
    {
        $transaction->fill([
            'account_id' => $data['account_id'],
            'category_id' => $data['category_id'],
            'amount' => (int) $data['amount'],
            'date' => $data['date'],
            'note' => $data['note'] ?? null,
        ]);

        $transaction->save();

        $this->notifyBudget($user, $transaction);

        return $transaction;
    }

    public function delete(Transaction $transaction): void
    {
        $transaction->delete();
    }

    public function restore(Transaction $transaction): void
    {
        $transaction->restore();
    }

    public function adjustBalance(
        User $user,
        Account $account,
        int $actualBalance,
        string $date,
        ?string $note = null,
    ): ?Transaction {
        return DB::transaction(function () use ($user, $account, $actualBalance, $date, $note): ?Transaction {
            $difference = $actualBalance - $this->balances->balanceFor($account);

            if ($difference === 0) {
                return null;
            }

            $type = $difference > 0 ? Transaction::TYPE_INCOME : Transaction::TYPE_EXPENSE;

            $transaction = $user->transactions()->make([
                'account_id' => $account->getKey(),
                'category_id' => null,
                'amount' => abs($difference),
                'date' => $date,
                'note' => $note ?: 'Penyesuaian saldo',
            ]);

            $transaction->forceFill([
                'type' => $type,
                'direction' => $difference > 0 ? Transaction::DIRECTION_IN : Transaction::DIRECTION_OUT,
                'source' => Transaction::SOURCE_ADJUSTMENT,
            ]);

            $transaction->save();

            return $transaction;
        });
    }

    private function notifyBudget(User $user, Transaction $transaction): void
    {
        if ($transaction->type !== Transaction::TYPE_EXPENSE || ! $transaction->category_id) {
            return;
        }

        $category = Category::query()
            ->where('user_id', $user->getKey())
            ->find($transaction->category_id);

        if (! $category) {
            return;
        }

        $this->budgets->checkAlerts(
            $user,
            $category,
            Period::fromDate($transaction->date->toDateString())
        );
    }
}
