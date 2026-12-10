<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use App\Support\Reader\ReaderAccess;
use App\Support\Reader\ReadingState;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Web reader (owner: Falih). Opening a book requires an active entitlement (C-13 via the `readBook`
 * gate); the protected file itself is delivered by BookFileController and the reading position and
 * bookmarks are persisted by ReadingStateController (C-14).
 *
 * LIMITATION: the page body is still the prototype reader content (Fixtures 'reader'). Turning the
 * protected file into reader pages needs a decision on the e-book file format, which is an open
 * requirement (falih.md section 15), so it is intentionally not faked here. Bookmarks and the
 * resume position, however, come from the database for the signed-in buyer.
 */
class ReaderPageController extends Controller
{
    public function show(Request $request, ReaderAccess $access, ReadingState $state, string $book): View
    {
        $buyer = $request->user();
        $model = $access->authorize($buyer, $book);
        $progress = $state->progressFor($buyer, $model);

        $reader = Fixtures::get('reader');

        return view('buyer.reader.show', [
            'book' => $model,
            'reader' => $reader,
            // Serialized into window.IKAPI_P6_DATA. Pages are prototype content (see the class note);
            // bookmarks, resume position and endpoints are the signed-in buyer's own data (C-14).
            'readerData' => [
                'bookPagesData' => $reader['pages'],
                'bookmarksData' => $state->bookmarksFor($buyer, $model),
                'resumePage' => $progress !== null ? (int) $progress->position : null,
                'totalPages' => $model->page_count,
                'urls' => [
                    // Relative paths: the browser helper only sends same-origin requests, so a URL built
                    // from APP_URL would break when the page is opened through another host name.
                    'progress' => route('reader.progress.save', $model->slug, false),
                    // POST here to add; DELETE here + "/{id}" to remove.
                    'bookmarks' => route('reader.bookmarks.store', $model->slug, false),
                ],
            ],
        ]);
    }
}
