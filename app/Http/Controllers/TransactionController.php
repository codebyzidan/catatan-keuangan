<?php

namespace App\Http\Controllers;

use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Http\Requests\Transaction\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Services\BalanceService;
use App\Services\TransactionService;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly BalanceService $balances,
        private readonly TransactionService $transactions,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $period = Period::current();

        $from = $this->validDate($request->query('from')) ?? $period->startDate();
        $to = $this->validDate($request->query('to')) ?? $period->endDate();

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $type = $request->query('type');
        $type = in_array($type, array_keys(Transaction::TYPES), true) ? $type : null;

        $query = $user->transactions()
            ->with(['account', 'category'])
            ->whereBetween('date', [$from, $to])
            ->when($type, fn ($builder) => $builder->where('type', $type))
            ->when($request->filled('account_id'), fn ($builder) => $builder->where('account_id', $request->integer('account_id')))
            ->when($request->filled('category_id'), fn ($builder) => $builder->where('category_id', $request->integer('category_id')))
            ->when($request->filled('q'), fn ($builder) => $builder->where('note', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('min'), fn ($builder) => $builder->where('amount', '>=', $this->parseAmount($request->query('min'))))
            ->when($request->filled('max'), fn ($builder) => $builder->where('amount', '<=', $this->parseAmount($request->query('max'))))
            ->orderByDesc('date')
            ->orderByDesc('id');

        $subtotals = [
            'income' => (clone $query)->where('type', Transaction::TYPE_INCOME)->where('source', '!=', Transaction::SOURCE_ADJUSTMENT)->sum('amount'),
            'expense' => (clone $query)->where('type', Transaction::TYPE_EXPENSE)->where('source', '!=', Transaction::SOURCE_ADJUSTMENT)->sum('amount'),
        ];

        $transactions = $query->paginate(20)->withQueryString();

        $transferGroupIds = $transactions->getCollection()
            ->pluck('transfer_group_id')
            ->filter()
            ->unique()
            ->values();

        $transferPairs = $transferGroupIds->isEmpty()
            ? collect()
            : Transaction::query()
                ->forUser($user)
                ->whereIn('transfer_group_id', $transferGroupIds)
                ->with('account')
                ->get()
                ->groupBy('transfer_group_id');

        return view('pages.transactions.index', [
            'transactions' => $transactions,
            'transferPairs' => $transferPairs,
            'subtotals' => $subtotals,
            'filters' => [
                'from' => $from,
                'to' => $to,
                'type' => $type,
                'account_id' => $request->query('account_id'),
                'category_id' => $request->query('category_id'),
                'q' => $request->query('q'),
                'min' => $request->query('min'),
                'max' => $request->query('max'),
            ],
            'accounts' => $user->accounts()->ordered()->get(),
            'categories' => $user->categories()->with('parent')->ordered()->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->query('type') === Transaction::TYPE_INCOME
            ? Transaction::TYPE_INCOME
            : Transaction::TYPE_EXPENSE;

        $user = $request->user();

        $accounts = $user->accounts()->active()->ordered()->get();
        $categories = $user->categories()->ofType($type)->active()->ordered()->get();

        $last = $user->transactions()->with('category')->latest('date')->latest('id')->first();

        $defaultAccount = $last?->account_id;
        if (! $defaultAccount || ! $accounts->contains('id', $defaultAccount)) {
            $defaultAccount = $accounts->first()?->id;
        }

        $defaultCategory = null;
        if ($last?->category?->type === $type && $categories->contains('id', $last->category_id)) {
            $defaultCategory = $last->category_id;
        }

        return view('pages.transactions.create', [
            'type' => $type,
            'accounts' => $accounts,
            'categories' => $categories,
            'accountBalances' => $this->balances->balancesFor($user)->pluck('current_balance', 'id'),
            'defaultAccount' => $defaultAccount,
            'defaultCategory' => $defaultCategory ?? $categories->first()?->id,
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $this->transactions->create(
            $request->user(),
            $request->validated(),
            $request->validated('type')
        );

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil disimpan.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);

        Gate::authorize('update', $transaction);

        $user = $request->user();
        $type = $transaction->type;

        $accounts = $user->accounts()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereKey($transaction->account_id))
            ->ordered()
            ->get();

        $categories = $user->categories()
            ->ofType($type)
            ->where(fn ($query) => $query->where('is_active', true)->orWhereKey($transaction->category_id))
            ->ordered()
            ->get();

        return view('pages.transactions.edit', [
            'transaction' => $transaction,
            'type' => $type,
            'accounts' => $accounts,
            'categories' => $categories,
            'accountBalances' => $this->balances->balancesFor($user)->pluck('current_balance', 'id'),
            'defaultAccount' => $transaction->account_id,
            'defaultCategory' => $transaction->category_id,
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);

        Gate::authorize('update', $transaction);

        $this->transactions->update($request->user(), $transaction, $request->validated());

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Perubahan transaksi disimpan.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);

        Gate::authorize('delete', $transaction);

        $this->transactions->delete($transaction);

        return redirect()
            ->route('transactions.index')
            ->with('undo_transaction_id', $transaction->id);
    }

    public function restore(Request $request, int $transaction): RedirectResponse
    {
        $model = Transaction::withTrashed()
            ->forUser($request->user())
            ->findOrFail($transaction);

        Gate::authorize('restore', $model);

        abort_unless($model->trashed(), 404);

        $this->transactions->restore($model);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi dipulihkan.');
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value, config('app.timezone'))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseAmount(mixed $value): int
    {
        return is_string($value) || is_int($value) ? Money::parse($value) : 0;
    }
}
