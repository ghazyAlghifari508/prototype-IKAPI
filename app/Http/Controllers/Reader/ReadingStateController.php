<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reader\SaveProgressRequest;
use App\Http\Requests\Reader\StoreBookmarkRequest;
use App\Support\Reader\ReaderAccess;
use App\Support\Reader\ReadingState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * C-14 ReadingState endpoints (owner: Falih): reading progress and bookmarks.
 *
 * Every operation re-checks the active entitlement through ReaderAccess, so a revoked or missing
 * entitlement cannot write progress even with a valid session. Responses are small JSON documents;
 * the reader UI must not claim "saved" unless it receives `ok: true`.
 */
class ReadingStateController extends Controller
{
    public function __construct(
        private readonly ReaderAccess $access,
        private readonly ReadingState $state,
    ) {}

    public function saveProgress(SaveProgressRequest $request, string $book): JsonResponse
    {
        $model = $this->access->authorize($request->user(), $book);

        $progress = $this->state->saveProgress(
            $request->user(),
            $model,
            $request->string('position')->toString(),
            $request->integer('progress_percent'),
        );

        return response()->json([
            'ok' => true,
            'progress' => [
                'position' => $progress->position,
                'progress_percent' => $progress->progress_percent,
                'completed' => $progress->completed_at !== null,
            ],
        ]);
    }

    public function storeBookmark(StoreBookmarkRequest $request, string $book): JsonResponse
    {
        $model = $this->access->authorize($request->user(), $book);

        $label = $request->input('label');

        $result = $this->state->addBookmark(
            $request->user(),
            $model,
            $request->string('position')->toString(),
            is_string($label) && $label !== '' ? $label : null,
        );

        if (! $result['created']) {
            return response()->json([
                'ok' => false,
                'code' => 'bookmark_exists',
                'message' => 'Halaman ini sudah ditandai.',
                'bookmark' => $this->state->present($result['bookmark']),
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'bookmark' => $this->state->present($result['bookmark']),
        ], 201);
    }

    public function destroyBookmark(Request $request, string $book, int $bookmark): JsonResponse
    {
        $model = $this->access->authorize($request->user(), $book);

        $this->state->removeBookmark($request->user(), $model, $bookmark);

        return response()->json(['ok' => true]);
    }
}
