<?php

use App\Models\Book;
use App\Models\PublisherBankAccount;
use App\Models\PublisherEarning;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

beforeEach(function () {
    [$this->publisherAUser, $this->publisherA] = $this->publisherUser('pub-a-own@test.local', 'approved', 'pub-a-own');
    [$this->publisherBUser, $this->publisherB] = $this->publisherUser('pub-b-own@test.local', 'approved', 'pub-b-own');
    $this->buyer = $this->activeUser('buyer-review-own@test.local');
    $this->bookA = Book::findOrFail($this->makeBook($this->publisherA->id, 'book-a-own'));
    $this->bookB = Book::findOrFail($this->makeBook($this->publisherB->id, 'book-b-own'));
});

it('limits book management to the owning approved publisher', function () {
    expect(Gate::forUser($this->publisherAUser)->allows('update', $this->bookA))->toBeTrue()
        ->and(Gate::forUser($this->publisherAUser)->allows('update', $this->bookB))->toBeFalse()
        ->and(Gate::forUser($this->publisherBUser)->allows('update', $this->bookA))->toBeFalse()
        ->and(Gate::forUser($this->publisherAUser)->allows('create', Book::class))->toBeTrue()
        ->and(Gate::forUser($this->buyer)->allows('create', Book::class))->toBeFalse();
});

it('denies book management to a pending publisher', function () {
    [$pending] = $this->publisherUser('pub-pending-book@test.local', 'pending', 'pub-pending-book');
    $book = Book::findOrFail($this->makeBook($pending->publisherProfile->id, 'book-pending'));

    expect(Gate::forUser($pending)->allows('update', $book))->toBeFalse()
        ->and(Gate::forUser($pending)->allows('create', Book::class))->toBeFalse();
});

it('limits bank account access to its publisher and administrators', function () {
    $account = PublisherBankAccount::findOrFail($this->makeBankAccount($this->publisherA->id));
    $admin = $this->activeUser('admin-bank@test.local', 'admin');

    expect(Gate::forUser($this->publisherAUser)->allows('view', $account))->toBeTrue()
        ->and(Gate::forUser($this->publisherAUser)->allows('update', $account))->toBeTrue()
        ->and(Gate::forUser($this->publisherBUser)->allows('view', $account))->toBeFalse()
        ->and(Gate::forUser($this->publisherBUser)->allows('update', $account))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('viewAny', $this->publisherA))->toBeTrue();
});

it('limits earnings and withdrawals to the owning publisher', function () {
    $buyerOrder = $this->makeOrder($this->buyer->id, 'IKP-PUB-001');
    $itemA = $this->makeOrderItem($buyerOrder, $this->bookA->id, $this->publisherA->id);
    $earning = PublisherEarning::findOrFail($this->makeEarning($this->publisherA->id, $itemA, 45000, 'available'));
    $withdrawal = Withdrawal::findOrFail($this->makeWithdrawal($this->publisherA->id));

    expect(Gate::forUser($this->publisherAUser)->allows('view', $earning))->toBeTrue()
        ->and(Gate::forUser($this->publisherBUser)->allows('view', $earning))->toBeFalse()
        ->and(Gate::forUser($this->publisherAUser)->allows('view', $withdrawal))->toBeTrue()
        ->and(Gate::forUser($this->publisherBUser)->allows('view', $withdrawal))->toBeFalse()
        ->and(Gate::forUser($this->publisherAUser)->allows('create', [Withdrawal::class, $this->publisherA]))->toBeTrue();
});

it('requires an approved publisher to request a withdrawal', function () {
    [$pending, $pendingProfile] = $this->publisherUser('pub-pending-withdraw@test.local', 'pending', 'pub-pending-withdraw');

    expect(Gate::forUser($this->publisherAUser)->allows('create', [Withdrawal::class, $this->publisherA]))->toBeTrue()
        ->and(Gate::forUser($pending)->allows('create', [Withdrawal::class, $pendingProfile]))->toBeFalse();
});

it('limits review replies to the publisher owning the reviewed book', function () {
    $reviewA = Review::findOrFail($this->makeReview($this->buyer->id, $this->bookA->id));
    $reviewB = Review::findOrFail($this->makeReview($this->buyer->id, $this->bookB->id));
    $replyA = ReviewReply::findOrFail($this->makeReviewReply($reviewA->id, $this->publisherA->id));

    expect(Gate::forUser($this->publisherAUser)->allows('create', [ReviewReply::class, $reviewA]))->toBeTrue()
        ->and(Gate::forUser($this->publisherAUser)->allows('create', [ReviewReply::class, $reviewB]))->toBeFalse()
        ->and(Gate::forUser($this->publisherBUser)->allows('update', $replyA))->toBeFalse()
        ->and(Gate::forUser($this->publisherAUser)->allows('update', $replyA))->toBeTrue();
});

it('limits publisher profile updates to the owner and approval to administrators', function () {
    $admin = $this->activeUser('admin-approve@test.local', 'admin');

    expect(Gate::forUser($this->publisherAUser)->allows('update', $this->publisherA))->toBeTrue()
        ->and(Gate::forUser($this->publisherBUser)->allows('update', $this->publisherA))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('approve', $this->publisherA))->toBeTrue()
        ->and(Gate::forUser($this->publisherAUser)->allows('approve', $this->publisherA))->toBeFalse();
});

it('shows only approved publisher profiles publicly', function () {
    [, $pendingProfile] = $this->publisherUser('pub-pending-profile@test.local', 'pending', 'pub-pending-profile');
    $guestless = $this->activeUser('buyer-profile-view@test.local');

    expect(Gate::forUser($guestless)->allows('view', $this->publisherA))->toBeTrue()
        ->and(Gate::forUser($guestless)->allows('view', $pendingProfile))->toBeFalse();
});
