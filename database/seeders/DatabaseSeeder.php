<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Plan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Plan::updateOrCreate(
            ['type' => 'shared', 'name' => 'Hosting Starter'],
            [
                'description' => 'Hosting PHP untuk website project.',
                'cpu_cores' => 1,
                'ram_mb' => 512,
                'disk_gb' => 5,
                'price_monthly' => 25000,
                'websites_count' => 1,
                'databases_count' => 1,
                'bandwidth_gb' => 100,
                'billing_period' => 'monthly',
                'php_version' => '82',
                'allowed_stacks' => ['static', 'php', 'laravel'],
                'allowed_php_versions' => ['81', '82', '83'],
                'allow_database' => true,
                'max_databases' => 1,
                'is_active' => true,
                'sort' => 1,
            ]
        );

        Plan::updateOrCreate(
            ['type' => 'vps', 'name' => 'VPS Basic'],
            [
                'description' => 'VPS ringan untuk aplikasi dan server project.',
                'cpu_cores' => 1,
                'ram_mb' => 1024,
                'disk_gb' => 20,
                'price_monthly' => 75000,
                'cpu_cores' => 1,
                'ram_mb' => 1024,
                'bandwidth_gb' => 500,
                'billing_period' => 'monthly',
                'php_version' => '82',
                'allowed_stacks' => ['static', 'php', 'laravel', 'nodejs', 'python'],
                'allowed_php_versions' => ['81', '82', '83', '84'],
                'allow_database' => true,
                'max_databases' => 5,
                'is_active' => true,
                'sort' => 1,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@pbl.local'],
            [
                'name' => 'Admin Lab PBL',
                'role' => 'admin',
                'nim_or_nidn' => '198801012015041001',
                'account_type' => 'umum',
                'mock_verified_email' => true,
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
                'account_type' => 'mahasiswa',
                'mock_verified_email' => true,
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'umum@example.com'],
            [
                'name' => 'Pengguna Umum',
                'role' => 'user',
                'account_type' => 'umum',
                'mock_verified_email' => true,
                'nim_or_nidn' => null,
                'password' => Hash::make('password'),
            ]
        );
    }
}
