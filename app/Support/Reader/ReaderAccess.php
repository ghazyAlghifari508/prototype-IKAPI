<?php

namespace App\Support\Reader;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;

/**
 * Reader authorization (C-13 consumer, owner: Falih).
 *
 * The only evidence of a right to read is an active `book_entitlements` row, checked through the
 * shared `readBook` gate. A bookmark, a progress row, a URL or anything the browser stores is never
 * proof. Used by both the reader page and the protected file route so they cannot disagree.
 */
final class ReaderAccess
{
    /**
     * Resolve the book for the given slug and make sure the buyer may read it.
     *
     * - unknown slug                         -> 404
     * - no active entitlement, book public   -> 403 (JSON: entitlement_required)
     * - no active entitlement, book not public -> 404, so unpublished titles are not revealed by
     *   probing slugs
     *
     * A taken-down or archived book stays readable for buyers who already own it (C-06, B2).
     *
     * `$deniedCode` is the machine-readable code of the 403 JSON body, so other contracts that rely
     * on the same entitlement (e.g. reviews: `no_entitlement`) can keep their own wording.
     */
    public function authorize(User $buyer, string $slug, string $deniedCode = 'entitlement_required'): Book
    {
        $book = Book::query()->where('slug', $slug)->first();

        abort_if($book === null, 404);

        if (Gate::forUser($buyer)->allows('readBook', $book)) {
            return $book;
        }

        abort_if($book->status !== BookStatus::Published, 404);

        if (request()->expectsJson()) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'code' => $deniedCode,
                'message' => 'Anda belum memiliki akses baca untuk buku ini.',
            ], 403));
        }

        abort(403, 'Anda belum memiliki akses baca untuk buku ini.');
    }
}
