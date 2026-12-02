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
 * credentials. Only neutral reference data is seeded here: the administrative
 * regions of Jawa Barat used by the address selector.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RegionSeeder::class,
        ]);
    }
}
