<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@pbl.local'],
            [
                'name' => 'Admin Lab PBL',
                'role' => 'admin',
                'nim_or_nidn' => '198801012015041001',
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'mahasiswa@pbl.local'],
            [
                'name' => 'Mahasiswa Kelompok 1',
                'role' => 'student',
                'nim_or_nidn' => '230101001',
                'group_default' => 'Kelompok 1 - TI 3A',
                'password' => Hash::make('password'),
            ]
        );
    }
}
