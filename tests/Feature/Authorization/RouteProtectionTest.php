<?php

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

it('registers the shared middleware aliases', function () {
    $this->get('/')->assertOk();
    $aliases = app('router')->getMiddleware();

    expect($aliases)->toHaveKey('active')
        ->and($aliases)->toHaveKey('role')
        ->and($aliases)->toHaveKey('publisher.approved');
});

it('applies the expected middleware to protected route groups', function (string $name, array $expected) {
    $middleware = app('router')->getRoutes()->getByName($name)->gatherMiddleware();

    foreach ($expected as $entry) {
        expect($middleware)->toContain($entry);
    }
})->with([
    ['library', ['web', 'auth', 'active']],
    ['orders', ['web', 'auth', 'active']],
    ['reader', ['web', 'auth', 'active']],
    ['help', ['web', 'auth']],
    ['onboarding', ['web', 'auth']],
    ['publisher.status', ['web', 'auth']],
    ['publisher.dashboard', ['web', 'auth', 'role:publisher', 'publisher.approved']],
    ['admin.dashboard', ['web', 'auth', 'role:admin']],
    ['login', ['web', 'guest']],
    ['login.store', ['web', 'guest', 'throttle:login']],
    ['logout', ['web', 'auth']],
]);

it('keeps public routes free of authentication middleware', function (string $name) {
    $middleware = app('router')->getRoutes()->getByName($name)->gatherMiddleware();

    expect($middleware)->not->toContain('auth')
        ->and($middleware)->not->toContain('active')
        ->and($middleware)->not->toContain('role:admin')
        ->and($middleware)->not->toContain('role:publisher');
})->with(['home', 'books.index', 'books.show', 'books.preview', 'agenda', 'community']);

it('denies an invalid role middleware parameter even to an administrator', function () {
    Route::middleware(['web', 'auth', 'role:not-a-real-role'])
        ->get('/test/authorization/invalid-role', fn () => 'unreachable');

    $admin = $this->activeUser('admin-invalid-role@test.local', 'admin');

    $this->actingAs($admin)->get('/test/authorization/invalid-role')->assertForbidden();
});

it('denies a role middleware without parameters', function () {
    Route::middleware(['web', 'auth', 'role'])
        ->get('/test/authorization/no-role', fn () => 'unreachable');

    $buyer = $this->activeUser('buyer-no-role@test.local');

    $this->actingAs($buyer)->get('/test/authorization/no-role')->assertForbidden();
});

it('uses authorization for the resource instance, not route binding success', function () {
    [$publisher] = $this->publisherUser('route-binding-pub@test.local', 'approved', 'route-binding-pub');
    $book = $this->makeBook($publisher->publisherProfile->id, 'route-binding-book');

    Route::middleware(['web', 'auth'])
        ->get('/test/authorization/books/{book}', function (Book $book) {
            Gate::authorize('update', $book);

            return 'authorized';
        });

    $buyer = $this->activeUser('route-binding-buyer@test.local');

    $this->actingAs($buyer)->get('/test/authorization/books/'.$book)->assertForbidden();
    $this->actingAs($publisher)->get('/test/authorization/books/'.$book)->assertOk();
});

it('requires the entitlement gate for reader-style access', function () {
    [$publisher] = $this->publisherUser('reader-gate-pub@test.local', 'approved', 'reader-gate-pub');
    $book = $this->makeBook($publisher->publisherProfile->id, 'reader-gate-book');
    $buyer = $this->activeUser('reader-gate-buyer@test.local');

    Route::middleware(['web', 'auth', 'active'])
        ->get('/test/authorization/read/{book}', function (Book $book) {
            Gate::authorize('readBook', $book);

            return 'content';
        });

    $this->actingAs($buyer)->get('/test/authorization/read/'.$book)->assertForbidden();

    $this->makeEntitlement($buyer->id, $book);

    $this->actingAs($buyer)->get('/test/authorization/read/'.$book)->assertOk();
});
