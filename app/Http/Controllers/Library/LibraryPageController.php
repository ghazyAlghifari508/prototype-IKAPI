<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\BookEntitlement;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Personal library read path. Books come from the buyer's active entitlements
 * (the same rows granted by payment finalization/simulated completion).
 */
class LibraryPageController extends Controller
{
    public function index(Request $request): View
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

        $books = $entitlements
            ->map(function (BookEntitlement $entitlement) use ($progress): ?array {
                $book = $entitlement->book;

                if ($book === null) {
                    return null;
                }

                $row = $progress[(int) $book->id] ?? null;
                $percent = $row === null ? 0 : (int) $row->progress_percent;

                if ($row !== null && $row->completed_at !== null) {
                    $percent = 100;
                }

                return [
                    'id' => (int) $book->id,
                    'slug' => (string) $book->slug,
                    'title' => (string) $book->title,
                    'author' => (string) $book->author_name,
                    'publisher' => (string) ($book->publisherProfile->publisher_name ?? ''),
                    'cover' => (string) ($book->cover_path ?? ''),
                    'page_count' => (int) ($book->page_count ?? 0),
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
