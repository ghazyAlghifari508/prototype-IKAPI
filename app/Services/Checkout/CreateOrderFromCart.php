<?php

namespace App\Services\Checkout;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\Checkout\CheckoutException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Transactional C-09 CreateOrderFromCart (G2).
 *
 * Revalidates a server-generated checkout quote inside one database
 * transaction, persists an awaiting-payment order with immutable item
 * snapshots, then consumes only the selected cart items.
 *
 * The canonical Falih cart-consumption provider does not exist yet; the
 * selected-row deletion here is the minimal approved C-09 side effect and can
 * be swapped for the provider later.
 */
final class CreateOrderFromCart
{
    private const MAX_UNSIGNED_INT = 4294967295;

    /** Temporary foundation rule until D-12 is decided. */
    private const PAYMENT_EXPIRES_HOURS = 24;

    public function __construct(private readonly CheckoutCartQuery $query) {}

    /**
     * @param  array<int, mixed>|null  $selectedBookIds
     * @return array{order: Order, existing: bool}
     *
     * @throws CheckoutException
     */
    public function execute(User $buyer, string $quoteId, string $idempotencyKey, ?array $selectedBookIds = null): array
    {
        $this->ensureEligibleBuyer($buyer);

        return DB::transaction(function () use ($buyer, $quoteId, $idempotencyKey, $selectedBookIds): array {
            $quote = $this->requireQuote($buyer, $quoteId);
            $quote = $this->rememberAttempt($buyer, $quoteId, $quote, $idempotencyKey);

            if (CarbonImmutable::parse((string) $quote['expires_at'])->isPast()) {
                throw CheckoutException::conflict('Sesi checkout sudah kedaluwarsa. Silakan muat ulang keranjang.');
            }

            $selection = $selectedBookIds === null
                ? null
                : array_values(array_unique(array_map('intval', $selectedBookIds)));

            if ($quote['selected'] !== null && $selection !== $quote['selected']) {
                throw CheckoutException::conflict('Pilihan buku berbeda dengan sesi checkout sebelumnya.');
            }

            $existing = Order::query()
                ->where('buyer_user_id', $buyer->id)
                ->where('reference', (string) $quote['reference'])
                ->first();

            if ($existing instanceof Order) {
                return ['order' => $existing, 'existing' => true];
            }

            $cart = Cart::query()->where('user_id', $buyer->id)->lockForUpdate()->first();

            if (! $cart instanceof Cart) {
                throw CheckoutException::cartEmpty();
            }

            if ((int) $quote['cart_id'] !== (int) $cart->id) {
                throw CheckoutException::conflict('Keranjang berubah sejak checkout dimulai.');
            }

            /** @var Collection<int, CartItem> $lockedItems */
            $lockedItems = CartItem::query()
                ->where('cart_id', $cart->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $result = $this->query->preview($buyer, $selection);

            if ($result['cart_id'] === null || $result['items'] === []) {
                throw CheckoutException::cartEmpty();
            }

            if ($result['invalid_items'] !== []) {
                throw CheckoutException::invalidItems($result['invalid_items']);
            }

            if (CheckoutQuoteService::fingerprint($result) !== $quote['fingerprint']) {
                throw CheckoutException::priceChanged([
                    'items' => $result['items'],
                    'invalid_items' => $result['invalid_items'],
                    'subtotal' => $result['subtotal'],
                    'currency' => $result['currency'],
                    'can_checkout' => $result['can_checkout'],
                ]);
            }

            $order = $this->persistOrder($buyer, (string) $quote['reference'], $result);
            $this->consumeSelectedCartItems($lockedItems, $result);

            return ['order' => $order, 'existing' => false];
        }, attempts: 3);
    }

    private function ensureEligibleBuyer(User $buyer): void
    {
        if ($buyer->role !== UserRole::Buyer || $buyer->status !== AccountStatus::Active) {
            throw CheckoutException::conflict('Checkout memerlukan akun pembeli yang aktif.');
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws CheckoutException
     */
    private function requireQuote(User $buyer, string $quoteId): array
    {
        $quotes = (array) session()->get(CheckoutQuoteService::SESSION_KEY, []);
        $quote = $quotes[$quoteId] ?? null;

        if (! is_array($quote) || (int) ($quote['buyer_id'] ?? 0) !== (int) $buyer->id) {
            throw CheckoutException::conflict('Sesi checkout tidak ditemukan. Silakan muat ulang keranjang.');
        }

        return $quote;
    }

    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     *
     * @throws CheckoutException
     */
    private function rememberAttempt(User $buyer, string $quoteId, array $quote, string $idempotencyKey): array
    {
        $bound = $quote['idempotency_key'] ?? null;

        if ($bound !== null && $bound !== $idempotencyKey) {
            throw CheckoutException::conflict('Permintaan checkout sebelumnya sudah menggunakan kunci yang berbeda.');
        }

        if ($bound === null) {
            $quote['idempotency_key'] = $idempotencyKey;
            $quotes = (array) session()->get(CheckoutQuoteService::SESSION_KEY, []);
            $quotes[$quoteId] = $quote;
            session()->put(CheckoutQuoteService::SESSION_KEY, $quotes);
        }

        return $quote;
    }

    /**
     * Reject monetary values outside the unsigned integer column capacity.
     *
     * @return int<0, max>
     */
    private function boundedAmount(int $amount): int
    {
        if ($amount < 0 || $amount > self::MAX_UNSIGNED_INT) {
            throw CheckoutException::conflict('Nilai pesanan melebihi batas yang didukung.');
        }

        return $amount;
    }

    /**
     * @param  array<string, mixed>  $result  C-08 result
     */
    private function persistOrder(User $buyer, string $reference, array $result): Order
    {
        $subtotal = $this->boundedAmount((int) $result['subtotal']);

        $order = new Order;
        $order->reference = $reference;
        $order->buyer_user_id = (int) $buyer->id;
        $order->status = OrderStatus::AwaitingPayment;
        $order->subtotal = $subtotal;
        $order->discount_total = 0;
        $order->service_fee = 0;
        $order->total = $subtotal;
        $order->currency = CheckoutCartQuery::CURRENCY;
        $order->payment_expires_at = CarbonImmutable::now()->addHours(self::PAYMENT_EXPIRES_HOURS);
        $order->save();

        foreach ($result['items'] as $item) {
            $discountAmount = ((int) $item['unit_price'] - (int) $item['effective_unit_price']) * (int) $item['quantity'];

            OrderItem::query()->create([
                'order_id' => (int) $order->id,
                'book_id' => (int) $item['book_id'],
                'publisher_profile_id' => (int) $item['publisher_profile_id'],
                'book_title' => (string) $item['book_title'],
                'book_slug' => (string) $item['book_slug'],
                'unit_price' => (int) $item['unit_price'],
                'quantity' => (int) $item['quantity'],
                'discount_amount' => $discountAmount,
                'subtotal' => (int) $item['line_subtotal'],
                'platform_fee_amount' => null,
                'publisher_earning_amount' => null,
            ]);
        }

        return $order->refresh();
    }

    /**
     * @param  Collection<int, CartItem>  $lockedItems
     * @param  array<string, mixed>  $result  C-08 result
     */
    private function consumeSelectedCartItems($lockedItems, array $result): void
    {
        /** @var list<int> $selectedBookIds */
        $selectedBookIds = array_map(static fn (array $item): int => (int) $item['book_id'], $result['items']);

        $selectedItems = $lockedItems
            ->whereIn('book_id', $selectedBookIds)
            ->values();

        if ($selectedItems->count() !== count($selectedBookIds)) {
            throw new RuntimeException('Cart contents changed during checkout.');
        }

        foreach ($selectedItems as $cartItem) {
            if (! $cartItem->delete()) {
                throw new RuntimeException('Cart consumption did not affect the expected rows.');
            }
        }
    }
}
