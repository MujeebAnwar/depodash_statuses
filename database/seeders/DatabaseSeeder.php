<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\ServiceCatalog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        ServiceCatalog::sync();

        $password = config('status.admin.password');
        $email = config('status.admin.email');

        if (! is_string($password) || $password === '' || ! is_string($email) || $email === '') {
            $this->command?->warn('Set ADMIN_EMAIL and ADMIN_PASSWORD before seeding the admin user.');

            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => config('status.admin.name'),
                'password' => $password,
            ],
        );
    }
}
