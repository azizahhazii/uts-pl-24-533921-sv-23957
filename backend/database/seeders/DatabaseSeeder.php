<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('ADMIN_SEED_PASSWORD');
        if (empty($adminPassword)) {
            throw new \RuntimeException('ADMIN_SEED_PASSWORD belum diatur di environment (.env).');
        }

        User::factory()->create([
            'name' => 'Admin Inventory',
            'email' => env('ADMIN_SEED_EMAIL', 'admin@example.com'),
            'password' => bcrypt($adminPassword),
        ]);
    }
}