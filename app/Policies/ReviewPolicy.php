<?php

namespace App\Policies;

use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function view(User $actor, Review $review): bool
    {
        return $review->status === ReviewStatus::Published
            || $review->user_id === $actor->id
            || $actor->role === UserRole::Admin;
    }

    public function update(User $actor, Review $review): bool
    {
        return $review->user_id === $actor->id && $review->status !== ReviewStatus::Removed;
    }

    public function delete(User $actor, Review $review): bool
    {
        return $this->update($actor, $review);
    }

    public function moderate(User $actor, Review $review): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }
}
