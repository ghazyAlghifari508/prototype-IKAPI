<?php

namespace App\Services\Catalog;

use App\Models\Book;
use Carbon\CarbonImmutable;

/**
 * Public book detail payload and deterministic related-book selection.
 *
 * The payload keeps the existing Blade contract (`detail.synopsis` / `detail.rows`) so the
 * hero/about partials do not need to be rebuilt, while every value comes from MySQL.
 */
final class BookDetailQuery
{
    private const FALLBACK_COVER = 'covers/B01.jpg';

    private const RELATED_LIMIT = 4;

    public function __construct(private readonly CatalogQuery $catalog) {}

    public function findBySlug(string $slug): ?Book
    {
        return Book::query()
            ->published()
            ->where('slug', $slug)
            ->with(['publisherProfile', 'categories'])
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Book $book): array
    {
        return [
            'id' => (int) $book->id,
            'slug' => (string) $book->slug,
            'title' => (string) $book->title,
            'author' => (string) $book->author_name,
            'category' => $this->primaryCategoryName($book),
            'publisher' => (string) ($book->publisherProfile->publisher_name ?? ''),
            'year' => $this->year($book),
            'price' => (int) $book->price,
            'discount_percent' => (int) $book->discount_percent,
            'cover' => (string) ($book->cover_path ?: self::FALLBACK_COVER),
            'coverAlt' => 'Sampul Buku '.$book->title,
            'detail' => [
                'bookId' => (int) $book->id,
                'synopsis' => $this->synopsis($book),
                'rows' => $this->rows($book),
            ],
        ];
    }

    /**
     * Category first, then publisher, then any other published book. Deterministic and duplicate-free.
     *
     * @return list<array<string, mixed>>
     */
    public function related(Book $book): array
    {
        $categoryIds = $book->categories->pluck('id')->all();

        $sets = [];

        if ($categoryIds !== []) {
            $sets[] = Book::query()
                ->published()
                ->whereKeyNot($book->id)
                ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $categoryIds))
                ->with(['publisherProfile', 'categories'])
                ->orderBy('title')
                ->get();
        }

        $sets[] = Book::query()
            ->published()
            ->whereKeyNot($book->id)
            ->where('publisher_profile_id', $book->publisher_profile_id)
            ->with(['publisherProfile', 'categories'])
            ->orderBy('title')
            ->get();

        $sets[] = Book::query()
            ->published()
            ->whereKeyNot($book->id)
            ->with(['publisherProfile', 'categories'])
            ->orderBy('title')
            ->limit(8)
            ->get();

        /** @var array<int, Book> $picked */
        $picked = [];

        foreach ($sets as $set) {
            foreach ($set as $candidate) {
                $picked[(int) $candidate->id] = $candidate;

                if (count($picked) >= self::RELATED_LIMIT) {
                    break 2;
                }
            }
        }

        $rows = [];

        foreach (array_slice($picked, 0, self::RELATED_LIMIT, true) as $candidate) {
            $rows[] = $this->catalog->bookRow($candidate);
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function synopsis(Book $book): array
    {
        $description = trim((string) $book->description);

        if ($description === '') {
            return ['Sinopsis buku ini belum tersedia.'];
        }

        $paragraphs = preg_split('/\R{2,}/', $description) ?: [];
        $paragraphs = array_values(array_filter(array_map('trim', $paragraphs), static fn (string $p): bool => $p !== ''));

        return $paragraphs === [] ? [$description] : $paragraphs;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function rows(Book $book): array
    {
        return [
            ['label' => 'Penulis', 'value' => (string) $book->author_name],
            ['label' => 'Penerbit', 'value' => (string) ($book->publisherProfile->publisher_name ?? '')],
            ['label' => 'Tahun Terbit', 'value' => $this->year($book)],
            ['label' => 'Bahasa', 'value' => 'Bahasa Indonesia'],
            ['label' => 'Format', 'value' => 'E-Book (Web Reader)'],
            ['label' => 'Jumlah Halaman', 'value' => $book->page_count === null ? 'Belum tersedia' : $book->page_count.' halaman'],
        ];
    }

    private function year(Book $book): string
    {
        if ($book->published_at === null) {
            return 'Belum tersedia';
        }

        return (string) CarbonImmutable::parse((string) $book->published_at)->year;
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
}
