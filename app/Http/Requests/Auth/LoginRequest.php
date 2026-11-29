<?php

namespace App\Http\Requests\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Shared credential verification for every portal login form.
 *
 * Identity always comes from the `users` table: the request only carries the
 * submitted email/password and, for the administrator entry point, a portal
 * context that narrows the required role. Browser-provided roles never grant
 * privileges.
 */
class LoginRequest extends FormRequest
{
    /**
     * Failed-credential attempts allowed per identifier + IP per minute.
     */
    public const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            'remember' => $this->boolean('remember'),
            'portal' => $this->input('portal') === 'admin' ? 'admin' : null,
            'next' => is_string($this->input('next')) ? $this->input('next') : null,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'remember' => ['boolean'],
            'portal' => ['nullable', 'in:admin'],
            'next' => ['nullable', 'string', 'max:2048'],
        ];
    }

    /**
     * Rate-limit key shared by the `throttle:login` middleware and the
     * successful-login limiter reset.
     */
    public static function throttleKey(Request $request): string
    {
        $email = $request->input('email');
        $email = is_string($email) ? mb_strtolower(trim($email)) : '';

        return $email.'|'.(string) $request->ip();
    }

    /**
     * Verify the submitted credentials against persisted users.
     *
     * Inactive/suspended accounts are rejected in the same query so no
     * authenticated session is ever created for them. The administrator portal
     * additionally requires the persisted administrator role.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $credentials = [
            'email' => (string) $this->input('email'),
            'password' => (string) $this->input('password'),
            'status' => AccountStatus::Active->value,
        ];

        if ($this->input('portal') === 'admin') {
            $credentials['role'] = UserRole::Admin->value;
        }

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }
    }
}
