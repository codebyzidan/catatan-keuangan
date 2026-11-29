<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Realisasi anggaran per kategori, termasuk subkategorinya.
     *
     * @return Collection<int, object>
     */
    public function summariesFor(User $user, Period $period): Collection
    {
        $budgets = Budget::query()
            ->forUser($user)
            ->forPeriod($period->key())
            ->with('category')
            ->orderBy('category_id')
            ->get();

        if ($budgets->isEmpty()) {
            return collect();
        }

        $categories = $user->categories()
            ->whereIn('id', $budgets->pluck('category_id')->unique()->all())
            ->with('children')
            ->get()
            ->keyBy('id');

        $totals = $this->expenseTotals($user, $period);

        return $budgets->map(function (Budget $budget) use ($categories, $totals): object {
            $category = $categories->get($budget->category_id);
            $categoryIds = collect([$budget->category_id]);

            if ($category) {
                $categoryIds = $categoryIds->merge($category->children->pluck('id'));
            }

            $used = (int) $categoryIds->sum(fn ($categoryId) => (int) ($totals[$categoryId] ?? 0));
            $percentage = $budget->amount > 0 ? round(($used / $budget->amount) * 100, 1) : 0.0;

            return (object) [
                'budget' => $budget,
                'category' => $category,
                'used' => $used,
                'remaining' => $budget->amount - $used,
                'percentage' => $percentage,
            ];
        });
    }

    public function totalBudgetFor(User $user, Period $period): int
    {
        return (int) Budget::query()
            ->forUser($user)
            ->forPeriod($period->key())
            ->sum('amount');
    }

    /**
     * Salin anggaran periode sebelumnya; kategori yang sudah ada dilewati.
     *
     * @return array{copied: int, skipped: int}
     */
    public function copyFromPrevious(User $user, Period $period): array
    {
        $previous = $period->previous();

        return DB::transaction(function () use ($user, $period, $previous): array {
            $existing = Budget::query()
                ->forUser($user)
                ->forPeriod($period->key())
                ->pluck('category_id')
                ->all();

            $copied = 0;
            $skipped = 0;

            foreach (Budget::query()->forUser($user)->forPeriod($previous->key())->get() as $budget) {
                if (in_array($budget->category_id, $existing, true)) {
                    $skipped++;

                    continue;
                }

                $user->budgets()->create([
                    'category_id' => $budget->category_id,
                    'period' => $period->key(),
                    'amount' => $budget->amount,
                ]);

                $copied++;
            }

            return ['copied' => $copied, 'skipped' => $skipped];
        });
    }

    /**
     * Buat notifikasi 80%/100% setelah transaksi pengeluaran disimpan.
     */
    public function checkAlerts(User $user, Category $category, Period $period): void
    {
        $categoryIds = [$category->getKey()];

        if ($category->parent_id) {
            $categoryIds[] = $category->parent_id;
        }

        $budgets = Budget::query()
            ->forUser($user)
            ->forPeriod($period->key())
            ->whereIn('category_id', $categoryIds)
            ->with('category')
            ->get();

        foreach ($budgets as $budget) {
            $used = $this->usedForBudget($budget);
            $percentage = $budget->amount > 0 ? ($used / $budget->amount) * 100 : 0;

            foreach (config('finance.budget.thresholds', [80, 100]) as $threshold) {
                if ($percentage < $threshold) {
                    continue;
                }

                $categoryName = $budget->category?->name ?? 'Kategori';

                $this->notifications->write(
                    $user,
                    'budget_threshold',
                    $threshold >= 100 ? 'Anggaran terlampaui' : 'Anggaran hampir habis',
                    "Anggaran {$categoryName} sudah terpakai ".round($percentage).'%.',
                    'budget',
                    $budget->getKey(),
                    "budget:{$threshold}:{$budget->getKey()}:{$period->key()}",
                );
            }
        }
    }

    public function usedForBudget(Budget $budget): int
    {
        $period = Period::fromKey($budget->period);
        $category = $budget->category()->with('children')->first();

        if (! $category) {
            return 0;
        }

        $categoryIds = collect([$category->getKey()])
            ->merge($category->children->pluck('id'));

        return (int) Transaction::query()
            ->where('user_id', $budget->user_id)
            ->expense()
            ->inPeriod($period)
            ->where('source', '!=', Transaction::SOURCE_ADJUSTMENT)
            ->whereIn('category_id', $categoryIds)
            ->sum('amount');
    }

    /**
     * @return Collection<int|string, int>
     */
    private function expenseTotals(User $user, Period $period): Collection
    {
        return Transaction::query()
            ->forUser($user)
            ->expense()
            ->inPeriod($period)
            ->where('source', '!=', Transaction::SOURCE_ADJUSTMENT)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');
    }
}
