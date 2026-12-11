<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Bookmark;
use App\Models\User;
use App\Services\Reader\BookReaderContent;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Reader bookmark endpoints for one book. Every call re-validates the `readBook`
 * entitlement; the bookmark label is derived server-side from the book's own pages,
 * and only the buyer's own rows are ever listed, created or deleted.
 */
class BookmarkController extends Controller
{
    public function store(
        Request $request,
        string $book,
        BookReaderContent $content,
    ): JsonResponse {
        $data = $request->validate([
            'position' => ['required', 'integer', 'min:1'],
        ]);

        $model = $this->book($book);

        Gate::authorize('readBook', $model);

        /** @var User $buyer */
        $buyer = $request->user();
        $position = (int) $data['position'];
        $pages = $content->pages($model);

        if ($position > count($pages)) {
            throw ValidationException::withMessages([
                'position' => 'Halaman melebihi jumlah halaman buku.',
            ]);
        }

        $page = $pages[$position - 1];
        $label = trim((string) $page['chapter'].(filled($page['chapterTitle']) ? ': '.$page['chapterTitle'] : ''));

        $bookmark = Bookmark::query()->updateOrCreate(
            [
                'user_id' => $buyer->id,
                'book_id' => $model->id,
                'position' => $position,
            ],
            ['label' => $label],
        );

        return response()->json([
            'ok' => true,
            'message' => 'Penanda halaman berhasil disimpan.',
            'data' => [
                'bookmark' => $this->shape($bookmark),
                'bookmarks' => $this->bookmarksFor($buyer, $model),
            ],
        ]);
    }

    public function destroy(
        Request $request,
        string $book,
        int $position,
    ): JsonResponse {
        $model = $this->book($book);

        Gate::authorize('readBook', $model);

        /** @var User $buyer */
        $buyer = $request->user();

        Bookmark::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $model->id)
            ->where('position', $position)
            ->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Penanda buku dihapus.',
            'data' => [
                'bookmarks' => $this->bookmarksFor($buyer, $model),
            ],
        ]);
    }

    private function book(string $slug): Book
    {
        $model = Book::query()->published()->where('slug', $slug)->first();

        abort_if($model === null, 404);

        return $model;
    }

    /**
     * @return list<array{page: int, chapter: string, time: string}>
     */
    private function bookmarksFor(User $buyer, Book $book): array
    {
        return array_values(Bookmark::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->orderBy('position')
            ->get()
            ->map(fn (Bookmark $bookmark): array => $this->shape($bookmark))
            ->all());
    }

    /**
     * @return array{page: int, chapter: string, time: string}
     */
    private function shape(Bookmark $bookmark): array
    {
        return [
            'page' => (int) $bookmark->position,
            'chapter' => (string) $bookmark->label,
            'time' => $this->relativeTime($bookmark->created_at),
        ];
    }

    private function relativeTime(mixed $createdAt): string
    {
        if ($createdAt === null) {
            return '';
        }

        $local = Carbon::parse($createdAt)->timezone('Asia/Jakarta');
        $now = Carbon::now('Asia/Jakarta');

        if ($local->isSameDay($now)) {
            return 'Baru saja';
        }

        if ($local->isSameDay($now->copy()->subDay())) {
            return 'Kemarin, '.$local->format('H:i').' WIB';
        }

        $local->locale('id');

        return $local->translatedFormat('d M Y').', '.$local->format('H:i').' WIB';
    }
}
