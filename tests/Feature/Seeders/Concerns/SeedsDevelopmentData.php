<?php

namespace Tests\Feature\Seeders\Concerns;

use Database\Seeders\DevelopmentSeeder;
use Illuminate\Support\Facades\Date;

trait SeedsDevelopmentData
{
    protected function developmentPassword(): string
    {
        return DevelopmentSeeder::PASSWORD;
    }

    protected function configureDevelopmentSeed(): void
    {
        config([
            'development-data.allowed_databases' => [],
        ]);
    }

    protected function seedDevelopmentData(): void
    {
        $this->configureDevelopmentSeed();
        $this->seed(DevelopmentSeeder::class);
    }

    protected function freezeDevelopmentClock(string $at = '2026-11-30 10:00:00'): void
    {
        Date::setTestNow(Date::parse($at));
    }

    protected function releaseDevelopmentClock(): void
    {
        Date::setTestNow();
    }
}
