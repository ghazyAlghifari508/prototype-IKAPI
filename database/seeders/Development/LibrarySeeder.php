<?php

namespace Database\Seeders\Development;

use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReadingProgress;
use App\Models\User;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Entitlements are derived strictly from paid orders and their paid payment.
 * No entitlement exists for a pending, failed, expired or cancelled order.
 */
class LibrarySeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        DB::transaction(function (): void {
            foreach ($this->entitlements() as $spec) {
                $this->ensureEntitlement($spec['buyer'], $spec['order'], $spec['book']);
            }

            foreach ($this->progress() as $spec) {
                $user = $this->userByEmail($spec['buyer']);
                $book = $this->bookBySlug($spec['book']);

                $this->requireEntitlement($user, $book);

                ReadingProgress::query()->firstOrCreate(
                    ['user_id' => $user->id, 'book_id' => $book->id],
                    [
                        'position' => $spec['position'],
                        'progress_percent' => $spec['percent'],
                        'last_read_at' => $spec['last_read_days_ago'] === null
                            ? null
                            : DevelopmentData::referenceTime()->subDays($spec['last_read_days_ago']),
                        'completed_at' => $spec['completed_days_ago'] === null
                            ? null
                            : DevelopmentData::referenceTime()->subDays($spec['completed_days_ago']),
                    ],
                );
            }

            foreach ($this->bookmarks() as $spec) {
                $user = $this->userByEmail($spec['buyer']);
                $book = $this->bookBySlug($spec['book']);

                $this->requireEntitlement($user, $book);

                $exists = Bookmark::query()
                    ->where('user_id', $user->id)
                    ->where('book_id', $book->id)
                    ->where('position', $spec['position'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                Bookmark::factory()->create([
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'position' => $spec['position'],
                    'label' => $spec['label'],
                    'created_at' => DevelopmentData::referenceTime()->subDays($spec['created_days_ago']),
                ]);
            }
        });
    }

    private function ensureEntitlement(string $buyerEmail, string $orderReference, string $bookSlug): void
    {
        $user = $this->userByEmail($buyerEmail);
        $book = $this->bookBySlug($bookSlug);
        $order = $this->orderByReference($orderReference);

        if ($order->status !== OrderStatus::Paid) {
            $this->conflict("Entitlement source order [{$orderReference}] is not paid.");
        }

        if (! $order->payments()->where('status', PaymentStatus::Paid)->exists()) {
            $this->conflict("Entitlement source order [{$orderReference}] has no paid payment.");
        }

        $item = OrderItem::query()
            ->where('order_id', $order->id)
            ->where('book_id', $book->id)
            ->first();

        if ($item === null) {
            $this->conflict("Order [{$orderReference}] has no item for book [{$bookSlug}].");
        }

        $entitlement = BookEntitlement::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->first();

        if ($entitlement !== null) {
            if ($entitlement->order_item_id !== $item->id) {
                $this->warn(sprintf(
                    'Entitlement %s/%s already exists with a different source order item; preserving it.',
                    $buyerEmail,
                    $bookSlug,
                ));
            }

            return;
        }

        BookEntitlement::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'order_item_id' => $item->id,
            'status' => EntitlementStatus::Active,
            'granted_at' => $order->paid_at,
            'revoked_at' => null,
        ]);
    }

    private function requireEntitlement(User $user, Book $book): void
    {
        if (! BookEntitlement::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->where('status', EntitlementStatus::Active)
            ->exists()) {
            $this->conflict("Reader data for {$user->email}/{$book->slug} requires an active entitlement.");
        }
    }

    /**
     * @return array<int, array{buyer: string, order: string, book: string}>
     */
    private function entitlements(): array
    {
        return [
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'order' => DevelopmentData::ORDER_PAID, 'book' => DevelopmentData::BOOK_LASKAR],
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'order' => DevelopmentData::ORDER_MULTI_PUBLISHER, 'book' => DevelopmentData::BOOK_JEJAK_SEJARAH],
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'order' => DevelopmentData::ORDER_MULTI_PUBLISHER, 'book' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER],
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'order' => DevelopmentData::ORDER_AVAILABLE_EARNING, 'book' => DevelopmentData::BOOK_WIRAUSAHA],
            ['buyer' => DevelopmentData::BUYER_B_EMAIL, 'order' => DevelopmentData::ORDER_OTHER_BUYER, 'book' => DevelopmentData::BOOK_BUMI_PARAHYANGAN],
            ['buyer' => DevelopmentData::BUYER_B_EMAIL, 'order' => DevelopmentData::ORDER_SECOND_REVIEW, 'book' => DevelopmentData::BOOK_LASKAR],
        ];
    }

    /**
     * @return array<int, array{buyer: string, book: string, position: string, percent: int, last_read_days_ago: ?int, completed_days_ago: ?int}>
     */
    private function progress(): array
    {
        return [
            // LIB-05: finished book.
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'book' => DevelopmentData::BOOK_LASKAR, 'position' => '100', 'percent' => 100, 'last_read_days_ago' => 20, 'completed_days_ago' => 20],
            // LIB-04: in-progress book.
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'book' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER, 'position' => '42', 'percent' => 45, 'last_read_days_ago' => 3, 'completed_days_ago' => null],
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'book' => DevelopmentData::BOOK_WIRAUSAHA, 'position' => '8', 'percent' => 10, 'last_read_days_ago' => 2, 'completed_days_ago' => null],
            ['buyer' => DevelopmentData::BUYER_B_EMAIL, 'book' => DevelopmentData::BOOK_BUMI_PARAHYANGAN, 'position' => '3', 'percent' => 4, 'last_read_days_ago' => 1, 'completed_days_ago' => null],
        ];
    }

    /**
     * @return array<int, array{buyer: string, book: string, position: string, label: string, created_days_ago: int}>
     */
    private function bookmarks(): array
    {
        return [
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'book' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER, 'position' => '12', 'label' => 'Bab 2: Silih Asah', 'created_days_ago' => 4],
            ['buyer' => DevelopmentData::BUYER_A_EMAIL, 'book' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER, 'position' => '58', 'label' => 'Studi kasus sekolah dasar', 'created_days_ago' => 2],
            ['buyer' => DevelopmentData::BUYER_B_EMAIL, 'book' => DevelopmentData::BOOK_BUMI_PARAHYANGAN, 'position' => '24', 'label' => 'Catatan kondisi alam', 'created_days_ago' => 3],
        ];
    }
}
