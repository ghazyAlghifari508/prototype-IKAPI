<?php

namespace App\Http\Controllers\Account;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\BuyerProfile;
use App\Models\Region;
use App\Models\User;
use App\Support\AvatarPresets;
use App\Support\DeviceDetector;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buyer profile and account settings (UC-03). The profile always belongs to the authenticated user: it is
 * resolved from the session, never from request input. Owner: Fadli (B3 C-02).
 */
class ProfilePageController extends Controller
{
    private const AVATAR_DISK = 'local';

    public function show(Request $request): View
    {
        $user = $this->user($request);
        $profile = $user->buyerProfile;

        // Re-flashed input can be anything the client posted, so it is reduced to plain strings before rendering.
        $regency = $this->text(old('regency_code', $profile?->regency_code));
        $district = $this->text(old('district_code', $profile?->district_code));

        $birthDate = $profile?->birth_date;

        return view('buyer.account.profile', [
            'user' => $user,
            'profile' => $profile,
            'genders' => Gender::cases(),
            'avatars' => AvatarPresets::LABELS,
            'selected' => [
                'gender' => $this->text(old('gender', $profile?->gender?->value)),
                'birth_date' => $this->text(old('birth_date', $birthDate === null ? null : Carbon::parse($birthDate)->format('Y-m-d'))),
                'postal_code' => $this->text(old('postal_code', $profile?->postal_code)),
                'regency_code' => $regency,
                'district_code' => $district,
                'village_code' => $this->text(old('village_code', $profile?->village_code)),
            ],
            // Server-rendered options so the saved address is visible (and the form works) before any script runs.
            'regencies' => Region::query()->regencies()->orderBy('name')->get(['code', 'name']),
            'districts' => $regency
                ? Region::query()->childrenOf(Region::LEVEL_DISTRICT, $regency)->orderBy('name')->get(['code', 'name'])
                : collect(),
            'postalCodes' => $district ? Region::districtPostalCodes($district) : [],
            'villages' => $district
                ? Region::query()->childrenOf(Region::LEVEL_VILLAGE, $district)->orderBy('name')->get(['code', 'name'])
                : collect(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validated();

        $profile = $user->buyerProfile ?? new BuyerProfile;
        $profile->user_id = $user->id;

        $previousAvatar = $profile->avatar_path;
        $newAvatar = null;

        if ($request->hasFile('avatar')) {
            $stored = Storage::disk(self::AVATAR_DISK)->putFile('avatars', $request->file('avatar'));

            if (! is_string($stored)) {
                throw ValidationException::withMessages([
                    'avatar' => 'Avatar gagal diunggah. Silakan coba lagi.',
                ]);
            }

            $newAvatar = $stored;
        }

        try {
            DB::transaction(function () use ($user, $profile, $data, $newAvatar, $request): void {
                $user->forceFill(['name' => $data['name']])->save();

                $profile->fill([
                    'phone' => $data['phone'],
                    'gender' => $data['gender'] ?? null,
                    'birth_date' => $data['birth_date'] ?? null,
                    'postal_code' => $data['postal_code'] ?? null,
                    'regency_code' => $data['regency_code'] ?? null,
                    'district_code' => $data['district_code'] ?? null,
                    'village_code' => $data['village_code'] ?? null,
                    'address_detail' => $data['address_detail'] ?? null,
                    'address' => $this->composeAddress($data),
                ]);

                // Precedence: a new upload, then a built-in avatar, then explicit removal. Upload and preset are
                // mutually exclusive, so choosing one clears the other.
                if ($newAvatar !== null) {
                    $profile->avatar_path = $newAvatar;
                    $profile->avatar_preset = null;
                } elseif (! empty($data['avatar_preset'])) {
                    $profile->avatar_preset = $data['avatar_preset'];
                    $profile->avatar_path = null;
                } elseif ($request->boolean('remove_avatar')) {
                    $profile->avatar_path = null;
                    $profile->avatar_preset = null;
                }

                $profile->save();
            });
        } catch (\Throwable $e) {
            // Do not leave an orphan upload behind when the profile could not be saved.
            if ($newAvatar !== null) {
                Storage::disk(self::AVATAR_DISK)->delete($newAvatar);
            }

            throw $e;
        }

        if ($previousAvatar !== null && $previousAvatar !== $profile->avatar_path) {
            Storage::disk(self::AVATAR_DISK)->delete($previousAvatar);
        }

        return redirect()
            ->route('profile.show')
            ->with('status', 'Informasi profil berhasil disimpan.');
    }

    /**
     * Streams the signed-in buyer's own avatar from private storage. There is no public URL and no id in the
     * request: the file is resolved from the authenticated user's profile, so nobody else's photo is reachable.
     */
    public function avatar(Request $request): StreamedResponse
    {
        $path = $this->user($request)->buyerProfile?->avatar_path;
        $disk = Storage::disk(self::AVATAR_DISK);

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function settings(Request $request): View
    {
        return view('buyer.account.settings', [
            // Device of the browser making this request, described from its User-Agent (display only).
            'device' => DeviceDetector::parse($request->userAgent()),
        ]);
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * Human readable address kept in buyer_profiles.address for every consumer that reads the plain text:
     * "detail, Desa/Kelurahan, Kec. Kecamatan, Kabupaten/Kota, Jawa Barat".
     *
     * @param  array<string, mixed>  $data
     */
    private function composeAddress(array $data): ?string
    {
        if (empty($data['village_code'])) {
            return null;
        }

        $names = Region::query()
            ->whereIn('code', [$data['regency_code'], $data['district_code'], $data['village_code']])
            ->pluck('name', 'code');

        return implode(', ', array_filter([
            $data['address_detail'] ?? null,
            $names[$data['village_code']] ?? null,
            isset($names[$data['district_code']]) ? 'Kec. '.$names[$data['district_code']] : null,
            $names[$data['regency_code']] ?? null,
            'Jawa Barat'.(! empty($data['postal_code']) ? ' '.$data['postal_code'] : ''),
        ]));
    }
}
