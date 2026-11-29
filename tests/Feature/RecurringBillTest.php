<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Notification;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\RecurringBillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class RecurringBillTest extends TestCase
{
    use RefreshDatabase;

    public function test_tagihan_bulanan_memakai_hari_terakhir_bulan_pendek(): void
    {
        $this->freezeAt('2026-02-15');

        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $category = $this->category($owner);

        $this->actingAs($owner)->post(route('bills.store'), [
            'name' => 'Internet IndiHome',
            'amount' => 'Rp250.000',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'frequency' => 'monthly',
            'start_date' => '2026-02-01',
            'due_day' => 31,
            'auto_create' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('bills.index'));

        $bill = RecurringBill::query()->firstOrFail();

        $this->assertSame(RecurringBill::STATUS_ACTIVE, $bill->status);
        $this->assertSame(250_000, $bill->amount);
        $this->assertSame('2026-02-28', $bill->next_run_date->toDateString());

        $this->freezeAt('2026-02-28');

        $this->artisan('bills:generate')->assertSuccessful();

        $this->assertDatabaseHas('transactions', [
            'recurring_bill_id' => $bill->id,
            'date' => '2026-02-28',
            'amount' => 250_000,
            'source' => Transaction::SOURCE_RECURRING_BILL,
        ]);
        $this->assertSame('2026-03-31', $bill->refresh()->next_run_date->toDateString());
        $this->assertSame(750_000, app(BalanceService::class)->balanceFor($account));
    }

    public function test_generate_idempoten_dan_memperbarui_jadwal(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'next_run_date' => '2026-11-29',
            'amount' => 100_000,
        ]);

        $service = app(RecurringBillService::class);

        $this->assertSame(1, $service->generateDue());
        $this->assertSame(1, Transaction::query()->count());

        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame($owner->id, $transaction->user_id);
        $this->assertSame($account->id, $transaction->account_id);
        $this->assertSame($category->id, $transaction->category_id);
        $this->assertSame(Transaction::TYPE_EXPENSE, $transaction->type);
        $this->assertSame(Transaction::DIRECTION_OUT, $transaction->direction);
        $this->assertSame(Transaction::SOURCE_RECURRING_BILL, $transaction->source);
        $this->assertSame($bill->id, $transaction->recurring_bill_id);
        $this->assertSame('2026-11-29', $transaction->date->toDateString());

        $bill->refresh();
        $this->assertSame('2026-12-29', $bill->next_run_date->toDateString());
        $this->assertNotNull($bill->last_generated_at);
        $this->assertSame(900_000, app(BalanceService::class)->balanceFor($account));

        $this->assertSame(0, $service->generateDue());
        $this->assertSame(1, Transaction::query()->count());
    }

    public function test_catch_up_membuat_semua_periode_yang_terlewat(): void
    {
        $this->freezeAt('2026-04-15');

        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'frequency' => 'monthly',
            'start_date' => '2026-01-15',
            'due_day' => 15,
            'next_run_date' => '2026-01-15',
            'amount' => 100_000,
        ]);

        $service = app(RecurringBillService::class);

        $this->assertSame(4, $service->generateDue());

        $dates = Transaction::query()
            ->where('recurring_bill_id', $bill->id)
            ->orderBy('date')
            ->get()
            ->map(fn (Transaction $transaction) => $transaction->date->toDateString())
            ->all();

        $this->assertSame([
            '2026-01-15',
            '2026-02-15',
            '2026-03-15',
            '2026-04-15',
        ], $dates);

        $this->assertSame('2026-05-15', $bill->refresh()->next_run_date->toDateString());
        $this->assertSame(600_000, app(BalanceService::class)->balanceFor($account));

        $this->assertSame(0, $service->generateDue());
        $this->assertSame(4, Transaction::query()->count());
    }

    public function test_tagihan_mode_pengingat_membuat_notifikasi_tanpa_transaksi(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'amount' => 0,
            'auto_create' => false,
            'next_run_date' => '2026-11-29',
        ]);

        $service = app(RecurringBillService::class);

        $this->assertSame(0, $service->generateDue());
        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame(1, Notification::query()->count());

        $notification = Notification::query()->firstOrFail();

        $this->assertSame('Tagihan perlu dicatat', $notification->title);
        $this->assertSame('recurring_bill', $notification->type);
        $this->assertSame('recurring_bill', $notification->related_type);
        $this->assertSame($bill->id, $notification->related_id);
        $this->assertSame("bill:{$bill->id}:2026-11-29", $notification->dedupe_key);

        $this->assertSame('2026-12-29', $bill->refresh()->next_run_date->toDateString());

        $this->assertSame(0, $service->generateDue());
        $this->assertSame(1, Notification::query()->count());
    }

    public function test_catch_up_mode_pengingat_tidak_menduplikasi_notifikasi(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'amount' => 0,
            'auto_create' => false,
            'start_date' => '2026-09-29',
            'due_day' => 29,
            'next_run_date' => '2026-09-29',
        ]);

        app(RecurringBillService::class)->generateDue();

        $this->assertSame(3, Notification::query()->count());
        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame('2026-12-29', $bill->refresh()->next_run_date->toDateString());

        $keys = Notification::query()->orderBy('dedupe_key')->pluck('dedupe_key')->all();
        $this->assertSame([
            "bill:{$bill->id}:2026-09-29",
            "bill:{$bill->id}:2026-10-29",
            "bill:{$bill->id}:2026-11-29",
        ], $keys);
    }

    public function test_jeda_membekukan_jadwal_dan_lanjut_tanpa_backfill(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'start_date' => '2026-10-10',
            'due_day' => 10,
            'next_run_date' => '2026-11-10',
        ]);

        $this->actingAs($owner)
            ->patch(route('bills.status', $bill), ['status' => RecurringBill::STATUS_PAUSED])
            ->assertSessionHasNoErrors();

        $bill->refresh();
        $this->assertSame(RecurringBill::STATUS_PAUSED, $bill->status);
        $this->assertSame('2026-11-10', $bill->next_run_date->toDateString());

        $service = app(RecurringBillService::class);
        $this->assertSame(0, $service->generateDue());
        $this->assertSame(0, Transaction::query()->count());

        $this->freezeAt('2026-12-15');

        $this->actingAs($owner)
            ->patch(route('bills.status', $bill), ['status' => RecurringBill::STATUS_ACTIVE])
            ->assertSessionHasNoErrors();

        $bill->refresh();
        $this->assertSame(RecurringBill::STATUS_ACTIVE, $bill->status);
        $this->assertSame('2027-01-10', $bill->next_run_date->toDateString());
        $this->assertSame(0, $service->generateDue());
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_tagihan_dihentikan_tidak_bisa_diaktifkan_lagi(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'next_run_date' => '2026-11-29',
        ]);

        $this->actingAs($owner)
            ->patch(route('bills.status', $bill), ['status' => RecurringBill::STATUS_STOPPED])
            ->assertSessionHasNoErrors();

        $this->assertSame(RecurringBill::STATUS_STOPPED, $bill->refresh()->status);

        $this->actingAs($owner)
            ->patch(route('bills.status', $bill), ['status' => RecurringBill::STATUS_ACTIVE])
            ->assertSessionHas('error');

        $this->assertSame(RecurringBill::STATUS_STOPPED, $bill->refresh()->status);
        $this->assertSame(0, app(RecurringBillService::class)->generateDue());
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_catat_manual_dari_template_membuat_transaksi_tertaut(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner, 500_000);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'amount' => 0,
            'auto_create' => false,
            'next_run_date' => '2026-11-29',
        ]);

        $this->actingAs($owner)->post(route('bills.record', $bill), [
            'amount' => 'Rp125.000',
            'date' => '2026-11-29',
            'note' => 'Bayar listrik',
        ])->assertSessionHasNoErrors()->assertRedirect(route('bills.index'));

        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame($bill->id, $transaction->recurring_bill_id);
        $this->assertSame(Transaction::SOURCE_RECURRING_BILL, $transaction->source);
        $this->assertSame(Transaction::TYPE_EXPENSE, $transaction->type);
        $this->assertSame(Transaction::DIRECTION_OUT, $transaction->direction);
        $this->assertSame(125_000, $transaction->amount);
        $this->assertSame('Bayar listrik', $transaction->note);
        $this->assertSame('2026-12-29', $bill->refresh()->next_run_date->toDateString());
        $this->assertSame(375_000, app(BalanceService::class)->balanceFor($account));

        $this->actingAs($owner)->post(route('bills.record', $bill), [
            'amount' => 125_000,
            'date' => '2026-11-29',
        ])->assertSessionHasErrors('date');

        $this->assertSame(1, Transaction::query()->count());

        $this->actingAs($owner)
            ->get(route('transactions.edit', $transaction))
            ->assertForbidden();
    }

    public function test_ubah_nominal_hanya_berlaku_untuk_generate_berikutnya(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner, 1_000_000);
        $category = $this->category($owner);
        $bill = $this->bill($owner, $account, $category, [
            'next_run_date' => '2026-11-29',
            'amount' => 100_000,
        ]);

        $service = app(RecurringBillService::class);
        $service->generateDue();

        $oldTransaction = Transaction::query()->firstOrFail();
        $this->assertSame(100_000, $oldTransaction->amount);

        $this->actingAs($owner)->put(route('bills.update', $bill), [
            'name' => $bill->name,
            'amount' => 'Rp150.000',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'frequency' => 'monthly',
            'start_date' => $bill->start_date->toDateString(),
            'due_day' => $bill->due_day,
            'auto_create' => '1',
        ])->assertSessionHasNoErrors();

        $this->freezeAt('2026-12-29');

        $this->assertSame(1, $service->generateDue());
        $this->assertSame(100_000, $oldTransaction->refresh()->amount);
        $this->assertSame(150_000, Transaction::query()->orderByDesc('id')->firstOrFail()->amount);
    }

    public function test_command_menulis_heartbeat_scheduler(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner);
        $this->bill($owner, $account, $category, [
            'next_run_date' => '2026-11-29',
        ]);

        $this->artisan('bills:generate')
            ->expectsOutput('Selesai. 1 transaksi tagihan dibuat.')
            ->assertSuccessful();

        $this->assertSame(1, Transaction::query()->count());
        $this->assertTrue(Cache::has('scheduler:last_run'));
    }

    public function test_validasi_tagihan_berulang(): void
    {
        $owner = $this->createOwner();
        $otherAccount = Account::factory()->create();
        $incomeCategory = Category::factory()->income()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->post(route('bills.store'), [
            'name' => '',
            'amount' => -1,
            'account_id' => $otherAccount->id,
            'category_id' => $incomeCategory->id,
            'frequency' => 'hourly',
            'start_date' => '',
            'due_day' => 32,
            'auto_create' => '1',
        ])->assertSessionHasErrors([
            'name',
            'amount',
            'account_id',
            'category_id',
            'frequency',
            'start_date',
            'due_day',
        ]);

        $this->assertDatabaseCount('recurring_bills', 0);
    }

    public function test_due_day_wajib_untuk_frekuensi_bulanan(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner);

        $this->actingAs($owner)->post(route('bills.store'), [
            'name' => 'Listrik',
            'amount' => 100_000,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'frequency' => 'monthly',
            'start_date' => now()->toDateString(),
            'auto_create' => '1',
        ])->assertSessionHasErrors('due_day');
    }

    public function test_data_pengguna_lain_tidak_bisa_diakses(): void
    {
        $owner = $this->createOwner();
        $other = $this->createOwner();
        $otherAccount = $this->account($other);
        $otherCategory = $this->category($other);
        $otherBill = $this->bill($other, $otherAccount, $otherCategory, [
            'name' => 'Tagihan Orang Lain',
        ]);

        $this->actingAs($owner)->get(route('bills.edit', $otherBill))->assertNotFound();
        $this->actingAs($owner)->put(route('bills.update', $otherBill), [
            'name' => 'Diubah',
            'amount' => 100_000,
            'account_id' => $otherAccount->id,
            'category_id' => $otherCategory->id,
            'frequency' => 'monthly',
            'start_date' => now()->toDateString(),
            'due_day' => now()->day,
        ])->assertNotFound();
        $this->actingAs($owner)
            ->patch(route('bills.status', $otherBill), ['status' => RecurringBill::STATUS_PAUSED])
            ->assertNotFound();
        $this->actingAs($owner)->post(route('bills.record', $otherBill), [
            'amount' => 100_000,
            'date' => now()->toDateString(),
        ])->assertNotFound();

        $this->bill($owner, $this->account($owner), $this->category($owner), [
            'name' => 'Tagihan Saya',
        ]);

        $this->actingAs($owner)
            ->get(route('bills.index'))
            ->assertOk()
            ->assertSee('Tagihan Saya')
            ->assertDontSee('Tagihan Orang Lain');
    }

    public function test_daftar_menampilkan_status_jadwal_dan_mode_pengingat(): void
    {
        $this->freezeAt('2026-11-29');

        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner);

        $this->bill($owner, $account, $category, [
            'name' => 'Tagihan Terlewat',
            'next_run_date' => '2026-11-25',
        ]);
        $this->bill($owner, $account, $category, [
            'name' => 'Tagihan Hari Ini',
            'next_run_date' => '2026-11-29',
        ]);
        $this->bill($owner, $account, $category, [
            'name' => 'Tagihan Berikutnya',
            'next_run_date' => '2026-12-05',
        ]);
        $this->bill($owner, $account, $category, [
            'name' => 'Tagihan Pengingat',
            'amount' => 0,
            'auto_create' => false,
            'next_run_date' => '2026-12-10',
        ]);

        $this->actingAs($owner)
            ->get(route('bills.index'))
            ->assertOk()
            ->assertSee('Tagihan Terlewat')
            ->assertSee('Terlewat')
            ->assertSee('Jatuh tempo hari ini')
            ->assertSee('Berikutnya 05 Des 2026')
            ->assertSee('Hanya pengingat');
    }

    private function account(User $owner, int $initialBalance = 0): Account
    {
        return Account::factory()->create([
            'user_id' => $owner->id,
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

    private function bill(User $owner, Account $account, Category $category, array $attributes = []): RecurringBill
    {
        return RecurringBill::factory()->create(array_merge([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'name' => 'Internet IndiHome',
            'amount' => 100_000,
            'frequency' => 'monthly',
            'start_date' => now()->toDateString(),
            'due_day' => now()->day,
            'auto_create' => true,
            'status' => RecurringBill::STATUS_ACTIVE,
            'next_run_date' => now()->toDateString(),
            'last_generated_at' => null,
        ], $attributes));
    }
}
