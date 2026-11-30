<?php

namespace App\Policies;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function view(User $actor, Event $event): bool
    {
        return $event->status === ContentStatus::Published || $actor->role === UserRole::Admin;
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function update(User $actor, Event $event): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function delete(User $actor, Event $event): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function publish(User $actor, Event $event): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }
}
