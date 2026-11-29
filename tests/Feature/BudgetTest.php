<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_realisasi_termasuk_subkategori(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner);
        $root = $this->category($owner, 'Makan');
        $child = $this->category($owner, 'Makan di luar', $root);
        $period = Period::current();

        Budget::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $root->id,
            'period' => $period->key(),
            'amount' => 1_000_000,
        ]);

        $this->transaction($owner, $account, $root, 200_000);
        $this->transaction($owner, $account, $child, 300_000);

        $summary = app(BudgetService::class)->summariesFor($owner, $period)->first();

        $this->assertSame(500_000, $summary->used);
        $this->assertSame(500_000, $summary->remaining);
        $this->assertSame(50.0, $summary->percentage);
    }

    public function test_notifikasi_80_dan_100_hanya_sekali_per_ambang(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner);
        $root = $this->category($owner, 'Makan');
        $child = $this->category($owner, 'Makan di luar', $root);
        $period = Period::current();

        $budget = Budget::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $root->id,
            'period' => $period->key(),
            'amount' => 100_000,
        ]);

        $this->postExpense($owner, $account, $child, 80_000);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'dedupe_key' => "budget:80:{$budget->id}:{$period->key()}",
        ]);

        $this->postExpense($owner, $account, $child, 20_000);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'dedupe_key' => "budget:100:{$budget->id}:{$period->key()}",
        ]);

        $this->postExpense($owner, $account, $child, 10_000);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_salin_anggaran_bulan_lalu_melewati_yang_sudah_ada(): void
    {
        $owner = $this->createOwner();
        $category = $this->category($owner, 'Transportasi');
        $current = Period::current();
        $previous = $current->previous();

        Budget::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'period' => $previous->key(),
            'amount' => 500_000,
        ]);

        $service = app(BudgetService::class);

        $this->assertSame(['copied' => 1, 'skipped' => 0], $service->copyFromPrevious($owner, $current));
        $this->assertSame(['copied' => 0, 'skipped' => 1], $service->copyFromPrevious($owner, $current));
        $this->assertDatabaseHas('budgets', [
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'period' => $current->key(),
            'amount' => 500_000,
        ]);
    }

    public function test_halaman_anggaran_menampilkan_progres(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = $this->category($owner, 'Makan');
        $period = Period::current();

        Budget::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'period' => $period->key(),
            'amount' => 1_000_000,
        ]);

        $this->transaction($owner, $account, $category, 850_000);

        $this->actingAs($owner)
            ->get(route('budgets.index', ['period' => $period->key()]))
            ->assertOk()
            ->assertSee('Makan')
            ->assertSee('Hampir habis')
            ->assertSee('85% terpakai');
    }

    public function test_anggaran_tidak_boleh_ganda_pada_periode_sama(): void
    {
        $owner = $this->createOwner();
        $category = $this->category($owner, 'Makan');

        $this->actingAs($owner)->post(route('budgets.store'), [
            'category_id' => $category->id,
            'period' => Period::current()->key(),
            'amount' => 500_000,
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post(route('budgets.store'), [
            'category_id' => $category->id,
            'period' => Period::current()->key(),
            'amount' => 600_000,
        ])->assertSessionHasErrors('category_id');
    }

    private function account(User $owner): Account
    {
        return Account::factory()->create(['user_id' => $owner->id]);
    }

    private function category(User $owner, string $name, ?Category $parent = null): Category
    {
        return Category::factory()->create([
            'user_id' => $owner->id,
            'name' => $name,
            'type' => Category::TYPE_EXPENSE,
            'parent_id' => $parent?->id,
        ]);
    }

    private function transaction(User $owner, Account $account, Category $category, int $amount): Transaction
    {
        return Transaction::factory()->expense()->create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => $amount,
            'date' => now()->toDateString(),
        ]);
    }

    private function postExpense(User $owner, Account $account, Category $category, int $amount): void
    {
        $this->actingAs($owner)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_EXPENSE,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => $amount,
            'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
    }
}
