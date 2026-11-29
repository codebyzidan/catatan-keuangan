<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_saldo_akun_dihitung_dari_saldo_awal_dan_ledger(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 100_000);
        $category = $this->category($owner);

        $this->transaction($owner, $account, $category, Transaction::TYPE_INCOME, 50_000);
        $this->transaction($owner, $account, $category, Transaction::TYPE_EXPENSE, 30_000);

        $this->assertSame(120_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_transaksi_soft_delete_tidak_menghitung_saldo(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 100_000);
        $category = $this->category($owner);

        $transaction = $this->transaction($owner, $account, $category, Transaction::TYPE_EXPENSE, 25_000);
        $transaction->delete();

        $this->assertSame(100_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_transfer_tidak_mengubah_kekayaan_bersih(): void
    {
        $owner = $this->createOwner();
        $from = $this->account($owner, 100_000, 'Tunai');
        $to = $this->account($owner, 0, 'BCA');

        $group = (string) Str::uuid();

        Transaction::factory()->transferOut($group)->create([
            'user_id' => $owner->id,
            'account_id' => $from->id,
            'category_id' => null,
            'amount' => 40_000,
            'date' => now()->toDateString(),
        ]);

        Transaction::factory()->transferIn($group)->create([
            'user_id' => $owner->id,
            'account_id' => $to->id,
            'category_id' => null,
            'amount' => 40_000,
            'date' => now()->toDateString(),
        ]);

        $balance = app(BalanceService::class);

        $this->assertSame(60_000, $balance->balanceFor($from));
        $this->assertSame(40_000, $balance->balanceFor($to));
        $this->assertSame(100_000, $balance->netWorth($owner));
        $this->assertSame(0, $balance->cashFlowFor($owner, Period::current())['net']);
    }

    public function test_penyesuaian_saldo_masuk_ke_saldo_tetapi_tidak_ke_arus_kas(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 100_000);

        Transaction::factory()->adjustment()->income()->create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'category_id' => null,
            'amount' => 15_000,
            'date' => now()->toDateString(),
        ]);

        $balance = app(BalanceService::class);

        $this->assertSame(115_000, $balance->balanceFor($account));
        $this->assertSame(0, $balance->cashFlowFor($owner, Period::current())['income']);
    }

    private function account(User $owner, int $initialBalance, string $name = 'Tunai'): Account
    {
        return Account::factory()->create([
            'user_id' => $owner->id,
            'name' => $name,
            'initial_balance' => $initialBalance,
        ]);
    }

    private function category(User $owner): Category
    {
        return Category::factory()->create([
            'user_id' => $owner->id,
            'type' => Category::TYPE_EXPENSE,
        ]);
    }

    private function transaction(
        User $owner,
        Account $account,
        Category $category,
        string $type,
        int $amount,
    ): Transaction {
        $factory = $type === Transaction::TYPE_INCOME
            ? Transaction::factory()->income()
            : Transaction::factory()->expense();

        return $factory->create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => $amount,
            'date' => now()->toDateString(),
        ]);
    }
}
