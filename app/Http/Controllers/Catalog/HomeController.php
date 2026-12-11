<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Event;
use App\Services\Catalog\CatalogQuery;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public beranda. Same URL (`/`), route name (`home`), middleware and view contract.
 *
 * Hero slides are static banner assets; category tiles, book shelves and the agenda
 * strip are read from MySQL. Shelves group real books honestly: highest rated visible
 * reviews, newest `published_at`, and most order items. Empty shelves are dropped.
 */
class HomeController extends Controller
{
    private const SHELF_SIZE = 5;

    /** Static hero banner assets (image + alt), linked to the catalog by the partial. */
    private const SLIDES = [
        ['image' => 'banner-hero/Dari Penerbit Jawa Barat.png', 'alt' => 'Dari Penerbit Jawa Barat', 'bookSlug' => null],
        ['image' => 'banner-hero/Screenshot 2026-11-15 005252.png', 'alt' => 'Promo Spesial E-Book IKAPI Store', 'bookSlug' => null],
        ['image' => 'banner-hero/Screenshot 2026-11-15 005335.png', 'alt' => 'Rekomendasi Naskah & Pre-Order Buku', 'bookSlug' => null],
    ];

    /** Tile artwork per category slug; unknown slugs fall back to the reading illustration. */
    private const CATEGORY_IMAGES = [
        'sastra-fiksi' => 'sastra.png',
        'pendidikan' => 'pendidikan.png',
        'budaya-tradisi' => 'budaya.png',
        'bisnis-ekonomi' => 'bisnis.png',
        'anak-remaja' => 'anak-remaja.png',
    ];

    private const CATEGORY_ORDER = ['sastra-fiksi', 'pendidikan', 'budaya-tradisi', 'bisnis-ekonomi', 'anak-remaja'];

    public function index(CatalogQuery $catalog): View
    {
        return view('buyer.home', [
            'home' => [
                'slides' => self::SLIDES,
                'categories' => $this->categories(),
                'shelves' => $this->shelves($catalog),
                'agenda' => $this->agendaStrip(),
            ],
        ]);
    }

    /**
     * Category tiles from the `categories` table, in the storefront display order.
     *
     * @return list<array{label: string, image: string, alt: string, slug: string}>
     */
    private function categories(): array
    {
        $order = array_flip(self::CATEGORY_ORDER);

        return array_values(Category::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->sortBy(static fn (Category $category): int => $order[(string) $category->slug] ?? PHP_INT_MAX)
            ->map(static fn (Category $category): array => [
                'label' => (string) $category->name,
                'image' => self::CATEGORY_IMAGES[(string) $category->slug] ?? 'hero_reading.png',
                'alt' => (string) $category->name,
                'slug' => (string) $category->slug,
            ])
            ->all());
    }

    /**
     * @return list<array{title: string, books: list<array<string, mixed>>}>
     */
    private function shelves(CatalogQuery $catalog): array
    {
        $base = Book::query()
            ->published()
            ->with([
                'publisherProfile:id,publisher_name',
                'categories:id,name',
            ])
            ->withAvg(['reviews as rating_avg' => fn ($query) => $query->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($query) => $query->visible()]);

        $groups = [
            'Rekomendasi Buku' => (clone $base)
                ->whereHas('reviews', fn ($query) => $query->visible())
                ->orderByDesc('rating_avg')
                ->orderByDesc('reviews_count')
                ->orderByDesc('published_at')
                ->limit(self::SHELF_SIZE)
                ->get(),
            'Buku Rilis Terbaru' => (clone $base)
                ->orderByDesc('published_at')
                ->orderBy('title')
                ->limit(self::SHELF_SIZE)
                ->get(),
            'Buku Terlaris' => (clone $base)
                ->withCount('orderItems')
                ->orderByDesc('order_items_count')
                ->orderByDesc('published_at')
                ->limit(self::SHELF_SIZE)
                ->get(),
        ];

        $shelves = [];

        foreach ($groups as $title => $books) {
            /** @var Collection<int, Book> $books */
            $rows = array_values($books->map(fn (Book $book): array => $catalog->bookRow($book))->all());

            if ($rows !== []) {
                $shelves[] = ['title' => $title, 'books' => $rows];
            }
        }

        return $shelves;
    }

    /**
     * Agenda strip from published events, nearest first.
     *
     * @return list<array{title: string, image: string, alt: string, date: string, location: string, price: string, priceClass: string, shareTitle: string}>
     */
    private function agendaStrip(): array
    {
        return array_values(Event::query()
            ->published()
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit(4)
            ->get()
            ->map(function (Event $event): array {
                $start = Carbon::parse($event->starts_at);
                $start->locale('id');
                $end = $event->ends_at !== null ? Carbon::parse($event->ends_at) : $start->copy();
                $end->locale('id');

                $date = $start->translatedFormat('d F Y');

                if ($end->toDateString() !== $start->toDateString()) {
                    $date .= " \u{2013} ".$end->translatedFormat('d F Y');
                }

                $date .= ' | '.$start->format('H:i').' - '.$end->format('H:i').' WIB';
                $fee = (int) $event->fee;

                return [
                    'title' => (string) $event->title,
                    'image' => filled($event->cover_path) ? (string) $event->cover_path : 'events/event-community.jpg',
                    'alt' => 'Poster '.$event->title,
                    'date' => $date,
                    'location' => (string) ($event->location ?? ''),
                    'price' => $fee === 0 ? 'Gratis' : 'Rp '.number_format($fee, 0, ',', '.'),
                    'priceClass' => $fee === 0
                        ? 'text-[14px] font-bold text-primary'
                        : 'text-[14px] font-bold text-ink-body',
                    'shareTitle' => (string) $event->title,
                ];
            })
            ->all());
    }
}
