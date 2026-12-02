<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_DEFAULT_EMAIL', 'admin@cloudieglow.local');
        $password = (string) env('ADMIN_DEFAULT_PASSWORD', 'CloudieAdmin2026!');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator Cloudie Glow',
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make($password),
            ]
        );
    }
}
