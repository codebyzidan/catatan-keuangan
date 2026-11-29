<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransferRequest;
use App\Services\BalanceService;
use App\Services\TransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function __construct(
        private readonly BalanceService $balances,
        private readonly TransferService $transfers,
    ) {}

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('pages.transactions.transfer', [
            'accounts' => $user->accounts()->active()->ordered()->get(),
            'accountBalances' => $this->balances->balancesFor($user)->pluck('current_balance', 'id'),
        ]);
    }

    public function store(StoreTransferRequest $request): RedirectResponse
    {
        $this->transfers->execute($request->user(), $request->validated());

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transfer tercatat.');
    }

    public function destroy(Request $request, string $transferGroup): RedirectResponse
    {
        $this->transfers->delete($request->user(), $transferGroup);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transfer dihapus.');
    }
}
