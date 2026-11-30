<?php

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Nasabah;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // … existing admin & petugas seeding …

        // Nasabah seed
        $nasabahNis = '1021001'; // sesuaikan dengan NIS yang ada di tabel nasabah

        User::firstOrCreate(
            ['username' => 'nasabah1'],
            [
                'name'     => 'Nasabah Contoh',
                'email'    => 'nasabah1@example.test',
                'nis'      => $nasabahNis,
                'password' => Hash::make('password'),
                'role'     => 'nasabah',
            ]
        );

        Nasabah::firstOrCreate(
            ['nis' => $nasabahNis],
            [
                'nama'          => 'Nasabah Contoh',
                'alamat'        => 'Jl. Contoh No.1',
                'tanggal_lahir' => '2000-01-01',
                // … field lain sesuai skema …
            ]
        );
    }
}