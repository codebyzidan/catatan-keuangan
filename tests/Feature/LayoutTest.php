<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_menampilkan_shell_aplikasi(): void
    {
        $owner = $this->createOwner();

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Lewati ke konten utama')
            ->assertSee('id="app-sidebar"', false)
            ->assertSee('Dashboard')
            ->assertSee('Pengaturan')
            ->assertSee('Keluar')
            ->assertSee('Ubah tema terang atau gelap');
    }

    public function test_halaman_login_memakai_layout_guest(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Saku')
            ->assertSee('Masuk');
    }

    public function test_flash_message_tampil_sebagai_toast(): void
    {
        $owner = $this->createOwner();

        $this->withSession(['success' => 'Transaksi disimpan'])
            ->actingAs($owner)
            ->get('/dashboard')
            ->assertSee('Transaksi disimpan');
    }

    public function test_sidebar_memiliki_kontrol_collapse_dan_tooltip(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertSee('x-data="layoutShell()"', false)
            ->assertSee('aria-controls="app-sidebar"', false)
            ->assertSee('role="tooltip"', false);
    }
}
