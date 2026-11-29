<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(private readonly BalanceService $balances) {}

    /**
     * @return array{income: int, expense: int, net: int}
     */
    public function cashFlow(User $user, Period $period): array
    {
        return $this->balances->cashFlowFor($user, $period);
    }

    /**
     * Komposisi pengeluaran per kategori induk; maksimal 6 + "Lainnya".
     *
     * @return Collection<int, object>
     */
    public function byCategory(User $user, Period $period): Collection
    {
        $rows = Transaction::query()
            ->where('transactions.user_id', $user->id)
            ->where('transactions.type', Transaction::TYPE_EXPENSE)
            ->whereBetween('transactions.date', [$period->startDate(), $period->endDate()])
            ->where('transactions.source', '!=', Transaction::SOURCE_ADJUSTMENT)
            ->whereNotNull('transactions.category_id')
            ->join('categories as c', 'c.id', '=', 'transactions.category_id')
            ->leftJoin('categories as parent', 'parent.id', '=', 'c.parent_id')
            ->selectRaw('COALESCE(parent.id, c.id) as root_id, COALESCE(parent.name, c.name) as category_name, SUM(transactions.amount) as total')
            ->groupBy('root_id', 'category_name')
            ->orderByDesc('total')
            ->get();

        $total = (int) $rows->sum('total');
        $top = $rows->take(6);
        $other = (int) $rows->slice(6)->sum('total');

        $result = $top->map(fn ($row) => (object) [
            'name' => $row->category_name,
            'amount' => (int) $row->total,
            'percentage' => $total > 0 ? round(((int) $row->total / $total) * 100, 1) : 0.0,
        ]);

        if ($other > 0) {
            $result->push((object) [
                'name' => 'Lainnya',
                'amount' => $other,
                'percentage' => $total > 0 ? round(($other / $total) * 100, 1) : 0.0,
            ]);
        }

        return $result->values();
    }

    /**
     * @return Collection<int, object>
     */
    public function byAccount(User $user, Period $period): Collection
    {
        $totals = Transaction::query()
            ->forUser($user)
            ->forCashFlow()
            ->inPeriod($period)
            ->selectRaw('account_id, type, SUM(amount) as total')
            ->groupBy('account_id', 'type')
            ->get()
            ->groupBy('account_id');

        return $user->accounts()
            ->ordered()
            ->get()
            ->map(function ($account) use ($totals): object {
                $rows = $totals->get($account->id, collect());
                $income = (int) ($rows->firstWhere('type', Transaction::TYPE_INCOME)?->total ?? 0);
                $expense = (int) ($rows->firstWhere('type', Transaction::TYPE_EXPENSE)?->total ?? 0);

                return (object) [
                    'account' => $account,
                    'income' => $income,
                    'expense' => $expense,
                    'net' => $income - $expense,
                ];
            });
    }

    /**
     * @return array{labels: array<int, string>, income: array<int, int>, expense: array<int, int>}
     */
    public function trend(User $user, Period $end, int $months = 6): array
    {
        $labels = [];
        $income = [];
        $expense = [];

        for ($offset = $months - 1; $offset >= 0; $offset--) {
            $period = Period::fromDate($end->start->subMonthsNoOverflow($offset));
            $flow = $this->balances->cashFlowFor($user, $period);

            $labels[] = $period->shortLabel();
            $income[] = $flow['income'];
            $expense[] = $flow['expense'];
        }

        return [
            'labels' => $labels,
            'income' => $income,
            'expense' => $expense,
        ];
    }

    /**
     * @return array{current: array, previous: array, delta: array{income: ?float, expense: ?float, net: ?float}}
     */
    public function comparison(User $user, Period $period): array
    {
        $current = $this->cashFlow($user, $period);
        $previous = $this->cashFlow($user, $period->previous());

        return [
            'current' => $current,
            'previous' => $previous,
            'delta' => [
                'income' => $this->delta($current['income'], $previous['income']),
                'expense' => $this->delta($current['expense'], $previous['expense']),
                'net' => $this->delta($current['net'], $previous['net']),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user, Period $period): array
    {
        return [
            'period' => $period,
            'netWorth' => $this->balances->netWorth($user),
            'cashFlow' => $this->cashFlow($user, $period),
            'byCategory' => $this->byCategory($user, $period),
            'byAccount' => $this->byAccount($user, $period),
            'trend' => $this->trend($user, $period),
            'comparison' => $this->comparison($user, $period),
        ];
    }

    private function delta(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return null;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }
}
