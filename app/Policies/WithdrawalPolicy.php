<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Models\Withdrawal;

class WithdrawalPolicy
{
    public function view(User $actor, Withdrawal $withdrawal): bool
    {
        return $actor->role === UserRole::Admin || $this->owns($actor, $withdrawal->publisher_profile_id);
    }

    public function viewAny(User $actor, PublisherProfile $publisher): bool
    {
        return $actor->role === UserRole::Admin || $this->owns($actor, $publisher->id);
    }

    public function create(User $actor, PublisherProfile $publisher): bool
    {
        return $this->owns($actor, $publisher->id);
    }

    public function process(User $actor, Withdrawal $withdrawal): bool
    {
        return $actor->role === UserRole::Admin;
    }

    private function owns(User $actor, int $publisherId): bool
    {
        $publisher = $actor->publisherProfile;

        return $actor->role === UserRole::Publisher
            && $publisher !== null
            && $publisher->status === PublisherStatus::Approved
            && $publisher->id === $publisherId;
    }
}
