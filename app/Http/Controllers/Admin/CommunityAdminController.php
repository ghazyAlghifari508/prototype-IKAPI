<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Community directory state changes (ADM-5). Activating or deactivating a community is a directory
 * decision only: topics and replies are untouched, and the change is recorded in the audit trail.
 */
class CommunityAdminController extends Controller
{
    public function __construct(private readonly AdminAudit $audit) {}

    public function activate(Request $request, Community $community): JsonResponse
    {
        return $this->setStatus($request, $community, Community::STATUS_ACTIVE, 'community.activated', 'Komunitas diaktifkan kembali.');
    }

    public function deactivate(Request $request, Community $community): JsonResponse
    {
        return $this->setStatus($request, $community, Community::STATUS_INACTIVE, 'community.deactivated', 'Komunitas dinonaktifkan.');
    }

    private function setStatus(Request $request, Community $community, string $status, string $action, string $message): JsonResponse
    {
        abort_if($community->status === $status, 409, 'Status komunitas sudah seperti itu.');

        DB::transaction(function () use ($request, $community, $status, $action): void {
            $community->forceFill(['status' => $status])->save();

            $this->audit->record($request->user(), $action, 'community', $community->id, [
                'name' => $community->name,
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => ['community' => ['id' => $community->id, 'status' => $status]],
        ]);
    }
}
