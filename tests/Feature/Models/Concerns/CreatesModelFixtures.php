<?php

namespace Tests\Feature\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Tests\Feature\Database\Concerns\CreatesSchemaFixtures;

/**
 * Model-level fixtures layered on top of the B4 schema fixtures.
 *
 * B8 factories do not exist yet, so tests build the minimum valid rows
 * through the query builder and then load them through the models.
 */
trait CreatesModelFixtures
{
    use CreatesSchemaFixtures;

    /**
     * Each publisher gets its own user email so multi-publisher tests stay unique.
     */
    protected function makePublisher(?int $userId = null, string $slug = 'penerbit-test'): int
    {
        return (int) DB::table('publisher_profiles')->insertGetId([
            'user_id' => $userId ?? $this->makeUser("{$slug}@publisher.test.local"),
            'publisher_name' => 'Penerbit Test',
            'slug' => $slug,
        ]);
    }

    protected function makeCart(int $userId): int
    {
        return (int) DB::table('carts')->insertGetId(['user_id' => $userId]);
    }

    protected function makeEntitlement(int $userId, int $bookId, ?int $orderItemId = null, string $status = 'active'): int
    {
        return (int) DB::table('book_entitlements')->insertGetId([
            'user_id' => $userId,
            'book_id' => $bookId,
            'order_item_id' => $orderItemId,
            'status' => $status,
            'granted_at' => now(),
        ]);
    }

    protected function makeEarning(int $publisherId, int $orderItemId, int $gross = 45000, string $status = 'pending'): int
    {
        return (int) DB::table('publisher_earnings')->insertGetId([
            'publisher_profile_id' => $publisherId,
            'order_item_id' => $orderItemId,
            'gross_amount' => $gross,
            'platform_fee_amount' => 0,
            'net_amount' => $gross,
            'status' => $status,
        ]);
    }

    protected function makeReview(int $userId, int $bookId, int $rating = 5, string $status = 'published'): int
    {
        return (int) DB::table('reviews')->insertGetId([
            'user_id' => $userId,
            'book_id' => $bookId,
            'rating' => $rating,
            'comment' => 'Ulasan test',
            'status' => $status,
        ]);
    }

    protected function makeEvent(string $slug = 'agenda-test', int $daysFromNow = 7, string $status = 'draft'): int
    {
        return (int) DB::table('events')->insertGetId([
            'title' => 'Agenda Test',
            'slug' => $slug,
            'starts_at' => now()->addDays($daysFromNow)->toDateTimeString(),
            'status' => $status,
        ]);
    }

    protected function makeArticle(string $slug = 'berita-test', string $status = 'published'): int
    {
        return (int) DB::table('news_articles')->insertGetId([
            'title' => 'Berita Test',
            'slug' => $slug,
            'body' => 'Isi berita',
            'status' => $status,
        ]);
    }
}
