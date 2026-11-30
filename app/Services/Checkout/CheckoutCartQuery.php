<?php

namespace App\Services\Checkout;

use App\Enums\AccountStatus;
use App\Enums\BookStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Read-only C-08 PurchasableCartQuery consumption boundary (G1).
 *
 * Resolves the authenticated buyer's canonical cart into validated checkout
 * items using current database prices. No cart, book, order, payment,
 * entitlement or earning record is created or modified.
 *
 * C-08 provider note: the canonical provider (Falih, D5 Cart) is not
 * implemented yet, so this checkout-owned consumer reads the shared Cart,
 * CartItem and Book records directly. It can be swapped to the provider later
 * without changing its input/output contract.
 */
final class CheckoutCartQuery
{
    public const CURRENCY = 'IDR';

    /**
     * @param  array<int, mixed>|null  $selectedBookIds  null = whole cart; [] = explicit empty selection
     * @return array{
     *     cart_id: int|null,
     *     items: list<array{book_id: int, publisher_profile_id: int, book_title: string, book_slug: string, unit_price: int, discount_percent: int, effective_unit_price: int, quantity: int, line_subtotal: int}>,
     *     invalid_items: list<array{book_id: int, reason: string}>,
     *     subtotal: int,
     *     currency: string,
     *     can_checkout: bool
     * }
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function preview(User $buyer, ?array $selectedBookIds = null): array
    {
        $this->ensureEligibleBuyer($buyer);
        $selection = $this->normalizeSelection($selectedBookIds);

        return DB::transaction(function () use ($buyer, $selection): array {
            $cart = Cart::query()->where('user_id', $buyer->id)->first();

            if (! $cart instanceof Cart) {
                return $this->buildResult(
                    null,
                    [],
                    $selection === null ? [] : $this->notInCart($selection),
                );
            }

            Gate::forUser($buyer)->authorize('checkout', $cart);

            /** @var list<CartItem> $cartItems */
            $cartItems = $cart->items()
                ->with(['book' => function ($query): void {
                    $query->select([
                        'id',
                        'publisher_profile_id',
                        'title',
                        'slug',
                        'price',
                        'discount_percent',
                        'status',
                        'file_path',
                    ]);
                }])
                ->orderBy('id')
                ->get()
                ->all();

            $itemsByBook = [];

            foreach ($cartItems as $cartItem) {
                $itemsByBook[(int) $cartItem->book_id] = $cartItem;
            }

            $selected = $selection;

            if ($selected === null) {
                $selected = array_map(
                    static fn (CartItem $item): int => (int) $item->book_id,
                    $cartItems,
                );
            }

            $validItems = [];
            $invalidItems = [];

            foreach ($selected as $bookId) {
                $cartItem = $itemsByBook[$bookId] ?? null;

                if (! $cartItem instanceof CartItem) {
                    $invalidItems[] = ['book_id' => $bookId, 'reason' => 'not_in_cart'];

                    continue;
                }

                $evaluation = $this->evaluateItem($cartItem);

                if ($evaluation['ok']) {
                    $validItems[] = $evaluation['item'];
                } else {
                    $invalidItems[] = ['book_id' => $bookId, 'reason' => $evaluation['reason']];
                }
            }

            return $this->buildResult((int) $cart->id, $validItems, $invalidItems);
        }, attempts: 1);
    }

    /**
     * @throws AuthorizationException
     */
    private function ensureEligibleBuyer(User $buyer): void
    {
        if ($buyer->role !== UserRole::Buyer || $buyer->status !== AccountStatus::Active) {
            throw new AuthorizationException('Checkout requires an active buyer account.');
        }
    }

    /**
     * @param  array<int, mixed>|null  $selectedBookIds
     * @return list<int>|null
     *
     * @throws ValidationException
     */
    private function normalizeSelection(?array $selectedBookIds): ?array
    {
        if ($selectedBookIds === null) {
            return null;
        }

        $validator = Validator::make(
            ['selected_book_ids' => $selectedBookIds],
            [
                'selected_book_ids' => ['array'],
                'selected_book_ids.*' => ['integer', 'min:1'],
            ],
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $ids = array_map(static fn (mixed $id): int => (int) $id, $selectedBookIds);

        return array_values(array_unique($ids));
    }

    /**
     * @return array{ok: true, item: array{book_id: int, publisher_profile_id: int, book_title: string, book_slug: string, unit_price: int, discount_percent: int, effective_unit_price: int, quantity: int, line_subtotal: int}}|array{ok: false, reason: string}
     */
    private function evaluateItem(CartItem $cartItem): array
    {
        $book = $cartItem->book;

        if (! $book instanceof Book) {
            return ['ok' => false, 'reason' => 'unavailable'];
        }

        if ($book->status !== BookStatus::Published) {
            return ['ok' => false, 'reason' => 'unavailable'];
        }

        if (trim((string) $book->file_path) === '') {
            return ['ok' => false, 'reason' => 'unavailable'];
        }

        if ($book->price <= 0) {
            return ['ok' => false, 'reason' => 'price_missing'];
        }

        $discountPercent = (int) $book->discount_percent;

        if ($discountPercent > 100) {
            return ['ok' => false, 'reason' => 'price_missing'];
        }

        $quantity = (int) $cartItem->quantity;

        if ($quantity < 1) {
            // The schema allows 0; C-08 has no dedicated reason, so it maps to
            // the closest approved invalid condition instead of silently using 1.
            return ['ok' => false, 'reason' => 'unavailable'];
        }

        $unitPrice = (int) $book->price;
        $effectiveUnitPrice = intdiv($unitPrice * (100 - $discountPercent), 100);

        return [
            'ok' => true,
            'item' => [
                'book_id' => (int) $book->id,
                'publisher_profile_id' => (int) $book->publisher_profile_id,
                'book_title' => (string) $book->title,
                'book_slug' => (string) $book->slug,
                'unit_price' => $unitPrice,
                'discount_percent' => $discountPercent,
                'effective_unit_price' => $effectiveUnitPrice,
                'quantity' => $quantity,
                'line_subtotal' => $effectiveUnitPrice * $quantity,
            ],
        ];
    }

    /**
     * @param  list<int>  $selection
     * @return list<array{book_id: int, reason: string}>
     */
    private function notInCart(array $selection): array
    {
        return array_map(
            static fn (int $bookId): array => ['book_id' => $bookId, 'reason' => 'not_in_cart'],
            $selection,
        );
    }

    /**
     * @param  list<array{book_id: int, publisher_profile_id: int, book_title: string, book_slug: string, unit_price: int, discount_percent: int, effective_unit_price: int, quantity: int, line_subtotal: int}>  $items
     * @param  list<array{book_id: int, reason: string}>  $invalidItems
     * @return array{cart_id: int|null, items: list<array{book_id: int, publisher_profile_id: int, book_title: string, book_slug: string, unit_price: int, discount_percent: int, effective_unit_price: int, quantity: int, line_subtotal: int}>, invalid_items: list<array{book_id: int, reason: string}>, subtotal: int, currency: string, can_checkout: bool}
     */
    private function buildResult(?int $cartId, array $items, array $invalidItems): array
    {
        $subtotal = array_sum(array_column($items, 'line_subtotal'));

        return [
            'cart_id' => $cartId,
            'items' => $items,
            'invalid_items' => $invalidItems,
            'subtotal' => (int) $subtotal,
            'currency' => self::CURRENCY,
            'can_checkout' => $items !== [] && $invalidItems === [],
        ];
    }
}
