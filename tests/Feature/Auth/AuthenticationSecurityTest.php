<?php

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('keeps csrf protection on the authentication routes', function () {
    $groups = app(Kernel::class)->getMiddlewareGroups();

    expect($groups['web'])->toContain(PreventRequestForgery::class);

    $login = app('router')->getRoutes()->getByName('login.store');
    $logout = app('router')->getRoutes()->getByName('logout');

    expect($login->methods())->toBe(['POST'])
        ->and($login->gatherMiddleware())->toContain('web')
        ->and($login->gatherMiddleware())->toContain('guest')
        ->and($login->gatherMiddleware())->toContain('throttle:login')
        ->and($logout->methods())->toBe(['POST'])
        ->and($logout->gatherMiddleware())->toContain('web')
        ->and($logout->gatherMiddleware())->toContain('auth');
});

it('regenerates the session identifier on login', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->withSession(['probe' => 'value']);
    $before = $this->app['session']->getId();

    $this->withCookie(config('session.cookie'), $before)
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ])
        ->assertRedirect(route('library'));

    $this->assertAuthenticatedAs($user);
    expect($this->app['session']->getId())->not->toBe($before);
});

it('never stores the password in the session', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
    ])->assertRedirect(route('library'));

    $session = $this->app['session']->all();

    expect($session)->not->toHaveKey('password')
        ->and(json_encode($session))->not->toContain('secret-password');
});

it('stores password hashes only and verifies them with the framework', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    $raw = (string) $user->getRawOriginal('password');

    expect($raw)->not->toBe('secret-password')
        ->and(Hash::check('secret-password', $raw))->toBeTrue()
        ->and(Hash::check('wrong-password', $raw))->toBeFalse()
        ->and($user->toArray())->not->toHaveKey('password');
});

it('does not double hash an already hashed password', function () {
    $hash = Hash::make('secret-password');

    $user = User::factory()->create(['password' => $hash]);

    expect((string) $user->getRawOriginal('password'))->toBe($hash)
        ->and(Hash::check('secret-password', (string) $user->getRawOriginal('password')))->toBeTrue();
});

it('resolves the password broker against the canonical user provider', function () {
    expect(Password::broker('users'))->toBeInstanceOf(PasswordBroker::class)
        ->and(config('auth.passwords.users.provider'))->toBe('users')
        ->and(config('auth.providers.users.model'))->toBe(User::class)
        ->and(config('auth.passwords.users.table'))->toBe('password_reset_tokens')
        ->and(Schema::hasTable('password_reset_tokens'))->toBeTrue();
});

it('uses secure session cookie defaults', function () {
    expect(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax');
});
