<?php

namespace App\Http\Controllers;

use App\Http\Requests\Debt\StoreDebtRequest;
use App\Models\Debt;
use App\Services\DebtService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DebtController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $type = in_array($request->query('type'), array_keys(Debt::TYPES), true)
            ? $request->query('type')
            : Debt::TYPE_DEBT;

        $debts = $user->debts()
            ->ofType($type)
            ->withSum('payments', 'amount')
            ->with('account')
            ->when(
                $type === Debt::TYPE_RECEIVABLE,
                fn ($query) => $query->orderBy('start_date'),
                fn ($query) => $query->orderBy('due_date'),
            )
            ->orderBy('id')
            ->get();

        return view('pages.debts.index', [
            'type' => $type,
            'types' => Debt::TYPES,
            'debts' => $debts,
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->query('type') === Debt::TYPE_RECEIVABLE
            ? Debt::TYPE_RECEIVABLE
            : Debt::TYPE_DEBT;

        return view('pages.debts.create', [
            'type' => $type,
            'types' => Debt::TYPES,
            'accounts' => $request->user()->accounts()->active()->ordered()->get(),
        ]);
    }

    public function store(StoreDebtRequest $request, DebtService $debts): RedirectResponse
    {
        $debt = $debts->store($request->user(), $request->validated());

        return redirect()
            ->route('debts.show', $debt)
            ->with('success', $debt->typeLabel().' berhasil dicatat.');
    }

    public function show(Request $request, Debt $debt): View
    {
        abort_unless($debt->user_id === $request->user()->id, 404);

        $debt->load(['account', 'principalTransaction'])->loadSum('payments', 'amount');

        return view('pages.debts.show', [
            'debt' => $debt,
            'payments' => $debt->payments()
                ->with(['account', 'transaction'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(),
            'accounts' => $request->user()->accounts()->active()->ordered()->get(),
        ]);
    }
}
