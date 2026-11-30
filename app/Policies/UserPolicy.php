<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Account access. Privileged identity attributes (role/status) stay out of
 * regular profile updates; administrative status changes are a separate
 * capability (C-24).
 */
class UserPolicy
{
    public function view(User $actor, User $target): bool
    {
        return $actor->is($target) || $actor->role === UserRole::Admin;
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->is($target);
    }

    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function manageStatus(User $actor, User $target): bool
    {
        return $actor->role === UserRole::Admin && ! $actor->is($target);
    }
}
