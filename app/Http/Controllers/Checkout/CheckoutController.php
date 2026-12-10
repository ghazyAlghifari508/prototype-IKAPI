<?php

namespace App\Http\Controllers\Checkout;

use App\Exceptions\Checkout\CheckoutException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CreateOrderRequest;
use App\Http\Requests\Checkout\PreviewCheckoutRequest;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Checkout\CheckoutQuoteService;
use App\Services\Checkout\CreateOrderFromCart;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function preview(PreviewCheckoutRequest $request, CheckoutQuoteService $quotes): JsonResponse
    {
        /** @var User $buyer */
        $buyer = $request->user();

        /** @var array<int, mixed>|null $selected */
        $selected = $request->validated('selected_book_ids');

        try {
            $prepared = $quotes->prepare($buyer, $selected);
        } catch (CheckoutException $exception) {
            return $this->error($exception);
        } catch (AuthorizationException) {
            return $this->forbidden();
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'quote_id' => $prepared['quote_id'],
                'expires_at' => $prepared['expires_at'],
                'reference' => $prepared['reference'],
                ...$prepared['checkout'],
            ],
        ]);
    }

    public function store(CreateOrderRequest $request, CreateOrderFromCart $creator, CartService $cart): JsonResponse
    {
        /** @var User $buyer */
        $buyer = $request->user();

        /** @var array<int, mixed>|null $selected */
        $selected = $request->validated('selected_book_ids');

        try {
            $outcome = $creator->execute(
                $buyer,
                (string) $request->validated('quote_id'),
                (string) $request->validated('idempotency_key'),
                $selected,
            );
        } catch (CheckoutException $exception) {
            return $this->error($exception);
        } catch (AuthorizationException) {
            return $this->forbidden();
        }

        $order = $outcome['order'];
        $expiresAt = $order->getAttribute('payment_expires_at');
        $expiresAtIso = $expiresAt === null ? null : CarbonImmutable::parse((string) $expiresAt)->toIso8601String();

        return response()->json([
            'ok' => true,
            'data' => [
                'order_id' => (int) $order->id,
                'reference' => (string) $order->reference,
                'status' => $order->status->value,
                'items' => $order->items->map(static fn ($item): array => [
                    'book_id' => (int) $item->book_id,
                    'publisher_profile_id' => (int) $item->publisher_profile_id,
                    'book_title' => (string) $item->book_title,
                    'book_slug' => (string) $item->book_slug,
                    'unit_price' => (int) $item->unit_price,
                    'quantity' => (int) $item->quantity,
                    'discount_amount' => (int) $item->discount_amount,
                    'subtotal' => (int) $item->subtotal,
                ])->all(),
                'subtotal' => (int) $order->subtotal,
                'discount_total' => (int) $order->discount_total,
                'service_fee' => (int) $order->service_fee,
                'total' => (int) $order->total,
                'currency' => (string) $order->currency,
                'payment_expires_at' => $expiresAtIso,
                'existing_order_id' => $outcome['existing'] ? (int) $order->id : null,
                // Cart state after consumption, so the header badge stays authoritative.
                'cart' => $cart->summary($buyer),
            ],
        ]);
    }

    private function error(CheckoutException $exception): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'code' => $exception->errorCode,
            'message' => $exception->getMessage(),
            'details' => $exception->details,
        ], $exception->status);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'code' => 'forbidden',
            'message' => 'Anda tidak berhak melakukan checkout.',
        ], 403);
    }
}
