<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\DebtPaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringBillController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings.show');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
    Route::delete('/settings/sessions/{session}', [SettingsController::class, 'destroySession'])->name('settings.sessions.destroy');
    Route::delete('/settings/sessions', [SettingsController::class, 'destroyOtherSessions'])->name('settings.sessions.destroy-others');

    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
    Route::patch('/accounts/{account}/status', [AccountController::class, 'status'])->name('accounts.status');
    Route::post('/accounts/{account}/adjust', [AccountController::class, 'adjust'])->name('accounts.adjust');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('/transactions/{transaction}/restore', [TransactionController::class, 'restore'])->name('transactions.restore');

    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::delete('/transfers/{transferGroup}', [TransferController::class, 'destroy'])->name('transfers.destroy');

    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::post('/budgets/copy', [BudgetController::class, 'copy'])->name('budgets.copy');
    Route::put('/budgets/{budget}', [BudgetController::class, 'update'])->name('budgets.update');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/debts', [DebtController::class, 'index'])->name('debts.index');
    Route::get('/debts/create', [DebtController::class, 'create'])->name('debts.create');
    Route::post('/debts', [DebtController::class, 'store'])->name('debts.store');
    Route::get('/debts/{debt}', [DebtController::class, 'show'])->name('debts.show');
    Route::post('/debts/{debt}/payments', [DebtPaymentController::class, 'store'])->name('debts.payments.store');
    Route::delete('/debts/{debt}/payments/{payment}', [DebtPaymentController::class, 'destroy'])->name('debts.payments.destroy');

    Route::get('/bills', [RecurringBillController::class, 'index'])->name('bills.index');
    Route::get('/bills/create', [RecurringBillController::class, 'create'])->name('bills.create');
    Route::post('/bills', [RecurringBillController::class, 'store'])->name('bills.store');
    Route::get('/bills/{bill}/edit', [RecurringBillController::class, 'edit'])->name('bills.edit');
    Route::put('/bills/{bill}', [RecurringBillController::class, 'update'])->name('bills.update');
    Route::patch('/bills/{bill}/status', [RecurringBillController::class, 'status'])->name('bills.status');
    Route::post('/bills/{bill}/record', [RecurringBillController::class, 'record'])->name('bills.record');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::patch('/categories/{category}/status', [CategoryController::class, 'status'])->name('categories.status');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
