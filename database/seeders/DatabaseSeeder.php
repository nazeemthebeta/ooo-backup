<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Default admin user — change credentials after first login
        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@ooo-backup.local')],
            [
                'name'     => 'Admin',
                'password' => bcrypt(env('ADMIN_PASSWORD', 'password')),
            ]
        );
    }
}
