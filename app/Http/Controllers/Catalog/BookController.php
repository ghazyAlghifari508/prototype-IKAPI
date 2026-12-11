<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Review;
use App\Services\Catalog\BookDetailQuery;
use App\Services\Reader\BookReaderContent;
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

    public function preview(string $book, BookDetailQuery $details, BookReaderContent $content): View
    {
        $model = $details->findBySlug($book);

        abort_if($model === null, 404);

        return view('buyer.books.preview', [
            'book' => $details->payload($model),
            'preview' => $this->previewPayload($model, $content),
        ]);
    }

    /**
     * First preview pages from the book's own reader content, shaped for the preview module.
     *
     * @return array{pages: list<array{num: int, chapter: string, title: string, paragraphs: list<string>}>, counter: string}
     */
    private function previewPayload(Book $book, BookReaderContent $content): array
    {
        $pages = [];

        foreach (array_slice($content->pages($book), 0, 4) as $page) {
            $pages[] = [
                'num' => (int) $page['pageNumber'],
                'chapter' => (string) $page['chapter'],
                'title' => (string) $page['chapterTitle'],
                'paragraphs' => $this->previewParagraphs((string) $page['contentHtml']),
            ];
        }

        return [
            'pages' => $pages,
            'counter' => 'Cuplikan 1 dari '.count($pages),
        ];
    }

    /**
     * Plain-text paragraphs of one reader page: `<p>` blocks when present, otherwise
     * block-level elements split into lines.
     *
     * @return list<string>
     */
    private function previewParagraphs(string $html): array
    {
        if (preg_match_all('/<p[^>]*>(.*?)<\/p>/s', $html, $matches) > 0) {
            $paragraphs = [];

            foreach ($matches[1] as $part) {
                $text = trim(html_entity_decode(strip_tags($part), ENT_QUOTES, 'UTF-8'));

                if ($text !== '') {
                    $paragraphs[] = $text;
                }
            }

            return $paragraphs;
        }

        $text = html_entity_decode(strip_tags(preg_replace('/<\/(p|li|div|h[1-6])>/i', "\n", $html) ?? $html), ENT_QUOTES, 'UTF-8');
        $paragraphs = [];

        foreach (preg_split('/\R+/', $text) ?: [] as $line) {
            $line = trim($line);

            if ($line !== '') {
                $paragraphs[] = $line;
            }
        }

        return $paragraphs;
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
