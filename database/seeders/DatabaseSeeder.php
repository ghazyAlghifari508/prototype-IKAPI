<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Default `php artisan db:seed` entry point.
 *
 * Intentionally empty: B8 development accounts and synthetic business records
 * are available only through the explicit, guarded command
 *
 *     php artisan db:seed --class=DevelopmentSeeder
 *
 * This keeps framework setup, shared staging and production safe from demo
 * credentials. There is no approved mandatory reference dataset yet, so no
 * reference seeder is registered here either.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        //
    }
}
