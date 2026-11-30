<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Models\Concerns\CreatesModelFixtures;

uses(RefreshDatabase::class, CreatesModelFixtures::class);

it('keeps role and status out of mass assignment', function () {
    $user = User::create([
        'name' => 'Escalation Attempt',
        'email' => 'escalation@test.local',
        'password' => 'secret-password',
        'role' => 'admin',
        'status' => 'inactive',
    ])->fresh();

    expect($user->role)->toBe(UserRole::Buyer)
        ->and($user->status)->toBe(AccountStatus::Active);
});

it('does not expose credentials through default serialization', function () {
    $user = $this->makeUser('serialize@test.local');
    $model = User::findOrFail($user);

    $array = $model->toArray();

    expect($array)->not->toHaveKey('password')
        ->and($array)->not->toHaveKey('remember_token')
        ->and($array)->toHaveKey('email');
});

it('casts role and status to enums and exposes a pure active helper', function () {
    $id = $this->makeUser('enum@test.local');
    $model = User::findOrFail($id);

    expect($model->role)->toBe(UserRole::Buyer)
        ->and($model->status)->toBe(AccountStatus::Active)
        ->and($model->isActive())->toBeTrue();
});

it('links buyer profile, publisher profile and cart as one-to-one relations', function () {
    $buyer = $this->makeUser('buyer-relation@test.local');
    DB::table('buyer_profiles')->insert(['user_id' => $buyer, 'phone' => '0812']);
    $cart = $this->makeCart($buyer);

    $publisherUser = $this->makeUser('publisher-relation@test.local');
    $publisher = $this->makePublisher($publisherUser, 'penerbit-relation');

    $buyerModel = User::findOrFail($buyer);
    $publisherModel = User::findOrFail($publisherUser);

    expect($buyerModel->buyerProfile)->not->toBeNull()
        ->and($buyerModel->buyerProfile->user_id)->toBe($buyer)
        ->and($buyerModel->publisherProfile)->toBeNull()
        ->and($buyerModel->cart->id)->toBe($cart)
        ->and($publisherModel->publisherProfile->id)->toBe($publisher)
        ->and($publisherModel->buyerProfile)->toBeNull();
});

it('returns only the orders of the given buyer', function () {
    $buyerA = $this->makeUser('buyer-a@test.local');
    $buyerB = $this->makeUser('buyer-b@test.local');
    $this->makeOrder($buyerA, 'IKP-20261129-101');
    $this->makeOrder($buyerB, 'IKP-20261129-102');

    $ordersA = User::findOrFail($buyerA)->orders()->pluck('reference')->all();

    expect($ordersA)->toBe(['IKP-20261129-101'])
        ->and(User::findOrFail($buyerB)->orders()->count())->toBe(1);
});

it('keeps the framework authentication surface intact', function () {
    $user = new User;
    $traits = class_uses_recursive($user);

    expect($user)->toBeInstanceOf(Illuminate\Foundation\Auth\User::class)
        ->and(in_array(Notifiable::class, $traits, true))->toBeTrue()
        ->and(in_array(HasFactory::class, $traits, true))->toBeTrue()
        ->and($user->getCasts()['password'])->toContain('hashed');
});
