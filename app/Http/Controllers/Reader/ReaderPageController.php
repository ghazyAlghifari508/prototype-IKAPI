<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;

/**
 * Web reader. The prototype ships a reader for the reference book only; an unknown slug is a 404
 * rather than a silently reused page. Entitlement enforcement and protected files belong to
 * Falih/Devina (B3 C-14); B9 preserves the current rendering contract.
 */
class ReaderPageController extends Controller
{
    public function show(string $book): View
    {
        $row = Fixtures::book($book);

        abort_if($row === null, 404);

        return view('buyer.reader.show', [
            'book' => $row,
            'reader' => Fixtures::get('reader'),
        ]);
    }
}
