<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function failedLogin(string $email = 'target@test.local'): TestResponse
{
    return test()->from(route('login'))->post(route('login.store'), [
        'email' => $email,
        'password' => 'wrong-password',
    ]);
}

it('throttles repeated failed attempts for the same identifier and ip', function () {
    User::factory()->create(['email' => 'target@test.local', 'password' => 'secret-password']);

    for ($attempt = 1; $attempt <= LoginRequest::MAX_ATTEMPTS; $attempt++) {
        failedLogin()->assertRedirect(route('login'));
    }

    failedLogin()->assertStatus(429);
});

it('keeps the limiter per identifier, not globally', function () {
    User::factory()->create(['email' => 'target@test.local', 'password' => 'secret-password']);

    for ($attempt = 1; $attempt <= LoginRequest::MAX_ATTEMPTS; $attempt++) {
        failedLogin('target@test.local');
    }

    failedLogin('other@test.local')->assertRedirect(route('login'));
});

it('expires the throttle window', function () {
    User::factory()->create(['email' => 'target@test.local', 'password' => 'secret-password']);

    for ($attempt = 1; $attempt <= LoginRequest::MAX_ATTEMPTS; $attempt++) {
        failedLogin();
    }

    failedLogin()->assertStatus(429);

    $this->travel(61)->seconds();

    failedLogin()->assertRedirect(route('login'));
});

it('clears the limiter after a successful login', function () {
    $user = User::factory()->create(['email' => 'target@test.local', 'password' => 'secret-password']);

    for ($attempt = 1; $attempt <= LoginRequest::MAX_ATTEMPTS - 1; $attempt++) {
        failedLogin();
    }

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
    ])->assertRedirect(route('library'));

    $this->post(route('logout'))->assertRedirect(route('home'));

    failedLogin()->assertRedirect(route('login'));
});
