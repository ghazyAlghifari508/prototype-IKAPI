<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

it('redirects guests away from protected buyer pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['profile.show', 'profile.settings', 'cart', 'orders', 'library', 'reviews', 'help']);

it('redirects guests away from publisher and admin portals', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['publisher.dashboard', 'publisher.books', 'publisher.payouts', 'admin.dashboard', 'admin.users']);

it('lets an active buyer open buyer pages', function (string $route) {
    $buyer = $this->activeUser('role-buyer@test.local');

    $this->actingAs($buyer)->get(route($route))->assertOk();
})->with(['profile.show', 'cart', 'orders', 'library', 'reviews', 'help']);

it('denies buyer access to publisher and admin portals', function (string $route) {
    $buyer = $this->activeUser('buyer-portal@test.local');

    $this->actingAs($buyer)->get(route($route))->assertForbidden();
})->with(['publisher.dashboard', 'admin.dashboard']);

it('denies publisher access to the administrator portal', function () {
    [$publisher] = $this->publisherUser('publisher-admin-block@test.local', 'approved', 'pub-admin-block');

    $this->actingAs($publisher)->get(route('admin.dashboard'))->assertForbidden();
});

it('lets an approved publisher open the publisher portal', function (string $route) {
    [$publisher] = $this->publisherUser('publisher-portal@test.local', 'approved', 'pub-portal');

    $this->actingAs($publisher)->get(route($route))->assertOk();
})->with(['publisher.dashboard', 'publisher.books', 'publisher.orders', 'publisher.payouts', 'publisher.reviews', 'publisher.settings']);

it('lets an administrator open admin pages but not the publisher portal', function () {
    $admin = $this->activeUser('admin-portal@test.local', 'admin');

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('publisher.dashboard'))->assertForbidden();
});

it('ignores browser supplied roles and identifiers', function () {
    $buyer = $this->activeUser('buyer-role-param@test.local');

    $this->actingAs($buyer)
        ->get(route('admin.dashboard').'?role=admin&user_id='.$buyer->id)
        ->assertForbidden();

    expect($buyer->fresh()->role->value)->toBe('buyer');
});

it('keeps public pages available to guests', function (string $uri) {
    $this->get($uri)->assertOk();
})->with(['/', '/katalog', '/agenda', '/komunitas']);

it('keeps guest-only pages available to guests', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['login', 'register', 'password.request', 'admin.login']);

it('redirects the publisher login alias to the shared login page', function () {
    $this->get(route('publisher.login'))->assertRedirect(route('login', ['role' => 'publisher']));
});

it('redirects authenticated users away from guest-only pages', function () {
    $buyer = $this->activeUser('buyer-guest-page@test.local');

    $this->actingAs($buyer)->get(route('login'))->assertRedirect();
    $this->actingAs($buyer)->get(route('admin.login'))->assertRedirect();
});

it('does not leak whether an inactive account exists on protected pages', function () {
    $inactive = $this->activeUser('buyer-inactive-route@test.local', 'buyer', 'inactive');

    $this->actingAs($inactive)->get(route('orders'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('keeps logout reachable for users who fail portal eligibility', function () {
    $inactive = $this->activeUser('buyer-inactive-logout@test.local', 'buyer', 'inactive');

    $this->actingAs($inactive)->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
});
