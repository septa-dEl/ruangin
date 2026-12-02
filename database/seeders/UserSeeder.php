<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Admin Sarpras', 'admin@ruangin.test', User::ROLE_ADMIN, null],
            ['Dosen Contoh', 'dosen@ruangin.test', User::ROLE_DOSEN, '0612000001'],
            ['Gunawan Raharjo', 'gunawan@ruangin.test', User::ROLE_DOSEN, '0612000002'],
            ['Mahasiswa Contoh', 'mahasiswa@ruangin.test', User::ROLE_MAHASISWA, '2201000001'],
        ];

        foreach ($users as [$name, $email, $role, $id]) {
            User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'role' => $role, 'nim_nidn' => $id, 'password' => 'password'],
            );
        }
    }
}
