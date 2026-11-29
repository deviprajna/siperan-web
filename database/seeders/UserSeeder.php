<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        User::insert([
            [
                'name' => 'Admin Sarpras',
                'identity_number' => null,
                'email' => 'admin@smknm.sch.id',
                'email_verified_at' => now(),
                'password' => $password,
                'phone' => '081200000001',
                'role' => UserRole::Admin->value,
                'is_active' => true,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Drs. Haryanto, M.Pd.',
                'identity_number' => '196805151990031002',
                'email' => 'kepsek@smknm.sch.id',
                'email_verified_at' => now(),
                'password' => $password,
                'phone' => '081200000002',
                'role' => UserRole::Kepsek->value,
                'is_active' => true,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $gurus = [
            ['name' => 'Siti Rahmawati, S.Pd.', 'identity_number' => '198301102006042001', 'email' => 'siti.rahmawati@smknm.sch.id'],
            ['name' => 'Budi Santoso, S.Kom.', 'identity_number' => '198507202008011003', 'email' => 'budi.santoso@smknm.sch.id'],
            ['name' => 'Rina Kartika, S.Pd.', 'identity_number' => '199002152012042004', 'email' => 'rina.kartika@smknm.sch.id'],
            ['name' => 'Ahmad Fauzi, S.T.', 'identity_number' => '198811302010011005', 'email' => 'ahmad.fauzi@smknm.sch.id'],
        ];

        foreach ($gurus as $guru) {
            User::create([
                ...$guru,
                'password' => $password,
                'phone' => '0812'.fake()->numerify('########'),
                'role' => UserRole::Guru,
                'is_active' => true,
            ]);
        }

        $siswas = [
            ['name' => 'Anisa Putri', 'identity_number' => '20260001', 'email' => 'anisa.putri@smknm.sch.id'],
            ['name' => 'Rizky Pratama', 'identity_number' => '20260002', 'email' => 'rizky.pratama@smknm.sch.id'],
            ['name' => 'Dewi Lestari', 'identity_number' => '20260003', 'email' => 'dewi.lestari@smknm.sch.id'],
            ['name' => 'Fajar Nugroho', 'identity_number' => '20260004', 'email' => 'fajar.nugroho@smknm.sch.id'],
            ['name' => 'Sari Wulandari', 'identity_number' => '20260005', 'email' => 'sari.wulandari@smknm.sch.id'],
            ['name' => 'Dimas Aditya', 'identity_number' => '20260006', 'email' => 'dimas.aditya@smknm.sch.id'],
            ['name' => 'Putri Handayani', 'identity_number' => '20260007', 'email' => 'putri.handayani@smknm.sch.id'],
            ['name' => 'Rendi Setiawan', 'identity_number' => '20260008', 'email' => 'rendi.setiawan@smknm.sch.id'],
            ['name' => 'Bima Pratama', 'identity_number' => '20260009', 'email' => 'bima.pratama@smknm.sch.id'],
        ];

        foreach ($siswas as $siswa) {
            User::create([
                ...$siswa,
                'password' => $password,
                'phone' => '0813'.fake()->numerify('########'),
                'role' => UserRole::Siswa,
                'is_active' => true,
            ]);
        }
    }
}
