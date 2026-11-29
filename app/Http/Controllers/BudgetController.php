<?php

namespace App\Http\Controllers;

use App\Http\Requests\Budget\StoreBudgetRequest;
use App\Http\Requests\Budget\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Services\BalanceService;
use App\Services\BudgetService;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgets,
        private readonly BalanceService $balances,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $period = Period::fromKey((string) $request->query('period'));

        $summaries = $this->budgets->summariesFor($user, $period);
        $totalBudget = $this->budgets->totalBudgetFor($user, $period);
        $income = $this->balances->cashFlowFor($user, $period)['income'];

        return view('pages.budgets.index', [
            'period' => $period,
            'summaries' => $summaries,
            'totalBudget' => $totalBudget,
            'income' => $income,
            'overIncome' => $totalBudget > $income,
            'categories' => $user->categories()
                ->ofType(Category::TYPE_EXPENSE)
                ->active()
                ->ordered()
                ->get(),
        ]);
    }

    public function store(StoreBudgetRequest $request): RedirectResponse
    {
        $request->user()->budgets()->create($request->validated());

        return redirect()
            ->route('budgets.index', ['period' => $request->validated('period')])
            ->with('success', 'Anggaran berhasil disimpan.');
    }

    public function update(UpdateBudgetRequest $request, Budget $budget): RedirectResponse
    {
        $budget->update(['amount' => $request->validated('amount')]);

        return redirect()
            ->route('budgets.index', ['period' => $budget->period])
            ->with('success', 'Anggaran berhasil diperbarui.');
    }

    public function copy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $period = Period::fromKey($validated['period']);
        $result = $this->budgets->copyFromPrevious($request->user(), $period);

        return redirect()
            ->route('budgets.index', ['period' => $period->key()])
            ->with('success', "{$result['copied']} anggaran disalin, {$result['skipped']} dilewati.");
    }
}
