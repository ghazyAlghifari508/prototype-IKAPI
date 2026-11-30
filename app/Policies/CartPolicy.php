<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\User;

class CartPolicy
{
    public function view(User $actor, Cart $cart): bool
    {
        return $this->owns($actor, $cart);
    }

    public function update(User $actor, Cart $cart): bool
    {
        return $this->owns($actor, $cart);
    }

    public function delete(User $actor, Cart $cart): bool
    {
        return $this->owns($actor, $cart);
    }

    public function checkout(User $actor, Cart $cart): bool
    {
        return $this->owns($actor, $cart);
    }

    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Buyer;
    }

    private function owns(User $actor, Cart $cart): bool
    {
        return $actor->role === UserRole::Buyer && $cart->user_id === $actor->id;
    }
}
