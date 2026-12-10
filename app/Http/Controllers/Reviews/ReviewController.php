<?php

namespace App\Http\Controllers\Reviews;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ReviewRequest;
use App\Models\Review;
use App\Support\Reader\ReaderAccess;
use App\Support\Reviews\ReviewAlreadyExists;
use App\Support\Reviews\ReviewOperations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * C-19 review create / edit / delete (owner: Falih).
 *
 * Writing needs an active entitlement for the book (I-14); editing and deleting only ever reach the
 * signed-in buyer's own review, whatever id the browser sends. Failure semantics follow the contract:
 * 403 no_entitlement, 404 unknown book or review, 409 already_reviewed, 422 invalid input.
 */
class ReviewController extends Controller
{
    public function __construct(
        private readonly ReaderAccess $access,
        private readonly ReviewOperations $reviews,
    ) {}

    public function store(ReviewRequest $request, string $book): JsonResponse|RedirectResponse
    {
        $model = $this->access->authorize($request->user(), $book, 'no_entitlement');

        try {
            $review = $this->reviews->create(
                $request->user(),
                $model,
                $request->integer('rating'),
                $this->comment($request),
            );
        } catch (ReviewAlreadyExists $e) {
            return $this->fail($request, 409, 'already_reviewed', $e->getMessage());
        }

        return $this->succeed($request, $review, 'Ulasan berhasil dikirim.', 201);
    }

    public function update(ReviewRequest $request, int $review): JsonResponse|RedirectResponse
    {
        $model = $this->ownReview($request, $review);

        if ($model->status === ReviewStatus::Removed) {
            return $this->fail($request, 403, 'review_locked', 'Ulasan ini telah dihapus moderator dan tidak dapat diubah.');
        }

        $model = $this->reviews->update($model, $request->integer('rating'), $this->comment($request));

        return $this->succeed($request, $model, 'Ulasan berhasil diperbarui.');
    }

    public function destroy(Request $request, int $review): JsonResponse|RedirectResponse
    {
        $model = Review::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($review)
            ->first();

        // Idempotent: deleting a review that is already gone (or never was yours) changes nothing.
        if ($model !== null) {
            if ($model->status === ReviewStatus::Removed) {
                return $this->fail($request, 403, 'review_locked', 'Ulasan ini telah dihapus moderator dan tidak dapat diubah.');
            }

            $this->reviews->delete($model);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Ulasan berhasil dihapus.']);
        }

        return redirect()->route('reviews')->with('status', 'Ulasan berhasil dihapus.');
    }

    private function ownReview(Request $request, int $id): Review
    {
        return Review::query()
            ->with('book')
            ->where('user_id', $request->user()->id)
            ->whereKey($id)
            ->firstOrFail();
    }

    private function comment(ReviewRequest $request): ?string
    {
        $comment = $request->input('comment');

        return is_string($comment) ? $comment : null;
    }

    private function succeed(Request $request, Review $review, string $message, int $status = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'review' => $this->reviews->present($review->loadMissing('book')),
            ], $status);
        }

        return redirect()->route('reviews')->with('status', $message);
    }

    private function fail(Request $request, int $status, string $code, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'code' => $code, 'message' => $message], $status);
        }

        return redirect()->route('reviews')->with('error', $message);
    }
}
