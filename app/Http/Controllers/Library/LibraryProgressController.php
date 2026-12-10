<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\BookEntitlement;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Reader\BookReaderContent;
use App\Services\Reader\ReadingProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reading progress for every book the buyer currently owns. The library page uses it to refresh
 * its bars when the tab becomes active again without reloading the page.
 */
class LibraryProgressController extends Controller
{
    public function index(
        Request $request,
        BookReaderContent $content,
        ReadingProgressService $progress,
    ): JsonResponse {
        /** @var User $buyer */
        $buyer = $request->user();

        $entitlements = BookEntitlement::query()
            ->active()
            ->where('user_id', $buyer->id)
            ->with('book')
            ->get();

        /** @var array<int, ReadingProgress> $rows */
        $rows = ReadingProgress::query()
            ->where('user_id', $buyer->id)
            ->get()
            ->keyBy('book_id')
            ->all();

        $items = [];

        foreach ($entitlements as $entitlement) {
            $book = $entitlement->book;

            if ($book === null) {
                continue;
            }

            $items[] = $progress->payload(
                $rows[(int) $book->id] ?? null,
                $book,
                $content->totalPages($book),
            );
        }

        return response()->json(['ok' => true, 'data' => ['items' => $items]]);
    }
}
