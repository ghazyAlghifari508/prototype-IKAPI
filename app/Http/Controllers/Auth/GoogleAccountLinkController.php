<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Connects a Google account to a buyer account that already exists with the same email (registered with a
 * password). Google proves the visitor owns the mailbox, but that alone is not enough to merge: someone could have
 * registered that email first and know the password. So the existing account's password is required as well.
 * The pending link lives only in the server-side session and expires after 10 minutes.
 */
class GoogleAccountLinkController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $pending = $this->pending($request);

        if ($pending === null) {
            return $this->expired();
        }

        return response()->view('auth-demo.google-link', ['email' => $pending['email']])
            ->withHeaders(['Cache-Control' => 'no-store, private']);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['password' => ['required', 'string', 'max:1024']],
            ['password.required' => 'Kata sandi wajib diisi.', 'password.max' => 'Kata sandi terlalu panjang.'],
        );

        $pending = $this->pending($request);

        if ($pending === null) {
            return $this->expired();
        }

        // The account comes from the session, never from the request.
        $user = User::query()->find($pending['user_id']);

        if (! $user instanceof User || $user->google_id !== null || $user->role !== UserRole::Buyer || ! $user->isActive()) {
            $request->session()->forget(GoogleAuthController::LINK_KEY);

            return redirect()->route('login')->with('error', 'Akun ini tidak dapat dihubungkan dengan Google. Silakan masuk dengan email dan kata sandi.');
        }

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi salah. Periksa kembali kata sandi akun '.$pending['email'].'.']);
        }

        try {
            $user->forceFill([
                'google_id' => $pending['sub'],
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } catch (UniqueConstraintViolationException) {
            $request->session()->forget(GoogleAuthController::LINK_KEY);

            return redirect()->route('login')->with('error', 'Akun Google ini sudah terhubung ke akun lain.');
        }

        $request->session()->forget(GoogleAuthController::LINK_KEY);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('library')->with('status', 'Akun Google berhasil dihubungkan. Mulai sekarang kamu bisa masuk dengan Google.');
    }

    /**
     * @return array{user_id: int, sub: string, email: string}|null
     */
    private function pending(Request $request): ?array
    {
        $data = $request->session()->get(GoogleAuthController::LINK_KEY);

        if (! is_array($data)
            || ! isset($data['user_id'], $data['sub'], $data['email'], $data['expires_at'])
            || ! is_int($data['user_id']) || ! is_string($data['sub']) || ! is_string($data['email'])
            || ! is_int($data['expires_at']) || $data['expires_at'] < now()->timestamp) {
            $request->session()->forget(GoogleAuthController::LINK_KEY);

            return null;
        }

        return ['user_id' => $data['user_id'], 'sub' => $data['sub'], 'email' => $data['email']];
    }

    private function expired(): RedirectResponse
    {
        return redirect()->route('login')->with('error', 'Permintaan menghubungkan akun sudah kedaluwarsa. Silakan tekan "Lanjutkan dengan Google" lagi.');
    }
}
