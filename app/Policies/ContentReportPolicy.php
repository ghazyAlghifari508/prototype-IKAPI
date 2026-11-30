<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ContentReport;
use App\Models\User;

class ContentReportPolicy
{
    public function create(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, ContentReport $report): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function moderate(User $actor, ContentReport $report): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
