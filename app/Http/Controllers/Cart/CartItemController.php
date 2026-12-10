<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Catalog\BookPurchaseEligibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Canonical cart mutations. The browser only ever sends a book id; eligibility, ownership and
 * amounts are resolved server-side from the persisted cart.
 */
class CartItemController extends Controller
{
    public function store(
        Request $request,
        CartService $cart,
        BookPurchaseEligibility $eligibility,
    ): JsonResponse {
        /** @var User $buyer */
        $buyer = $request->user();

        $data = $request->validate([
            'book_id' => ['required', 'integer', 'min:1'],
        ]);

        $book = Book::query()->find((int) $data['book_id']);

        if (! $book instanceof Book || ! $eligibility->publicVisible($book)) {
            abort(404);
        }

        if (! $eligibility->purchasable($book)) {
            throw ValidationException::withMessages([
                'book_id' => 'Buku belum siap untuk dibeli.',
            ]);
        }

        $result = $cart->add($buyer, (int) $book->id);

        return response()->json([
            'ok' => true,
            'created' => $result['created'],
            'message' => $result['created']
                ? '"'.$book->title.'" berhasil ditambahkan ke keranjang'
                : '"'.$book->title.'" sudah ada di keranjang',
            'data' => $result['summary'],
        ]);
    }

    public function destroy(Request $request, int $book, CartService $cart): JsonResponse
    {
        /** @var User $buyer */
        $buyer = $request->user();

        $result = $cart->remove($buyer, $book);

        return response()->json([
            'ok' => true,
            'removed' => $result['removed'],
            'message' => $result['removed'] ? 'Buku dihapus dari keranjang belanja' : 'Buku tidak ada di keranjang',
            'data' => $result['summary'],
        ]);
    }
}
