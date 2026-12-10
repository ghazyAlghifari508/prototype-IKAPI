<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\PublisherProfile;
use App\Models\PublisherVerification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Canonical administrator decisions on a publisher application.
 *
 * Approval/rejection is a real database transition (profile status + verification record +
 * audit log) in one transaction; it is not a UI-only demo state.
 */
class PublisherApplicationController extends Controller
{
    public function approve(Request $request, PublisherProfile $profile): JsonResponse
    {
        $admin = $this->admin($request);

        if ($profile->status !== PublisherStatus::Pending) {
            return response()->json([
                'ok' => false,
                'code' => 'invalid_state',
                'message' => 'Pendaftaran ini sudah ditinjau.',
            ], 409);
        }

        DB::transaction(function () use ($admin, $profile): void {
            $profile->status = PublisherStatus::Approved;
            $profile->approved_at = now();
            $profile->save();

            PublisherVerification::query()->create([
                'publisher_profile_id' => $profile->id,
                'decision' => 'approved',
                'reason' => null,
                'reviewed_by_user_id' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $this->audit($admin, 'publisher.approved', $profile);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Pendaftaran '.$profile->publisher_name.' disetujui.',
            'data' => [
                'status' => PublisherStatus::Approved->value,
                'approved_at' => $profile->approved_at === null
                    ? null
                    : CarbonImmutable::parse((string) $profile->approved_at)->toIso8601String(),
            ],
        ]);
    }

    public function reject(Request $request, PublisherProfile $profile): JsonResponse
    {
        $admin = $this->admin($request);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        if ($profile->status !== PublisherStatus::Pending) {
            return response()->json([
                'ok' => false,
                'code' => 'invalid_state',
                'message' => 'Pendaftaran ini sudah ditinjau.',
            ], 409);
        }

        DB::transaction(function () use ($admin, $profile, $data): void {
            $profile->status = PublisherStatus::Rejected;
            $profile->save();

            PublisherVerification::query()->create([
                'publisher_profile_id' => $profile->id,
                'decision' => 'rejected',
                'reason' => $data['reason'],
                'reviewed_by_user_id' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $this->audit($admin, 'publisher.rejected', $profile);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Pendaftaran '.$profile->publisher_name.' ditolak.',
            'data' => ['status' => PublisherStatus::Rejected->value],
        ]);
    }

    public function deactivate(Request $request, User $user): JsonResponse
    {
        $admin = $this->admin($request);

        if ($user->role === UserRole::Admin) {
            return response()->json(['ok' => false, 'code' => 'forbidden', 'message' => 'Akun administrator tidak dapat dinonaktifkan.'], 422);
        }

        DB::transaction(function () use ($admin, $user): void {
            $user->forceFill(['status' => 'inactive'])->save();

            AdminAuditLog::query()->create([
                'actor_user_id' => $admin->id,
                'action' => 'user.deactivated',
                'target_type' => 'user',
                'target_id' => $user->id,
                'meta' => ['email' => $user->email],
            ]);
        });

        return response()->json(['ok' => true, 'message' => 'Akun berhasil dinonaktifkan.']);
    }

    private function admin(Request $request): User
    {
        /** @var User $admin */
        $admin = $request->user();

        return $admin;
    }

    private function audit(User $admin, string $action, PublisherProfile $profile): void
    {
        AdminAuditLog::query()->create([
            'actor_user_id' => $admin->id,
            'action' => $action,
            'target_type' => 'publisher_profile',
            'target_id' => $profile->id,
            'meta' => ['publisher' => $profile->publisher_name],
        ]);
    }
}
