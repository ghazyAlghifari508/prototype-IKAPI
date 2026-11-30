<?php

namespace Database\Seeders\Development;

use App\Enums\EntitlementStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Models\BookEntitlement;
use App\Models\ContentReport;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\ReviewReply;
use Carbon\CarbonImmutable;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Reviews are seeded only for buyers holding an active entitlement (I-14) and
 * always carry the paid order item they came from. Publisher replies come from
 * the publisher that owns the reviewed book.
 */
class ReviewsAndModerationSeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $now = DevelopmentData::referenceTime();
        $admin = $this->userByEmail(DevelopmentData::ADMIN_EMAIL);

        DB::transaction(function () use ($now, $admin): void {
            $reviews = [];

            foreach ($this->reviews() as $spec) {
                $reviews[$spec['buyer'].'|'.$spec['book']] = $this->ensureReview($spec, $now);

                if ($spec['reply'] !== null) {
                    $this->ensureReply($reviews[$spec['buyer'].'|'.$spec['book']], $spec['reply'], $now);
                }
            }

            $this->ensureBookReport($now);
            $this->ensureReviewReport($reviews, $now, $admin->id);
        });
    }

    /**
     * @param  array{buyer: string, book: string, order: string, rating: int, status: ReviewStatus, comment: string, published_days_ago: ?int, reply: ?array{body: string, days_ago: int}}  $spec
     */
    private function ensureReview(array $spec, CarbonImmutable $now): Review
    {
        $user = $this->userByEmail($spec['buyer']);
        $book = $this->bookBySlug($spec['book']);
        $order = $this->orderByReference($spec['order']);

        if (! BookEntitlement::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->where('status', EntitlementStatus::Active)
            ->exists()) {
            $this->conflict("Review {$spec['buyer']}/{$spec['book']} requires an active entitlement.");
        }

        $item = OrderItem::query()
            ->where('order_id', $order->id)
            ->where('book_id', $book->id)
            ->first();

        if ($item === null) {
            $this->conflict("Review source order [{$spec['order']}] has no item for [{$spec['book']}].");
        }

        $review = Review::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->first();

        if ($review !== null) {
            return $review;
        }

        $publishedAt = $spec['published_days_ago'] === null ? null : $now->subDays($spec['published_days_ago']);

        return Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'order_item_id' => $item->id,
            'rating' => $spec['rating'],
            'comment' => $spec['comment'],
            'status' => $spec['status'],
            'published_at' => $publishedAt,
            'created_at' => $publishedAt ?? $now,
            'updated_at' => $publishedAt ?? $now,
        ]);
    }

    /**
     * @param  array{body: string, days_ago: int}  $spec
     */
    private function ensureReply(Review $review, array $spec, CarbonImmutable $now): void
    {
        if (ReviewReply::query()->where('review_id', $review->id)->exists()) {
            return;
        }

        $publisherId = $review->book()->value('publisher_profile_id');

        if ($publisherId === null) {
            $this->conflict("Review #{$review->id} has no book publisher to reply as.");
        }

        ReviewReply::factory()->create([
            'review_id' => $review->id,
            'publisher_profile_id' => $publisherId,
            'body' => $spec['body'],
            'created_at' => $now->subDays($spec['days_ago']),
            'updated_at' => $now->subDays($spec['days_ago']),
        ]);
    }

    private function ensureBookReport(CarbonImmutable $now): void
    {
        $reporter = $this->userByEmail(DevelopmentData::BUYER_B_EMAIL);
        $book = $this->bookBySlug(DevelopmentData::BOOK_TAKEN_DOWN);

        $exists = ContentReport::query()
            ->where('reporter_user_id', $reporter->id)
            ->where('target_type', 'book')
            ->where('target_id', $book->id)
            ->exists();

        if ($exists) {
            return;
        }

        ContentReport::factory()->forBook($book)->create([
            'reporter_user_id' => $reporter->id,
            'reason' => 'inappropriate',
            'details' => 'Laporan sintetis untuk antrean moderasi buku.',
            'status' => ReportStatus::Pending,
            'created_at' => $now->subDay(),
            'updated_at' => $now->subDay(),
        ]);
    }

    /**
     * @param  array<string, Review>  $reviews
     */
    private function ensureReviewReport(array $reviews, CarbonImmutable $now, int $adminId): void
    {
        $review = $reviews[DevelopmentData::BUYER_B_EMAIL.'|'.DevelopmentData::BOOK_BUMI_PARAHYANGAN] ?? null;

        if ($review === null) {
            $this->conflict('The hidden review report needs the seeded Buyer B review.');
        }

        $reporter = $this->userByEmail(DevelopmentData::BUYER_A_EMAIL);

        $exists = ContentReport::query()
            ->where('reporter_user_id', $reporter->id)
            ->where('target_type', 'review')
            ->where('target_id', $review->id)
            ->exists();

        if ($exists) {
            return;
        }

        ContentReport::factory()->forReview($review)->create([
            'reporter_user_id' => $reporter->id,
            'reason' => 'inappropriate',
            'details' => 'Ulasan sintetis yang telah ditindaklanjuti admin.',
            'status' => ReportStatus::Actioned,
            'handled_by_user_id' => $adminId,
            'handled_at' => $now->subHours(12),
            'created_at' => $now->subDay(),
            'updated_at' => $now->subHours(12),
        ]);
    }

    /**
     * @return array<int, array{buyer: string, book: string, order: string, rating: int, status: ReviewStatus, comment: string, published_days_ago: ?int, reply: ?array{body: string, days_ago: int}}>
     */
    private function reviews(): array
    {
        return [
            [
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'book' => DevelopmentData::BOOK_LASKAR,
                'order' => DevelopmentData::ORDER_PAID,
                'rating' => 5,
                'status' => ReviewStatus::Published,
                'comment' => 'Kisah penyelamatan naskah kuno yang memikat dan sarat nilai historis Jawa Barat. Format web reader membuat naskah panjang tetap nyaman dibaca.',
                'published_days_ago' => 28,
                'reply' => [
                    'body' => 'Terima kasih atas apresiasinya. Semoga buku ini memperluas minat pembaca pada naskah Sunda kuno.',
                    'days_ago' => 27,
                ],
            ],
            [
                'buyer' => DevelopmentData::BUYER_B_EMAIL,
                'book' => DevelopmentData::BOOK_LASKAR,
                'order' => DevelopmentData::ORDER_SECOND_REVIEW,
                'rating' => 4,
                'status' => ReviewStatus::Published,
                'comment' => 'Latar sejarahnya kuat dan alurnya mudah diikuti. Beberapa istilah filologi perlu catatan kaki tambahan.',
                'published_days_ago' => 18,
                'reply' => null,
            ],
            [
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'book' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER,
                'order' => DevelopmentData::ORDER_MULTI_PUBLISHER,
                'rating' => 4,
                'status' => ReviewStatus::Published,
                'comment' => 'Rujukan yang baik untuk memahami silih asah, silih asih, dan silih asuh dalam praktik pendidikan.',
                'published_days_ago' => 8,
                'reply' => null,
            ],
            [
                'buyer' => DevelopmentData::BUYER_B_EMAIL,
                'book' => DevelopmentData::BOOK_BUMI_PARAHYANGAN,
                'order' => DevelopmentData::ORDER_OTHER_BUYER,
                'rating' => 3,
                'status' => ReviewStatus::Hidden,
                'comment' => 'Ulasan contoh yang disembunyikan moderator untuk pengujian visibilitas.',
                'published_days_ago' => 13,
                'reply' => null,
            ],
            [
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'book' => DevelopmentData::BOOK_WIRAUSAHA,
                'order' => DevelopmentData::ORDER_AVAILABLE_EARNING,
                'rating' => 5,
                'status' => ReviewStatus::Published,
                'comment' => 'Kerangka praktis yang langsung bisa dipakai untuk memetakan kanal penjualan buku digital.',
                'published_days_ago' => 2,
                'reply' => null,
            ],
        ];
    }
}
