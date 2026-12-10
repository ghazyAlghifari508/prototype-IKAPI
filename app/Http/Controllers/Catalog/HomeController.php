<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\Catalog\CatalogQuery;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public beranda. Same URL (`/`), route name (`home`), middleware and view contract.
 *
 * The section structure and copy stay from the prototype, but the shelf rows are real published
 * books from MySQL so every add-to-cart/detail entry point carries a canonical database id.
 * Shelves without books are dropped instead of showing fixtures that no longer exist.
 */
class HomeController extends Controller
{
    private const SHELF_SIZE = 5;

    public function index(CatalogQuery $catalog): View
    {
        $home = Fixtures::home();

        /** @var Collection<int, Book> $books */
        $books = Book::query()
            ->published()
            ->with(['publisherProfile', 'categories'])
            ->orderByDesc('published_at')
            ->orderBy('title')
            ->get();

        $titles = array_map(
            static fn (array $shelf): string => (string) $shelf['title'],
            $home['shelves'],
        );

        $shelves = [];
        $offset = 0;

        foreach ($titles as $title) {
            $rows = [];

            foreach ($books->slice($offset, self::SHELF_SIZE) as $book) {
                $rows[] = $catalog->bookRow($book);
            }

            if ($rows !== []) {
                $shelves[] = ['title' => $title, 'books' => $rows];
            }

            $offset += self::SHELF_SIZE;
        }

        $home['shelves'] = $shelves;

        return view('buyer.home', [
            'home' => $home,
        ]);
    }
}
