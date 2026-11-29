<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal untuk pengguna pertama yang sudah ada.
     */
    public function run(): void
    {
        $this->call(FinanceDefaultsSeeder::class);
    }
}
