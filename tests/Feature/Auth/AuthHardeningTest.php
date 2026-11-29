<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesan_login_gagal_dalam_bahasa_indonesia(): void
    {
        $owner = $this->createOwner();

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password-salah',
        ])->assertSessionHasErrors([
            'email' => 'Email atau kata sandi salah.',
        ]);
    }

    public function test_login_dibatasi_setelah_lima_percobaan(): void
    {
        $owner = $this->createOwner();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $owner->email,
                'password' => 'password-salah',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password-salah',
        ])->assertStatus(429);
    }

    public function test_last_login_at_dicatat_saat_login(): void
    {
        $owner = $this->createOwner();

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertNotNull($owner->refresh()->last_login_at);
    }
}
