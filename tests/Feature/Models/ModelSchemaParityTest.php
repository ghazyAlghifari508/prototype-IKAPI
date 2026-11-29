<?php

use App\Enums\AccountStatus;
use App\Enums\BookStatus;
use App\Enums\ContentStatus;
use App\Enums\EarningStatus;
use App\Enums\EntitlementStatus;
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
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

$models = [
    User::class => 'users',
    BuyerProfile::class => 'buyer_profiles',
    PublisherProfile::class => 'publisher_profiles',
    PublisherVerification::class => 'publisher_verifications',
    PublisherBankAccount::class => 'publisher_bank_accounts',
    Category::class => 'categories',
    Book::class => 'books',
    Cart::class => 'carts',
    CartItem::class => 'cart_items',
    Order::class => 'orders',
    OrderItem::class => 'order_items',
    Payment::class => 'payments',
    PaymentNotification::class => 'payment_notifications',
    BookEntitlement::class => 'book_entitlements',
    ReadingProgress::class => 'reading_progress',
    Bookmark::class => 'bookmarks',
    Review::class => 'reviews',
    ReviewReply::class => 'review_replies',
    ContentReport::class => 'content_reports',
    AdminAuditLog::class => 'admin_audit_logs',
    PublisherEarning::class => 'publisher_earnings',
    Withdrawal::class => 'withdrawals',
    WithdrawalStatusHistory::class => 'withdrawal_status_histories',
    Event::class => 'events',
    NewsArticle::class => 'news_articles',
];

it('maps every model to an existing finalized table', function () use ($models) {
    foreach ($models as $class => $table) {
        $model = new $class;

        expect($model->getTable())->toBe($table, "{$class} table mismatch")
            ->and(Schema::hasTable($model->getTable()))->toBeTrue("Missing table {$table}");
    }
});

it('only declares fillable and cast attributes that exist in the schema', function () use ($models) {
    foreach ($models as $class => $table) {
        $model = new $class;
        $columns = Schema::getColumnListing($table);

        foreach ($model->getFillable() as $attribute) {
            expect(in_array($attribute, $columns, true))->toBeTrue("{$class} fillable [{$attribute}] is not a column of {$table}");
        }

        $casts = $model->getCasts();
        foreach (array_keys($casts) as $attribute) {
            if ($attribute === $model->getKeyName()) {
                continue;
            }
            expect(in_array($attribute, $columns, true))->toBeTrue("{$class} cast [{$attribute}] is not a column of {$table}");
        }
    }
});

it('uses timestamps that match the implemented schema', function () {
    // Tables with only created_at.
    foreach ([PaymentNotification::class, Bookmark::class, WithdrawalStatusHistory::class, AdminAuditLog::class] as $class) {
        $model = new $class;
        expect($model::UPDATED_AT)->toBeNull("{$class} must not write updated_at");
    }

    // Tables with created_at + updated_at.
    foreach ([Book::class, Order::class, Payment::class, Review::class, Withdrawal::class] as $class) {
        expect($class::UPDATED_AT)->toBe('updated_at');
    }
});

it('does not use soft deletion anywhere', function () use ($models) {
    foreach ($models as $class => $table) {
        $traits = class_uses_recursive($class);

        expect(in_array(SoftDeletes::class, $traits, true))
            ->toBeFalse("{$class} must not use SoftDeletes without deleted_at");
    }
});

it('exposes exactly the twelve shared enums as casts where designed', function () {
    expect((new User)->getCasts()['role'])->toBe(UserRole::class)
        ->and((new User)->getCasts()['status'])->toBe(AccountStatus::class)
        ->and((new Book)->getCasts()['status'])->toBe(BookStatus::class)
        ->and((new Order)->getCasts()['status'])->toBe(OrderStatus::class)
        ->and((new Payment)->getCasts()['status'])->toBe(PaymentStatus::class)
        ->and((new BookEntitlement)->getCasts()['status'])->toBe(EntitlementStatus::class)
        ->and((new Withdrawal)->getCasts()['status'])->toBe(WithdrawalStatus::class)
        ->and((new Review)->getCasts()['status'])->toBe(ReviewStatus::class)
        ->and((new ContentReport)->getCasts()['status'])->toBe(ReportStatus::class)
        ->and((new PublisherEarning)->getCasts()['status'])->toBe(EarningStatus::class)
        ->and((new Event)->getCasts()['status'])->toBe(ContentStatus::class)
        ->and((new NewsArticle)->getCasts()['status'])->toBe(ContentStatus::class)
        ->and((new PublisherProfile)->getCasts()['status'])->toBe(PublisherStatus::class);
});
