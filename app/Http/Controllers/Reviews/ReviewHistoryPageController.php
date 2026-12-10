<?php

namespace App\Http\Controllers\Reviews;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Buyer review history. Rows come from the authenticated buyer's persisted reviews (owner:
 * Falih writes the table; this page only reads), so a review submitted from Rincian Pesanan
 * appears here after refresh without any browser-side store.
 */
class ReviewHistoryPageController extends Controller
{
    private const FALLBACK_COVER = 'covers/B01.jpg';

    public function index(Request $request): View
    {
        /** @var User $buyer */
        $buyer = $request->user();

        $reviews = Review::query()
            ->where('user_id', $buyer->id)
            ->with(['book.publisherProfile'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Review $review): array {
                $book = $review->book;
                $date = $review->published_at ?? $review->created_at;
                $cover = (string) ($book->cover_path ?: self::FALLBACK_COVER);

                /** @var CarbonImmutable|null $publishedAt */
                $publishedAt = $date === null ? null : CarbonImmutable::parse((string) $date);

                $localDate = null;
                if ($publishedAt !== null) {
                    $localDate = $publishedAt->timezone('Asia/Jakarta');
                    $localDate->locale('id');
                }

                return [
                    'id' => 'rev-'.$review->id,
                    'bookId' => (string) $book->id,
                    'slug' => (string) $book->slug,
                    'url' => route('books.show', $book->slug),
                    'title' => (string) $book->title,
                    'author' => (string) $book->author_name,
                    'cover' => asset('assets/ikapi/'.$cover),
                    'rating' => (int) $review->rating,
                    'date' => $localDate === null ? '' : $localDate->translatedFormat('d F Y'),
                    'timestamp' => $publishedAt === null ? 0 : $publishedAt->getTimestampMs(),
                    'comment' => (string) ($review->comment ?? ''),
                    'status' => $review->status->value,
                ];
            })
            ->values()
            ->all();

        return view('buyer.reviews.index', [
            'reviews' => $reviews,
        ]);
    }
}
