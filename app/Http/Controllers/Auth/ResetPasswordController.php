<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Choosing a new password from the emailed link. The link is checked before the form is shown and again when the
 * form is submitted. A successful reset changes the password, rotates the remember-me token, ends every other
 * session of the account and burns the token.
 */
class ResetPasswordController extends Controller
{
    private const INVALID_LINK = 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.';

    public function show(Request $request, string $token): Response|RedirectResponse
    {
        $email = $request->query('email');
        $user = is_string($email) && $email !== ''
            ? User::query()->where('email', mb_strtolower(trim($email)))->first()
            : null;

        if ($user === null || ! Password::tokenExists($user, $token)) {
            return redirect()->route('password.request')->with('error', self::INVALID_LINK);
        }

        // The token is in the URL: never cache this page and never leak the URL through the Referer header.
        return response()->view('auth-demo.reset-password', [
            'token' => $token,
            'email' => $user->email,
        ])->withHeaders([
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $role = null;

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$role): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $this->endAllSessions($user);
                $role = $user->role;

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()->route('password.request')->with('error', self::INVALID_LINK);
        }

        $login = match ($role) {
            UserRole::Admin => route('admin.login'),
            UserRole::Publisher => route('login', ['role' => 'publisher']),
            default => route('login'),
        };

        return redirect()
            ->to($login)
            ->with('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }

    /**
     * With the database session driver every device the account is signed in on is signed out. Other drivers
     * cannot be enumerated per user; the rotated remember-me token still invalidates "ingat saya" cookies.
     */
    private function endAllSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
