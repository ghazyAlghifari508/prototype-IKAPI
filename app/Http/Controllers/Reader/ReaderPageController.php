<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\User;
use App\Services\Reader\BookReaderContent;
use App\Services\Reader\ReadingProgressService;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Web reader. Resolves the real database book, enforces the `readBook` entitlement gate and
 * renders that book's own content with its own page list; the saved position is loaded from
 * `reading_progress` (never from localStorage).
 */
class ReaderPageController extends Controller
{
    /** Only this prototype reference book ships demo bookmarks. */
    private const BOOKMARK_REFERENCE_SLUG = 'laskar-aksara-pasundan';

    public function show(
        Request $request,
        string $book,
        BookReaderContent $content,
        ReadingProgressService $progress,
    ): View {
        $model = Book::query()
            ->published()
            ->where('slug', $book)
            ->with('publisherProfile')
            ->first();

        abort_if($model === null, 404);

        Gate::authorize('readBook', $model);

        /** @var User $buyer */
        $buyer = $request->user();

        $pages = $content->pages($model);
        $total = count($pages);
        $payload = $progress->payload($progress->find($buyer, $model), $model, $total);

        return view('buyer.reader.show', [
            'book' => [
                'id' => (int) $model->id,
                'slug' => (string) $model->slug,
                'title' => (string) $model->title,
                'author' => (string) $model->author_name,
                'publisher' => (string) ($model->publisherProfile->publisher_name ?? ''),
                'cover' => (string) ($model->cover_path ?? ''),
            ],
            'pages' => $pages,
            'progress' => $payload,
            'bookmarks' => $model->slug === self::BOOKMARK_REFERENCE_SLUG
                ? (array) Fixtures::get('reader')['bookmarks']
                : [],
        ]);
    }
}
