<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_komposisi_kategori_maksimal_enam_plus_lainnya(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner);

        for ($index = 1; $index <= 7; $index++) {
            $category = Category::factory()->create([
                'user_id' => $owner->id,
                'name' => 'Kategori '.$index,
                'type' => Category::TYPE_EXPENSE,
            ]);

            $this->transaction($owner, $account, $category, $index * 10_000);
        }

        $rows = app(ReportService::class)->byCategory($owner, Period::current());

        $this->assertCount(7, $rows);
        $this->assertSame('Lainnya', $rows->last()->name);
        $this->assertSame(280_000, $rows->sum('amount'));
    }

    public function test_transfer_dan_penyesuaian_tidak_masuk_arus_kas_dan_kategori(): void
    {
        $owner = $this->createOwner();
        $from = $this->account($owner);
        $to = $this->account($owner, 'BCA');
        $expenseCategory = Category::factory()->create([
            'user_id' => $owner->id,
            'type' => Category::TYPE_EXPENSE,
        ]);

        $this->transaction($owner, $from, $expenseCategory, 50_000);

        Transaction::factory()->transferOut((string) Str::uuid())->create([
            'user_id' => $owner->id,
            'account_id' => $from->id,
            'category_id' => null,
            'amount' => 100_000,
            'date' => now()->toDateString(),
        ]);

        Transaction::factory()->adjustment()->income()->create([
            'user_id' => $owner->id,
            'account_id' => $from->id,
            'category_id' => null,
            'amount' => 25_000,
            'date' => now()->toDateString(),
        ]);

        $service = app(ReportService::class);
        $flow = $service->cashFlow($owner, Period::current());
        $categories = $service->byCategory($owner, Period::current());

        $this->assertSame(0, $flow['income']);
        $this->assertSame(50_000, $flow['expense']);
        $this->assertSame(-50_000, $flow['net']);
        $this->assertCount(1, $categories);
        $this->assertSame(50_000, $categories->first()->amount);
    }

    public function test_tren_selalu_enam_periode(): void
    {
        $owner = $this->createOwner();

        $trend = app(ReportService::class)->trend($owner, Period::current());

        $this->assertCount(6, $trend['labels']);
        $this->assertCount(6, $trend['income']);
        $this->assertCount(6, $trend['expense']);
    }

    public function test_halaman_laporan_menampilkan_grafik_dan_tabel(): void
    {
        $owner = $this->createOwner();
        $account = $this->account($owner);
        $category = Category::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Makan',
            'type' => Category::TYPE_EXPENSE,
        ]);

        $this->transaction($owner, $account, $category, 75_000);

        $this->actingAs($owner)
            ->get(route('reports.index', ['tab' => 'category']))
            ->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Per kategori')
            ->assertSee('Makan')
            ->assertSee('Lihat tabel')
            ->assertSee('data-chart', false);
    }

    private function account(User $owner, string $name = 'Tunai'): Account
    {
        return Account::factory()->create([
            'user_id' => $owner->id,
            'name' => $name,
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
}
