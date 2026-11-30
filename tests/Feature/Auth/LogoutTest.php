<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

it('logs out an authenticated user and invalidates the session', function () {
    $user = User::factory()->create();

    $this->actingAs($user);
    $this->withSession(['probe' => 'value']);
    $before = $this->app['session']->token();

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->assertGuest();
    expect($this->app['session']->get('probe'))->toBeNull();
    expect($this->app['session']->token())->not->toBe($before);
});

it('requires authentication for logout', function () {
    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
});

it('does not allow logout through a get request', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/keluar')->assertStatus(405);

    $this->assertAuthenticatedAs($user);
});

it('ends remember-me authentication on logout', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
        'remember' => '1',
    ])->assertCookie(Auth::guard('web')->getRecallerName());

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->assertGuest();
    $this->app['auth']->forgetGuards();
    $this->assertGuest();
});
