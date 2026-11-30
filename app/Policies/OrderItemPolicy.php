<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\OrderItem;
use App\Models\User;

class OrderItemPolicy
{
    public function view(User $actor, OrderItem $item): bool
    {
        if ($actor->role === UserRole::Admin) {
            return true;
        }

        $order = $item->order;

        if ($order !== null && $order->buyer_user_id === $actor->id) {
            return true;
        }

        $publisher = $actor->publisherProfile;

        return $actor->role === UserRole::Publisher
            && $publisher !== null
            && $publisher->status === PublisherStatus::Approved
            && $item->publisher_profile_id === $publisher->id;
    }

    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Buyer, UserRole::Admin], true);
    }
}
