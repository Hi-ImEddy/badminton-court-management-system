<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            CourtSeeder::class,
        ]);

        // Create Admin/Manager User
        $admin = User::factory()->create([
            'name' => 'Quản Lý',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);
        $admin->assignRole('manager');

        // Create Operator User
        $operator = User::factory()->create([
            'name' => 'Nhân Viên',
            'email' => 'staff@example.com',
            'password' => Hash::make('password'),
        ]);
        $operator->assignRole('operator');
    }
}
