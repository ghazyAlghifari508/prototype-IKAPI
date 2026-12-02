<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Gender;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OnboardingRequest;
use App\Models\BuyerProfile;
use App\Models\User;
use App\Support\AvatarPresets;
use App\Support\ReadingPreferences;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Buyer onboarding wizard (gender, favourite categories, reading style, daily reading time).
 *
 * GET shows the wizard, POST persists it on the buyer's own profile and continues to the home page (beranda).
 * Only buyers use it; other roles are sent to their own landing page. Owner: Fadli.
 */
class OnboardingPageController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);

        if ($user->role !== UserRole::Buyer) {
            return $this->leave($user);
        }

        $profile = $user->buyerProfile;
        $stored = is_array($profile?->reading_preferences) ? $profile->reading_preferences : [];

        return view('auth-demo.onboarding', [
            'genders' => Gender::cases(),
            'avatars' => AvatarPresets::LABELS,
            'categories' => ReadingPreferences::CATEGORIES,
            'styles' => ReadingPreferences::STYLES,
            'durations' => ReadingPreferences::DURATIONS,
            // Re-flashed input can be anything the client posted, so it is reduced to plain strings before rendering.
            'selected' => [
                'gender' => $this->text(old('gender', $profile?->gender?->value)),
                'avatar' => AvatarPresets::isValid(old('avatar_preset', $profile?->avatar_preset)) ? old('avatar_preset', $profile?->avatar_preset) : null,
                'categories' => $this->textList(old('categories', $stored['categories'] ?? [])),
                'styles' => $this->textList(old('styles', $stored['styles'] ?? [])),
                'duration' => $this->text(old('duration', $stored['duration'] ?? null)),
            ],
        ]);
    }

    public function store(OnboardingRequest $request): RedirectResponse
    {
        $user = $this->user($request);

        if ($user->role !== UserRole::Buyer) {
            return $this->leave($user);
        }

        $data = $request->validated();

        $profile = $user->buyerProfile ?? new BuyerProfile;
        $profile->user_id = $user->id;

        // A chosen built-in avatar replaces any uploaded photo (the two are mutually exclusive).
        $replacedUpload = null;
        if (! empty($data['avatar_preset'])) {
            $replacedUpload = $profile->avatar_path;
            $profile->fill(['avatar_preset' => $data['avatar_preset'], 'avatar_path' => null]);
        }

        $profile->fill([
            'gender' => $data['gender'],
            'reading_preferences' => [
                'categories' => $data['categories'] ?? [],
                'styles' => $data['styles'] ?? [],
                'duration' => $data['duration'] ?? null,
            ],
            'onboarding_completed_at' => now(),
        ])->save();

        if ($replacedUpload !== null) {
            Storage::disk('local')->delete($replacedUpload);
        }

        return redirect()
            ->route('home')
            ->with('status', 'Selamat datang, '.$this->firstName($user).'! Profil dan preferensi bacaanmu sudah tersimpan.');
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return list<string>
     */
    private function textList(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function leave(User $user): RedirectResponse
    {
        return match ($user->role) {
            UserRole::Admin => redirect()->route('admin.dashboard'),
            UserRole::Publisher => redirect()->route('publisher.status'),
            default => redirect()->route('home'),
        };
    }

    private function firstName(User $user): string
    {
        $parts = preg_split('/\s+/', trim((string) $user->name)) ?: [];

        return $parts[0] !== '' ? $parts[0] : 'Pembaca';
    }
}
