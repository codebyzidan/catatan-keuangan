<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_membuat_pemilik_dan_data_bawaan(): void
    {
        $this->artisan('app:create-owner', [
            '--name' => 'Pemilik Saku',
            '--email' => 'owner@example.test',
            '--password' => 'password123',
        ])->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('accounts', ['user_id' => $user->id, 'name' => 'Tunai']);
        $this->assertTrue(Category::query()->where('user_id', $user->id)->exists());
        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Makan & Minum',
            'type' => 'expense',
        ]);
    }

    public function test_email_yang_sudah_terdaftar_ditolak(): void
    {
        $this->artisan('app:create-owner', [
            '--name' => 'Pemilik Pertama',
            '--email' => 'owner@example.test',
            '--password' => 'password123',
        ])->assertSuccessful();

        $this->artisan('app:create-owner', [
            '--name' => 'Pemilik Kedua',
            '--email' => 'owner@example.test',
            '--password' => 'password123',
        ])->assertExitCode(1);

        $this->assertSame(1, User::query()->where('email', 'owner@example.test')->count());
    }
}
