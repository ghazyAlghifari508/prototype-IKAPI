<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;

class OrderPolicy
{
    public function view(User $actor, Order $order): bool
    {
        return $actor->role === UserRole::Admin || $order->buyer_user_id === $actor->id;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Buyer;
    }

    /**
     * Publisher visibility is limited to orders containing their own items.
     */
    public function viewForPublisher(User $actor, Order $order): bool
    {
        $publisher = $actor->publisherProfile;

        if ($actor->role !== UserRole::Publisher || $publisher === null) {
            return false;
        }

        if ($publisher->status !== PublisherStatus::Approved) {
            return false;
        }

        return OrderItem::query()
            ->where('order_id', $order->id)
            ->where('publisher_profile_id', $publisher->id)
            ->exists();
    }
}
