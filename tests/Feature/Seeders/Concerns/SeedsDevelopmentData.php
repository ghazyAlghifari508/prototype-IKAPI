<?php

namespace Tests\Feature\Seeders\Concerns;

use Database\Seeders\DevelopmentSeeder;
use Illuminate\Support\Facades\Date;

trait SeedsDevelopmentData
{
    protected function developmentPassword(): string
    {
        return 'dev-seed-password-123';
    }

    protected function configureDevelopmentSeed(): void
    {
        config([
            'development-data.password' => $this->developmentPassword(),
            'development-data.reset_credentials' => false,
            'development-data.reference_time' => null,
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
