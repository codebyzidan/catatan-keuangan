<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\DebtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

final class DebtTest extends TestCase
{
    use RefreshDatabase;

    public function test_hutang_dicatat_tanpa_mengubah_saldo(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);

        $this->actingAs($owner)->post(route('debts.store'), [
            'type' => Debt::TYPE_DEBT,
            'counterparty' => 'Bank BCA',
            'principal' => 'Rp1.500.000',
            'account_id' => $account->id,
            'start_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
            'note' => 'Pinjaman modal',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $debt = Debt::query()->firstOrFail();

        $this->assertSame(Debt::TYPE_DEBT, $debt->type);
        $this->assertSame(Debt::STATUS_UNPAID, $debt->status);
        $this->assertSame(1_500_000, $debt->principal);
        $this->assertNull($debt->principal_transaction_id);
        $this->assertSame(0, $debt->paidAmount());
        $this->assertSame(1_500_000, $debt->remainingAmount());
        $this->assertSame(1_000_000, app(BalanceService::class)->balanceFor($account));
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_hutang_dicatat_ke_saldo_membuat_transaksi_pemasukan(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);

        $this->actingAs($owner)->post(route('debts.store'), [
            'type' => Debt::TYPE_DEBT,
            'counterparty' => 'Bank BCA',
            'principal' => 1_500_000,
            'account_id' => $account->id,
            'record_to_balance' => '1',
            'start_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
        ])->assertSessionHasNoErrors();

        $debt = Debt::query()->firstOrFail();
        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame($transaction->id, $debt->principal_transaction_id);
        $this->assertSame(Transaction::TYPE_INCOME, $transaction->type);
        $this->assertSame(Transaction::DIRECTION_IN, $transaction->direction);
        $this->assertSame(Transaction::SOURCE_DEBT_PRINCIPAL, $transaction->source);
        $this->assertSame(1_500_000, $transaction->amount);
        $this->assertNull($transaction->category_id);
        $this->assertSame(2_500_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_piutang_dicatat_ke_saldo_membuat_transaksi_pengeluaran(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);

        $this->actingAs($owner)->post(route('debts.store'), [
            'type' => Debt::TYPE_RECEIVABLE,
            'counterparty' => 'Budi',
            'principal' => 'Rp400.000',
            'account_id' => $account->id,
            'record_to_balance' => '1',
            'start_date' => now()->subDays(2)->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasNoErrors();

        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame(Transaction::TYPE_EXPENSE, $transaction->type);
        $this->assertSame(Transaction::DIRECTION_OUT, $transaction->direction);
        $this->assertSame(Transaction::SOURCE_DEBT_PRINCIPAL, $transaction->source);
        $this->assertSame(400_000, $transaction->amount);
        $this->assertSame(600_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_validasi_pokok_dan_jatuh_tempo(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)->post(route('debts.store'), [
            'type' => Debt::TYPE_DEBT,
            'counterparty' => 'Bank BCA',
            'principal' => 0,
            'start_date' => now()->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors(['principal', 'due_date']);

        $this->assertDatabaseCount('debts', 0);
    }

    public function test_pembayaran_sebagian_memperbarui_status_dan_saldo(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $debt = $this->debt($owner, 1_000_000);

        $this->actingAs($owner)->post(route('debts.payments.store', $debt), [
            'account_id' => $account->id,
            'amount' => 'Rp400.000',
            'date' => now()->toDateString(),
            'note' => 'Cicilan pertama',
        ])->assertSessionHasNoErrors()->assertRedirect(route('debts.show', $debt));

        $debt->refresh();

        $this->assertSame(Debt::STATUS_PARTIAL, $debt->status);
        $this->assertSame(400_000, $debt->paidAmount());
        $this->assertSame(600_000, $debt->remainingAmount());

        $this->assertDatabaseHas('transactions', [
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'type' => Transaction::TYPE_EXPENSE,
            'direction' => Transaction::DIRECTION_OUT,
            'source' => Transaction::SOURCE_DEBT_PAYMENT,
            'amount' => 400_000,
            'category_id' => null,
        ]);

        $this->assertSame(600_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_pembayaran_melebihi_sisa_ditolak_tanpa_menyisakan_data(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $debt = $this->debt($owner, 500_000);

        $this->actingAs($owner)->post(route('debts.payments.store', $debt), [
            'account_id' => $account->id,
            'amount' => 'Rp600.000',
            'date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('debt_payments', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(Debt::STATUS_UNPAID, $debt->refresh()->status);
        $this->assertSame(1_000_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_piutang_yang_dibayar_membuat_transaksi_pemasukan(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $debt = $this->debt($owner, 500_000, Debt::TYPE_RECEIVABLE);

        $this->actingAs($owner)->post(route('debts.payments.store', $debt), [
            'account_id' => $account->id,
            'amount' => 200_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $debt->refresh();

        $this->assertSame(Debt::STATUS_PARTIAL, $debt->status);
        $this->assertSame(300_000, $debt->remainingAmount());
        $this->assertDatabaseHas('transactions', [
            'account_id' => $account->id,
            'type' => Transaction::TYPE_INCOME,
            'direction' => Transaction::DIRECTION_IN,
            'source' => Transaction::SOURCE_DEBT_PAYMENT,
            'amount' => 200_000,
        ]);
        $this->assertSame(1_200_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_hapus_pembayaran_menghapus_transaksi_dan_menghitung_ulang_status(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $debt = $this->debt($owner, 1_000_000);

        $this->actingAs($owner)->post(route('debts.payments.store', $debt), [
            'account_id' => $account->id,
            'amount' => 400_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post(route('debts.payments.store', $debt), [
            'account_id' => $account->id,
            'amount' => 600_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(Debt::STATUS_PAID, $debt->refresh()->status);
        $this->assertSame(0, app(BalanceService::class)->balanceFor($account));

        $lastPayment = DebtPayment::query()->orderByDesc('id')->firstOrFail();
        $lastTransactionId = $lastPayment->transaction_id;

        $this->actingAs($owner)
            ->delete(route('debts.payments.destroy', [$debt, $lastPayment]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('debt_payments', ['id' => $lastPayment->id]);
        $this->assertSoftDeleted('transactions', ['id' => $lastTransactionId]);
        $this->assertSame(Debt::STATUS_PARTIAL, $debt->refresh()->status);
        $this->assertSame(600_000, $debt->remainingAmount());
        $this->assertSame(600_000, app(BalanceService::class)->balanceFor($account));

        $firstPayment = DebtPayment::query()->firstOrFail();

        $this->actingAs($owner)
            ->delete(route('debts.payments.destroy', [$debt, $firstPayment]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('debt_payments', 0);
        $this->assertSame(Debt::STATUS_UNPAID, $debt->refresh()->status);
        $this->assertSame(1_000_000, $debt->remainingAmount());
        $this->assertSame(1_000_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_halaman_detail_menampilkan_umur_sisa_dan_terlambat(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $debt = $this->debt($owner, 1_000_000, Debt::TYPE_RECEIVABLE, [
            'counterparty' => 'Budi',
            'start_date' => '2026-11-01',
            'due_date' => '2026-11-20',
        ]);

        app(DebtService::class)->recordPayment($owner, $debt, [
            'account_id' => $account->id,
            'amount' => 400_000,
            'date' => '2026-11-10',
        ]);

        $this->actingAs($owner)
            ->get(route('debts.show', $debt))
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Umur piutang')
            ->assertSee('28 hari')
            ->assertSee('Terlambat')
            ->assertSee('Sebagian')
            ->assertSee('Rp600.000');
    }

    public function test_daftar_piutang_diurutkan_dari_yang_paling_lama(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();

        Debt::factory()->receivable()->create([
            'user_id' => $owner->id,
            'counterparty' => 'Budi Lama',
            'start_date' => '2026-10-01',
            'due_date' => '2026-11-01',
        ]);

        Debt::factory()->receivable()->create([
            'user_id' => $owner->id,
            'counterparty' => 'Ani Baru',
            'start_date' => '2026-11-01',
            'due_date' => '2026-12-01',
        ]);

        $this->actingAs($owner)
            ->get(route('debts.index', ['type' => Debt::TYPE_RECEIVABLE]))
            ->assertOk()
            ->assertSeeInOrder(['Budi Lama', 'Ani Baru'])
            ->assertSee('Umur 28 hari')
            ->assertSee('Terlambat');
    }

    public function test_transaksi_pokok_dan_pembayaran_tidak_bisa_diedit_dari_modul_transaksi(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);

        $this->actingAs($owner)->post(route('debts.store'), [
            'type' => Debt::TYPE_DEBT,
            'counterparty' => 'Bank BCA',
            'principal' => 500_000,
            'account_id' => $account->id,
            'record_to_balance' => '1',
            'start_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $principal = Transaction::query()->firstOrFail();

        $this->actingAs($owner)
            ->get(route('transactions.edit', $principal))
            ->assertForbidden();

        $debt = Debt::query()->firstOrFail();

        $this->actingAs($owner)->post(route('debts.payments.store', $debt), [
            'account_id' => $account->id,
            'amount' => 200_000,
            'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $payment = Transaction::query()
            ->where('source', Transaction::SOURCE_DEBT_PAYMENT)
            ->firstOrFail();

        $this->actingAs($owner)
            ->get(route('transactions.edit', $payment))
            ->assertForbidden();
    }

    public function test_data_pengguna_lain_tidak_bisa_diakses(): void
    {
        $owner = $this->createOwner();
        $other = $this->createOwner();
        $otherAccount = $this->account($other, 1_000_000);
        $otherDebt = $this->debt($other, 500_000);

        $payment = app(DebtService::class)->recordPayment($other, $otherDebt, [
            'account_id' => $otherAccount->id,
            'amount' => 100_000,
            'date' => now()->toDateString(),
        ]);

        $this->actingAs($owner)->get(route('debts.show', $otherDebt))->assertNotFound();
        $this->actingAs($owner)->post(route('debts.payments.store', $otherDebt), [
            'account_id' => $otherAccount->id,
            'amount' => 100_000,
            'date' => now()->toDateString(),
        ])->assertNotFound();
        $this->actingAs($owner)
            ->delete(route('debts.payments.destroy', [$otherDebt, $payment]))
            ->assertNotFound();

        Debt::factory()->create([
            'user_id' => $owner->id,
            'counterparty' => 'Hutang Saya',
        ]);

        $this->actingAs($owner)
            ->get(route('debts.index'))
            ->assertOk()
            ->assertSee('Hutang Saya')
            ->assertDontSee($otherDebt->counterparty);
    }

    public function test_akun_pengguna_lain_ditolak_validasi(): void
    {
        $owner = $this->createOwner();
        $otherAccount = Account::factory()->create();

        $this->actingAs($owner)->post(route('debts.store'), [
            'type' => Debt::TYPE_DEBT,
            'counterparty' => 'Bank BCA',
            'principal' => 500_000,
            'account_id' => $otherAccount->id,
            'record_to_balance' => '1',
            'start_date' => now()->toDateString(),
        ])->assertSessionHasErrors('account_id');
    }

    public function test_pembayaran_atomik_saat_transaksi_gagal(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $debt = $this->debt($owner, 500_000);

        $this->withoutExceptionHandling();

        Event::listen('eloquent.created: '.DebtPayment::class, function (): void {
            throw new RuntimeException('Simulasi gagal setelah pembayaran disimpan.');
        });

        try {
            $this->actingAs($owner)->post(route('debts.payments.store', $debt), [
                'account_id' => $account->id,
                'amount' => 200_000,
                'date' => now()->toDateString(),
            ]);

            $this->fail('Pengecualian simulasi tidak dilempar.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulasi gagal setelah pembayaran disimpan.', $exception->getMessage());
        } finally {
            Event::forget('eloquent.created: '.DebtPayment::class);
        }

        $this->assertDatabaseCount('debt_payments', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(Debt::STATUS_UNPAID, $debt->refresh()->status);
        $this->assertSame(1_000_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_pencatatan_pokok_atomik_saat_transaksi_gagal(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);

        $this->withoutExceptionHandling();

        Event::listen('eloquent.created: '.Transaction::class, function (): void {
            throw new RuntimeException('Simulasi gagal membuat transaksi pokok.');
        });

        try {
            $this->actingAs($owner)->post(route('debts.store'), [
                'type' => Debt::TYPE_DEBT,
                'counterparty' => 'Bank BCA',
                'principal' => 500_000,
                'account_id' => $account->id,
                'record_to_balance' => '1',
                'start_date' => now()->toDateString(),
            ]);

            $this->fail('Pengecualian simulasi tidak dilempar.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulasi gagal membuat transaksi pokok.', $exception->getMessage());
        } finally {
            Event::forget('eloquent.created: '.Transaction::class);
        }

        $this->assertDatabaseCount('debts', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(1_000_000, app(BalanceService::class)->balanceFor($account));
    }

    private function account(User $owner, int $initialBalance): Account
    {
        return Account::factory()->create([
            'user_id' => $owner->id,
            'initial_balance' => $initialBalance,
        ]);
    }

    private function debt(User $owner, int $principal, string $type = Debt::TYPE_DEBT, array $attributes = []): Debt
    {
        return Debt::factory()->create(array_merge([
            'user_id' => $owner->id,
            'type' => $type,
            'principal' => $principal,
            'account_id' => null,
            'start_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
            'status' => Debt::STATUS_UNPAID,
        ], $attributes));
    }
}
