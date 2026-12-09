<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Models\Book;
use App\Support\Cart\CartOperations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * C-07 cart item mutations (owner: Falih). The only writer of cart contents.
 *
 * Buyer identity comes from the session; the browser never supplies a user, cart, price or role.
 * Failure semantics follow the contract: 404 unknown book, 409 book not purchasable, 422 invalid
 * input. AJAX callers get `{ok, code, message}`; plain form posts get a redirect back to the cart.
 */
class CartItemController extends Controller
{
    public function __construct(private readonly CartOperations $cart) {}

    public function store(AddCartItemRequest $request): JsonResponse|RedirectResponse
    {
        $book = Book::query()->find($request->integer('book_id'));

        if ($book === null) {
            return $this->fail($request, 404, 'book_not_found', 'Buku tidak ditemukan.');
        }

        if (! CartOperations::isPurchasable($book)) {
            return $this->fail($request, 409, 'book_unavailable', 'Buku ini tidak tersedia untuk dibeli.');
        }

        $this->cart->add($request->user(), $book);

        return $this->succeed($request, 'Buku ditambahkan ke keranjang.');
    }

    public function destroy(Request $request, int $bookId): JsonResponse|RedirectResponse
    {
        $this->cart->remove($request->user(), $bookId);

        return $this->succeed($request, 'Buku dihapus dari keranjang.');
    }

    private function succeed(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message] + $this->cart->view($request->user()));
        }

        return redirect()->route('cart')->with('status', $message);
    }

    private function fail(Request $request, int $status, string $code, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'code' => $code, 'message' => $message], $status);
        }

        if ($status === 404) {
            abort(404);
        }

        return redirect()->route('cart')->with('error', $message);
    }
}
