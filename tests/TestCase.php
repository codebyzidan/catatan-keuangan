<?php

namespace Tests;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Buat pemilik terverifikasi untuk kebutuhan feature test.
     */
    protected function createOwner(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attributes));
    }

    /**
     * Bekukan waktu pada zona Asia/Jakarta agar test tidak bergantung waktu nyata.
     */
    protected function freezeAt(string $date): void
    {
        $this->travelTo(CarbonImmutable::parse($date, config('app.timezone')));
    }
}
