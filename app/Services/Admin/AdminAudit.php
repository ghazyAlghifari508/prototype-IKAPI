<?php

namespace App\Services\Admin;

use App\Models\AdminAuditLog;
use App\Models\User;

/**
 * Single writer for the administrator audit trail (`admin_audit_logs`).
 *
 * Every administrative decision (publisher approval, content moderation, payout review) records one
 * row here: who acted, which action, on what target, with a small JSON snapshot. The table is
 * append-only (no updated_at) and is never written from a request without an authenticated actor.
 */
final class AdminAudit
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function record(User $actor, string $action, ?string $targetType = null, ?int $targetId = null, array $meta = []): AdminAuditLog
    {
        return AdminAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'meta' => $meta,
        ]);
    }
}
