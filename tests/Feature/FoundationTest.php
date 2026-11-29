<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_zona_waktu_dan_locale_aplikasi(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', app()->getLocale());
        $this->assertSame('id', config('app.fallback_locale'));
    }

    public function test_test_memakai_sqlite_in_memory(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_helper_waktu_mengikuti_zona_asia_jakarta(): void
    {
        $this->freezeAt('2026-11-29 10:30:00');

        $this->assertSame('2026-11-29 10:30:00', now()->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Jakarta', now()->getTimezone()->getName());
    }

    public function test_factory_pemilik_dan_konfigurasi_bisnis_tersedia(): void
    {
        $owner = $this->createOwner(['name' => 'Pemilik']);

        $this->assertDatabaseHas('users', ['email' => $owner->email]);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertSame([80, 100], config('finance.budget.thresholds'));
        $this->assertSame([3, 1, 0], config('finance.reminders.days'));
        $this->assertSame('IDR', config('finance.currency.code'));
    }
}
