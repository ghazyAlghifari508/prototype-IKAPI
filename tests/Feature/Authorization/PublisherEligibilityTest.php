<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

it('sends pending and rejected publishers to the status page instead of the portal', function (string $status) {
    [$publisher] = $this->publisherUser("pending-{$status}@test.local", $status, "pub-{$status}");

    $this->actingAs($publisher)->get(route('publisher.dashboard'))->assertRedirect(route('publisher.status'));
})->with(['pending', 'rejected']);

it('keeps the status page reachable for a pending publisher without a redirect loop', function () {
    [$publisher] = $this->publisherUser('pending-status-page@test.local', 'pending', 'pub-pending-status');

    $this->actingAs($publisher)->get(route('publisher.status'))->assertOk();
    $this->actingAs($publisher)->get(route('publisher.dashboard'))->assertRedirect(route('publisher.status'));
    $this->actingAs($publisher)->get(route('publisher.status'))->assertOk();
});

it('lets an approved publisher use every portal page', function (string $route) {
    [$publisher] = $this->publisherUser('approved-portal@test.local', 'approved', 'pub-approved-full');

    $this->actingAs($publisher)->get(route($route))->assertOk();
})->with(['publisher.dashboard', 'publisher.books', 'publisher.orders', 'publisher.payouts', 'publisher.reviews', 'publisher.settings']);

it('denies a publisher role without a publisher profile', function () {
    $user = $this->activeUser('publisher-no-profile@test.local', 'publisher');

    $this->actingAs($user)->get(route('publisher.dashboard'))->assertForbidden();
});

it('denies buyers the publisher portal even with the publisher query parameter', function () {
    $buyer = $this->activeUser('buyer-publisher-param@test.local');

    $this->actingAs($buyer)->get(route('publisher.dashboard').'?role=publisher&status=approved')->assertForbidden();
});

it('does not treat account activation and publisher approval as the same lifecycle', function () {
    [$publisher] = $this->publisherUser('pending-but-active@test.local', 'pending', 'pub-pending-active');

    expect($publisher->isActive())->toBeTrue()
        ->and($publisher->publisherProfile?->status?->value)->toBe('pending');

    $this->actingAs($publisher)->get(route('publisher.books'))->assertRedirect(route('publisher.status'));
});
