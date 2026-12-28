<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Creates nothing. Accounts must never have passwords that are written
     * down in the repository; use `php artisan admin:create` instead.
     */
    public function run(): void
    {
        $this->command?->warn('No users seeded. Run "php artisan admin:create" to create the first administrator.');
    }
}
