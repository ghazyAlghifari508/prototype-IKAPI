<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\User;
use App\Services\Reader\BookReaderContent;
use App\Services\Reader\ReadingProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Reading-progress endpoints for one book. Every call re-validates the `readBook` entitlement,
 * and the saved percentage is always recomputed by the backend from a validated position.
 */
class ReadingProgressController extends Controller
{
    public function show(
        Request $request,
        string $book,
        BookReaderContent $content,
        ReadingProgressService $progress,
    ): JsonResponse {
        $model = $this->book($book);

        Gate::authorize('readBook', $model);

        /** @var User $buyer */
        $buyer = $request->user();

        return response()->json([
            'ok' => true,
            'data' => $progress->payload(
                $progress->find($buyer, $model),
                $model,
                $content->totalPages($model),
            ),
        ]);
    }

    public function update(
        Request $request,
        string $book,
        BookReaderContent $content,
        ReadingProgressService $progress,
    ): JsonResponse {
        $data = $request->validate([
            'position' => ['required', 'integer', 'min:1'],
        ]);

        $model = $this->book($book);

        Gate::authorize('readBook', $model);

        /** @var User $buyer */
        $buyer = $request->user();

        $payload = $progress->save(
            $buyer,
            $model,
            (int) $data['position'],
            $content->totalPages($model),
        );

        return response()->json([
            'ok' => true,
            'message' => 'Progress membaca berhasil disimpan.',
            'data' => $payload,
        ]);
    }

    private function book(string $slug): Book
    {
        $model = Book::query()->published()->where('slug', $slug)->first();

        abort_if($model === null, 404);

        return $model;
    }
}
