<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_bisa_menambah_kategori_utama_dan_subkategori(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)->post(route('categories.store'), [
            'name' => 'Makan & Minum',
            'type' => 'expense',
            'icon' => 'banknotes',
            'color' => '#B45309',
        ])->assertSessionHasNoErrors();

        $parent = Category::query()->where('name', 'Makan & Minum')->firstOrFail();

        $this->actingAs($owner)->post(route('categories.store'), [
            'name' => 'Makan di luar',
            'type' => 'expense',
            'parent_id' => $parent->id,
            'icon' => 'banknotes',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'user_id' => $owner->id,
            'parent_id' => $parent->id,
            'name' => 'Makan di luar',
        ]);
    }

    public function test_subkategori_tidak_boleh_memiliki_subkategori_lagi(): void
    {
        $owner = $this->createOwner();
        $root = Category::factory()->create(['user_id' => $owner->id]);
        $child = Category::factory()->childOf($root)->create();

        $this->actingAs($owner)->post(route('categories.store'), [
            'name' => 'Terlalu dalam',
            'type' => $root->type,
            'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_tipe_kategori_induk_harus_sama(): void
    {
        $owner = $this->createOwner();
        $incomeRoot = Category::factory()->income()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->post(route('categories.store'), [
            'name' => 'Sub pengeluaran',
            'type' => 'expense',
            'parent_id' => $incomeRoot->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_nama_kategori_unik_pada_tingkat_yang_sama(): void
    {
        $owner = $this->createOwner();
        Category::factory()->create(['user_id' => $owner->id, 'name' => 'Transportasi']);

        $this->actingAs($owner)->post(route('categories.store'), [
            'name' => 'transportasi',
            'type' => 'expense',
        ])->assertSessionHasErrors('name');
    }

    public function test_tipe_kategori_beranak_tidak_bisa_diubah(): void
    {
        $owner = $this->createOwner();
        $root = Category::factory()->create(['user_id' => $owner->id, 'type' => 'expense']);
        Category::factory()->childOf($root)->create();

        $this->actingAs($owner)->put(route('categories.update', $root), [
            'name' => $root->name,
            'type' => 'income',
            'parent_id' => null,
        ])->assertSessionHasErrors('type');
    }

    public function test_kategori_bisa_dinonaktifkan(): void
    {
        $owner = $this->createOwner();
        $category = Category::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->patch(route('categories.status', $category))
            ->assertSessionHasNoErrors();

        $this->assertFalse($category->refresh()->is_active);
    }

    public function test_kategori_milik_pengguna_lain_tidak_bisa_diubah(): void
    {
        $owner = $this->createOwner();
        $otherCategory = Category::factory()->create();

        $this->actingAs($owner)
            ->put(route('categories.update', $otherCategory), [
                'name' => 'Diambil alih',
                'type' => $otherCategory->type,
            ])
            ->assertNotFound();
    }

    public function test_halaman_kategori_menampilkan_induk_dan_subkategori(): void
    {
        $owner = $this->createOwner();
        $root = Category::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Makan & Minum',
            'type' => 'expense',
        ]);
        Category::factory()->childOf($root)->create(['name' => 'Makan di luar']);

        $this->actingAs($owner)
            ->get(route('categories.index', ['type' => 'expense']))
            ->assertOk()
            ->assertSee('Makan & Minum')
            ->assertSee('Makan di luar')
            ->assertSee('Subkategori');
    }

    public function test_kategori_bisa_diperbarui(): void
    {
        $owner = $this->createOwner();
        $category = Category::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Transport',
            'type' => 'expense',
        ]);

        $this->actingAs($owner)
            ->put(route('categories.update', $category), [
                'name' => 'Transportasi',
                'type' => 'expense',
                'parent_id' => null,
                'icon' => 'arrow-right',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Transportasi',
        ]);
    }
}
