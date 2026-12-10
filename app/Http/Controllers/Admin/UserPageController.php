<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublisherProfile;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/**
 * Administrator "Kelola Pengguna" page. Publisher applications are read from MySQL (the same
 * rows created by the publisher registration flow), so a pending registration appears here
 * immediately and approval/rejection acts on real profiles.
 */
class UserPageController extends Controller
{
    public function index(): View
    {
        /** @var Collection<int, PublisherProfile> $profiles */
        $profiles = PublisherProfile::query()
            ->with(['user', 'verifications' => fn ($query) => $query->latest('reviewed_at')])
            ->orderByDesc('created_at')
            ->get();

        $users = $profiles->map(static function (PublisherProfile $profile): array {
            $created = $profile->created_at;
            $latest = $profile->verifications->first();
            $createdLocal = $created === null ? null : CarbonImmutable::parse((string) $created)->timezone('Asia/Jakarta');

            if ($createdLocal !== null) {
                $createdLocal->locale('id');
            }

            return [
                'id' => (int) $profile->id,
                'user_id' => (int) $profile->user_id,
                'key' => 'pub-'.$profile->id,
                'reg' => 'PUB-'.$profile->id,
                'name' => (string) $profile->publisher_name,
                'role' => 'penerbit',
                'pj' => (string) ($profile->pic_name ?? '-'),
                'email' => (string) ($profile->user->email ?? ''),
                'phone' => (string) ($profile->phone ?? ''),
                'address' => (string) ($profile->address ?? ''),
                'ikapi' => (string) ($profile->ikapi_member_number ?? ''),
                'date' => $created === null ? '' : CarbonImmutable::parse((string) $created)->format('Y-m-d'),
                'dateText' => $createdLocal === null ? '' : $createdLocal->translatedFormat('d M Y, H:i').' WIB',
                'registration' => $profile->status->value,
                'account' => $profile->user?->status->value ?? 'active',
                'reason' => (string) ($latest->reason ?? ''),
            ];
        })->values()->all();

        return view('admin.users', [
            'publisherApplications' => $users,
        ]);
    }
}
