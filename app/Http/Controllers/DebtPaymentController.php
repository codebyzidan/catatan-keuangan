<?php

namespace App\Http\Controllers;

use App\Http\Requests\Debt\StoreDebtPaymentRequest;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Services\DebtService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DebtPaymentController extends Controller
{
    public function store(StoreDebtPaymentRequest $request, Debt $debt, DebtService $debts): RedirectResponse
    {
        $debts->recordPayment($request->user(), $debt, $request->validated());

        return redirect()
            ->route('debts.show', $debt)
            ->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function destroy(Request $request, Debt $debt, DebtPayment $payment, DebtService $debts): RedirectResponse
    {
        abort_unless($debt->user_id === $request->user()->id, 404);
        abort_unless($payment->debt_id === $debt->id, 404);

        $debts->deletePayment($debt, $payment);

        return redirect()
            ->route('debts.show', $debt)
            ->with('success', 'Pembayaran dihapus dan status diperbarui.');
    }
}
