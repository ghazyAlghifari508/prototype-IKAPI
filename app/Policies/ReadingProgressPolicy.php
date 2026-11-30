<?php

namespace App\Policies;

use App\Models\ReadingProgress;
use App\Models\User;

class ReadingProgressPolicy
{
    public function view(User $actor, ReadingProgress $progress): bool
    {
        return $progress->user_id === $actor->id;
    }

    public function update(User $actor, ReadingProgress $progress): bool
    {
        return $this->view($actor, $progress);
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }
}
