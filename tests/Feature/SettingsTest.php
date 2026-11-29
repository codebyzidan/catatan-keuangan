<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get(route('settings.show'))->assertRedirect(route('login'));
    }

    public function test_halaman_pengaturan_tampil(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->get(route('settings.show'))
            ->assertOk()
            ->assertSee('Keamanan')
            ->assertSee('Sesi aktif')
            ->assertSee($owner->email);
    }

    public function test_password_diperbarui_dan_sesi_lain_diakhiri(): void
    {
        $owner = $this->createOwner();
        $owner->forceFill(['must_change_password' => true])->save();

        DB::table('sessions')->insert([
            'id' => 'sesi-lain',
            'user_id' => $owner->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Chrome/120 Linux',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $response = $this->actingAs($owner)->put(route('settings.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('settings.show'));

        $owner->refresh();

        $this->assertTrue(Hash::check('new-password', $owner->password));
        $this->assertFalse($owner->must_change_password);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lain']);
    }

    public function test_password_lama_harus_benar(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->put(route('settings.password.update'), [
                'current_password' => 'salah',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_banner_password_awal_muncul_dan_hilang_setelah_diganti(): void
    {
        $owner = $this->createOwner();
        $owner->forceFill(['must_change_password' => true])->save();

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertSee('Anda masih menggunakan password awal.');

        $owner->forceFill(['must_change_password' => false])->save();

        $this->actingAs($owner->refresh())
            ->get(route('dashboard'))
            ->assertDontSee('Anda masih menggunakan password awal.');
    }
}
