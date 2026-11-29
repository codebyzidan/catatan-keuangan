<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurringBill\RecordRecurringBillRequest;
use App\Http\Requests\RecurringBill\StoreRecurringBillRequest;
use App\Http\Requests\RecurringBill\UpdateRecurringBillRequest;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Services\RecurringBillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringBillController extends Controller
{
    public function index(Request $request): View
    {
        $bills = $request->user()
            ->recurringBills()
            ->with(['account', 'category'])
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'paused' THEN 1 ELSE 2 END")
            ->orderBy('next_run_date')
            ->orderBy('name')
            ->get();

        return view('pages.bills.index', [
            'bills' => $bills,
            'statuses' => RecurringBill::STATUSES,
        ]);
    }

    public function create(Request $request): View
    {
        return view('pages.bills.create', [
            'bill' => null,
            'accounts' => $request->user()->accounts()->active()->ordered()->get(),
            'categories' => $request->user()->categories()
                ->ofType(Category::TYPE_EXPENSE)
                ->active()
                ->ordered()
                ->get(),
        ]);
    }

    public function store(StoreRecurringBillRequest $request, RecurringBillService $bills): RedirectResponse
    {
        $bill = $bills->create($request->user(), $request->validated());

        return redirect()
            ->route('bills.index')
            ->with('success', "Tagihan {$bill->name} berhasil dibuat.");
    }

    public function edit(Request $request, RecurringBill $bill): View
    {
        abort_unless($bill->user_id === $request->user()->id, 404);

        return view('pages.bills.edit', [
            'bill' => $bill,
            'accounts' => $request->user()->accounts()->active()->ordered()->get(),
            'categories' => $request->user()->categories()
                ->ofType(Category::TYPE_EXPENSE)
                ->active()
                ->ordered()
                ->get(),
        ]);
    }

    public function update(UpdateRecurringBillRequest $request, RecurringBill $bill, RecurringBillService $bills): RedirectResponse
    {
        $bills->update($bill, $request->validated());

        return redirect()
            ->route('bills.index')
            ->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function status(Request $request, RecurringBill $bill, RecurringBillService $bills): RedirectResponse
    {
        abort_unless($bill->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                RecurringBill::STATUS_ACTIVE,
                RecurringBill::STATUS_PAUSED,
                RecurringBill::STATUS_STOPPED,
            ])],
        ]);

        $status = $validated['status'];

        if ($bill->status === RecurringBill::STATUS_STOPPED && $status !== RecurringBill::STATUS_STOPPED) {
            return back()->with('error', 'Tagihan yang sudah dihentikan tidak dapat diaktifkan lagi.');
        }

        match ($status) {
            RecurringBill::STATUS_PAUSED => $bills->pause($bill),
            RecurringBill::STATUS_ACTIVE => $bills->resume($bill),
            RecurringBill::STATUS_STOPPED => $bills->stop($bill),
        };

        return back()->with('success', 'Status tagihan diperbarui.');
    }

    public function record(RecordRecurringBillRequest $request, RecurringBill $bill, RecurringBillService $bills): RedirectResponse
    {
        $bills->recordManual($request->user(), $bill, $request->validated());

        return redirect()
            ->route('bills.index')
            ->with('success', "Transaksi {$bill->name} tercatat.");
    }
}
