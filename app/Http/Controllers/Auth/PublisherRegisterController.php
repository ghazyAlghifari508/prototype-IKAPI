<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterPublisherRequest;
use App\Models\IkapiMember;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Support\RegistrationNotifier;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Publisher application (UC-28): creates a publisher account with a PENDING profile, signs the applicant in and
 * sends them to the "menunggu verifikasi" status page. Approval is decided by an administrator (Devina); nothing
 * here can approve itself, and status/role are never read from the request.
 */
class PublisherRegisterController extends Controller
{
    public function store(RegisterPublisherRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // The registry row is authoritative for the stored number (canonical spelling).
        $member = IkapiMember::query()
            ->active()
            ->where('member_number', $data['ikapi_member_number'])
            ->firstOrFail();

        try {
            $user = DB::transaction(function () use ($data, $member): User {
                $user = new User([
                    'name' => $data['pic_name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->forceFill([
                    'role' => UserRole::Publisher,
                    'status' => AccountStatus::Active,
                ])->save();

                $profile = new PublisherProfile([
                    'publisher_name' => $data['publisher_name'],
                    'slug' => $this->uniqueSlug($data['publisher_name']),
                    'pic_name' => $data['pic_name'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'ikapi_member_number' => $member->member_number,
                ]);
                $profile->user_id = $user->id;
                $profile->status = PublisherStatus::Pending;
                $profile->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'Email kantor sudah terdaftar. Gunakan email lain atau masuk dengan akun yang ada.',
            ]);
        }

        event(new Registered($user));

        RegistrationNotifier::send($user, publisherName: $data['publisher_name']);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('publisher.status')
            ->with('status', 'Pengajuan terkirim. Akun penerbit akan aktif setelah diverifikasi admin IKAPI.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'penerbit';
        $slug = $base;
        $i = 2;

        while (PublisherProfile::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
