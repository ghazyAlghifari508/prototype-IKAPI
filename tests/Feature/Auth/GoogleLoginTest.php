<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Mail\AccountRegisteredMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
        'services.google.client_secret' => 'test-secret',
        'services.google.redirect' => null,
    ]);
});

function googleFake(array $info = [], int $tokenStatus = 200): void
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(
            $tokenStatus === 200 ? ['access_token' => 'tok-123', 'token_type' => 'Bearer'] : ['error' => 'invalid_grant'],
            $tokenStatus,
        ),
        'openidconnect.googleapis.com/v1/userinfo' => Http::response(array_merge([
            'sub' => '1098765432100',
            'email' => 'Siti.Google@Example.test',
            'email_verified' => true,
            'name' => 'Siti Nurhaliza',
        ], $info)),
    ]);
}

/** Starts the flow and returns the state the app stored for the callback. */
function googleState(mixed $test): string
{
    $test->get(route('login.google'))->assertRedirect();

    return session('google_oauth_state');
}

it('shows a Google link on both the login and the registration page', function () {
    $this->get(route('login'))->assertOk()->assertSee('href="'.route('login.google').'"', false);
    $this->get(route('register'))->assertOk()->assertSee('href="'.route('login.google').'"', false);
});

it('explains that Google sign-in is unavailable when it is not configured', function () {
    config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

    $this->get(route('login.google'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});

it('redirects to Google with the client id, callback and a one-time state', function () {
    $response = $this->get(route('login.google'));

    $location = $response->headers->get('Location');
    expect($location)->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($query['client_id'])->toBe('test-client-id.apps.googleusercontent.com')
        ->and($query['redirect_uri'])->toBe(route('login.google.callback'))
        ->and($query['response_type'])->toBe('code')
        ->and($query['scope'])->toBe('openid email profile')
        ->and($query['state'])->toBe(session('google_oauth_state'));
});

it('creates an active buyer from a verified Google account, emails them and continues to onboarding', function () {
    Mail::fake();
    googleFake();

    $state = googleState($this);

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))
        ->assertRedirect(route('onboarding'))
        ->assertSessionHas('status');

    $user = User::query()->where('email', 'siti.google@example.test')->firstOrFail();

    expect($user->role)->toBe(UserRole::Buyer)
        ->and($user->status)->toBe(AccountStatus::Active)
        ->and($user->google_id)->toBe('1098765432100')
        ->and($user->name)->toBe('Siti Nurhaliza')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->buyerProfile)->not->toBeNull();

    $this->assertAuthenticatedAs($user);

    Mail::assertSent(AccountRegisteredMail::class, fn (AccountRegisteredMail $mail) => $mail->hasTo('siti.google@example.test') && $mail->hasPassword === false);

    Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request['code'] === 'auth-code'
        && $request['client_secret'] === 'test-secret'
        && $request['grant_type'] === 'authorization_code');
});

it('signs an existing Google buyer in without creating a second account', function () {
    Mail::fake();
    googleFake();
    $user = User::factory()->create(['email' => 'siti.google@example.test']);
    $user->forceFill(['google_id' => '1098765432100'])->save();

    $state = googleState($this);

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))
        ->assertRedirect(route('library'));

    $this->assertAuthenticatedAs($user);
    expect(User::query()->count())->toBe(1);
    Mail::assertNothingSent();
});

it('never merges Google into an existing email and password account', function () {
    googleFake();
    $existing = User::factory()->create(['email' => 'siti.google@example.test']);

    $state = googleState($this);

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect($existing->fresh()->google_id)->toBeNull();
});

it('rejects a callback whose state does not match', function () {
    googleFake();
    googleState($this);

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => 'forged']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    Http::assertNothingSent();
});

it('rejects a callback without a prior redirect (no stored state)', function () {
    googleFake();

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => 'anything']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

it('uses the state only once', function () {
    googleFake();
    $state = googleState($this);

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))->assertRedirect(route('onboarding'));
    auth()->logout();

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});

it('handles the user cancelling on the Google consent screen', function () {
    $state = googleState($this);

    $this->get(route('login.google.callback', ['error' => 'access_denied', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Login dengan Google dibatalkan.');

    $this->assertGuest();
});

it('fails safely when Google refuses the authorization code', function () {
    googleFake(tokenStatus: 400);
    $state = googleState($this);

    $this->get(route('login.google.callback', ['code' => 'bad', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

it('refuses a Google account whose email is not verified', function () {
    googleFake(['email_verified' => false]);
    $state = googleState($this);

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

it('fails safely when Google cannot be reached', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));
    $state = googleState($this);

    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

it('does not let a suspended or non-buyer Google account sign in', function () {
    googleFake();
    $user = User::factory()->create(['email' => 'siti.google@example.test']);
    $user->forceFill(['google_id' => '1098765432100', 'status' => AccountStatus::Suspended])->save();

    $state = googleState($this);
    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))->assertRedirect(route('login'));
    $this->assertGuest();

    $user->forceFill(['status' => AccountStatus::Active, 'role' => UserRole::Publisher])->save();

    $state = googleState($this);
    $this->get(route('login.google.callback', ['code' => 'auth-code', 'state' => $state]))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('keeps the Google endpoints for guests only', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login.google'))
        ->assertRedirect();

    Http::assertNothingSent();
});
