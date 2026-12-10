<?php

namespace App\Support\Reviews;

use App\Enums\EntitlementStatus;
use App\Enums\ReviewStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * C-19 ReviewOperations (owner: Falih): one review per buyer per book.
 *
 * The caller must already have confirmed that the buyer holds an active entitlement for the book
 * (ReaderAccess). Everything else - the order item, the status and the publish time - is decided
 * here and never taken from the browser.
 *
 * Not implemented on purpose (open requirements, falih.md section 15):
 *  - the 4-dimension evaluation (D-11): the schema and the contract carry a single 1-5 rating;
 *  - the "smart" content filter: no rule has been approved. Comments are stored as plain text and
 *    must always be rendered escaped.
 */
final class ReviewOperations
{
    /** Longest comment accepted. The column is TEXT; this keeps the page and moderation queue sane. */
    public const COMMENT_MAX_LENGTH = 1000;

    /** Indonesian month names, so the history page date does not depend on installed locale data. */
    private const MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /**
     * @throws ReviewAlreadyExists when the buyer has already reviewed this book
     */
    public function create(User $buyer, Book $book, int $rating, ?string $comment): Review
    {
        $existing = Review::query()->where('user_id', $buyer->id)->where('book_id', $book->id)->exists();

        if ($existing) {
            throw new ReviewAlreadyExists;
        }

        $orderItemId = BookEntitlement::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->where('status', EntitlementStatus::Active)
            ->value('order_item_id');

        try {
            $review = Review::query()->create([
                'user_id' => $buyer->id,
                'book_id' => $book->id,
                'order_item_id' => $orderItemId,
                'rating' => $rating,
                'comment' => $this->clean($comment),
                'published_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two submissions raced: the unique key kept a single review.
            throw new ReviewAlreadyExists;
        }

        // `status` is not mass-assignable; the column default is "published".
        return $review->refresh();
    }

    /**
     * Idempotent edit. The moderation status is never touched here: editing a hidden review does
     * not republish it.
     */
    public function update(Review $review, int $rating, ?string $comment): Review
    {
        $review->forceFill([
            'rating' => $rating,
            'comment' => $this->clean($comment),
        ])->save();

        return $review;
    }

    /**
     * Physical delete of the author's own review. A publisher reply attached to it goes with it
     * (foreign key cascade). Moderation never uses this: moderators change `status` instead (C-21).
     */
    public function delete(Review $review): void
    {
        $review->delete();
    }

    /**
     * Public rating summary of one book. Only `published` reviews count: hidden and removed ones
     * never reach the average (C-19, C-21). Count and average come from the same query.
     *
     * @return array{average: float|null, count: int}
     */
    public function summary(Book $book): array
    {
        $query = Review::query()->where('book_id', $book->id)->where('status', ReviewStatus::Published);

        $count = (clone $query)->count();

        return [
            'average' => $count === 0 ? null : round((float) (clone $query)->avg('rating'), 1),
            'count' => $count,
        ];
    }

    /**
     * Shape used by the buyer's review history page.
     *
     * @return array<string, mixed>
     */
    public function present(Review $review): array
    {
        $book = $review->book;
        $when = $review->published_at ?? $review->created_at;
        $date = $when === null ? null : CarbonImmutable::parse($when)->setTimezone('Asia/Jakarta');

        return [
            'id' => $review->id,
            'bookSlug' => $book->slug,
            'title' => $book->title,
            'author' => $book->author_name,
            'cover' => $book->cover_path !== null ? asset('assets/ikapi/'.$book->cover_path) : '',
            'url' => route('books.show', $book->slug),
            'rating' => $review->rating,
            'comment' => (string) ($review->comment ?? ''),
            'date' => $date !== null ? sprintf('%02d %s %d', $date->day, self::MONTHS[$date->month - 1], $date->year) : '',
            'timestamp' => ($date?->getTimestamp() ?? 0) * 1000,
            'status' => $review->status->value,
            // A review removed by a moderator is frozen for its author (ReviewPolicy::update).
            'editable' => $review->status !== ReviewStatus::Removed,
        ];
    }

    /**
     * Trim, and treat an empty string as "rating only".
     */
    private function clean(?string $comment): ?string
    {
        $comment = $comment === null ? null : trim($comment);

        return $comment === '' ? null : $comment;
    }
}
