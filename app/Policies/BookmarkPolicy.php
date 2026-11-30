<?php

namespace App\Policies;

use App\Models\Bookmark;
use App\Models\User;

class BookmarkPolicy
{
    public function view(User $actor, Bookmark $bookmark): bool
    {
        return $bookmark->user_id === $actor->id;
    }

    public function update(User $actor, Bookmark $bookmark): bool
    {
        return $this->view($actor, $bookmark);
    }

    public function delete(User $actor, Bookmark $bookmark): bool
    {
        return $this->view($actor, $bookmark);
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }
}
