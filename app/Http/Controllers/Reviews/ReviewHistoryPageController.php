<?php

namespace App\Http\Controllers\Reviews;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\Reviews\ReviewOperations;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Buyer review history (owner: Falih, C-19). Lists the signed-in buyer's own reviews, including ones a
 * moderator hid or removed, which the author can still see (ReviewPolicy::view) but, once removed,
 * can no longer edit.
 */
class ReviewHistoryPageController extends Controller
{
    public function index(Request $request, ReviewOperations $operations): View
    {
        $reviews = Review::query()
            ->with('book')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Review $review): array => $operations->present($review))
            ->all();

        return view('buyer.reviews.index', [
            'reviews' => $reviews,
            // Base of PUT/DELETE /akun/ulasan/{id}; the page script appends the review id. Relative,
            // so the same-origin HTTP helper works whatever host name the page was opened on.
            'reviewsUrl' => route('reviews', absolute: false),
        ]);
    }
}
