<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PublisherVerification;
use App\Models\User;

class PublisherVerificationPolicy
{
    public function view(User $actor, PublisherVerification $verification): bool
    {
        if ($actor->role === UserRole::Admin) {
            return true;
        }

        $publisher = $verification->publisherProfile;

        return $publisher !== null && $publisher->user_id === $actor->id;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function approve(User $actor, PublisherVerification $verification): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
