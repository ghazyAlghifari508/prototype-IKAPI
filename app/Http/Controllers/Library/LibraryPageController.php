<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\BookEntitlement;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Reader\BookReaderContent;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Personal library read path. Books come from the buyer's active entitlements
 * (the same rows granted by payment finalization/simulated completion).
 */
class LibraryPageController extends Controller
{
    public function index(Request $request, BookReaderContent $content): View
    {
        /** @var User $buyer */
        $buyer = $request->user();

        $entitlements = BookEntitlement::query()
            ->active()
            ->where('user_id', $buyer->id)
            ->with(['book.publisherProfile'])
            ->orderByDesc('granted_at')
            ->get();

        /** @var array<int, ReadingProgress> $progress */
        $progress = ReadingProgress::query()
            ->where('user_id', $buyer->id)
            ->get()
            ->keyBy('book_id')
            ->all();

        /** @var array<int, array<string, mixed>> $books */
        $books = $entitlements
            ->map(function (BookEntitlement $entitlement) use ($progress, $content): ?array {
                $book = $entitlement->book;

                if ($book === null) {
                    return null;
                }

                $row = $progress[(int) $book->id] ?? null;
                $total = $content->totalPages($book);
                $percent = $row === null ? 0 : (int) $row->progress_percent;

                if ($row !== null && $row->completed_at !== null) {
                    $percent = 100;
                }

                $position = $row?->position === null ? 0 : (int) $row->position;

                return [
                    'id' => (int) $book->id,
                    'slug' => (string) $book->slug,
                    'title' => (string) $book->title,
                    'author' => (string) $book->author_name,
                    'publisher' => (string) ($book->publisherProfile->publisher_name ?? ''),
                    'cover' => (string) ($book->cover_path ?? ''),
                    // Total pages come from the same reader content the reader itself renders.
                    'page_count' => $total,
                    'position' => $position,
                    'last_read_at' => $row?->last_read_at === null
                        ? null
                        : CarbonImmutable::parse((string) $row->last_read_at)->toIso8601String(),
                    'completed_at' => $row?->completed_at === null
                        ? null
                        : CarbonImmutable::parse((string) $row->completed_at)->toIso8601String(),
                    'progress' => $percent,
                    'status' => $percent >= 100 ? 'completed' : ($percent > 0 ? 'reading' : 'unread'),
                ];
            })
            ->filter()
            ->values()
            ->all();

        $continueReading = collect($books)->firstWhere('status', 'reading');

        return view('buyer.library.index', [
            'books' => $books,
            'continueReading' => $continueReading,
            'counts' => [
                'all' => count($books),
                'reading' => collect($books)->where('status', 'reading')->count(),
                'unread' => collect($books)->where('status', 'unread')->count(),
            ],
        ]);
    }
}
