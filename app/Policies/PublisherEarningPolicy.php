<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\User;

class PublisherEarningPolicy
{
    public function view(User $actor, PublisherEarning $earning): bool
    {
        return $actor->role === UserRole::Admin
            || $this->owns($actor, $earning->publisher_profile_id);
    }

    public function viewAny(User $actor, PublisherProfile $publisher): bool
    {
        return $actor->role === UserRole::Admin
            || $this->owns($actor, $publisher->id);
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
