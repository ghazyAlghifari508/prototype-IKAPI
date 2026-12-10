<?php

namespace App\Services\Orders;

use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Payments\PaymentMethodLabel;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * C-15 canonical buyer-owned order read query (G7).
 *
 * Read-only. Selects the relevant payment attempt instead of blindly using the
 * latest row, and never exposes Snap tokens or other buyers' data.
 */
final class BuyerOrderQuery
{
    /** @var list<string> */
    private const SUCCESS_EVIDENCE = ['settlement', 'capture'];

    /**
     * @return array<string, mixed>
     */
    public function find(User $buyer, int $orderId): array
    {
        $order = Order::query()
            ->with([
                'items.book:id,slug,title,author_name,cover_path',
                'items.reviews' => fn ($query) => $query->where('user_id', $buyer->id),
                'payments',
            ])
            ->where('id', $orderId)
            ->where('buyer_user_id', $buyer->id)
            ->firstOrFail();

        $payments = Payment::query()
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->get();

        $selection = $this->selectPayment($order, $payments);

        $finalizedPaid = $order->status === OrderStatus::Paid
            && $order->paid_at !== null
            && $payments->where('status', PaymentStatus::Paid)->count() === 1;

        /** @var array<int, int> $entitled */
        $entitled = BookEntitlement::query()
            ->where('user_id', $buyer->id)
            ->where('status', EntitlementStatus::Active)
            ->pluck('book_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $reviewed = $order->items->filter(
            static fn ($item): bool => $item->reviews->isNotEmpty(),
        )->count();
        $totalItems = $order->items->count();

        return [
            'order_id' => (int) $order->id,
            'reference' => (string) $order->reference,
            'status' => $order->status->value,
            'subtotal' => (int) $order->subtotal,
            'discount_total' => (int) $order->discount_total,
            'service_fee' => (int) $order->service_fee,
            'total' => (int) $order->total,
            'currency' => (string) $order->currency,
            'created_at' => $this->iso($order->created_at),
            'paid_at' => $this->iso($order->paid_at),
            'cancelled_at' => $this->iso($order->cancelled_at),
            'payment_expires_at' => $this->iso($order->payment_expires_at),
            'item_count' => $totalItems,
            'items' => $order->items->map(function ($item) use ($entitled): array {
                $review = $item->reviews->first();
                $canReviewItem = in_array((int) $item->book_id, $entitled, true) && $review === null;

                return [
                    'order_item_id' => (int) $item->id,
                    'book_id' => (int) $item->book_id,
                    'publisher_profile_id' => (int) $item->publisher_profile_id,
                    'book_title' => (string) $item->book_title,
                    'book_slug' => (string) $item->book_slug,
                    'book_author' => (string) ($item->book->author_name ?? ''),
                    'cover_path' => (string) ($item->book->cover_path ?? ''),
                    'unit_price' => (int) $item->unit_price,
                    'quantity' => (int) $item->quantity,
                    'discount_amount' => (int) $item->discount_amount,
                    'subtotal' => (int) $item->subtotal,
                    'review' => $review === null ? null : [
                        'review_id' => (int) $review->id,
                        'rating' => (int) $review->rating,
                        'comment' => $review->comment,
                        'status' => $review->status->value,
                        'published_at' => $this->iso($review->published_at),
                        'created_at' => $this->iso($review->created_at),
                    ],
                    'can_review' => $canReviewItem,
                    'can_read' => in_array((int) $item->book_id, $entitled, true),
                    'read_url' => $item->book?->slug === null ? null : route('reader', ['book' => $item->book->slug]),
                ];
            })->all(),
            'review_eligible' => $finalizedPaid,
            'review_progress' => [
                'reviewed' => $reviewed,
                'total' => $totalItems,
                'all_reviewed' => $totalItems > 0 && $reviewed === $totalItems,
            ],
            'payment' => $selection['payment'],
            'is_simulated' => (bool) ($selection['payment']['is_simulated'] ?? false),
            'payment_state' => $selection['state'],
            'requires_review' => $selection['requires_review'],
            'invoice_eligible' => $this->invoiceEligible($order, $payments),
            'actions' => $this->actions($order, $payments, $selection),
            'server_time' => now()->toIso8601String(),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function list(User $buyer, ?string $status = null, ?string $query = null, int $perPage = 10): LengthAwarePaginator
    {
        return Order::query()
            ->where('buyer_user_id', $buyer->id)
            ->when($status !== null && $status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($query !== null && $query !== '', fn ($builder) => $builder->where('reference', 'like', '%'.$query.'%'))
            ->withCount('items')
            ->orderByDesc('created_at')
            ->paginate(min(max($perPage, 1), 50));
    }

    public function sessionResumable(Order $order, ?Payment $payment): bool
    {
        if (! $payment instanceof Payment) {
            return false;
        }

        if ($order->status !== OrderStatus::AwaitingPayment || $payment->status !== PaymentStatus::Pending) {
            return false;
        }

        if (in_array((string) $payment->gateway_status, self::SUCCESS_EVIDENCE, true)) {
            return false;
        }

        return $order->payment_expires_at === null || ! CarbonImmutable::parse((string) $order->payment_expires_at)->isPast();
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return array{payment: array<string, mixed>|null, state: string, requires_review: bool}
     */
    private function selectPayment(Order $order, $payments): array
    {
        $paid = $payments->where('status', PaymentStatus::Paid)->values();

        if ($order->status === OrderStatus::Paid) {
            if ($paid->count() > 1) {
                return ['payment' => $this->paymentSummary($paid->first()), 'state' => 'conflicting_successful_attempts', 'requires_review' => true];
            }

            if ($paid->count() === 0) {
                return ['payment' => null, 'state' => 'missing_successful_payment', 'requires_review' => true];
            }

            return ['payment' => $this->paymentSummary($paid->first()), 'state' => 'paid', 'requires_review' => false];
        }

        $pending = $payments->where('status', PaymentStatus::Pending)->first();

        if ($pending instanceof Payment) {
            if (in_array((string) $pending->gateway_status, self::SUCCESS_EVIDENCE, true)) {
                return ['payment' => $this->paymentSummary($pending), 'state' => 'awaiting_finalization', 'requires_review' => false];
            }

            return ['payment' => $this->paymentSummary($pending), 'state' => 'pending', 'requires_review' => false];
        }

        if ($paid->isNotEmpty()) {
            return ['payment' => $this->paymentSummary($paid->first()), 'state' => 'paid_without_paid_order', 'requires_review' => true];
        }

        $latest = $payments->first();

        return $latest instanceof Payment
            ? ['payment' => $this->paymentSummary($latest), 'state' => 'terminal_attempt', 'requires_review' => false]
            : ['payment' => null, 'state' => 'no_payment', 'requires_review' => false];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentSummary(Payment $payment): array
    {
        return [
            'payment_id' => (int) $payment->id,
            'provider' => (string) $payment->provider,
            'is_simulated' => (string) $payment->provider === 'prototype',
            'merchant_reference' => (string) $payment->merchant_reference,
            'payment_status' => $payment->status->value,
            'payment_method' => (string) $payment->method,
            'payment_method_label' => PaymentMethodLabel::for((string) $payment->method),
            'gateway_status' => $payment->gateway_status,
            'amount' => (int) $payment->amount,
            'currency' => (string) $payment->currency,
            'expires_at' => $this->iso($payment->expires_at),
            'paid_at' => $this->iso($payment->paid_at),
            'last_verified_at' => $this->iso($payment->last_verified_at),
        ];
    }

    private function iso(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->toIso8601String();
    }

    /**
     * @param  Collection<int, Payment>  $payments
     */
    private function invoiceEligible(Order $order, $payments): bool
    {
        return $order->status === OrderStatus::Paid
            && $order->paid_at !== null
            && $payments->where('status', PaymentStatus::Paid)->count() === 1
            && $order->items()->exists();
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @param  array{payment: array<string, mixed>|null, state: string, requires_review: bool}  $selection
     * @return array{can_resume_payment: bool, can_retry_payment: bool, can_refresh_status: bool}
     */
    private function actions(Order $order, $payments, array $selection): array
    {
        $pending = $payments->where('status', PaymentStatus::Pending)->first();
        $hasSuccessEvidence = $payments->contains(
            static fn (Payment $payment): bool => $payment->status === PaymentStatus::Pending
                && in_array((string) $payment->gateway_status, self::SUCCESS_EVIDENCE, true)
        );
        $deadlineOpen = $order->payment_expires_at === null || ! CarbonImmutable::parse((string) $order->payment_expires_at)->isPast();

        return [
            'can_resume_payment' => $pending instanceof Payment && $this->sessionResumable($order, $pending),
            'can_retry_payment' => $order->status === OrderStatus::AwaitingPayment
                && $deadlineOpen
                && ! $pending instanceof Payment
                && ! $hasSuccessEvidence
                && ! $selection['requires_review'],
            'can_refresh_status' => $selection['payment'] !== null,
        ];
    }
}
