<?php

use App\Enums\AccountStatus;
use App\Enums\BookStatus;
use App\Enums\PaymentStatus;
use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\AdminAuditLog;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\BuyerProfile;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\ContentReport;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\PublisherBankAccount;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\PublisherVerification;
use App\Models\ReadingProgress;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('persists a valid default record for every business factory', function () {
    $records = [
        User::factory()->create(),
        BuyerProfile::factory()->create(),
        PublisherProfile::factory()->create(),
        PublisherVerification::factory()->create(),
        PublisherBankAccount::factory()->create(),
        Category::factory()->create(),
        Book::factory()->create(),
        Cart::factory()->create(),
        CartItem::factory()->create(),
        Order::factory()->create(),
        OrderItem::factory()->create(),
        Payment::factory()->create(),
        PaymentNotification::factory()->create(),
        BookEntitlement::factory()->create(),
        ReadingProgress::factory()->create(),
        Bookmark::factory()->create(),
        Review::factory()->create(),
        ReviewReply::factory()->create(),
        ContentReport::factory()->create(),
        AdminAuditLog::factory()->create(),
        PublisherEarning::factory()->create(),
        Withdrawal::factory()->create(),
        WithdrawalStatusHistory::factory()->create(),
        Event::factory()->create(),
        NewsArticle::factory()->create(),
    ];

    foreach ($records as $record) {
        expect($record->exists)->toBeTrue()
            ->and($record->getKey())->not->toBeNull();
    }
});

it('creates users with enum-backed roles and statuses', function () {
    $buyer = User::factory()->create();
    $inactive = User::factory()->inactive()->create();
    $suspended = User::factory()->suspended()->create();
    $publisher = User::factory()->publisher()->create();
    $admin = User::factory()->admin()->create();

    expect($buyer->role)->toBe(UserRole::Buyer)
        ->and($buyer->status)->toBe(AccountStatus::Active)
        ->and($inactive->status)->toBe(AccountStatus::Inactive)
        ->and($suspended->status)->toBe(AccountStatus::Suspended)
        ->and($publisher->role)->toBe(UserRole::Publisher)
        ->and($admin->role)->toBe(UserRole::Admin);
});

it('creates book states from the approved enum only', function () {
    expect(Book::factory()->create()->status)->toBe(BookStatus::Published)
        ->and(Book::factory()->draft()->create()->status)->toBe(BookStatus::Draft)
        ->and(Book::factory()->takenDown()->create()->status)->toBe(BookStatus::TakenDown)
        ->and(Book::factory()->archived()->create()->status)->toBe(BookStatus::Archived);
});

it('creates publisher approval states', function () {
    expect(PublisherProfile::factory()->approved()->create()->status)->toBe(PublisherStatus::Approved)
        ->and(PublisherProfile::factory()->pending()->create()->status)->toBe(PublisherStatus::Pending)
        ->and(PublisherProfile::factory()->rejected()->create()->status)->toBe(PublisherStatus::Rejected);
});

it('creates payment states without fulfilling an order', function () {
    $order = Order::factory()->withTotals(45000)->create();

    $payment = Payment::factory()->paid()->for($order)->create();
    $order->refresh();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->amount)->toBe(45000)
        ->and($order->status->value)->toBe('awaiting_payment')
        ->and($order->paid_at)->toBeNull()
        ->and(BookEntitlement::query()->count())->toBe(0)
        ->and(PublisherEarning::query()->count())->toBe(0);
});

it('honours explicit parent relationships instead of creating new ones', function () {
    $publisher = PublisherProfile::factory()->create();
    $book = Book::factory()->for($publisher, 'publisherProfile')->create();
    $buyer = User::factory()->create();
    $order = Order::factory()->for($buyer, 'buyer')->withTotals(45000)->create();

    expect($book->publisher_profile_id)->toBe($publisher->id)
        ->and($order->buyer_user_id)->toBe($buyer->id);

    $item = OrderItem::factory()->for($order)->for($book)->create();

    expect($item->publisher_profile_id)->toBe($publisher->id)
        ->and($item->book_title)->toBe($book->title)
        ->and($item->unit_price)->toBe($book->price)
        ->and($order->fresh()->total)->toBe(45000);

    $payment = Payment::factory()->for($order)->create();
    expect($payment->amount)->toBe(45000);

    $bookmark = Bookmark::factory()->for($buyer)->for($book)->create();
    expect($bookmark->user_id)->toBe($buyer->id)
        ->and($bookmark->book_id)->toBe($book->id);
});

it('keeps money relationships consistent', function () {
    $order = Order::factory()->withTotals(100000, 5000, 2000)->create();

    expect($order->total)->toBe(97000);

    $book = Book::factory()->create(['price' => 42000]);
    $item = OrderItem::factory()->for($order)->for($book)->create();

    expect($item->subtotal)->toBe(42000)
        ->and($item->unit_price)->toBe(42000);

    $earning = PublisherEarning::factory()->for($item, 'orderItem')->create();

    expect($earning->gross_amount)->toBe(42000)
        ->and($earning->platform_fee_amount)->toBe(0)
        ->and($earning->net_amount)->toBe(42000)
        ->and($earning->net_amount)->toBe($earning->gross_amount - $earning->platform_fee_amount);
});

it('keeps the review reply publisher tied to the reviewed book', function () {
    $publisher = PublisherProfile::factory()->create();
    $book = Book::factory()->for($publisher, 'publisherProfile')->create();
    $review = Review::factory()->for($book)->create();

    $reply = ReviewReply::factory()->for($review)->create();

    expect($reply->publisher_profile_id)->toBe($publisher->id);
});

it('does not send mail or queue work while creating factories', function () {
    Mail::fake();
    Queue::fake();

    User::factory()->create();
    PaymentNotification::factory()->create();

    Mail::assertNothingSent();
    Queue::assertNothingPushed();
});
