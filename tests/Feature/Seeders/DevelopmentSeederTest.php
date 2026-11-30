<?php

use App\Enums\AccountStatus;
use App\Enums\BookStatus;
use App\Enums\EarningStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PublisherStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Enums\WithdrawalStatus;
use App\Models\AdminAuditLog;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\Cart;
use App\Models\ContentReport;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\User;
use App\Models\Withdrawal;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataConflict;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Seeders\Concerns\SeedsDevelopmentData;

uses(RefreshDatabase::class, SeedsDevelopmentData::class);

beforeEach(function () {
    $this->freezeDevelopmentClock();
});

afterEach(function () {
    $this->releaseDevelopmentClock();
});

it('creates the complete supported development dataset on first run', function () {
    $this->seedDevelopmentData();

    expect(User::query()->count())->toBe(13)
        ->and(PublisherProfile::query()->count())->toBe(6)
        ->and(Book::query()->count())->toBe(16)
        ->and(Book::query()->where('status', BookStatus::Published)->count())->toBe(12)
        ->and(Order::query()->count())->toBe(10)
        ->and(OrderItem::query()->count())->toBe(11)
        ->and(Payment::query()->count())->toBe(12)
        ->and(BookEntitlement::query()->count())->toBe(6)
        ->and(PublisherEarning::query()->count())->toBe(6)
        ->and(Withdrawal::query()->count())->toBe(5)
        ->and(Review::query()->count())->toBe(5)
        ->and(ReviewReply::query()->count())->toBe(1)
        ->and(ContentReport::query()->count())->toBe(2)
        ->and(Event::query()->count())->toBe(5)
        ->and(NewsArticle::query()->count())->toBe(4)
        ->and(AdminAuditLog::query()->count())->toBe(7);
});

it('provides the documented development identities and states', function () {
    $this->seedDevelopmentData();

    $buyerA = User::query()->where('email', DevelopmentData::BUYER_A_EMAIL)->firstOrFail();
    $buyerInactive = User::query()->where('email', DevelopmentData::BUYER_INACTIVE_EMAIL)->firstOrFail();
    $buyerSuspended = User::query()->where('email', DevelopmentData::BUYER_SUSPENDED_EMAIL)->firstOrFail();
    $buyerUnverified = User::query()->where('email', DevelopmentData::BUYER_UNVERIFIED_EMAIL)->firstOrFail();
    $admin = User::query()->where('email', DevelopmentData::ADMIN_EMAIL)->firstOrFail();

    expect($buyerA->role)->toBe(UserRole::Buyer)
        ->and($buyerA->status)->toBe(AccountStatus::Active)
        ->and($buyerA->buyerProfile)->not->toBeNull()
        ->and($buyerInactive->status)->toBe(AccountStatus::Inactive)
        ->and($buyerSuspended->status)->toBe(AccountStatus::Suspended)
        ->and($buyerUnverified->email_verified_at)->toBeNull()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and(PublisherProfile::query()->where('slug', DevelopmentData::PUBLISHER_A_SLUG)->firstOrFail()->status)->toBe(PublisherStatus::Approved)
        ->and(PublisherProfile::query()->where('slug', DevelopmentData::PUBLISHER_PENDING_SLUG)->firstOrFail()->status)->toBe(PublisherStatus::Pending)
        ->and(PublisherProfile::query()->where('slug', DevelopmentData::PUBLISHER_REJECTED_SLUG)->firstOrFail()->status)->toBe(PublisherStatus::Rejected);
});

it('keeps every paid order connected to a paid payment, entitlements and earnings', function () {
    $this->seedDevelopmentData();

    $paidOrders = Order::query()->where('status', OrderStatus::Paid)->get();
    expect($paidOrders)->toHaveCount(5);

    foreach ($paidOrders as $order) {
        $items = $order->items()->get();

        expect($items)->not->toBeEmpty()
            ->and($order->payments()->where('status', PaymentStatus::Paid)->count())->toBe(1)
            ->and($order->total)->toBe($items->sum('subtotal'))
            ->and($order->total)->toBe($order->subtotal - $order->discount_total + $order->service_fee);

        foreach ($items as $item) {
            $entitlement = BookEntitlement::query()
                ->where('user_id', $order->buyer_user_id)
                ->where('book_id', $item->book_id)
                ->first();

            expect($entitlement)->not->toBeNull()
                ->and($entitlement->order_item_id)->toBe($item->id);

            $earning = PublisherEarning::query()->where('order_item_id', $item->id)->firstOrFail();

            expect($earning->publisher_profile_id)->toBe($item->publisher_profile_id)
                ->and($earning->gross_amount)->toBe($item->subtotal)
                ->and($earning->net_amount)->toBe($earning->gross_amount - $earning->platform_fee_amount)
                ->and($earning->platform_fee_amount)->toBe(0);
        }

        $payment = $order->payments()->where('status', PaymentStatus::Paid)->firstOrFail();
        expect($payment->amount)->toBe($order->total);
    }
});

it('never grants entitlements or earnings for non-paid orders', function () {
    $this->seedDevelopmentData();

    $unpaidOrders = Order::query()->whereIn('status', [
        OrderStatus::AwaitingPayment,
        OrderStatus::Expired,
        OrderStatus::Cancelled,
    ])->get();

    expect($unpaidOrders)->not->toBeEmpty();

    foreach ($unpaidOrders as $order) {
        $itemIds = $order->items()->pluck('id');

        expect(BookEntitlement::query()->whereIn('order_item_id', $itemIds)->count())->toBe(0)
            ->and(PublisherEarning::query()->whereIn('order_item_id', $itemIds)->count())->toBe(0);
    }
});

it('preserves a historical order price snapshot', function () {
    $this->seedDevelopmentData();

    $book = Book::query()->where('slug', DevelopmentData::BOOK_JEJAK_SEJARAH)->firstOrFail();
    $order = Order::query()->where('reference', DevelopmentData::ORDER_MULTI_PUBLISHER)->firstOrFail();
    $item = OrderItem::query()->where('order_id', $order->id)->where('book_id', $book->id)->firstOrFail();

    expect($book->price)->toBe(52000)
        ->and($item->unit_price)->toBe(DevelopmentData::HISTORICAL_BOOK_PRICE)
        ->and($item->subtotal)->toBe(DevelopmentData::HISTORICAL_BOOK_PRICE);
});

it('provides a multi-publisher order with correct attribution', function () {
    $this->seedDevelopmentData();

    $order = Order::query()->where('reference', DevelopmentData::ORDER_MULTI_PUBLISHER)->firstOrFail();
    $publishers = $order->items()->pluck('publisher_profile_id')->unique();

    expect($publishers)->toHaveCount(2)
        ->and($order->items()->count())->toBe(2);
});

it('provides cart scenarios with published books and correct ownership', function () {
    $this->seedDevelopmentData();

    $buyerA = User::query()->where('email', DevelopmentData::BUYER_A_EMAIL)->firstOrFail();
    $buyerB = User::query()->where('email', DevelopmentData::BUYER_B_EMAIL)->firstOrFail();
    $buyerEmpty = User::query()->where('email', DevelopmentData::BUYER_EMPTY_EMAIL)->firstOrFail();

    $cartA = Cart::query()->where('user_id', $buyerA->id)->firstOrFail();
    $cartB = Cart::query()->where('user_id', $buyerB->id)->firstOrFail();
    $cartEmpty = Cart::query()->where('user_id', $buyerEmpty->id)->firstOrFail();

    expect($cartA->items()->count())->toBe(2)
        ->and($cartB->items()->count())->toBe(1)
        ->and($cartEmpty->items()->count())->toBe(0)
        ->and($cartA->items()->with('book')->get()->every(fn ($item) => $item->book->status === BookStatus::Published))->toBeTrue()
        ->and($cartA->items()->with('book')->get()->pluck('book.publisher_profile_id')->unique())->toHaveCount(2);
});

it('provides the payment retry and lifecycle scenarios', function () {
    $this->seedDevelopmentData();

    $retry = Order::query()->where('reference', DevelopmentData::ORDER_RETRY)->firstOrFail();
    $statuses = $retry->payments()->orderBy('id')->pluck('status')->map->value->all();

    expect($statuses)->toBe(['failed', 'expired', 'pending']);

    expect(Order::query()->where('reference', DevelopmentData::ORDER_EXPIRED)->firstOrFail()->status)->toBe(OrderStatus::Expired)
        ->and(Order::query()->where('reference', DevelopmentData::ORDER_CANCELLED)->firstOrFail()->status)->toBe(OrderStatus::Cancelled)
        ->and(Payment::query()->where('merchant_reference', DevelopmentData::PAYMENT_FAILED)->firstOrFail()->status)->toBe(PaymentStatus::Failed)
        ->and(Payment::query()->where('merchant_reference', DevelopmentData::PAYMENT_EXPIRED)->firstOrFail()->status)->toBe(PaymentStatus::Expired)
        ->and(Payment::query()->where('merchant_reference', DevelopmentData::PAYMENT_PENDING)->firstOrFail()->expires_at->isAfter(now()))->toBeTrue()
        ->and(Payment::query()->where('merchant_reference', DevelopmentData::PAYMENT_RETRY_PENDING)->firstOrFail()->expires_at->isAfter(now()))->toBeTrue();
});

it('keeps the synthetic payment notification honest', function () {
    $this->seedDevelopmentData();

    $notification = PaymentNotification::query()->firstOrFail();

    expect($notification->signature_verified)->toBeFalse()
        ->and($notification->processing_result)->toBe('seeded')
        ->and($notification->gross_amount)->toBe(
            Payment::query()->where('merchant_reference', DevelopmentData::PAYMENT_PAID)->firstOrFail()->amount,
        );
});

it('provides empty library and cross-buyer ownership scenarios', function () {
    $this->seedDevelopmentData();

    $buyerA = User::query()->where('email', DevelopmentData::BUYER_A_EMAIL)->firstOrFail();
    $buyerB = User::query()->where('email', DevelopmentData::BUYER_B_EMAIL)->firstOrFail();
    $buyerEmpty = User::query()->where('email', DevelopmentData::BUYER_EMPTY_EMAIL)->firstOrFail();

    expect($buyerA->entitlements()->count())->toBe(4)
        ->and($buyerB->entitlements()->count())->toBe(2)
        ->and($buyerEmpty->entitlements()->count())->toBe(0)
        ->and(BookEntitlement::query()->where('user_id', $buyerB->id)->whereHas('book', fn ($q) => $q->where('publisher_profile_id', $buyerA->id))->count())->toBe(0);

    $ownedByA = $buyerA->entitlements()->pluck('book_id');
    $ownedByB = $buyerB->entitlements()->pluck('book_id');

    expect($ownedByA->intersect($ownedByB))->toHaveCount(1); // both bought Laskar Aksara Pasundan on purpose
});

it('provides reading progress and bookmark scenarios', function () {
    $this->seedDevelopmentData();

    $buyerA = User::query()->where('email', DevelopmentData::BUYER_A_EMAIL)->firstOrFail();
    $buyerB = User::query()->where('email', DevelopmentData::BUYER_B_EMAIL)->firstOrFail();

    expect($buyerA->refresh()->entitlements()->count())->toBe(4)
        ->and(Bookmark::query()->where('user_id', $buyerA->id)->count())->toBe(2)
        ->and(Bookmark::query()->where('user_id', $buyerB->id)->count())->toBe(1);

    $completed = $buyerA->entitlements()->with('book')->get()
        ->first(fn ($entitlement) => $entitlement->book->slug === DevelopmentData::BOOK_LASKAR);

    expect($completed)->not->toBeNull();
});

it('provides review eligibility and moderation scenarios', function () {
    $this->seedDevelopmentData();

    foreach (Review::query()->with(['user', 'book'])->get() as $review) {
        expect(BookEntitlement::query()
            ->where('user_id', $review->user_id)
            ->where('book_id', $review->book_id)
            ->where('status', 'active')
            ->exists())->toBeTrue();
    }

    $hidden = Review::query()->where('status', ReviewStatus::Hidden)->firstOrFail();
    $replied = Review::query()->whereHas('reply')->firstOrFail();

    expect($hidden->status)->toBe(ReviewStatus::Hidden)
        ->and($replied->reply->publisher_profile_id)->toBe($replied->book->publisher_profile_id)
        ->and(ContentReport::query()->where('status', ReportStatus::Pending)->count())->toBe(1)
        ->and(ContentReport::query()->where('status', ReportStatus::Actioned)->count())->toBe(1);
});

it('provides agenda and news lifecycle scenarios with valid timestamps', function () {
    $this->seedDevelopmentData();

    foreach (Event::query()->get() as $event) {
        expect($event->ends_at === null || $event->ends_at->greaterThanOrEqualTo($event->starts_at))->toBeTrue();
    }

    expect(Event::query()->where('status', 'published')->where('starts_at', '>', now())->exists())->toBeTrue()
        ->and(Event::query()->where('status', 'draft')->exists())->toBeTrue()
        ->and(Event::query()->where('status', 'archived')->exists())->toBeTrue()
        ->and(NewsArticle::query()->where('status', 'published')->distinct()->count('published_at'))->toBeGreaterThan(1)
        ->and(NewsArticle::query()->where('status', 'draft')->exists())->toBeTrue();
});

it('is repeatable without duplicating business effects', function () {
    $this->seedDevelopmentData();

    $before = [
        'users' => User::query()->count(),
        'orders' => Order::query()->count(),
        'payments' => Payment::query()->count(),
        'entitlements' => BookEntitlement::query()->count(),
        'earnings' => PublisherEarning::query()->count(),
        'withdrawals' => Withdrawal::query()->count(),
        'reviews' => Review::query()->count(),
        'audit' => AdminAuditLog::query()->count(),
    ];

    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->count())->toBe($before['users'])
        ->and(Order::query()->count())->toBe($before['orders'])
        ->and(Payment::query()->count())->toBe($before['payments'])
        ->and(BookEntitlement::query()->count())->toBe($before['entitlements'])
        ->and(PublisherEarning::query()->count())->toBe($before['earnings'])
        ->and(Withdrawal::query()->count())->toBe($before['withdrawals'])
        ->and(Review::query()->count())->toBe($before['reviews'])
        ->and(AdminAuditLog::query()->count())->toBe($before['audit']);
});

it('preserves developer modifications and changed passwords on rerun', function () {
    $this->seedDevelopmentData();

    $buyer = User::query()->where('email', DevelopmentData::BUYER_A_EMAIL)->firstOrFail();
    $buyer->name = 'Nama Diubah Developer';
    $buyer->password = 'changed-by-developer';
    $buyer->save();

    $profile = $buyer->buyerProfile;
    $profile->phone = '081299998888';
    $profile->save();

    $this->seed(DevelopmentSeeder::class);

    $buyer->refresh();

    expect($buyer->name)->toBe('Nama Diubah Developer')
        ->and($buyer->buyerProfile->phone)->toBe('081299998888')
        ->and(Hash::check('changed-by-developer', $buyer->password))->toBeTrue()
        ->and(Hash::check($this->developmentPassword(), $buyer->password))->toBeFalse();
});

it('resets credentials only when explicitly configured', function () {
    $this->seedDevelopmentData();

    $buyer = User::query()->where('email', DevelopmentData::BUYER_A_EMAIL)->firstOrFail();
    $buyer->password = 'changed-by-developer';
    $buyer->save();

    config(['development-data.reset_credentials' => true]);
    $this->seed(DevelopmentSeeder::class);

    $buyer->refresh();

    expect(Hash::check($this->developmentPassword(), $buyer->password))->toBeTrue();
});

it('refuses to adopt an unrelated record that uses a stable identity', function () {
    User::factory()->create([
        'email' => DevelopmentData::BUYER_A_EMAIL,
        'role' => UserRole::Admin,
        'password' => 'some-other-password',
    ]);

    $this->configureDevelopmentSeed();

    expect(fn () => $this->seed(DevelopmentSeeder::class))
        ->toThrow(DevelopmentDataConflict::class);

    expect(Book::query()->count())->toBe(0);
});

it('does not seed payment success into a pending order through the factory', function () {
    $this->seedDevelopmentData();

    $pendingOrder = Order::query()->where('reference', DevelopmentData::ORDER_AWAITING)->firstOrFail();

    expect($pendingOrder->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($pendingOrder->paid_at)->toBeNull()
        ->and($pendingOrder->payments()->where('status', PaymentStatus::Paid)->count())->toBe(0);
});

it('keeps withdrawal and earning lifecycle semantics consistent', function () {
    $this->seedDevelopmentData();

    $completed = Withdrawal::query()->where('status', WithdrawalStatus::Completed)->firstOrFail();
    $requested = Withdrawal::query()->where('status', WithdrawalStatus::Requested)->firstOrFail();
    $approved = Withdrawal::query()->where('status', WithdrawalStatus::Approved)->firstOrFail();
    $rejected = Withdrawal::query()->where('status', WithdrawalStatus::Rejected)->firstOrFail();

    expect($completed->proof_path)->not->toBeNull()
        ->and($completed->completed_at)->not->toBeNull()
        ->and($completed->histories()->count())->toBe(4)
        ->and($requested->histories()->count())->toBe(1)
        ->and($approved->histories()->count())->toBe(3)
        ->and($rejected->rejection_reason)->not->toBeNull()
        ->and($rejected->histories()->count())->toBe(3)
        ->and(PublisherEarning::query()->where('status', EarningStatus::Withdrawn)->count())->toBe(1)
        ->and(PublisherEarning::query()->where('status', EarningStatus::Reserved)->count())->toBe(3)
        ->and(PublisherEarning::query()->where('status', EarningStatus::Available)->count())->toBe(2);

    foreach (PublisherEarning::query()->where('status', EarningStatus::Withdrawn)->get() as $earning) {
        expect($earning->withdrawal_id)->not->toBeNull();
    }
});

it('keeps bookmark ownership with the entitled buyer only', function () {
    $this->seedDevelopmentData();

    foreach (Bookmark::query()->get() as $bookmark) {
        $exists = BookEntitlement::query()
            ->where('user_id', $bookmark->user_id)
            ->where('book_id', $bookmark->book_id)
            ->where('status', 'active')
            ->exists();

        expect($exists)->toBeTrue();
    }
});
