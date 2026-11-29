<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\FinanceDefaultsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateOwner extends Command
{
    protected $signature = 'app:create-owner
                            {--name= : Nama pemilik}
                            {--email= : Email login}
                            {--password= : Password awal (minimal 8 karakter)}';

    protected $description = 'Buat akun pemilik tunggal beserta akun dan kategori bawaan';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama pemilik');
        $email = $this->option('email') ?: $this->ask('Email login');

        $password = $this->option('password');

        if (! $password) {
            $password = $this->secret('Password awal (minimal 8 karakter)');
            $confirmation = $this->secret('Ulangi password awal');

            if ($password !== $confirmation) {
                $this->error('Konfirmasi password tidak sama.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
            [
                'name.required' => 'Nama pemilik wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email sudah terdaftar.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'email_verified_at' => now(),
            'must_change_password' => true,
        ]);

        (new FinanceDefaultsSeeder)->seedFor($user);

        $this->info("Pemilik {$user->email} berhasil dibuat.");
        $this->line('Akun "Tunai" dan kategori bawaan sudah disiapkan.');
        $this->line('Pengguna wajib mengganti password awal setelah login.');

        return self::SUCCESS;
    }
}
