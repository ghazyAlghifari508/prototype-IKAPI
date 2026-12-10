<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Buyer self-registration (UC-01).
 *
 * Only identity input is accepted. The role, account status and onboarding state are never read from the
 * request: the controller assigns them, so a crafted payload cannot create a privileged account.
 */
class RegisterBuyerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim(preg_replace('/\s+/u', ' ', $this->input('name')) ?? '') : $this->input('name'),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'terms' => $this->boolean('terms'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', PhoneNumber::rule()],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers(), 'max:1024'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 120 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan format email yang benar.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'phone.regex' => PhoneNumber::MESSAGE,
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
            'terms.accepted' => 'Persetujuan ketentuan wajib dicentang.',
        ];
    }
}
