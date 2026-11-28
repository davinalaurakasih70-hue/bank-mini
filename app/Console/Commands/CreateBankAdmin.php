<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateBankAdmin extends Command
{
    protected $signature = 'bankmini:buat-admin';

    protected $description = 'Membuat akun Admin Bank Mini tanpa akun bawaan atau password default.';

    public function handle(): int
    {
        $name = $this->ask('Nama Admin');
        $email = $this->ask('Email Admin');
        $password = $this->secret('Kata sandi (minimal 8 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi');

        if (! is_string($name) || trim($name) === ''
            || ! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($password) || strlen($password) < 8
            || $password !== $confirmation) {
            $this->error('Data tidak valid. Admin tidak dibuat; periksa nama, email, dan kata sandi.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('Email tersebut sudah digunakan.');

            return self::FAILURE;
        }

        User::create([
            'name' => trim($name),
            'email' => Str::lower(trim($email)),
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
            'password' => Hash::make($password),
        ]);

        $this->info('Akun Admin berhasil dibuat.');

        return self::SUCCESS;
    }
}
