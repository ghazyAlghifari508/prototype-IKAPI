<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Review;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;

/**
 * Public book detail and preview. Same URLs, route names (`books.show`, `books.preview`) and 404
 * behavior as the former closures: an unknown slug never falls back to another row.
 * Owner: Vayola.
 */
class BookController extends Controller
{
    public function show(string $book): View
    {
        $row = Fixtures::book($book);

        abort_if($row === null, 404);

        $dbBook = Book::query()->where('slug', $book)->first();

        $reviews = collect();
        $ratingSummary = ['average' => null, 'count' => 0];

        if ($dbBook instanceof Book) {
            $visible = Review::query()->visible()->where('book_id', $dbBook->id);

            $ratingSummary = [
                'average' => $visible->clone()->avg('rating'),
                'count' => $visible->clone()->count(),
            ];

            $reviews = $visible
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

        return view('buyer.books.show', [
            'book' => $row,
            'reviews' => $reviews,
            'ratingSummary' => $ratingSummary,
            'verifiedOrderStatus' => OrderStatus::Paid->value,
        ]);
    }

    public function preview(string $book): View
    {
        $row = Fixtures::book($book);

        abort_if($row === null, 404);

        return view('buyer.books.preview', [
            'book' => $row,
            'preview' => Fixtures::preview(),
        ]);
    }
}
