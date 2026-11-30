<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\PublisherBankAccount;
use App\Models\PublisherProfile;
use App\Models\User;

class PublisherBankAccountPolicy
{
    public function view(User $actor, PublisherBankAccount $account): bool
    {
        return $this->ownsApproved($actor, $account->publisherProfile);
    }

    public function update(User $actor, PublisherBankAccount $account): bool
    {
        return $this->ownsApproved($actor, $account->publisherProfile);
    }

    public function delete(User $actor, PublisherBankAccount $account): bool
    {
        return $this->update($actor, $account);
    }

    /**
     * Administrators may read accounts only for approved withdrawal processing.
     */
    public function viewAny(User $actor, PublisherProfile $publisher): bool
    {
        return $this->ownsApproved($actor, $publisher) || $actor->role === UserRole::Admin;
    }

    private function ownsApproved(User $actor, ?PublisherProfile $publisher): bool
    {
        if ($publisher === null || $actor->role !== UserRole::Publisher) {
            return false;
        }

        return $publisher->user_id === $actor->id
            && $publisher->status === PublisherStatus::Approved;
    }
}
