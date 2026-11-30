<?php

namespace App\Policies;

use App\Models\BookEntitlement;
use App\Models\User;

class BookEntitlementPolicy
{
    public function view(User $actor, BookEntitlement $entitlement): bool
    {
        return $entitlement->user_id === $actor->id;
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }
}
