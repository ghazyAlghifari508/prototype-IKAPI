<?php

namespace App\Http\Controllers\Publisher;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Publisher application status page (`/status-pendaftaran-penerbit`). The status shown is read from the
 * persisted publisher profile (and the latest administrator verification for a rejection reason); the page never
 * invents or stores a status of its own. Approval/rejection decisions belong to Devina's admin flow.
 * Owner: Fadli.
 */
class StatusPageController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        if ($user->role !== UserRole::Publisher) {
            return $user->role === UserRole::Admin
                ? redirect()->route('admin.dashboard')
                : redirect()->route('home');
        }

        $profile = $user->publisherProfile;
        $status = $profile?->status;

        $reason = null;

        if ($status === PublisherStatus::Rejected) {
            $reason = $profile->verifications()
                ->where('decision', 'rejected')
                ->latest('reviewed_at')
                ->value('reason');
        }

        // "Periksa Status": same data, but tell the user plainly whether anything changed.
        if ($request->boolean('periksa')) {
            $request->session()->now(
                $status === PublisherStatus::Pending || $status === null ? 'info' : 'status',
                match ($status) {
                    PublisherStatus::Approved => 'Pendaftaran penerbit sudah disetujui. Kamu dapat membuka Dashboard Penerbit.',
                    PublisherStatus::Rejected => 'Pendaftaran penerbit belum dapat disetujui. Lihat alasannya di bawah.',
                    default => 'Status belum berubah. Pengajuan masih dalam peninjauan admin IKAPI.',
                },
            );
        }

        return view('auth-demo.publisher-status', [
            'application' => $profile === null ? null : [
                'name' => $profile->publisher_name,
                'member_number' => $profile->ikapi_member_number,
                'submitted_at' => $profile->created_at,
                'status' => $status?->value ?? PublisherStatus::Pending->value,
                'reason' => $reason,
            ],
        ]);
    }
}
