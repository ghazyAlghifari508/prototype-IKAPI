<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $actor, Payment $payment): bool
    {
        $order = $payment->order;

        return $this->buyerOwns($actor, $order) || $actor->role === UserRole::Admin;
    }

    public function initiate(User $actor, Payment $payment): bool
    {
        $order = $payment->order;

        return $actor->role === UserRole::Buyer && $this->buyerOwns($actor, $order);
    }

    public function viewForPublisher(User $actor, Payment $payment): bool
    {
        $order = $payment->order;
        $publisher = $actor->publisherProfile;

        if ($order === null || $actor->role !== UserRole::Publisher) {
            return false;
        }

        if ($publisher === null || $publisher->status !== PublisherStatus::Approved) {
            return false;
        }

        return $order->items()->where('publisher_profile_id', $publisher->id)->exists();
    }

    private function buyerOwns(User $actor, ?Order $order): bool
    {
        return $actor->role === UserRole::Buyer
            && $order !== null
            && $order->buyer_user_id === $actor->id;
    }
}
