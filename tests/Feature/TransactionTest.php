<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengeluaran_disimpan_dan_mengurangi_saldo(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 100_000);
        $category = $this->category($owner, Category::TYPE_EXPENSE);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_EXPENSE,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 'Rp25.000',
            'date' => now()->toDateString(),
            'note' => 'Makan siang',
        ])->assertSessionHasNoErrors()->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'type' => Transaction::TYPE_EXPENSE,
            'direction' => Transaction::DIRECTION_OUT,
            'source' => Transaction::SOURCE_MANUAL,
            'amount' => 25_000,
        ]);

        $this->assertSame(75_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_pemasukan_disimpan_dan_menambah_saldo(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 0);
        $category = $this->category($owner, Category::TYPE_INCOME);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_INCOME,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 500_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(500_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_edit_transaksi_menghitung_ulang_saldo(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 100_000);
        $category = $this->category($owner, Category::TYPE_EXPENSE);
        $transaction = $this->transaction($owner, $account, $category, 25_000);

        $this->actingAs($owner)->put(route('transactions.update', $transaction), [
            'type' => Transaction::TYPE_EXPENSE,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 'Rp40.000',
            'date' => now()->toDateString(),
            'note' => 'Diubah',
        ])->assertSessionHasNoErrors();

        $this->assertSame(40_000, $transaction->refresh()->amount);
        $this->assertSame(60_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_hapus_transaksi_soft_delete_dan_bisa_diurungkan(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 100_000);
        $category = $this->category($owner, Category::TYPE_EXPENSE);
        $transaction = $this->transaction($owner, $account, $category, 25_000);

        $this->actingAs($owner)
            ->delete(route('transactions.destroy', $transaction))
            ->assertSessionHas('undo_transaction_id', $transaction->id);

        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
        $this->assertSame(100_000, app(BalanceService::class)->balanceFor($account));

        $this->actingAs($owner)
            ->post(route('transactions.restore', $transaction->id))
            ->assertSessionHasNoErrors();

        $this->assertNotSoftDeleted('transactions', ['id' => $transaction->id]);
        $this->assertSame(75_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_validasi_nominal_tanggal_dan_tipe_kategori(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 0);
        $incomeCategory = $this->category($owner, Category::TYPE_INCOME);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_EXPENSE,
            'account_id' => $account->id,
            'category_id' => $incomeCategory->id,
            'amount' => 0,
            'date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['amount', 'date', 'category_id']);
    }

    public function test_akun_pengguna_lain_ditolak_validasi(): void
    {
        $owner = $this->createOwner();
        $otherAccount = Account::factory()->create();
        $category = $this->category($owner, Category::TYPE_EXPENSE);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_EXPENSE,
            'account_id' => $otherAccount->id,
            'category_id' => $category->id,
            'amount' => 10_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasErrors('account_id');
    }

    public function test_transaksi_pengguna_lain_tidak_bisa_diakses(): void
    {
        $owner = $this->createOwner();
        $other = Transaction::factory()->expense()->create();

        $this->actingAs($owner)->get(route('transactions.edit', $other))->assertNotFound();
        $this->actingAs($owner)->put(route('transactions.update', $other), [])->assertNotFound();
        $this->actingAs($owner)->delete(route('transactions.destroy', $other))->assertNotFound();
    }

    public function test_filter_daftar_transaksi(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 0);
        $expenseCategory = $this->category($owner, Category::TYPE_EXPENSE);
        $incomeCategory = $this->category($owner, Category::TYPE_INCOME);

        $this->transaction($owner, $account, $expenseCategory, 20_000, 'Makan malam');
        $this->transaction($owner, $account, $incomeCategory, 100_000, 'Gaji bulan ini', Transaction::TYPE_INCOME);

        $this->actingAs($owner)
            ->get(route('transactions.index', ['q' => 'Makan malam']))
            ->assertOk()
            ->assertSee('Makan malam')
            ->assertDontSee('Gaji bulan ini');
    }

    public function test_halaman_form_transaksi_tampil(): void
    {
        $owner = $this->createOwner();
        $this->account($owner, 0);
        $this->category($owner, Category::TYPE_EXPENSE);

        $this->actingAs($owner)
            ->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('Catat Pengeluaran')
            ->assertSee('Dampak saldo');
    }

    private function account(User $owner, int $initialBalance): Account
    {
        return Account::factory()->create([
            'user_id' => $owner->id,
            'initial_balance' => $initialBalance,
        ]);
    }

    private function category(User $owner, string $type): Category
    {
        return Category::factory()->create([
            'user_id' => $owner->id,
            'type' => $type,
        ]);
    }

    private function transaction(
        User $owner,
        Account $account,
        Category $category,
        int $amount,
        ?string $note = null,
        string $type = Transaction::TYPE_EXPENSE,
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
            'note' => $note,
        ]);
    }
}
