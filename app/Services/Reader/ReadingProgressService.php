<?php

namespace App\Services\Reader;

use App\Models\Book;
use App\Models\ReadingProgress;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Canonical reading-progress read/write operations.
 *
 * The backend owns the saved position and the percentage: the browser may only ask to save an
 * integer position that is validated against the book's own page count.
 */
final class ReadingProgressService
{
    public function find(User $user, Book $book): ?ReadingProgress
    {
        return ReadingProgress::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->first();
    }

    /**
     * @return array{book_id: int, position: int, total_pages: int, progress_percent: int, completed: bool, last_read_at: string|null, completed_at: string|null}
     */
    public function save(User $user, Book $book, int $position, int $totalPages): array
    {
        $total = max(1, $totalPages);

        if ($position < 1 || $position > $total) {
            throw ValidationException::withMessages([
                'position' => 'Posisi membaca berada di luar jumlah halaman buku ini.',
            ]);
        }

        $percent = (int) min(100, max(0, (int) round($position / $total * 100)));

        $row = DB::transaction(function () use ($user, $book, $position, $percent, $total): ReadingProgress {
            $row = ReadingProgress::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->lockForUpdate()
                ->first();

            if (! $row instanceof ReadingProgress) {
                $row = new ReadingProgress;
                $row->user_id = $user->id;
                $row->book_id = $book->id;
            }

            $row->position = (string) $position;
            $row->progress_percent = $percent;
            $row->last_read_at = now();

            // Completion history is never cleared: rereading from an earlier page keeps the
            // original completed_at, and reaching the last page again only fills it once.
            if ($position >= $total && $row->completed_at === null) {
                $row->completed_at = now();
            }

            $row->save();

            return $row;
        }, attempts: 3);

        return $this->payload($row, $book, $total);
    }

    /**
     * @return array{book_id: int, position: int, total_pages: int, progress_percent: int, completed: bool, last_read_at: string|null, completed_at: string|null}
     */
    public function payload(?ReadingProgress $row, Book $book, int $totalPages): array
    {
        $position = $row?->position === null ? 1 : (int) $row->position;
        $total = max(1, $totalPages);

        return [
            'book_id' => (int) $book->id,
            'position' => max(1, min($position, $total)),
            'total_pages' => $total,
            'progress_percent' => $row === null ? 0 : (int) $row->progress_percent,
            'completed' => $row?->completed_at !== null,
            'last_read_at' => $row?->last_read_at === null
                ? null
                : CarbonImmutable::parse((string) $row->last_read_at)->toIso8601String(),
            'completed_at' => $row?->completed_at === null
                ? null
                : CarbonImmutable::parse((string) $row->completed_at)->toIso8601String(),
        ];
    }
}
