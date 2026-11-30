<?php

use App\Models\AdminAuditLog;
use App\Models\Book;
use App\Models\ContentReport;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use App\Policies\AdminAuditLogPolicy;
use App\Policies\BookPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

beforeEach(function () {
    $this->buyerA = $this->activeUser('commerce-buyer-a@test.local');
    $this->buyerB = $this->activeUser('commerce-buyer-b@test.local');
    [$this->publisherAUser, $this->publisherA] = $this->publisherUser('commerce-pub-a@test.local', 'approved', 'commerce-pub-a');
    [$this->publisherBUser, $this->publisherB] = $this->publisherUser('commerce-pub-b@test.local', 'approved', 'commerce-pub-b');
    $this->admin = $this->activeUser('commerce-admin@test.local', 'admin');

    $this->bookA = $this->makeBook($this->publisherA->id, 'commerce-book-a');
    $this->bookB = $this->makeBook($this->publisherB->id, 'commerce-book-b');
    $this->order = Order::findOrFail($this->makeOrder($this->buyerA->id, 'IKP-COMMERCE-001'));
    $this->itemA = OrderItem::findOrFail($this->makeOrderItem($this->order->id, $this->bookA, $this->publisherA->id));
    $this->itemB = OrderItem::findOrFail($this->makeOrderItem($this->order->id, $this->bookB, $this->publisherB->id));
});

it('lets a publisher see only their own order items', function () {
    expect(Gate::forUser($this->publisherAUser)->allows('view', $this->itemA))->toBeTrue()
        ->and(Gate::forUser($this->publisherAUser)->allows('view', $this->itemB))->toBeFalse()
        ->and(Gate::forUser($this->publisherBUser)->allows('view', $this->itemB))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('view', $this->itemA))->toBeTrue()
        ->and(Gate::forUser($this->buyerB)->allows('view', $this->itemA))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('view', $this->itemA))->toBeTrue();
});

it('grants publisher order visibility only when the order contains their items', function () {
    $otherOrder = Order::findOrFail($this->makeOrder($this->buyerB->id, 'IKP-COMMERCE-002'));
    $this->makeOrderItem($otherOrder->id, $this->bookB, $this->publisherB->id);

    expect(Gate::forUser($this->publisherAUser)->allows('viewForPublisher', $this->order))->toBeTrue()
        ->and(Gate::forUser($this->publisherAUser)->allows('viewForPublisher', $otherOrder))->toBeFalse()
        ->and(Gate::forUser($this->buyerB)->allows('viewForPublisher', $otherOrder))->toBeFalse();
});

it('lets a publisher see payment status only through their own items', function () {
    $payment = Payment::findOrFail($this->makePayment($this->order->id, 'MID-COMMERCE-001'));

    expect(Gate::forUser($this->publisherAUser)->allows('viewForPublisher', $payment))->toBeTrue()
        ->and(Gate::forUser($this->publisherBUser)->allows('viewForPublisher', $payment))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('viewForPublisher', $payment))->toBeFalse();
});

it('does not let administrators initiate payments or bypass order ownership', function () {
    $payment = Payment::findOrFail($this->makePayment($this->order->id, 'MID-COMMERCE-002'));

    expect(Gate::forUser($this->admin)->allows('view', $this->order))->toBeTrue()
        ->and(Gate::forUser($this->admin)->allows('initiate', $payment))->toBeFalse()
        ->and(Gate::forUser($this->buyerB)->allows('view', $this->order))->toBeFalse();
});

it('scopes account status management to administrators and blocks self-management', function () {
    expect(Gate::forUser($this->admin)->allows('manageStatus', $this->buyerA))->toBeTrue()
        ->and(Gate::forUser($this->admin)->allows('manageStatus', $this->admin))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('manageStatus', $this->buyerB))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('update', $this->buyerB))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('update', $this->buyerA))->toBeTrue();
});

it('limits content and moderation abilities to administrators', function () {
    $event = Event::findOrFail($this->makeEvent('auth-event', 5, 'draft'));
    $article = NewsArticle::findOrFail($this->makeArticle('auth-article', 'draft'));
    $report = ContentReport::findOrFail((int) DB::table('content_reports')->insertGetId([
        'reporter_user_id' => $this->buyerA->id,
        'target_type' => 'review',
        'target_id' => 1,
        'reason' => 'spam',
    ]));

    expect(Gate::forUser($this->admin)->allows('create', Event::class))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('create', Event::class))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('update', $article))->toBeTrue()
        ->and(Gate::forUser($this->publisherAUser)->allows('update', $article))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('moderate', $report))->toBeTrue()
        ->and(Gate::forUser($this->buyerA)->allows('moderate', $report))->toBeFalse()
        ->and(Gate::forUser($this->buyerA)->allows('create', ContentReport::class))->toBeTrue();
});

it('registers the shared policies through the gate', function () {
    expect(Gate::getPolicyFor(Book::class))->toBeInstanceOf(BookPolicy::class)
        ->and(Gate::getPolicyFor(Order::class))->toBeInstanceOf(OrderPolicy::class)
        ->and(Gate::getPolicyFor(Payment::class))->toBeInstanceOf(PaymentPolicy::class)
        ->and(Gate::getPolicyFor(Review::class))->toBeInstanceOf(ReviewPolicy::class)
        ->and(Gate::getPolicyFor(User::class))->toBeInstanceOf(UserPolicy::class)
        ->and(Gate::getPolicyFor(AdminAuditLog::class))->toBeInstanceOf(AdminAuditLogPolicy::class);
});

it('does not blanket-authorize administrators through a global gate override', function () {
    $buyerReview = Review::findOrFail($this->makeReview($this->buyerA->id, $this->bookA));
    $hiddenReview = Review::findOrFail($this->makeReview($this->buyerB->id, $this->bookA, 3, 'hidden'));

    expect(Gate::forUser($this->admin)->allows('update', $buyerReview))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('view', $hiddenReview))->toBeTrue()
        ->and(Gate::forUser($this->admin)->allows('moderate', $hiddenReview))->toBeTrue();
});
