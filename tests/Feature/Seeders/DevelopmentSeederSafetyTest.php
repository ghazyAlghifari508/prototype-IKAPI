<?php

use App\Models\Book;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Development\IdentitySeeder;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Seeders\Concerns\SeedsDevelopmentData;

uses(RefreshDatabase::class, SeedsDevelopmentData::class);

beforeEach(function () {
    $this->freezeDevelopmentClock();
    $this->configureDevelopmentSeed();
});

afterEach(function () {
    $this->releaseDevelopmentClock();
});

it('accepts the dedicated testing database', function () {
    DevelopmentDataGuard::ensure();

    expect(true)->toBeTrue();
});

it('refuses to seed in production before writing anything', function () {
    $this->configureDevelopmentSeed();
    $this->app->detectEnvironment(fn () => 'production');

    $seeder = app(DevelopmentSeeder::class);
    $seeder->setContainer($this->app);

    expect(fn () => $seeder->run())
        ->toThrow(RuntimeException::class, 'Refusing to seed development data in environment');

    expect(User::query()->count())->toBe(0)
        ->and(Book::query()->count())->toBe(0);
});

it('refuses a nested seeder invoked directly without the environment', function () {
    $this->configureDevelopmentSeed();
    $this->app->detectEnvironment(fn () => 'staging');

    expect(fn () => $this->seed(IdentitySeeder::class))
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

it('refuses to seed without a local development password', function () {
    config(['development-data.password' => null]);

    expect(fn () => $this->seed(DevelopmentSeeder::class))
        ->toThrow(RuntimeException::class, 'DEVELOPMENT_SEED_PASSWORD');

    expect(User::query()->count())->toBe(0);
});

it('refuses a too-short development password', function () {
    config(['development-data.password' => 'short']);

    expect(fn () => $this->seed(DevelopmentSeeder::class))
        ->toThrow(RuntimeException::class, 'DEVELOPMENT_SEED_PASSWORD');

    expect(User::query()->count())->toBe(0);
});

it('keeps the default DatabaseSeeder free of development data', function () {
    config(['development-data.password' => $this->developmentPassword()]);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(Book::query()->count())->toBe(0);
});
