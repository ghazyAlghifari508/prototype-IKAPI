<?php

use App\Models\User;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Seeders\Concerns\SeedsDevelopmentData;

uses(RefreshDatabase::class, SeedsDevelopmentData::class);

beforeEach(function () {
    $this->configureDevelopmentSeed();
});

it('accepts the dedicated testing database', function () {
    DevelopmentDataGuard::ensure();

    expect(true)->toBeTrue();
});

it('refuses to seed in production before writing anything', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $seeder = app(DevelopmentSeeder::class);
    $seeder->setContainer($this->app);

    expect(fn () => $seeder->run())
        ->toThrow(RuntimeException::class, 'Refusing to seed development data in environment');

    expect(User::query()->count())->toBe(0);
});

it('refuses a database that is not a dedicated test database or allow-listed', function () {
    config(['database.connections.mysql.database' => 'ikapi_marketplace']);

    expect(fn () => DevelopmentDataGuard::ensure())
        ->toThrow(RuntimeException::class, 'Refusing to seed development data into database');
});

it('allows an explicitly allow-listed local database', function () {
    config([
        'database.connections.mysql.database' => 'ikapi_marketplace',
        'development-data.allowed_databases' => ['ikapi_marketplace'],
    ]);

    DevelopmentDataGuard::ensure();

    expect(true)->toBeTrue();
});

it('refuses a remote host', function () {
    config(['database.connections.mysql.host' => '10.0.0.5']);

    expect(fn () => DevelopmentDataGuard::ensure())
        ->toThrow(RuntimeException::class, 'Refusing to seed development data on host');
});

it('refuses a non-mysql connection', function () {
    config(['database.default' => 'sqlite']);

    expect(fn () => DevelopmentDataGuard::ensure())
        ->toThrow(RuntimeException::class, 'only [mysql] is allowed');

    config(['database.default' => 'mysql']);
});

it('refuses DB_URL because the effective target would be ambiguous', function () {
    config(['database.connections.mysql.url' => 'mysql://root@127.0.0.1/staging']);

    expect(fn () => DevelopmentDataGuard::ensure())
        ->toThrow(RuntimeException::class, 'DB_URL is set');
});
