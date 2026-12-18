<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the test accounts for admin and viewer roles.
     *
     * These accounts use a well-known password, so they are never created
     * in production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $accounts = [
            ['name' => 'Admin Uji', 'email' => 'admin@example.test', 'role' => UserRole::Admin],
            ['name' => 'Viewer Uji', 'email' => 'viewer@example.test', 'role' => UserRole::Viewer],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'is_active' => true,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
