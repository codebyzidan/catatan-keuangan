<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\TransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_membuat_dua_baris_dan_tidak_mengubah_kekayaan_bersih(): void
    {
        $owner = $this->createOwner();
        $from = $this->account($owner, 100_000, 'Tunai');
        $to = $this->account($owner, 0, 'BCA');

        $this->actingAs($owner)->post(route('transfers.store'), [
            'from_account_id' => $from->id,
            'to_account_id' => $to->id,
            'amount' => 'Rp40.000',
            'date' => now()->toDateString(),
            'note' => 'Pindah dana',
        ])->assertSessionHasNoErrors()->assertRedirect(route('transactions.index'));

        $this->assertDatabaseCount('transactions', 2);

        $rows = Transaction::query()->where('type', Transaction::TYPE_TRANSFER)->get();
        $this->assertCount(2, $rows);
        $this->assertSame(1, $rows->pluck('transfer_group_id')->unique()->count());
        $this->assertSame([Transaction::DIRECTION_IN, Transaction::DIRECTION_OUT], $rows->pluck('direction')->sort()->values()->all());

        $balances = app(BalanceService::class);
        $this->assertSame(60_000, $balances->balanceFor($from));
        $this->assertSame(40_000, $balances->balanceFor($to));
        $this->assertSame(100_000, $balances->netWorth($owner));
    }

    public function test_transfer_ke_akun_yang_sama_ditolak(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 100_000);

        $this->actingAs($owner)->post(route('transfers.store'), [
            'from_account_id' => $account->id,
            'to_account_id' => $account->id,
            'amount' => 10_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasErrors('from_account_id');
    }

    public function test_hapus_transfer_menghapus_kedua_sisi(): void
    {
        $owner = $this->createOwner();
        $from = $this->account($owner, 100_000, 'Tunai');
        $to = $this->account($owner, 0, 'BCA');

        $group = app(TransferService::class)->execute($owner, [
            'from_account_id' => $from->id,
            'to_account_id' => $to->id,
            'amount' => 40_000,
            'date' => now()->toDateString(),
        ]);

        $this->actingAs($owner)
            ->delete(route('transfers.destroy', $group))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Transaction::onlyTrashed()->where('transfer_group_id', $group)->count());
        $this->assertSame(100_000, app(BalanceService::class)->balanceFor($from));
        $this->assertSame(0, app(BalanceService::class)->balanceFor($to));
    }

    public function test_transfer_pengguna_lain_tidak_bisa_dihapus(): void
    {
        $owner = $this->createOwner();
        $other = $this->createOwner();

        $from = $this->account($other, 100_000, 'Tunai');
        $to = $this->account($other, 0, 'BCA');

        $group = app(TransferService::class)->execute($other, [
            'from_account_id' => $from->id,
            'to_account_id' => $to->id,
            'amount' => 40_000,
            'date' => now()->toDateString(),
        ]);

        $this->actingAs($owner)
            ->delete(route('transfers.destroy', $group))
            ->assertNotFound();
    }

    public function test_akun_transfer_harus_milik_pengguna(): void
    {
        $owner = $this->createOwner();
        $ownAccount = $this->account($owner, 100_000);
        $otherAccount = Account::factory()->create();

        $this->actingAs($owner)->post(route('transfers.store'), [
            'from_account_id' => $ownAccount->id,
            'to_account_id' => $otherAccount->id,
            'amount' => 10_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasErrors('to_account_id');
    }

    private function account(User $owner, int $initialBalance, string $name = 'Tunai'): Account
    {
        return Account::factory()->create([
            'user_id' => $owner->id,
            'name' => $name,
            'initial_balance' => $initialBalance,
        ]);
    }
}
