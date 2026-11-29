<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_menampilkan_tren_anggaran_dan_notifikasi(): void
    {
        $owner = $this->createOwner();
        $account = Account::factory()->create(['user_id' => $owner->id]);
        $category = Category::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Makan',
            'type' => Category::TYPE_EXPENSE,
        ]);

        Budget::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'period' => Period::current()->key(),
            'amount' => 100_000,
        ]);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'type' => 'expense',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 80_000,
            'date' => now()->toDateString(),
            'note' => 'Makan siang',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tren 6 bulan')
            ->assertSee('Top kategori')
            ->assertSee('Makan')
            ->assertSee('Anggaran bulan ini')
            ->assertSee('Perlu perhatian')
            ->assertSee('Anggaran hampir habis')
            ->assertSee('data-chart', false);
    }
}
