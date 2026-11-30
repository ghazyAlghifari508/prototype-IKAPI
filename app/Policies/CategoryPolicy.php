<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function update(User $actor, Category $category): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function delete(User $actor, Category $category): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
