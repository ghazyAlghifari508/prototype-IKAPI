<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\PublisherProfile;
use App\Models\User;

class PublisherProfilePolicy
{
    public function view(User $actor, PublisherProfile $profile): bool
    {
        return $profile->status === PublisherStatus::Approved
            || $this->owns($actor, $profile)
            || $actor->role === UserRole::Admin;
    }

    public function update(User $actor, PublisherProfile $profile): bool
    {
        return $this->owns($actor, $profile);
    }

    public function approve(User $actor, PublisherProfile $profile): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }

    private function owns(User $actor, PublisherProfile $profile): bool
    {
        return $profile->user_id === $actor->id;
    }
}
