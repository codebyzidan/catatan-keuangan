<?php

namespace Tests\Feature;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_bisa_menambah_akun_dengan_input_rupiah(): void
    {
        $owner = $this->createOwner();

        $response = $this->actingAs($owner)->post(route('accounts.store'), [
            'name' => 'BCA',
            'type' => 'bank',
            'initial_balance' => 'Rp1.234.000',
            'color' => '#24406B',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('accounts.index'));

        $this->assertDatabaseHas('accounts', [
            'user_id' => $owner->id,
            'name' => 'BCA',
            'type' => 'bank',
            'initial_balance' => 1_234_000,
        ]);
    }

    public function test_saldo_awal_boleh_negatif_untuk_kartu_kredit(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)->post(route('accounts.store'), [
            'name' => 'Kartu Kredit',
            'type' => 'credit_card',
            'initial_balance' => '-Rp500.000',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accounts', [
            'user_id' => $owner->id,
            'name' => 'Kartu Kredit',
            'initial_balance' => -500_000,
        ]);
    }

    public function test_nama_akun_unik_tanpa_membedakan_huruf_besar_kecil(): void
    {
        $owner = $this->createOwner();

        Account::factory()->create([
            'user_id' => $owner->id,
            'name' => 'BCA',
        ]);

        $this->actingAs($owner)->post(route('accounts.store'), [
            'name' => 'bca',
            'type' => 'bank',
            'initial_balance' => 0,
        ])->assertSessionHasErrors('name');
    }

    public function test_tipe_akun_harus_valid(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)->post(route('accounts.store'), [
            'name' => 'Akun Aneh',
            'type' => 'crypto',
            'initial_balance' => 0,
        ])->assertSessionHasErrors('type');
    }

    public function test_akun_bisa_diarsipkan_dan_diaktifkan_lagi(): void
    {
        $owner = $this->createOwner();
        $account = Account::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->patch(route('accounts.status', $account))
            ->assertSessionHasNoErrors();

        $this->assertFalse($account->refresh()->is_active);

        $this->actingAs($owner)
            ->patch(route('accounts.status', $account))
            ->assertSessionHasNoErrors();

        $this->assertTrue($account->refresh()->is_active);
    }

    public function test_halaman_akun_menampilkan_daftar(): void
    {
        $owner = $this->createOwner();

        Account::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Dompet Tunai',
        ]);

        $this->actingAs($owner)
            ->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Dompet Tunai')
            ->assertSee('Tambah akun');
    }

    public function test_akun_bisa_diperbarui(): void
    {
        $owner = $this->createOwner();
        $account = Account::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->put(route('accounts.update', $account), [
                'name' => 'Dompet Utama',
                'type' => 'ewallet',
                'initial_balance' => 'Rp250.000',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'name' => 'Dompet Utama',
            'type' => 'ewallet',
            'initial_balance' => 0,
        ]);
    }

    public function test_saldo_awal_tidak_berubah_lewat_edit_akun(): void
    {
        $owner = $this->createOwner();
        $account = Account::factory()->create([
            'user_id' => $owner->id,
            'initial_balance' => 100_000,
        ]);

        $this->actingAs($owner)
            ->put(route('accounts.update', $account), [
                'name' => 'Dompet Utama',
                'type' => 'cash',
                'initial_balance' => 'Rp999.999',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(100_000, $account->refresh()->initial_balance);
    }

    public function test_akun_milik_pengguna_lain_tidak_bisa_diubah(): void
    {
        $owner = $this->createOwner();
        $otherAccount = Account::factory()->create();

        $this->actingAs($owner)
            ->put(route('accounts.update', $otherAccount), [
                'name' => 'Diambil alih',
                'type' => 'cash',
                'initial_balance' => 0,
            ])
            ->assertNotFound();
    }
}
