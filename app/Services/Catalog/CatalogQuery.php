<?php

namespace App\Services\Catalog;

use App\Models\Book;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public catalog data built from MySQL. The payload keeps the exact shape the existing
 * catalog Blade/JS contract expects (`books` + `facets` + `defaults`), so the UI and the
 * client-side filter/sort pipeline keep working unchanged.
 *
 * Only published books are visible; unbuyable books stay visible in the catalog but the
 * cart/checkout reject them with their own message.
 */
final class CatalogQuery
{
    private const FALLBACK_COVER = 'covers/B01.jpg';

    private const PAGE_SIZE = 12;

    /**
     * @return array{
     *     books: list<array<string, mixed>>,
     *     facets: array<string, mixed>,
     *     defaults: array<string, mixed>
     * }
     */
    public function build(): array
    {
        /** @var Collection<int, Book> $books */
        $books = Book::query()
            ->published()
            ->with([
                'publisherProfile:id,publisher_name',
                'categories:id,name',
            ])
            ->withAvg(['reviews as rating_avg' => fn ($query) => $query->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($query) => $query->visible()])
            ->orderBy('title')
            ->get();

        /** @var list<array<string, mixed>> $rows */
        $rows = $books
            ->map(fn (Book $book): array => $this->bookRow($book))
            ->values()
            ->all();

        $prices = array_map(static fn (array $row): int => (int) $row['price'], $rows);
        $priceMin = $prices === [] ? 0 : ((int) floor(min($prices) / 1000) * 1000);
        $priceMax = $prices === [] ? 0 : ((int) ceil(max($prices) / 1000) * 1000);

        return [
            'books' => $rows,
            'facets' => [
                'categories' => $this->categoryFacets($books),
                'publishers' => $this->publisherFacets($books),
                'allCount' => count($rows),
                'sortOptions' => $this->sortOptions(),
                'priceMin' => $priceMin,
                'priceMax' => $priceMax,
            ],
            'defaults' => [
                'sort' => 'az',
                'viewMode' => 'grid',
                'pageSize' => self::PAGE_SIZE,
                'minPrice' => $priceMin,
                'maxPrice' => $priceMax,
            ],
        ];
    }

    /**
     * Card row contract shared by the catalog, the home shelves and related books.
     *
     * @return array<string, mixed>
     */
    public function bookRow(Book $book): array
    {
        $published = $book->published_at;
        $rating = $book->getAttribute('rating_avg');
        $reviews = $book->getAttribute('reviews_count');

        return [
            'id' => (int) $book->id,
            'slug' => (string) $book->slug,
            'title' => (string) $book->title,
            'author' => (string) $book->author_name,
            'category' => $this->primaryCategoryName($book),
            'publisher' => (string) ($book->publisherProfile->publisher_name ?? ''),
            'price' => (int) $book->price,
            'discount_percent' => (int) $book->discount_percent,
            'cover' => (string) ($book->cover_path ?: self::FALLBACK_COVER),
            'coverAlt' => 'Sampul buku '.$book->title,
            'year' => $published === null ? 0 : (int) CarbonImmutable::parse((string) $published)->year,
            'rating' => $rating === null ? null : round((float) $rating, 1),
            'reviews' => (int) ($reviews ?? 0),
        ];
    }

    private function primaryCategoryName(Book $book): string
    {
        if ($book->categories->isEmpty()) {
            return 'Lainnya';
        }

        $primary = $book->categories->first(static fn ($category): bool => (int) $category->getAttribute('pivot')?->getAttribute('is_primary') === 1);

        if ($primary !== null) {
            return (string) $primary->name;
        }

        return (string) $book->categories->first()->name;
    }

    /**
     * @param  Collection<int, Book>  $books
     * @return list<array{label: string, count: int}>
     */
    private function categoryFacets(Collection $books): array
    {
        $counts = [];

        foreach ($books as $book) {
            $counts[$this->primaryCategoryName($book)] = ($counts[$this->primaryCategoryName($book)] ?? 0) + 1;
        }

        return $this->facets($counts);
    }

    /**
     * @param  Collection<int, Book>  $books
     * @return list<array{label: string, count: int}>
     */
    private function publisherFacets(Collection $books): array
    {
        $counts = [];

        foreach ($books as $book) {
            $name = (string) ($book->publisherProfile->publisher_name ?? '');

            if ($name === '') {
                continue;
            }

            $counts[$name] = ($counts[$name] ?? 0) + 1;
        }

        return $this->facets($counts);
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array{label: string, count: int}>
     */
    private function facets(array $counts): array
    {
        ksort($counts);

        $facets = [];

        foreach ($counts as $label => $count) {
            $facets[] = ['label' => (string) $label, 'count' => (int) $count];
        }

        return $facets;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function sortOptions(): array
    {
        return [
            ['value' => 'az', 'label' => 'Urutkan: Judul (A–Z)'],
            ['value' => 'za', 'label' => 'Urutkan: Judul (Z–A)'],
            ['value' => 'newest', 'label' => 'Terbaru Rilis'],
            ['value' => 'price_low', 'label' => 'Harga Terendah'],
            ['value' => 'price_high', 'label' => 'Harga Tertinggi'],
        ];
    }
}
