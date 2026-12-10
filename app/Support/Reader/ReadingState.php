<?php

namespace App\Support\Reader;

use App\Models\Book;
use App\Models\Bookmark;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * C-14 ReadingState (owner: Falih): reading position, completion and bookmarks.
 *
 * Every method acts on the buyer passed in by the controller, after ReaderAccess has confirmed an
 * active entitlement. Nothing here trusts a browser-supplied user, and no query reaches another
 * buyer's rows.
 *
 * `position` is a page number for now: the e-book file format is still undecided (falih.md section 15),
 * and plain digits also keep stored values safe to render in the reader's inline handlers. Widen the
 * rule here when the format is chosen.
 */
final class ReadingState
{
    /** Validation rule shared by the progress and bookmark requests. */
    public const POSITION_RULE = 'regex:/^[1-9][0-9]{0,5}$/';

    /**
     * Reject a page beyond the end of the book when its page count is known.
     *
     * @throws ValidationException
     */
    public function assertPositionExists(Book $book, string $position): void
    {
        if ($book->page_count !== null && (int) $position > $book->page_count) {
            throw ValidationException::withMessages([
                'position' => 'Halaman melebihi jumlah halaman buku.',
            ]);
        }
    }

    /**
     * Idempotent last-position upsert. `completed_at` is set the first time the reader reaches 100%
     * and is kept if the buyer later flips back to an earlier page.
     */
    public function saveProgress(User $buyer, Book $book, string $position, int $percent): ReadingProgress
    {
        $this->assertPositionExists($book, $position);

        $now = now();

        $progress = ReadingProgress::query()->firstOrNew([
            'user_id' => $buyer->id,
            'book_id' => $book->id,
        ]);

        $progress->position = $position;
        // The request already validates 0..100; clamp again so this method is safe for any caller
        // (the database also enforces the range with a CHECK constraint).
        $percent = max(0, min(100, $percent));

        $progress->progress_percent = $percent;
        $progress->last_read_at = $now;

        if ($percent >= 100 && $progress->completed_at === null) {
            $progress->completed_at = $now;
        }

        try {
            $progress->save();
        } catch (UniqueConstraintViolationException) {
            // Two tabs created the row at the same moment: update the winner instead.
            $progress = ReadingProgress::query()
                ->where('user_id', $buyer->id)
                ->where('book_id', $book->id)
                ->firstOrFail();
            $progress->forceFill([
                'position' => $position,
                'progress_percent' => $percent,
                'last_read_at' => $now,
            ])->save();
        }

        return $progress;
    }

    public function progressFor(User $buyer, Book $book): ?ReadingProgress
    {
        return ReadingProgress::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->first();
    }

    /**
     * A page can be bookmarked once. The second attempt is reported, not silently merged, so the
     * reader can say "already bookmarked" without creating a duplicate (UC-19).
     *
     * @return array{bookmark: Bookmark, created: bool}
     */
    public function addBookmark(User $buyer, Book $book, string $position, ?string $label): array
    {
        $this->assertPositionExists($book, $position);

        $existing = Bookmark::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->where('position', $position)
            ->first();

        if ($existing !== null) {
            return ['bookmark' => $existing, 'created' => false];
        }

        try {
            $bookmark = Bookmark::query()->create([
                'user_id' => $buyer->id,
                'book_id' => $book->id,
                'position' => $position,
                'label' => $label,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Lost a race with another tab: the unique key kept the data consistent.
            return [
                'bookmark' => Bookmark::query()
                    ->where('user_id', $buyer->id)
                    ->where('book_id', $book->id)
                    ->where('position', $position)
                    ->firstOrFail(),
                'created' => false,
            ];
        }

        return ['bookmark' => $bookmark, 'created' => true];
    }

    /**
     * Idempotent delete scoped to the buyer's own bookmark of this book. Someone else's bookmark id
     * simply matches nothing, so it is neither removed nor revealed.
     */
    public function removeBookmark(User $buyer, Book $book, int $bookmarkId): void
    {
        Bookmark::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->whereKey($bookmarkId)
            ->delete();
    }

    /**
     * The buyer's bookmarks for one book in the shape the reader UI renders.
     *
     * @return array<int, array{id: int, page: int, chapter: string, time: string}>
     */
    public function bookmarksFor(User $buyer, Book $book): array
    {
        return Bookmark::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->get()
            // Sorted in PHP, not SQL: a CAST syntax differs between MySQL and PostgreSQL.
            ->sortBy(fn (Bookmark $bookmark): int => (int) $bookmark->position)
            ->map(fn (Bookmark $bookmark): array => $this->present($bookmark))
            ->values()
            ->all();
    }

    /**
     * @return array{id: int, page: int, chapter: string, time: string}
     */
    public function present(Bookmark $bookmark): array
    {
        return [
            'id' => $bookmark->id,
            'page' => (int) $bookmark->position,
            'chapter' => (string) ($bookmark->label ?? ''),
            'time' => $bookmark->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
        ];
    }
}
