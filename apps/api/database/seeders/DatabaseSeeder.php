<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedAdmin();

        if (app()->environment('local')) {
            $this->call(DemoDataSeeder::class);
        }
    }

    /**
     * Create (or update) the Filament admin from ADMIN_EMAIL / ADMIN_PASSWORD.
     * Skipped when they aren't set, so nothing is seeded by accident.
     */
    private function seedAdmin(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set: no admin user seeded.');

            return;
        }

        User::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => env('ADMIN_NAME', 'Tasklane Admin'),
                'password' => $password,
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );

        $this->command?->info("Admin user ready: {$email}");
    }
}
