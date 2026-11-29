<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_penyesuaian_positif_membuat_transaksi_pemasukan(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 75_000);

        $this->actingAs($owner)->post(route('accounts.adjust', $account), [
            'actual_balance' => 'Rp90.000',
            'date' => now()->toDateString(),
            'note' => 'Uang tunai dihitung ulang',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'type' => Transaction::TYPE_INCOME,
            'direction' => Transaction::DIRECTION_IN,
            'source' => Transaction::SOURCE_ADJUSTMENT,
            'amount' => 15_000,
        ]);

        $this->assertSame(90_000, app(BalanceService::class)->balanceFor($account));
        $this->assertSame(75_000, $account->refresh()->initial_balance);
        $this->assertSame(0, app(BalanceService::class)->cashFlowFor($owner, Period::current())['income']);
    }

    public function test_penyesuaian_negatif_membuat_transaksi_pengeluaran(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 75_000);

        $this->actingAs($owner)->post(route('accounts.adjust', $account), [
            'actual_balance' => 50_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'account_id' => $account->id,
            'type' => Transaction::TYPE_EXPENSE,
            'direction' => Transaction::DIRECTION_OUT,
            'source' => Transaction::SOURCE_ADJUSTMENT,
            'amount' => 25_000,
        ]);

        $this->assertSame(50_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_selisih_nol_tidak_membuat_transaksi(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 75_000);

        $this->actingAs($owner)->post(route('accounts.adjust', $account), [
            'actual_balance' => 75_000,
            'date' => now()->toDateString(),
        ])->assertSessionHas('info', 'Saldo sudah sesuai. Tidak ada penyesuaian yang dibuat.');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transaksi_penyesuaian_tidak_bisa_diedit(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 75_000);

        $adjustment = Transaction::factory()->adjustment()->income()->create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'category_id' => null,
            'amount' => 15_000,
            'date' => now()->toDateString(),
        ]);

        $this->actingAs($owner)
            ->get(route('transactions.edit', $adjustment))
            ->assertForbidden();
    }

    public function test_penyesuaian_akun_pengguna_lain_ditolak(): void
    {
        $owner = $this->createOwner();
        $otherAccount = Account::factory()->create();

        $this->actingAs($owner)->post(route('accounts.adjust', $otherAccount), [
            'actual_balance' => 10_000,
            'date' => now()->toDateString(),
        ])->assertNotFound();
    }

    private function account(User $owner, int $initialBalance): Account
    {
        return Account::factory()->create([
            'user_id' => $owner->id,
            'initial_balance' => $initialBalance,
        ]);
    }
}
