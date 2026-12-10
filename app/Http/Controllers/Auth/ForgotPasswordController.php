<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * Sends the password reset link (UC-02 recovery). The request already guarantees the email belongs to a
 * registered account. The link is produced by Laravel's password broker: hashed token, 60 minute expiry, and a
 * built-in cool-down per account so the same address cannot be flooded with emails.
 */
class ForgotPasswordController extends Controller
{
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = $request->validated('email');

        try {
            $status = Password::sendResetLink(['email' => $email]);
        } catch (Throwable $e) {
            Log::warning('Password reset email could not be sent.', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            // The token was created before the mail failed: remove it so the person can retry right away.
            $user = User::query()->where('email', $email)->first();
            if ($user !== null) {
                Password::deleteToken($user);
            }

            return back()->withInput()->withErrors([
                'email' => 'Email belum dapat dikirim saat ini. Silakan coba lagi beberapa saat lagi.',
            ]);
        }

        return match ($status) {
            Password::RESET_LINK_SENT => redirect()
                ->route('password.request')
                ->with('reset_link_sent', $email)
                ->with('status', 'Tautan atur ulang kata sandi sudah dikirim ke '.$email.'. Cek kotak masuk atau folder spam.'),
            Password::RESET_THROTTLED => back()->withInput()->withErrors([
                'email' => 'Tautan sudah dikirim baru-baru ini. Tunggu sekitar 1 menit sebelum meminta tautan baru, atau cek folder spam.',
            ]),
            default => back()->withInput()->withErrors([
                'email' => 'Email belum terdaftar di sistem. Periksa penulisan emailnya atau daftar akun baru.',
            ]),
        };
    }
}
