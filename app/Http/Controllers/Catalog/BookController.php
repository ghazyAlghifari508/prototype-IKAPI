<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Review;
use App\Services\Catalog\BookDetailQuery;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public book detail and preview. Both resolve the book from MySQL by slug; an unknown or
 * unpublished slug is a 404 (never a fallback to another row).
 */
class BookController extends Controller
{
    public function show(string $book, BookDetailQuery $details): View
    {
        $model = $details->findBySlug($book);

        abort_if($model === null, 404);

        return view('buyer.books.show', [
            'book' => $details->payload($model),
            'relatedBooks' => $details->related($model),
            'reviews' => $this->reviews($model),
            'ratingSummary' => $this->ratingSummary($model),
            'verifiedOrderStatus' => OrderStatus::Paid->value,
        ]);
    }

    public function preview(string $book, BookDetailQuery $details): View
    {
        $model = $details->findBySlug($book);

        abort_if($model === null, 404);

        return view('buyer.books.preview', [
            'book' => $details->payload($model),
            'preview' => Fixtures::preview(),
        ]);
    }

    /**
     * @return Collection<int, Review>
     */
    private function reviews(Book $book)
    {
        return Review::query()
            ->visible()
            ->where('book_id', $book->id)
            ->with([
                'user:id,name',
                'reply:id,review_id,body',
                'orderItem:id,order_id',
                'orderItem.order:id,status',
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array{average: float|null, count: int}
     */
    private function ratingSummary(Book $book): array
    {
        $visible = Review::query()->visible()->where('book_id', $book->id);
        $average = $visible->clone()->avg('rating');

        return [
            'average' => $average === null ? null : (float) $average,
            'count' => (int) $visible->clone()->count(),
        ];
    }
}
