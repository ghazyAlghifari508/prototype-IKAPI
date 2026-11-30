<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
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

        return view('buyer.books.show', [
            'book' => $row,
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
