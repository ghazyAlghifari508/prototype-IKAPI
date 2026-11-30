<?php

use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ReadingProgress;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

beforeEach(function () {
    $this->buyerA = $this->activeUser('buyer-a-own@test.local');
    $this->buyerB = $this->activeUser('buyer-b-own@test.local');
    [$this->publisherUser, $this->publisher] = $this->publisherUser('publisher-own@test.local', 'approved', 'pub-own');
    $this->bookId = $this->makeBook($this->publisher->id, 'buku-own');
    $this->book = Book::findOrFail($this->bookId);
});

it('scopes carts to the authenticated buyer', function () {
    $cartA = Cart::findOrFail($this->makeCart($this->buyerA->id));
    $cartB = Cart::findOrFail($this->makeCart($this->buyerB->id));

    expect(Gate::forUser($this->buyerA)->allows('view', $cartA))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('checkout', $cartA))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('view', $cartB))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('checkout', $cartB))->toBeFalse()
        ->and(Gate::forUser($this->publisherUser)->allows('view', $cartA))->toBeFalse();
});

it('scopes orders and payments to the buying account', function () {
    $orderA = Order::findOrFail($this->makeOrder($this->buyerA->id, 'IKP-AUTH-001'));
    $orderB = Order::findOrFail($this->makeOrder($this->buyerB->id, 'IKP-AUTH-002'));
    $paymentA = Payment::findOrFail($this->makePayment($orderA->id, 'MID-AUTH-001'));
    $paymentB = Payment::findOrFail($this->makePayment($orderB->id, 'MID-AUTH-002'));

    expect(Gate::forUser($this->buyerA)->allows('view', $orderA))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('view', $orderB))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('view', $paymentA))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('initiate', $paymentA))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('view', $paymentB))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('initiate', $paymentB))->toBeFalse()
        ->and(Order::forBuyer($this->buyerA->id)->count())->toBe(1);
});

it('scopes entitlements, progress and bookmarks to their owner', function () {
    $entitlementA = BookEntitlement::findOrFail($this->makeEntitlement($this->buyerA->id, $this->bookId));
    $progressA = ReadingProgress::findOrFail($this->makeReadingProgress($this->buyerA->id, $this->bookId));
    $bookmarkA = Bookmark::findOrFail($this->makeBookmark($this->buyerA->id, $this->bookId));

    expect(Gate::forUser($this->buyerA)->allows('view', $entitlementA))->toBeTrue()
        ->and(Gate::forUser($this->buyerB)->allows('view', $entitlementA))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('update', $progressA))->toBeTrue()
        ->and(Gate::forUser($this->buyerB)->allows('update', $progressA))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('delete', $bookmarkA))->toBeTrue()
        ->and(Gate::forUser($this->buyerB)->allows('delete', $bookmarkA))->toBeFalse();
});

it('requires an entitlement before bookmarking or reviewing a book', function () {
    expect(Gate::forUser($this->buyerA)->allows('bookmark', $this->book))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('review', $this->book))->toBeFalse();

    $this->makeEntitlement($this->buyerA->id, $this->bookId);

    expect(Gate::forUser($this->buyerA)->allows('bookmark', $this->book))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('review', $this->book))->toBeTrue()
        ->and(Gate::forUser($this->buyerB)->allows('review', $this->book))->toBeFalse();
});

it('lets only the review author update or delete a review', function () {
    $review = Review::findOrFail($this->makeReview($this->buyerA->id, $this->bookId));

    expect(Gate::forUser($this->buyerA)->allows('update', $review))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('delete', $review))->toBeTrue()
        ->and(Gate::forUser($this->buyerB)->allows('update', $review))->toBeFalse()
        ->and(Gate::forUser($this->buyerB)->allows('delete', $review))->toBeFalse();
});

it('hides removed reviews from the public but freezes the author copy', function () {
    $review = Review::findOrFail($this->makeReview($this->buyerA->id, $this->bookId, 5, 'removed'));

    expect(Gate::forUser($this->buyerA)->allows('view', $review))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('update', $review))->toBeFalse()
        ->and(Gate::forUser($this->buyerB)->allows('view', $review))->toBeFalse();
});
