<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\StoreAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Http\Requests\AdjustBalanceRequest;
use App\Models\Account;
use App\Services\BalanceService;
use App\Services\TransactionService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request, BalanceService $balances): View
    {
        $accounts = $balances->balancesFor($request->user());

        return view('pages.settings.accounts.index', [
            'accounts' => $accounts,
            'types' => Account::TYPES,
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $request->user()->accounts()->create($request->validated());

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Akun berhasil ditambahkan.');
    }

    public function update(UpdateAccountRequest $request, Account $account): RedirectResponse
    {
        abort_unless($account->user_id === $request->user()->id, 404);

        $account->update($request->validated());

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    public function status(Request $request, Account $account): RedirectResponse
    {
        abort_unless($account->user_id === $request->user()->id, 404);

        $account->update(['is_active' => ! $account->is_active]);

        return back()->with(
            'success',
            $account->is_active ? 'Akun diaktifkan kembali.' : 'Akun diarsipkan.'
        );
    }

    public function adjust(
        AdjustBalanceRequest $request,
        Account $account,
        TransactionService $transactions,
    ): RedirectResponse {
        abort_unless($account->user_id === $request->user()->id, 404);

        $transaction = $transactions->adjustBalance(
            $request->user(),
            $account,
            $request->validated('actual_balance'),
            $request->validated('date'),
            $request->validated('note'),
        );

        if (! $transaction) {
            return back()->with('info', 'Saldo sudah sesuai. Tidak ada penyesuaian yang dibuat.');
        }

        return back()->with(
            'success',
            'Saldo disesuaikan sebesar '.Money::format($transaction->amount).'.'
        );
    }
}
