<?php

namespace Database\Seeders\Development;

use App\Enums\BookStatus;
use App\Models\Cart;
use App\Models\CartItem;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Cart scenarios CART-01..CART-04 and CART-06.
 *
 * CART-05 (unavailable item) and CART-07 (selected items) are not persisted:
 * the approved schema has no selection column and an unavailable line is
 * produced by negative tests instead of invalid persistent data.
 */
class CartSeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        DB::transaction(function (): void {
            $buyerA = $this->userByEmail(DevelopmentData::BUYER_A_EMAIL);
            $buyerB = $this->userByEmail(DevelopmentData::BUYER_B_EMAIL);
            $buyerEmpty = $this->userByEmail(DevelopmentData::BUYER_EMPTY_EMAIL);

            $cartA = $this->ensureCart($buyerA->id);
            $this->ensureItem($cartA, DevelopmentData::BOOK_LASKAR, 3);
            $this->ensureItem($cartA, DevelopmentData::BOOK_BUMI_PARAHYANGAN, 2);

            $cartB = $this->ensureCart($buyerB->id);
            $this->ensureItem($cartB, DevelopmentData::BOOK_EKONOMI_KERAKYATAN, 1);

            // CART-01: an existing cart with no line items.
            $this->ensureCart($buyerEmpty->id);
        });
    }

    private function ensureCart(int $userId): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $userId]);
    }

    private function ensureItem(Cart $cart, string $bookSlug, int $addedDaysAgo): void
    {
        $book = $this->bookBySlug($bookSlug);

        if ($book->status !== BookStatus::Published) {
            $this->conflict("Cart dependency: book [{$bookSlug}] is not published; cart lines must reference purchasable books.");
        }

        CartItem::query()->firstOrCreate(
            ['cart_id' => $cart->id, 'book_id' => $book->id],
            [
                'quantity' => 1,
                'added_at' => DevelopmentData::referenceTime()->subDays($addedDaysAgo),
            ],
        );
    }
}
