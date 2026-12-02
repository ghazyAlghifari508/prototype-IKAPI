<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\IkapiMember;
use App\Models\PublisherProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Suggestion source for the "Nomor Anggota IKAPI" field of the publisher registration form.
 *
 * Returns at most 8 active members whose number or name contains the query (min. 2 characters), flagging the
 * ones that already belong to a publisher profile so the form can show them as unavailable. Rate limited.
 */
class IkapiMemberSearchController extends Controller
{
    private const LIMIT = 8;

    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2 || mb_strlen($query) > 60) {
            return response()->json(['data' => []]);
        }

        $like = '%'.addcslashes($query, '%_\\').'%';

        $members = IkapiMember::query()
            ->active()
            ->where(function ($q) use ($like) {
                $q->where('member_number', 'like', $like)->orWhere('publisher_name', 'like', $like);
            })
            ->orderBy('member_number')
            ->limit(self::LIMIT)
            ->get(['member_number', 'publisher_name', 'city']);

        $claimed = PublisherProfile::query()
            ->whereIn('ikapi_member_number', $members->pluck('member_number'))
            ->pluck('ikapi_member_number')
            ->all();

        return response()->json([
            'data' => $members->map(fn (IkapiMember $m): array => [
                'member_number' => $m->member_number,
                'publisher_name' => $m->publisher_name,
                'city' => $m->city,
                'available' => ! in_array($m->member_number, $claimed, true),
            ])->values(),
        ]);
    }
}
