<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

it('allows an active account to use protected buyer pages', function () {
    $buyer = $this->activeUser('active-eligibility@test.local');

    $this->actingAs($buyer)->get(route('cart'))->assertOk();
});

it('blocks an already authenticated session after the account is deactivated', function () {
    $buyer = $this->activeUser('deactivated-mid-session@test.local');

    $this->actingAs($buyer)->get(route('cart'))->assertOk();

    $this->setAccountStatus($buyer, 'inactive');

    $this->get(route('orders'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('blocks suspended accounts on every protected surface', function (string $route) {
    $buyer = $this->activeUser('suspended-eligibility@test.local', 'buyer', 'suspended');

    $this->actingAs($buyer)->get(route($route))->assertRedirect(route('login'));
    $this->assertGuest();
})->with(['profile.show', 'profile.settings', 'cart', 'orders', 'library', 'reviews']);

it('regenerates the session token when an inactive account is ejected', function () {
    $buyer = $this->activeUser('ejected-token@test.local');
    $this->actingAs($buyer);
    $this->withSession(['probe' => 'value']);
    $before = $this->app['session']->token();

    $this->setAccountStatus($buyer, 'inactive');
    $this->get(route('library'))->assertRedirect(route('login'));

    expect($this->app['session']->get('probe'))->toBeNull()
        ->and($this->app['session']->token())->not->toBe($before);
});

it('keeps logout and the login page available to ineligible accounts', function () {
    $inactive = $this->activeUser('ineligible-logout@test.local', 'buyer', 'inactive');

    $this->actingAs($inactive)->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
    $this->get(route('login'))->assertOk();
});
