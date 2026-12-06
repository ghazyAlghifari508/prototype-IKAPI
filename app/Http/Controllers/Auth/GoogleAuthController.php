<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RegistrationNotifier;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Google sign-in / sign-up for buyers (OAuth 2.0 authorization-code flow, no extra package).
 *
 * - `redirect` sends the browser to Google with a one-time `state` kept in the session (CSRF protection).
 * - `callback` verifies the state, exchanges the code server-side, and reads the verified profile from Google.
 *
 * Safety rules: only buyers can use Google; a Google account is never merged into an existing email/password
 * account on the strength of Google alone (someone who pre-registered a victim's email would take over the victim's
 * later Google login). An existing account is only linked after its password is entered (GoogleAccountLinkController);
 * role and status are assigned here and never come from the request. Google accounts are created with a random
 * unusable password.
 */
class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    private const STATE_KEY = 'google_oauth_state';

    /** Session key of a Google account waiting for the owner of the same email to confirm with their password. */
    public const LINK_KEY = 'google_link_pending';

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return $this->fail('Login dengan Google belum dapat digunakan karena belum dikonfigurasi. Silakan masuk dengan email dan kata sandi.');
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, $state);

        return redirect()->away(self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return $this->fail('Login dengan Google belum dapat digunakan karena belum dikonfigurasi.');
        }

        $expected = $request->session()->pull(self::STATE_KEY);
        $state = $request->query('state');

        if (! is_string($expected) || ! is_string($state) || ! hash_equals($expected, $state)) {
            return $this->fail('Sesi login Google tidak valid atau sudah kedaluwarsa. Silakan coba lagi.');
        }

        if ($request->query('error') !== null) {
            return $this->fail('Login dengan Google dibatalkan.');
        }

        $code = $request->query('code');

        if (! is_string($code) || $code === '') {
            return $this->fail('Google tidak mengirim kode otorisasi. Silakan coba lagi.');
        }

        try {
            $google = $this->fetchGoogleProfile($code);
        } catch (Throwable) {
            return $this->fail('Tidak dapat terhubung ke Google saat ini. Periksa koneksi lalu coba lagi.');
        }

        if ($google === null) {
            return $this->fail('Akun Google tidak dapat diverifikasi. Pastikan email Google kamu sudah terverifikasi lalu coba lagi.');
        }

        $existing = User::query()->where('google_id', $google['sub'])->first();

        if ($existing !== null) {
            return $this->signInExisting($request, $existing);
        }

        $sameEmail = User::query()->where('email', $google['email'])->first();

        if ($sameEmail !== null) {
            return $this->requestLink($request, $sameEmail, $google);
        }

        return $this->register($request, $google);
    }

    /**
     * The email already belongs to an account that was not created through Google: ask for its password before
     * connecting the two.
     *
     * @param  array{sub: string, email: string, name: string}  $google
     */
    private function requestLink(Request $request, User $user, array $google): RedirectResponse
    {
        if ($user->google_id !== null) {
            return $this->fail('Email '.$google['email'].' sudah terhubung dengan akun Google lain. Masuk dengan akun Google yang sama seperti sebelumnya.');
        }

        if ($user->role !== UserRole::Buyer) {
            return $this->fail('Login dengan Google hanya untuk akun pembeli.');
        }

        if (! $user->isActive()) {
            return $this->fail('Akun kamu tidak aktif. Hubungi admin IKAPI untuk bantuan.');
        }

        $request->session()->put(self::LINK_KEY, [
            'user_id' => $user->id,
            'sub' => $google['sub'],
            'email' => $google['email'],
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()
            ->route('login.google.link')
            ->with('info', 'Email '.$google['email'].' sudah terdaftar. Masukkan kata sandi akunmu untuk menghubungkannya dengan Google.');
    }

    private function signInExisting(Request $request, User $user): RedirectResponse
    {
        if ($user->role !== UserRole::Buyer) {
            return $this->fail('Login dengan Google hanya untuk akun pembeli.');
        }

        if (! $user->isActive()) {
            return $this->fail('Akun kamu tidak aktif. Hubungi admin IKAPI untuk bantuan.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('library')->with('status', 'Berhasil masuk dengan Google.');
    }

    /**
     * @param  array{sub: string, email: string, name: string}  $google
     */
    private function register(Request $request, array $google): RedirectResponse
    {
        try {
            $user = DB::transaction(function () use ($google): User {
                $user = new User([
                    'name' => $google['name'],
                    'email' => $google['email'],
                    'password' => Str::random(40), // never shown or used: the person signs in through Google
                ]);
                $user->forceFill([
                    'role' => UserRole::Buyer,
                    'status' => AccountStatus::Active,
                    'google_id' => $google['sub'],
                    'email_verified_at' => now(), // Google already verified this address
                ])->save();

                $user->buyerProfile()->create([]);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->fail('Akun dengan email atau akun Google ini sudah terdaftar. Silakan coba masuk kembali.');
        }

        event(new Registered($user));

        RegistrationNotifier::send($user, hasPassword: false);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('onboarding')
            ->with('status', 'Akun berhasil dibuat dengan Google. Satu langkah lagi: lengkapi profil dan preferensi bacaanmu.');
    }

    /**
     * Exchanges the authorization code and reads the profile. Returns null when Google refuses the code or the
     * account has no verified email; throws on transport errors.
     *
     * @return array{sub: string, email: string, name: string}|null
     */
    private function fetchGoogleProfile(string $code): ?array
    {
        $token = Http::asForm()->acceptJson()->timeout(10)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        $accessToken = $token->successful() ? $token->json('access_token') : null;

        if (! is_string($accessToken) || $accessToken === '') {
            return null;
        }

        $info = Http::withToken($accessToken)->acceptJson()->timeout(10)->get(self::USERINFO_URL);

        if (! $info->successful()) {
            return null;
        }

        $sub = $info->json('sub');
        $email = $info->json('email');
        $verified = $info->json('email_verified');

        if (! is_string($sub) || $sub === '' || strlen($sub) > 64) {
            return null;
        }

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255) {
            return null;
        }

        if ($verified !== true && $verified !== 'true') {
            return null;
        }

        $name = $info->json('name');
        $name = is_string($name) ? trim(preg_replace('/\s+/u', ' ', $name) ?? '') : '';

        if (mb_strlen($name) < 2) {
            $name = Str::before($email, '@');
        }

        return [
            'sub' => $sub,
            'email' => Str::lower($email),
            'name' => mb_substr($name, 0, 120),
        ];
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('login.google.callback');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }
}
