<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Bookmark;
use App\Models\User;
use App\Services\Reader\BookReaderContent;
use App\Services\Reader\ReadingProgressService;
use Carbon\Carbon;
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
            'bookmarks' => $this->bookmarksFor($buyer, $model),
        ]);
    }

    /**
     * The buyer's own bookmarks for this book, shaped for the reader bookmark drawer.
     *
     * @return list<array{page: int, chapter: string, time: string}>
     */
    private function bookmarksFor(User $buyer, Book $book): array
    {
        return array_values(Bookmark::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->orderBy('position')
            ->get()
            ->map(fn (Bookmark $bookmark): array => [
                'page' => (int) $bookmark->position,
                'chapter' => (string) $bookmark->label,
                'time' => $this->relativeTime($bookmark->created_at),
            ])
            ->all());
    }

    private function relativeTime(mixed $createdAt): string
    {
        if ($createdAt === null) {
            return '';
        }

        $local = Carbon::parse($createdAt)->timezone('Asia/Jakarta');
        $now = Carbon::now('Asia/Jakarta');

        if ($local->isSameDay($now)) {
            return 'Hari ini, '.$local->format('H:i').' WIB';
        }

        if ($local->isSameDay($now->copy()->subDay())) {
            return 'Kemarin, '.$local->format('H:i').' WIB';
        }

        $local->locale('id');

        return $local->translatedFormat('d M Y').', '.$local->format('H:i').' WIB';
    }
}
