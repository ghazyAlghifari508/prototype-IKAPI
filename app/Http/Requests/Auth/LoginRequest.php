<?php

namespace App\Http\Requests\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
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

    public const PORTALS = ['buyer', 'publisher', 'admin'];

    public const GENERIC_FAILURE = 'Email atau kata sandi tidak sesuai.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            'remember' => $this->boolean('remember'),
            // The sign-in tab/page the person used: only checked against the stored role after the password is right.
            'portal' => in_array($this->input('portal'), self::PORTALS, true) ? $this->input('portal') : null,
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
            'portal' => ['nullable', 'in:buyer,publisher,admin'],
            'next' => ['nullable', 'string', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.string' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi tidak valid.',
            'password.max' => 'Kata sandi terlalu panjang.',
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
     * Order matters: the password is checked first, so wrong credentials always get the same generic message and an
     * unknown email cannot be told apart from a wrong password. Only a person who proves the password learns anything
     * more specific (inactive account, or the account belongs to another sign-in page). No authenticated session is
     * created until every check passes. The administrator page never explains why it refused a non-administrator.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $guard = Auth::guard('web');
        $provider = $guard->getProvider();

        $user = $provider->retrieveByCredentials(['email' => (string) $this->input('email')]);

        if ($user === null || ! $provider->validateCredentials($user, ['password' => (string) $this->input('password')])) {
            $this->fail(self::GENERIC_FAILURE);
        }

        /** @var User $user */
        $portal = $this->input('portal');

        if ($portal === 'admin' && $user->role !== UserRole::Admin) {
            $this->fail(self::GENERIC_FAILURE);
        }

        if ($user->status !== AccountStatus::Active) {
            $this->fail('Akun kamu tidak aktif atau ditangguhkan. Hubungi administrator IKAPI untuk bantuan.');
        }

        if (($message = $this->portalMismatch($portal, $user->role)) !== null) {
            $this->fail($message);
        }

        $guard->login($user, $this->boolean('remember'));
    }

    /**
     * Tells a person with the right password that they used the wrong sign-in page.
     */
    private function portalMismatch(?string $portal, UserRole $role): ?string
    {
        if ($portal === null || $portal === 'admin') {
            return null;
        }

        if ($role === UserRole::Admin) {
            return 'Akun ini adalah akun administrator. Silakan masuk lewat halaman login administrator.';
        }

        if ($portal === 'buyer' && $role === UserRole::Publisher) {
            return 'Akun ini terdaftar sebagai penerbit. Silakan pilih tab "Penerbit" untuk masuk.';
        }

        if ($portal === 'publisher' && $role === UserRole::Buyer) {
            return 'Akun ini terdaftar sebagai pembeli, bukan penerbit. Pilih tab "Pembeli" untuk masuk, atau daftar sebagai penerbit.';
        }

        return null;
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
