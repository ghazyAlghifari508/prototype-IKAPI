<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AdminAuditLog;
use App\Models\User;

class AdminAuditLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function view(User $actor, AdminAuditLog $log): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
