<?php

use App\Enums\AccountStatus;
use App\Enums\PublisherStatus;
use App\Models\BuyerProfile;
use App\Models\PublisherProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Seeders\Concerns\SeedsDevelopmentData;

uses(RefreshDatabase::class, SeedsDevelopmentData::class);

it('creates exactly the three documented accounts', function () {
    $this->seedDevelopmentData();

    expect(User::query()->count())->toBe(3)
        ->and(User::query()->orderBy('id')->pluck('email')->all())->toBe([
            'admin@email.com',
            'pembeli@email.com',
            'penerbit@email.com',
        ]);

    $roles = User::query()->pluck('role', 'email')->map->value->sortKeys()->all();

    expect($roles)->toBe([
        'admin@email.com' => 'admin',
        'pembeli@email.com' => 'buyer',
        'penerbit@email.com' => 'publisher',
    ]);

    expect(User::query()->where('status', AccountStatus::Active->value)->count())->toBe(3);
});

it('stores the documented password as a hash', function () {
    $this->seedDevelopmentData();

    foreach (User::query()->get() as $user) {
        expect($user->password)->not->toBe('password')
            ->and(Hash::check('password', $user->password))->toBeTrue();
    }
});

it('creates the profiles required by each portal', function () {
    $this->seedDevelopmentData();

    $buyer = User::query()->where('email', 'pembeli@email.com')->firstOrFail();
    $publisher = User::query()->where('email', 'penerbit@email.com')->firstOrFail();
    $admin = User::query()->where('email', 'admin@email.com')->firstOrFail();

    expect(BuyerProfile::query()->where('user_id', $buyer->id)->count())->toBe(1)
        ->and(BuyerProfile::query()->count())->toBe(1)
        ->and(PublisherProfile::query()->where('user_id', $publisher->id)->firstOrFail()->status)
        ->toBe(PublisherStatus::Approved)
        ->and(PublisherProfile::query()->count())->toBe(1)
        ->and($admin->buyerProfile)->toBeNull()
        ->and($admin->publisherProfile)->toBeNull();
});

it('logs the buyer in through the real endpoint', function () {
    $this->seedDevelopmentData();

    $this->post(route('login.store'), [
        'email' => 'pembeli@email.com',
        'password' => 'password',
    ])->assertRedirect(route('library'));

    $this->assertAuthenticatedAs(
        User::query()->where('email', 'pembeli@email.com')->firstOrFail(),
    );
});

it('logs the publisher in through the real endpoint', function () {
    $this->seedDevelopmentData();

    $this->post(route('login.store'), [
        'email' => 'penerbit@email.com',
        'password' => 'password',
    ])->assertRedirect(route('publisher.dashboard'));

    $this->assertAuthenticatedAs(
        User::query()->where('email', 'penerbit@email.com')->firstOrFail(),
    );
});

it('logs the admin in through the admin portal', function () {
    $this->seedDevelopmentData();

    $this->post(route('login.store'), [
        'email' => 'admin@email.com',
        'password' => 'password',
        'portal' => 'admin',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs(
        User::query()->where('email', 'admin@email.com')->firstOrFail(),
    );
});

it('is repeatable without duplicating accounts', function () {
    $this->seedDevelopmentData();
    $this->seedDevelopmentData();

    expect(User::query()->count())->toBe(3)
        ->and(BuyerProfile::query()->count())->toBe(1)
        ->and(PublisherProfile::query()->count())->toBe(1);
});

it('keeps the default DatabaseSeeder empty', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(BuyerProfile::query()->count())->toBe(0)
        ->and(PublisherProfile::query()->count())->toBe(0);
});
