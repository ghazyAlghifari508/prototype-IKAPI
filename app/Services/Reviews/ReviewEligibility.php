<?php

namespace App\Services\Reviews;

use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;

/**
 * Authoritative verified-purchase rule for review submission.
 *
 * A review requires a finalized paid order owned by the authenticated buyer,
 * the purchased order item, an active entitlement for that book, and no
 * existing review for the same user and book.
 */
final class ReviewEligibility
{
    public function orderIsFinalizedPaid(Order $order): bool
    {
        if ($order->status !== OrderStatus::Paid || $order->paid_at === null) {
            return false;
        }

        return Payment::query()
            ->where('order_id', $order->id)
            ->where('status', PaymentStatus::Paid)
            ->count() === 1;
    }

    public function canReview(User $buyer, Order $order, OrderItem $item): bool
    {
        if ((int) $order->buyer_user_id !== (int) $buyer->id) {
            return false;
        }

        if ((int) $item->order_id !== (int) $order->id) {
            return false;
        }

        if (! $this->orderIsFinalizedPaid($order)) {
            return false;
        }

        $entitled = BookEntitlement::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $item->book_id)
            ->where('status', EntitlementStatus::Active)
            ->exists();

        if (! $entitled) {
            return false;
        }

        return ! Review::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $item->book_id)
            ->exists();
    }
}
