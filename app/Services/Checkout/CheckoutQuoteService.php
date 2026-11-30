<?php

namespace App\Services\Checkout;

use App\Exceptions\Checkout\CheckoutException;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Server-generated checkout quote (G2).
 *
 * The quote binds a buyer, the selected cart items, the current monetary
 * snapshot and a stable order reference allocated server-side. The browser may
 * send the quote id back, but never the monetary values.
 */
final class CheckoutQuoteService
{
    public const SESSION_KEY = 'checkout.quotes';

    public const LIFETIME_MINUTES = 15;

    private const MAX_STORED_QUOTES = 5;

    public function __construct(private readonly CheckoutCartQuery $query) {}

    /**
     * @param  array<int, mixed>|null  $selectedBookIds
     * @return array{quote_id: string, expires_at: string, reference: string, checkout: array<string, mixed>}
     *
     * @throws CheckoutException
     * @throws AuthorizationException
     */
    public function prepare(User $buyer, ?array $selectedBookIds = null): array
    {
        $result = $this->query->preview($buyer, $selectedBookIds);

        if ($result['cart_id'] === null) {
            throw CheckoutException::cartEmpty();
        }

        if ($result['invalid_items'] !== []) {
            throw CheckoutException::invalidItems($result['invalid_items']);
        }

        if ($result['items'] === []) {
            throw CheckoutException::cartEmpty();
        }

        $quoteId = (string) Str::uuid();
        $quote = [
            'id' => $quoteId,
            'buyer_id' => (int) $buyer->id,
            'cart_id' => (int) $result['cart_id'],
            'selected' => $selectedBookIds === null ? null : array_values(array_unique(array_map('intval', $selectedBookIds))),
            'fingerprint' => self::fingerprint($result),
            'reference' => $this->allocateReference(),
            'idempotency_key' => null,
            'expires_at' => CarbonImmutable::now()->addMinutes(self::LIFETIME_MINUTES)->toIso8601String(),
        ];

        $quotes = (array) session()->get(self::SESSION_KEY, []);
        $quotes[$quoteId] = $quote;
        session()->put(self::SESSION_KEY, array_slice($quotes, -self::MAX_STORED_QUOTES, null, true));

        return [
            'quote_id' => $quoteId,
            'expires_at' => $quote['expires_at'],
            'reference' => $quote['reference'],
            'checkout' => $result,
        ];
    }

    /**
     * @param  array<string, mixed>  $result  C-08 result
     */
    public static function fingerprint(array $result): string
    {
        $items = [];

        foreach ($result['items'] as $item) {
            $items[] = implode(':', [
                $item['book_id'],
                $item['unit_price'],
                $item['discount_percent'],
                $item['effective_unit_price'],
                $item['quantity'],
                $item['line_subtotal'],
            ]);
        }

        sort($items);

        return hash('sha256', implode('|', [$result['cart_id'], implode(',', $items)]));
    }

    /**
     * Allocate the next daily order reference under a row lock so concurrent
     * previews cannot receive the same sequence number.
     */
    private function allocateReference(): string
    {
        return DB::transaction(function (): string {
            $prefix = 'IKP-'.CarbonImmutable::now()->format('Ymd').'-';

            $latest = Order::query()
                ->where('reference', 'like', $prefix.'%')
                ->orderByDesc('reference')
                ->lockForUpdate()
                ->value('reference');

            $sequence = $latest === null ? 1 : ((int) substr((string) $latest, -3) + 1);

            return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
        }, attempts: 3);
    }
}
