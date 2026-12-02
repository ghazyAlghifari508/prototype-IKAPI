<?php

namespace Database\Seeders;

use App\Models\AdminAuditLog;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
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
use Database\Seeders\Development\AdminActivitySeeder;
use Database\Seeders\Development\CartSeeder;
use Database\Seeders\Development\CatalogSeeder;
use Database\Seeders\Development\CommerceSeeder;
use Database\Seeders\Development\ContentSeeder;
use Database\Seeders\Development\FinanceSeeder;
use Database\Seeders\Development\IdentitySeeder;
use Database\Seeders\Development\IkapiMemberSeeder;
use Database\Seeders\Development\LibrarySeeder;
use Database\Seeders\Development\PublisherSeeder;
use Database\Seeders\Development\ReviewsAndModerationSeeder;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Single entry point for the shared development dataset.
 *
 * Explicit invocation only:
 *
 *     php artisan db:seed --class=DevelopmentSeeder
 *
 * Never called by DatabaseSeeder. Everything runs in one transaction: a
 * failure while creating connected commerce/library/finance records rolls the
 * whole development dataset back instead of leaving half a purchase.
 */
class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        DevelopmentDataGuard::ensure();
        $this->assertCredentialConfiguration();

        DB::transaction(function (): void {
            $this->call([
                RegionSeeder::class,
                IkapiMemberSeeder::class,
                IdentitySeeder::class,
                PublisherSeeder::class,
                CatalogSeeder::class,
                CartSeeder::class,
                CommerceSeeder::class,
                LibrarySeeder::class,
                FinanceSeeder::class,
                ReviewsAndModerationSeeder::class,
                ContentSeeder::class,
                AdminActivitySeeder::class,
            ]);
        }, 3);

        $this->reportSummary();
    }

    private function assertCredentialConfiguration(): void
    {
        $password = config('development-data.password');

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException(
                'Development seeding requires DEVELOPMENT_SEED_PASSWORD (local only, at least 12 characters). Nothing was written.',
            );
        }
    }

    private function reportSummary(): void
    {
        if ($this->command === null) {
            return;
        }

        $counts = [
            'users' => User::query()->count(),
            'publisher_profiles' => PublisherProfile::query()->count(),
            'publisher_bank_accounts' => PublisherBankAccount::query()->count(),
            'categories' => Category::query()->count(),
            'books' => Book::query()->count(),
            'carts' => Cart::query()->count(),
            'cart_items' => CartItem::query()->count(),
            'orders' => Order::query()->count(),
            'order_items' => OrderItem::query()->count(),
            'payments' => Payment::query()->count(),
            'payment_notifications' => PaymentNotification::query()->count(),
            'book_entitlements' => BookEntitlement::query()->count(),
            'reading_progress' => ReadingProgress::query()->count(),
            'bookmarks' => Bookmark::query()->count(),
            'reviews' => Review::query()->count(),
            'review_replies' => ReviewReply::query()->count(),
            'content_reports' => ContentReport::query()->count(),
            'publisher_earnings' => PublisherEarning::query()->count(),
            'withdrawals' => Withdrawal::query()->count(),
            'withdrawal_status_histories' => WithdrawalStatusHistory::query()->count(),
            'publisher_verifications' => PublisherVerification::query()->count(),
            'admin_audit_logs' => AdminAuditLog::query()->count(),
            'events' => Event::query()->count(),
            'news_articles' => NewsArticle::query()->count(),
        ];

        $this->command->info('Development dataset is ready on database ['.DB::connection()->getDatabaseName().'].');
        $this->command->table(['Table', 'Rows'], array_map(
            fn (string $table, int $count): array => [$table, $count],
            array_keys($counts),
            array_values($counts),
        ));
    }
}
